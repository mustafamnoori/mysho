<?php

use App\Models\ActivityLog;
use App\Models\LoyaltySetting;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Referral;
use App\Models\ReferralSetting;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\ReferralService;

function referralProduct(float $price = 20000, int $stock = 10): Product
{
    static $counter = 0;
    $counter++;

    return Product::create([
        'name' => 'منتج إحالة '.$counter,
        'slug' => 'referral-product-'.$counter,
        'price' => $price,
        'stock' => $stock,
    ]);
}

function referralAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function referralZone(): ShippingZone
{
    return ShippingZone::updateOrCreate(
        ['city' => 'بغداد'],
        ['cost' => 5000, 'is_active' => true],
    );
}

function referralCheckout(User $user, Product $product, array $payload = [])
{
    $zone = referralZone();

    return test()->actingAs($user)
        ->withSession(['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'quantity' => 1,
            ],
        ]])
        ->post(route('checkout.store'), array_merge([
            'name' => $user->name,
            'phone' => '07700000000',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع الإحالة 10',
            'whatsapp_opt_in' => 0,
        ], $payload));
}

function referralRegister(?string $code = null, array $overrides = [])
{
    static $counter = 0;
    $counter++;

    return test()
        ->withSession($code ? ['referral_code' => $code] : [])
        ->post(route('register'), array_merge([
            'name' => 'عميل مدعو '.$counter,
            'email' => "invited{$counter}@example.com",
            'password' => 'password',
            'password_confirmation' => 'password',
            'whatsapp_opt_in' => 0,
            'referral_code' => $code,
        ], $overrides));
}

test('every customer gets a unique referral code and the short link prepares registration', function () {
    $first = User::factory()->create(['name' => 'سالم الداعي']);
    $second = User::factory()->create();

    expect($first->referral_code)->not->toBeEmpty()
        ->and($second->referral_code)->not->toBeEmpty()
        ->and($first->referral_code)->not->toBe($second->referral_code);

    $this->get(route('register', ['ref' => $first->referral_code]))
        ->assertOk()
        ->assertSee('سالم الداعي')
        ->assertSee('name="referral_code"', false)
        ->assertSee('value="'.$first->referral_code.'"', false);

    $this->flushSession();

    $this->get(route('referrals.join', ['code' => $first->referral_code]))
        ->assertRedirect(route('register'))
        ->assertSessionHas('referral_code', $first->referral_code);

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('تمت دعوتك إلى متجري بواسطة سالم الداعي');

    $this->get(route('referrals.join', ['code' => 'NOPE0000']))
        ->assertRedirect(route('register'))
        ->assertSessionMissing('referral_code')
        ->assertSessionHas('error');

    // العميل المسجل لا يُربط بدعوة جديدة عند فتح رابط صديقه.
    $this->actingAs($second)
        ->get(route('referrals.join', ['code' => $first->referral_code]))
        ->assertRedirect(route('products.index'));
});

test('registering through a referral link links the new customer without granting rewards yet', function () {
    $referrer = User::factory()->create(['loyalty_points' => 20]);

    referralRegister($referrer->referral_code, ['email' => 'new-friend@example.com'])
        ->assertRedirect(route('products.index', absolute: false))
        ->assertSessionHasNoErrors();

    $invited = User::where('email', 'new-friend@example.com')->sole();
    $referral = Referral::where('referred_id', $invited->id)->sole();

    expect($invited->referred_by)->toBe($referrer->id)
        ->and($invited->referral_code)->not->toBeEmpty()
        ->and($invited->loyalty_points)->toBe(0)
        ->and($referrer->fresh()->loyalty_points)->toBe(20)
        ->and($referral->referrer_id)->toBe($referrer->id)
        ->and($referral->referral_code)->toBe($referrer->referral_code)
        ->and($referral->status)->toBe(Referral::STATUS_PENDING)
        ->and($referral->rewarded_at)->toBeNull()
        ->and(session('referral_code'))->toBeNull();
});

test('invalid referral codes are ignored during registration', function () {
    referralRegister('WRONGCODE', ['email' => 'no-ref@example.com'])
        ->assertRedirect(route('products.index', absolute: false))
        ->assertSessionHasNoErrors();

    $user = User::where('email', 'no-ref@example.com')->sole();

    expect($user->referred_by)->toBeNull()
        ->and(Referral::where('referred_id', $user->id)->exists())->toBeFalse();
});

test('the first order of a referred customer rewards both parties exactly once', function () {
    $referrer = User::factory()->create();
    $invited = User::factory()->create();
    $product = referralProduct(20000);
    $settings = ReferralSetting::current();

    $referral = app(ReferralService::class)->attach($invited, $referrer->referral_code);
    expect($referral->status)->toBe(Referral::STATUS_PENDING);

    referralCheckout($invited, $product)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::firstOrFail();

    expect($invited->fresh()->loyalty_points)->toBe(0)
        ->and($referrer->fresh()->loyalty_points)->toBe(0);

    $this->actingAs(referralAdmin())
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    // المدعو: 100 نقطة من الطلب + مكافأة الإحالة، والداعي: مكافأة الإحالة فقط.
    expect($invited->fresh()->loyalty_points)->toBe(100 + $settings->referred_points)
        ->and($referrer->fresh()->loyalty_points)->toBe($settings->referrer_points)
        ->and((int) LoyaltyTransaction::where('order_id', $order->id)
            ->where('user_id', $invited->id)
            ->where('type', 'referral')
            ->sum('points'))->toBe($settings->referred_points)
        ->and((int) LoyaltyTransaction::where('order_id', $order->id)
            ->where('user_id', $referrer->id)
            ->where('type', 'referral')
            ->sum('points'))->toBe($settings->referrer_points);

    $referral->refresh();

    expect($referral->status)->toBe(Referral::STATUS_REWARDED)
        ->and($referral->order_id)->toBe($order->id)
        ->and($referral->referrer_points)->toBe($settings->referrer_points)
        ->and($referral->referred_points)->toBe($settings->referred_points)
        ->and($referral->rewarded_at)->not->toBeNull();

    // الطلب الثاني لا يمنح مكافأة إحالة إضافية.
    referralCheckout($invited->fresh(), $product)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($referrer->fresh()->loyalty_points)->toBe($settings->referrer_points)
        ->and(LoyaltyTransaction::where('user_id', $referrer->id)->where('type', 'referral')->count())->toBe(1)
        ->and(Referral::count())->toBe(1);
});

test('referral rewards use the configured amounts for both parties', function () {
    ReferralSetting::create([
        'is_enabled' => true,
        'referrer_points' => 300,
        'referred_points' => 75,
    ]);

    $referrer = User::factory()->create();
    $invited = User::factory()->create();
    $product = referralProduct(20000);

    app(ReferralService::class)->attach($invited, $referrer->referral_code);
    referralCheckout($invited, $product)->assertSessionHasNoErrors();
    $order = Order::firstOrFail();

    $this->actingAs(referralAdmin())
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($referrer->fresh()->loyalty_points)->toBe(300)
        ->and($invited->fresh()->loyalty_points)->toBe(100 + 75);
});

test('no referral reward is granted while the program is disabled until it is enabled again', function () {
    ReferralSetting::create([
        'is_enabled' => false,
        'referrer_points' => 100,
        'referred_points' => 50,
    ]);

    $referrer = User::factory()->create();
    $invited = User::factory()->create();
    $product = referralProduct(20000);
    $referral = app(ReferralService::class)->attach($invited, $referrer->referral_code);

    referralCheckout($invited, $product)->assertSessionHasNoErrors();

    expect($referrer->fresh()->loyalty_points)->toBe(0)
        ->and($invited->fresh()->loyalty_points)->toBe(0)
        ->and($referral->fresh()->status)->toBe(Referral::STATUS_PENDING);

    ReferralSetting::query()->update(['is_enabled' => true]);

    $firstOrder = Order::firstOrFail();
    $this->actingAs(referralAdmin())
        ->patch(route('admin.orders.updateStatus', $firstOrder), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($referrer->fresh()->loyalty_points)->toBe(100)
        ->and($invited->fresh()->loyalty_points)->toBe(150)
        ->and($referral->fresh()->status)->toBe(Referral::STATUS_REWARDED)
        ->and($referral->fresh()->order_id)->toBe(Order::latest('id')->first()->id);
});

test('cancelling the first order reverses referral rewards and reactivating or deleting handles them once', function () {
    $admin = referralAdmin();
    $referrer = User::factory()->create();
    $invited = User::factory()->create();
    $product = referralProduct(20000);

    app(ReferralService::class)->attach($invited, $referrer->referral_code);
    referralCheckout($invited, $product)->assertSessionHasNoErrors();

    $order = Order::firstOrFail();

    expect($referrer->fresh()->loyalty_points)->toBe(0)
        ->and($invited->fresh()->loyalty_points)->toBe(0);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($referrer->fresh()->loyalty_points)->toBe(100)
        ->and($invited->fresh()->loyalty_points)->toBe(150);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'cancelled'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($referrer->fresh()->loyalty_points)->toBe(0)
        ->and($invited->fresh()->loyalty_points)->toBe(0)
        ->and(Referral::sole()->status)->toBe(Referral::STATUS_REVERSED)
        ->and(Referral::sole()->reversed_at)->not->toBeNull();

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'pending'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($referrer->fresh()->loyalty_points)->toBe(0)
        ->and($invited->fresh()->loyalty_points)->toBe(0)
        ->and(Referral::sole()->status)->toBe(Referral::STATUS_REVERSED);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($referrer->fresh()->loyalty_points)->toBe(100)
        ->and($invited->fresh()->loyalty_points)->toBe(150)
        ->and(Referral::sole()->status)->toBe(Referral::STATUS_REWARDED);

    // حذف الطلب غير الملغي يعكس نقاط الولاء ومكافأة الإحالة مرة واحدة.
    $this->actingAs($admin)
        ->delete(route('admin.orders.destroy', $order))
        ->assertRedirect();

    expect($referrer->fresh()->loyalty_points)->toBe(0)
        ->and($invited->fresh()->loyalty_points)->toBe(0)
        ->and(Referral::count())->toBe(1);
});

test('customer referrals page shows the private link, invited friends and received invitation', function () {
    $referrer = User::factory()->create(['name' => 'سالم الداعي']);
    $invited = User::factory()->create(['name' => 'سعد المدعو']);
    $product = referralProduct(20000);

    app(ReferralService::class)->attach($invited, $referrer->referral_code);

    $this->actingAs($referrer)
        ->get(route('referrals.index'))
        ->assertOk()
        ->assertSee('رابط الإحالة الخاص بك')
        ->assertSee(route('referrals.join', ['code' => $referrer->fresh()->referral_code]), false)
        ->assertSee('data-copy-target="referral-link"', false)
        ->assertSee('https://wa.me/?text=', false)
        ->assertSee('سعد المدعو')
        ->assertSee('بانتظار أول طلب');

    referralCheckout($invited, $product)->assertSessionHasNoErrors();
    $order = Order::firstOrFail();

    $this->actingAs(referralAdmin())
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    $this->actingAs($referrer)
        ->get(route('referrals.index'))
        ->assertOk()
        ->assertSee('تمت المكافأة')
        ->assertSee('+100 نقطة')
        ->assertSee('نقاط كسبتها من الإحالة');

    $this->actingAs($referrer)
        ->get(route('loyalty.index'))
        ->assertOk()
        ->assertSee('مكافأة إحالة');

    $this->actingAs($invited)
        ->get(route('referrals.index'))
        ->assertOk()
        ->assertSee('دعوة وصلت إليك')
        ->assertSee('سالم الداعي')
        ->assertSee('حصلت على');
});

test('admin can manage referral settings with inline validation and activity logging', function () {
    $admin = referralAdmin();
    $referrer = User::factory()->create(['name' => 'داعي الإدارة']);
    $invited = User::factory()->create(['name' => 'مدعو الإدارة']);
    app(ReferralService::class)->attach($invited, $referrer->referral_code);

    $this->actingAs($admin)
        ->get(route('admin.referrals.index'))
        ->assertOk()
        ->assertSee('برنامج الإحالة')
        ->assertSee('إجمالي الإحالات')
        ->assertSee('داعي الإدارة')
        ->assertSee('مدعو الإدارة')
        ->assertSee('بانتظار أول طلب');

    $this->actingAs($admin)
        ->from(route('admin.referrals.index'))
        ->put(route('admin.referrals.settings.update'), [
            'is_enabled' => 1,
            'referrer_points' => 250,
            'referred_points' => 75,
        ])
        ->assertRedirect(route('admin.referrals.index'))
        ->assertSessionHasNoErrors();

    $setting = ReferralSetting::current();

    expect($setting->enabled())->toBeTrue()
        ->and($setting->referrer_points)->toBe(250)
        ->and($setting->referred_points)->toBe(75)
        ->and(ActivityLog::where('subject_type', ReferralSetting::class)->where('action', 'created')->count())->toBe(1);

    $html = $this->actingAs($admin)
        ->followingRedirects()
        ->from(route('admin.referrals.index'))
        ->put(route('admin.referrals.settings.update'), [
            'is_enabled' => 0,
            'referrer_points' => -5,
            'referred_points' => 'abc',
        ])
        ->assertOk()
        ->assertSee('data-field-error', false)
        ->assertSee('value="-5"', false)
        ->getContent();

    expect($html)->toContain('<input type="hidden" name="is_enabled" value="0">')
        ->and($html)->not->toContain('name="is_enabled" value="1" checked')
        ->and(ReferralSetting::current()->enabled())->toBeTrue()
        ->and(ReferralSetting::current()->referrer_points)->toBe(250);

    $this->actingAs($admin)
        ->put(route('admin.referrals.settings.update'), [
            'is_enabled' => 0,
            'referrer_points' => 250,
            'referred_points' => 75,
        ])
        ->assertSessionHasNoErrors();

    $updatedLog = ActivityLog::where('subject_type', ReferralSetting::class)
        ->where('action', 'updated')
        ->firstOrFail();

    expect($updatedLog->changes['is_enabled']['old'])->toBe('نعم')
        ->and($updatedLog->changes['is_enabled']['new'])->toBe('لا')
        ->and(ReferralSetting::current()->enabled())->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.referrals.settings.reset'))
        ->assertRedirect();

    expect(ReferralSetting::count())->toBe(0)
        ->and(ReferralSetting::current()->enabled())->toBeTrue()
        ->and(ReferralSetting::current()->referrer_points)->toBe(100)
        ->and(ReferralSetting::current()->referred_points)->toBe(50)
        ->and(ActivityLog::where('subject_type', ReferralSetting::class)->where('action', 'deleted')->count())->toBe(1);
});

test('referral pages are protected and admin page requires admin role', function () {
    $customer = User::factory()->create();
    $admin = referralAdmin();

    $this->get(route('referrals.index'))->assertRedirect(route('login'));
    $this->get(route('admin.referrals.index'))->assertRedirect(route('login'));

    $this->actingAs($customer)->get(route('admin.referrals.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.referrals.index'))->assertOk();
});

test('referral rewards pause while loyalty points system is disabled and resume once enabled', function () {
    $admin = referralAdmin();
    $referrer = User::factory()->create();
    $invited = User::factory()->create();
    $product = referralProduct(20000);

    app(ReferralService::class)->attach($invited, $referrer->referral_code);
    referralCheckout($invited, $product)->assertSessionHasNoErrors();
    $order = Order::firstOrFail();

    LoyaltySetting::create(array_merge(LoyaltySetting::defaults(), ['is_enabled' => false]));

    expect(app(ReferralService::class)->enabled())->toBeFalse();

    $this->actingAs($referrer)
        ->get(route('referrals.index'))
        ->assertOk()
        ->assertSee('نظام نقاط الولاء متوقف حالياً');

    $this->actingAs($admin)
        ->get(route('admin.referrals.index'))
        ->assertOk()
        ->assertSee('نظام نقاط الولاء متوقف حالياً');

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($referrer->fresh()->loyalty_points)->toBe(0)
        ->and($invited->fresh()->loyalty_points)->toBe(0)
        ->and(Referral::sole()->status)->toBe(Referral::STATUS_PENDING)
        ->and(LoyaltyTransaction::count())->toBe(0)
        ->and($order->fresh()->loyalty_rewarded_at)->toBeNull();

    // إعادة تفعيل الولاء ثم تسليم الطلب تمنح نقاط الولاء ومكافأة الإحالة.
    LoyaltySetting::query()->delete();

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'delivered'])
        ->assertSessionHasNoErrors();

    expect($referrer->fresh()->loyalty_points)->toBe(100)
        ->and($invited->fresh()->loyalty_points)->toBe(150)
        ->and(Referral::sole()->status)->toBe(Referral::STATUS_REWARDED)
        ->and($order->fresh()->loyalty_rewarded_at)->not->toBeNull();
});
