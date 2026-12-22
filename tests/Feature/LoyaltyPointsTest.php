<?php

use App\Models\ActivityLog;
use App\Models\Coupon;
use App\Models\LoyaltySetting;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\LoyaltyService;

function loyaltyProduct(float $price = 20000, int $stock = 10): Product
{
    static $counter = 0;
    $counter++;

    return Product::create([
        'name' => 'منتج ولاء '.$counter,
        'slug' => 'loyalty-product-'.$counter,
        'price' => $price,
        'stock' => $stock,
    ]);
}

function loyaltyAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function loyaltyZone(): ShippingZone
{
    return ShippingZone::updateOrCreate(
        ['city' => 'بغداد'],
        ['cost' => 5000, 'is_active' => true],
    );
}

function loyaltyCheckout(User $user, Product $product, array $payload = [], ?string $coupon = null)
{
    $zone = loyaltyZone();
    $session = ['cart' => [
        $product->id => [
            'product_id' => $product->id,
            'quantity' => 1,
        ],
    ]];

    if ($coupon) {
        $session['coupon'] = $coupon;
    }

    return test()->actingAs($user)
        ->withSession($session)
        ->post(route('checkout.store'), array_merge([
            'name' => $user->name,
            'phone' => '07700000000',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع الولاء 10',
            'whatsapp_opt_in' => 0,
        ], $payload));
}

test('every purchase earns loyalty points and records the earn transaction', function () {
    $customer = User::factory()->create();
    $product = loyaltyProduct(20000);

    loyaltyCheckout($customer, $product)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::firstOrFail();

    // 20,000 / 1,000 * 5 نقاط = 100 نقطة (الشحن لا يدخل في الحساب)
    expect($order->points_earned)->toBe(100)
        ->and($order->points_redeemed)->toBe(0)
        ->and((float) $order->points_discount)->toBe(0.0)
        ->and((float) $order->total)->toBe(25000.0)
        ->and($customer->fresh()->loyalty_points)->toBe(0);

    $this->actingAs(loyaltyAdmin())
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect((int) $customer->fresh()->loyalty_points)->toBe(100);

    $transaction = LoyaltyTransaction::where('order_id', $order->id)->sole();

    expect($transaction->type)->toBe('earn')
        ->and($transaction->points)->toBe(100)
        ->and($transaction->balance_after)->toBe(100);
});

test('points earned are calculated after coupon and after redeemed points discount', function () {
    $customer = User::factory()->create(['loyalty_points' => 500]);
    $product = loyaltyProduct(20000);

    Coupon::create([
        'code' => 'LOYAL10',
        'discount_type' => 'percent',
        'value' => 10,
        'min_order' => 0,
        'is_active' => true,
        'used_count' => 0,
    ]);

    loyaltyCheckout($customer, $product, ['points_to_redeem' => 200], 'LOYAL10')
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::firstOrFail();

    // 20,000 - 2,000 (كوبون) - 200 (نقاط) = 17,800 => 17.8 * 5 = 89 نقطة
    expect((float) $order->points_discount)->toBe(200.0)
        ->and($order->points_redeemed)->toBe(200)
        ->and($order->points_earned)->toBe(89)
        ->and((float) $order->total)->toBe(22800.0) // 17,800 + 5,000 شحن
        ->and($customer->fresh()->loyalty_points)->toBe(300);

    expect(LoyaltyTransaction::where('order_id', $order->id)->where('type', 'redeem')->sole()->points)->toBe(-200);

    $this->actingAs(loyaltyAdmin())
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect((int) $customer->fresh()->loyalty_points)->toBe(389)
        ->and(LoyaltyTransaction::where('order_id', $order->id)->where('type', 'earn')->sole()->balance_after)->toBe(389);
});

test('partial and full redemption discounts are validated against balance minimum and percent cap', function () {
    $customer = User::factory()->create(['loyalty_points' => 3000]);
    $product = loyaltyProduct(20000);

    // أقل من الحد الأدنى (100 نقطة)
    loyaltyCheckout($customer, $product, ['points_to_redeem' => 50])
        ->assertSessionHasErrors('points_to_redeem');
    expect(Order::count())->toBe(0)
        ->and($customer->fresh()->loyalty_points)->toBe(3000);

    // أكثر من الرصيد
    loyaltyCheckout($customer, $product, ['points_to_redeem' => 5000])
        ->assertSessionHasErrors('points_to_redeem');
    expect(Order::count())->toBe(0);

    // يتجاوز 50% من قيمة الطلب بعد الكوبون (أقصى 10,000 نقطة؟ لا: 20,000*50% = 10,000 د.ع = 10,000 نقطة)
    // نرفع الرصيد لاختبار تجاوز النسبة.
    $richCustomer = User::factory()->create(['loyalty_points' => 50000]);

    loyaltyCheckout($richCustomer, $product, ['points_to_redeem' => 15000])
        ->assertSessionHasErrors('points_to_redeem');
    expect(Order::count())->toBe(0)
        ->and($richCustomer->fresh()->loyalty_points)->toBe(50000);

    // استبدال كامل مسموح به ضمن 50% من القيمة: 10,000 نقطة = 10,000 د.ع
    loyaltyCheckout($richCustomer, $product, ['points_to_redeem' => 10000])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::firstOrFail();

    expect((float) $order->points_discount)->toBe(10000.0)
        ->and($order->points_redeemed)->toBe(10000)
        ->and($order->points_earned)->toBe(50) // (20,000 - 10,000) / 1,000 * 5
        ->and((float) $order->total)->toBe(15000.0); // 10,000 + 5,000 شحن
});

test('redemption is rejected when loyalty system is disabled', function () {
    LoyaltySetting::create(array_merge(LoyaltySetting::defaults(), ['is_enabled' => false]));

    $customer = User::factory()->create(['loyalty_points' => 500]);
    $product = loyaltyProduct(20000);

    loyaltyCheckout($customer, $product, ['points_to_redeem' => 200])
        ->assertSessionHasErrors('points_to_redeem');

    expect(Order::count())->toBe(0)
        ->and($customer->fresh()->loyalty_points)->toBe(500);

    // عند التفعيل القيم الافتراضية تعمل بدون صف إعدادات محفوظ.
    LoyaltySetting::query()->delete();

    expect(app(LoyaltyService::class)->enabled())->toBeTrue();
});

test('cancelling an order reverses earned and redeemed points and reactivating restores them', function () {
    $admin = loyaltyAdmin();
    $customer = User::factory()->create(['loyalty_points' => 500]);
    $product = loyaltyProduct(20000);

    loyaltyCheckout($customer, $product, ['points_to_redeem' => 200])
        ->assertSessionHasNoErrors();

    $order = Order::firstOrFail();
    // قبل تأكيد الدفع تظهر خصم النقاط فقط، ولا تظهر المكافأة المكتسبة بعد.
    expect($customer->fresh()->loyalty_points)->toBe(300)
        ->and($order->points_earned)->toBe(99)
        ->and($order->points_redeemed)->toBe(200);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(399);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'cancelled'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(500)
        ->and($product->fresh()->stock)->toBe(10)
        ->and(LoyaltyTransaction::where('order_id', $order->id)->where('type', 'refund')->sole()->points)->toBe(200)
        ->and(LoyaltyTransaction::where('order_id', $order->id)->where('type', 'reverse')->sole()->points)->toBe(-99);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'pending'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(300)
        ->and($product->fresh()->stock)->toBe(9);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(399);

    // الإلغاء ثم الحذف لا يعكس النقاط مرتين.
    $this->actingAs($admin)->patch(route('admin.orders.updateStatus', $order), ['status' => 'cancelled']);
    $this->actingAs($admin)->delete(route('admin.orders.destroy', $order))->assertRedirect();

    expect($customer->fresh()->loyalty_points)->toBe(500)
        ->and(Order::count())->toBe(0);
});

test('deleting a non-cancelled order reverses its points', function () {
    $admin = loyaltyAdmin();
    $customer = User::factory()->create();
    $product = loyaltyProduct(20000);

    loyaltyCheckout($customer, $product)->assertSessionHasNoErrors();

    $order = Order::firstOrFail();
    expect($customer->fresh()->loyalty_points)->toBe(0);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'delivered'])
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(100);

    $this->actingAs($admin)
        ->delete(route('admin.orders.destroy', $order))
        ->assertRedirect();

    expect($customer->fresh()->loyalty_points)->toBe(0)
        ->and(LoyaltyTransaction::where('type', 'reverse')->sum('points'))->toBe(-100);
});

test('admin can update and reset loyalty settings and changes are logged', function () {
    $admin = loyaltyAdmin();

    $this->actingAs($admin)
        ->get(route('admin.loyalty.index'))
        ->assertOk()
        ->assertSee('نظام النقاط والولاء')
        ->assertSee('قواعد الولاء');

    $this->actingAs($admin)
        ->from(route('admin.loyalty.index'))
        ->put(route('admin.loyalty.settings.update'), [
            'is_enabled' => 1,
            'earn_rate' => 10,
            'point_value' => 2,
            'min_redeem_points' => 50,
            'max_redeem_percent' => 30,
        ])
        ->assertRedirect(route('admin.loyalty.index'))
        ->assertSessionHasNoErrors();

    $setting = LoyaltySetting::current();
    expect($setting->exists)->toBeTrue()
        ->and($setting->enabled())->toBeTrue()
        ->and($setting->earn_rate)->toBe(10.0)
        ->and($setting->point_value)->toBe(2.0)
        ->and($setting->min_redeem_points)->toBe(50)
        ->and($setting->max_redeem_percent)->toBe(30);

    expect(ActivityLog::where('subject_type', LoyaltySetting::class)->where('action', 'created')->count())->toBe(1);

    $this->actingAs($admin)
        ->put(route('admin.loyalty.settings.update'), [
            'earn_rate' => -1,
            'point_value' => 0,
            'min_redeem_points' => 0,
            'max_redeem_percent' => 200,
        ])
        ->assertSessionHasErrors(['earn_rate', 'point_value', 'min_redeem_points', 'max_redeem_percent']);

    $this->actingAs($admin)
        ->put(route('admin.loyalty.settings.update'), [
            'earn_rate' => 7,
            'point_value' => 1.5,
            'min_redeem_points' => 100,
            'max_redeem_percent' => 40,
        ])
        ->assertSessionHasNoErrors();

    $updatedLog = ActivityLog::where('subject_type', LoyaltySetting::class)->where('action', 'updated')->firstOrFail();

    expect($updatedLog->changes['earn_rate']['old'])->toBe('10')
        ->and($updatedLog->changes['earn_rate']['new'])->toBe('7')
        ->and(LoyaltySetting::current()->enabled())->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.loyalty.settings.reset'))
        ->assertRedirect();

    expect(LoyaltySetting::count())->toBe(0)
        ->and(LoyaltySetting::current()->earn_rate)->toBe(5.0)
        ->and(ActivityLog::where('subject_type', LoyaltySetting::class)->where('action', 'deleted')->count())->toBe(1);
});

test('admin can manually adjust customer points without going below zero', function () {
    $admin = loyaltyAdmin();
    $customer = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.loyalty.points.adjust', $customer), [
            'loyalty_user_id' => $customer->id,
            'points' => 300,
            'description' => 'مكافأة تسويقية',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(300)
        ->and(LoyaltyTransaction::where('user_id', $customer->id)->where('type', 'adjust')->sole()->points)->toBe(300)
        ->and(ActivityLog::where('subject_type', User::class)->where('action', 'updated')->count())->toBe(1);

    $this->actingAs($admin)
        ->post(route('admin.loyalty.points.adjust', $customer), [
            'loyalty_user_id' => $customer->id,
            'points' => -100,
        ])
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(200);

    $this->actingAs($admin)
        ->from(route('admin.loyalty.index'))
        ->post(route('admin.loyalty.points.adjust', $customer), [
            'loyalty_user_id' => $customer->id,
            'points' => -500,
        ])
        ->assertRedirect(route('admin.loyalty.index'))
        ->assertSessionHasErrors('points');

    expect($customer->fresh()->loyalty_points)->toBe(200);

    $this->actingAs($admin)
        ->post(route('admin.loyalty.points.adjust', $customer), [
            'loyalty_user_id' => $customer->id,
            'points' => 0,
        ])
        ->assertSessionHasErrors('points');

    $anotherAdmin = loyaltyAdmin();
    $this->actingAs($admin)
        ->post(route('admin.loyalty.points.adjust', $anotherAdmin), [
            'loyalty_user_id' => $anotherAdmin->id,
            'points' => 50,
        ])
        ->assertSessionHas('error');
});

test('customer loyalty page shows the balance and transaction history', function () {
    $customer = User::factory()->create(['loyalty_points' => 500]);
    $product = loyaltyProduct(20000);

    loyaltyCheckout($customer, $product, ['points_to_redeem' => 200])->assertSessionHasNoErrors();
    $order = Order::firstOrFail();

    $this->actingAs(loyaltyAdmin())
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    $this->actingAs($customer)
        ->get(route('loyalty.index'))
        ->assertOk()
        ->assertSee('نقاط الولاء')
        ->assertSee(number_format($customer->fresh()->loyalty_points))
        ->assertSee($order->order_number)
        ->assertSee('استبدال نقاط')
        ->assertSee('نقاط مكتسبة');

    $this->actingAs($customer)
        ->get(route('customer.orders.show', $order->id))
        ->assertOk()
        ->assertSee('خصم نقاط الولاء')
        ->assertSee('النقاط المكتسبة');

    $this->actingAs($customer)
        ->get(route('orders.invoice', $order))
        ->assertOk()
        ->assertSee('خصم نقاط الولاء');

    $this->actingAs($customer)
        ->get(route('checkout.success', $order))
        ->assertOk()
        ->assertSee('اكتسبت');
});

test('checkout page exposes the loyalty widget with max redeemable points and cart shows balance', function () {
    $customer = User::factory()->create(['loyalty_points' => 1200]);
    $product = loyaltyProduct(20000);

    $this->actingAs($customer)
        ->withSession(['cart' => [
            $product->id => ['product_id' => $product->id, 'quantity' => 1],
        ]])
        ->get(route('cart.index'))
        ->assertOk()
        ->assertSee('نقاط الولاء')
        ->assertSee('1,200 نقطة');

    $this->actingAs($customer)
        ->get(route('checkout.index'))
        ->assertOk()
        ->assertSee('data-points-widget', false)
        ->assertSee('data-points-input', false)
        ->assertSee('data-points-max', false)
        ->assertSee('data-points-discount-row', false)
        ->assertSee('استخدام أقصى عدد')
        ->assertSee('1,200 نقطة');
});

test('loyalty pages are protected and admin pages require admin role', function () {
    $customer = User::factory()->create();
    $admin = loyaltyAdmin();

    $this->get(route('loyalty.index'))->assertRedirect(route('login'));
    $this->get(route('admin.loyalty.index'))->assertRedirect(route('login'));

    $this->actingAs($customer)->get(route('admin.loyalty.index'))->assertForbidden();

    $this->actingAs($admin)->get(route('admin.loyalty.index'))->assertOk();
});

test('net loyalty statistics exclude reversed and refunded points and restore after reactivation', function () {
    $admin = loyaltyAdmin();
    $customer = User::factory()->create(['loyalty_points' => 500]);
    $product = loyaltyProduct(20000);
    $loyalty = app(LoyaltyService::class);

    loyaltyCheckout($customer, $product, ['points_to_redeem' => 200])->assertSessionHasNoErrors();
    $order = Order::firstOrFail();

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($loyalty->totalEarned($customer))->toBe(99)
        ->and($loyalty->totalRedeemed($customer))->toBe(200);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'cancelled'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    // بعد الإلغاء: عُكس المكتسب واستُرد المستبدل => الصافي صفر.
    expect($loyalty->totalEarned($customer))->toBe(0)
        ->and($loyalty->totalRedeemed($customer))->toBe(0)
        ->and($loyalty->totalEarned())->toBe(0)
        ->and($loyalty->totalRedeemed())->toBe(0);

    $this->actingAs($customer)
        ->get(route('loyalty.index'))
        ->assertOk()
        ->assertViewHas('totalEarned', 0)
        ->assertViewHas('totalRedeemed', 0);

    $this->actingAs($admin)
        ->get(route('admin.loyalty.index'))
        ->assertOk()
        ->assertViewHas('stats', fn (array $stats) => $stats['total_earned'] === 0 && $stats['total_redeemed'] === 0);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'pending'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($loyalty->totalEarned($customer))->toBe(0)
        ->and($loyalty->totalRedeemed($customer))->toBe(200);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($loyalty->totalEarned($customer))->toBe(99)
        ->and($loyalty->totalRedeemed($customer))->toBe(200);

    $this->actingAs($customer)
        ->get(route('loyalty.index'))
        ->assertOk()
        ->assertViewHas('totalEarned', 99)
        ->assertViewHas('totalRedeemed', 200);
});

test('admin order details display redeemed and earned loyalty points', function () {
    $admin = loyaltyAdmin();
    $customer = User::factory()->create(['loyalty_points' => 500]);
    $product = loyaltyProduct(20000);

    loyaltyCheckout($customer, $product, ['points_to_redeem' => 200])->assertSessionHasNoErrors();
    $order = Order::firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('خصم النقاط')
        ->assertSee('- 200 د.ع', false)
        ->assertSee('نقاط مكتسبة')
        ->assertSee('+ 99 نقطة', false);
});

test('negative loyalty balance shows a clear warning instead of a redeemable amount', function () {
    $customer = User::factory()->create(['loyalty_points' => -150]);

    $this->actingAs($customer)
        ->get(route('loyalty.index'))
        ->assertOk()
        ->assertSee('رصيد مدين')
        ->assertSee('تسوية الرصيد السالب')
        ->assertSee('-150')
        ->assertDontSee('نقطة متاحة للاستبدال');

    expect(app(LoyaltyService::class)->maxRedeemablePoints($customer, 20000))->toBe(0);
});

test('admin loyalty validation errors keep old input and open the matching adjustment form', function () {
    $admin = loyaltyAdmin();
    $customer = User::factory()->create(['loyalty_points' => 200]);
    $other = User::factory()->create(['loyalty_points' => 100]);

    $response = $this->actingAs($admin)
        ->followingRedirects()
        ->from(route('admin.loyalty.index'))
        ->post(route('admin.loyalty.points.adjust', $customer), [
            'loyalty_user_id' => $customer->id,
            'points' => -500,
            'description' => 'سبب تجريبي',
        ])
        ->assertOk()
        ->assertSee('value="-500"', false)
        ->assertSee('سبب تجريبي')
        ->assertSee('لا يمكن خصم أكثر من رصيد العميل الحالي');

    $html = $response->getContent();
    expect($html)->toMatch('/<details[^>]*data-loyalty-adjust[^>]*\bopen\b/s');

    // خطأ حقل السبب يُبقي القيمة القديمة ويفتح النموذج الصحيح فقط.
    $response = $this->actingAs($admin)
        ->followingRedirects()
        ->from(route('admin.loyalty.index'))
        ->post(route('admin.loyalty.points.adjust', $other), [
            'loyalty_user_id' => $other->id,
            'points' => 50,
            'description' => str_repeat('س', 300),
        ])
        ->assertOk()
        ->assertSee('value="50"', false)
        ->assertSee(str_repeat('س', 255));

    $html = $response->getContent();
    preg_match_all('/<details[^>]*data-loyalty-adjust[^>]*>/s', $html, $matches);
    expect($matches[0])->toHaveCount(2)
        ->and($matches[0][0])->not->toContain(' open')
        ->and($matches[0][1])->toContain(' open');
});

test('loyalty settings form keeps the disabled checkbox state when another field fails validation', function () {
    $admin = loyaltyAdmin();

    $html = $this->actingAs($admin)
        ->followingRedirects()
        ->from(route('admin.loyalty.index'))
        ->put(route('admin.loyalty.settings.update'), [
            'is_enabled' => 0,
            'earn_rate' => -1,
            'point_value' => 1,
            'min_redeem_points' => 100,
            'max_redeem_percent' => 50,
        ])
        ->assertOk()
        ->getContent();

    expect($html)->toContain('<input type="hidden" name="is_enabled" value="0">')
        ->and($html)->toContain('value="-1"')
        ->and($html)->not->toContain('name="is_enabled" value="1" checked');

    $html = $this->actingAs($admin)
        ->followingRedirects()
        ->from(route('admin.loyalty.index'))
        ->put(route('admin.loyalty.settings.update'), [
            'is_enabled' => 1,
            'earn_rate' => -1,
            'point_value' => 1,
            'min_redeem_points' => 100,
            'max_redeem_percent' => 50,
        ])
        ->assertOk()
        ->getContent();

    expect($html)->toContain('name="is_enabled" value="1" checked');
});

test('loyalty toggle switch disables earning and redemption while keeping balances', function () {
    $admin = loyaltyAdmin();
    $customer = User::factory()->create(['loyalty_points' => 500]);
    $product = loyaltyProduct(20000);

    // طلب أول أثناء التفعيل (يبقى بانتظار الدفع).
    loyaltyCheckout($customer, $product)->assertSessionHasNoErrors();
    $firstOrder = Order::firstOrFail();

    $this->actingAs($admin)
        ->from(route('admin.loyalty.index'))
        ->patch(route('admin.loyalty.toggle'))
        ->assertRedirect(route('admin.loyalty.index'))
        ->assertSessionHas('success');

    expect(LoyaltySetting::count())->toBe(1)
        ->and(LoyaltySetting::current()->enabled())->toBeFalse()
        ->and((int) LoyaltySetting::current()->earn_rate)->toBe(5)
        ->and((float) LoyaltySetting::current()->point_value)->toBe(1.0)
        ->and(ActivityLog::where('subject_type', LoyaltySetting::class)->where('action', 'created')->count())->toBe(1);

    // لا يمكن استبدال النقاط أثناء التوقف.
    loyaltyCheckout($customer, $product, ['points_to_redeem' => 200])
        ->assertSessionHasErrors('points_to_redeem');

    expect(Order::count())->toBe(1)
        ->and($customer->fresh()->loyalty_points)->toBe(500);

    // تأكيد دفع الطلب أثناء التوقف لا يمنح نقاطاً.
    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $firstOrder), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(500)
        ->and($firstOrder->fresh()->loyalty_rewarded_at)->toBeNull()
        ->and(LoyaltyTransaction::where('order_id', $firstOrder->id)->count())->toBe(0);

    $this->actingAs($admin)
        ->patch(route('admin.loyalty.toggle'))
        ->assertSessionHas('success');

    expect(LoyaltySetting::current()->enabled())->toBeTrue();

    // بعد إعادة التفعيل وتغيير حالة الطلب إلى التسليم تُمنح النقاط.
    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $firstOrder), ['status' => 'delivered'])
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(600)
        ->and($firstOrder->fresh()->loyalty_rewarded_at)->not->toBeNull();
});

test('cancelling an order can reverse earned points even when the balance was already spent', function () {
    $admin = loyaltyAdmin();
    $customer = User::factory()->create(['loyalty_points' => 0]);
    $product = loyaltyProduct(20000);

    loyaltyCheckout($customer, $product)->assertSessionHasNoErrors();
    $order = Order::firstOrFail();

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(100);

    $this->actingAs($admin)
        ->post(route('admin.loyalty.points.adjust', $customer), [
            'loyalty_user_id' => $customer->id,
            'points' => -100,
            'description' => 'استهلاك الرصيد قبل الإلغاء',
        ])
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->loyalty_points)->toBe(0);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'cancelled'])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($order->fresh()->status)->toBe('cancelled')
        ->and($customer->fresh()->loyalty_points)->toBe(-100)
        ->and(LoyaltyTransaction::where('order_id', $order->id)->where('type', 'reverse')->sole()->points)->toBe(-100);
});

test('loyalty toggle route is protected from guests and non-admin customers', function () {
    $customer = User::factory()->create();

    $this->patch(route('admin.loyalty.toggle'))->assertRedirect(route('login'));
    $this->actingAs($customer)->patch(route('admin.loyalty.toggle'))->assertForbidden();
    expect(LoyaltySetting::count())->toBe(0);
});
