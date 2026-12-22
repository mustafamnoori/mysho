<?php

use App\Mail\GiftCardMail;
use App\Models\ActivityLog;
use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\GiftCardSetting;
use App\Models\GiftCardTransaction;
use App\Models\LoyaltySetting;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\GiftCardService;
use App\Services\LoyaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

uses(RefreshDatabase::class);

function giftCardProduct(float $price = 20000, int $stock = 10): Product
{
    static $counter = 0;
    $counter++;

    return Product::create([
        'name' => 'منتج بطاقة هدايا '.$counter,
        'slug' => 'gift-card-product-'.$counter,
        'price' => $price,
        'stock' => $stock,
    ]);
}

function giftCardAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function giftCardZone(): ShippingZone
{
    return ShippingZone::updateOrCreate(
        ['city' => 'بغداد'],
        ['cost' => 5000, 'is_active' => true],
    );
}

function giftCardMake(array $overrides = []): GiftCard
{
    static $counter = 0;
    $counter++;

    return GiftCard::create(array_merge([
        'code' => 'GC-TEST-'.str_pad((string) $counter, 4, '0', STR_PAD_LEFT).'-ABCD',
        'initial_balance' => 50000,
        'balance' => 50000,
        'status' => GiftCard::STATUS_ACTIVE,
        'recipient_name' => 'مستلم تجريبي',
        'recipient_email' => 'recipient@example.com',
    ], $overrides));
}

function giftCardCheckout(User $user, Product $product, ?string $code = null, array $payload = [], array $extraSession = [])
{
    $zone = giftCardZone();

    $session = array_merge([
        'cart' => [
            $product->id => [
                'product_id' => $product->id,
                'quantity' => 1,
            ],
        ],
    ], $extraSession);

    if ($code !== null) {
        $session['gift_card_code'] = $code;
    }

    return test()->actingAs($user)
        ->withSession($session)
        ->post(route('checkout.store'), array_merge([
            'name' => $user->name,
            'phone' => '07700000000',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع بطاقات الهدايا 10',
            'whatsapp_opt_in' => 0,
        ], $payload));
}

test('a customer can buy a gift card and the recipient receives it by email', function () {
    Mail::fake();

    $buyer = User::factory()->create(['name' => 'المرسل علي', 'loyalty_points' => 100000]);
    $recipient = User::factory()->create(['name' => 'المستلم سارة', 'email' => 'sara@example.com']);

    $this->actingAs($buyer)
        ->post(route('gift-cards.store'), [
            'amount' => 50000,
            'send_to' => 'gift',
            'recipient_name' => 'سارة أحمد',
            'recipient_email' => 'Sara@Example.com',
            'sender_name' => 'علي حسن',
            'message' => 'كل عام وأنت بخير',
        ])
        ->assertRedirect(route('gift-cards.index'))
        ->assertSessionHas('success')
        ->assertSessionHasNoErrors();

    $card = GiftCard::sole();

    expect($card->code)->toMatch('/^GC-[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/')
        ->and((float) $card->initial_balance)->toBe(50000.0)
        ->and((float) $card->balance)->toBe(50000.0)
        ->and($card->status)->toBe(GiftCard::STATUS_ACTIVE)
        ->and($card->purchaser_id)->toBe($buyer->id)
        ->and($card->recipient_user_id)->toBe($recipient->id)
        ->and($card->recipient_name)->toBe('سارة أحمد')
        ->and($card->recipient_email)->toBe('sara@example.com')
        ->and($card->sender_name)->toBe('علي حسن')
        ->and($card->message)->toBe('كل عام وأنت بخير')
        ->and($card->expires_at)->not->toBeNull();

    $purchase = GiftCardTransaction::sole();

    expect($purchase->type)->toBe('purchase')
        ->and((float) $purchase->amount)->toBe(50000.0)
        ->and((float) $purchase->balance_after)->toBe(50000.0)
        ->and($purchase->user_id)->toBe($buyer->id)
        ->and($purchase->gift_card_id)->toBe($card->id);

    $pointsRedeem = LoyaltyTransaction::where('type', 'gift_card')->sole();

    expect((int) $pointsRedeem->points)->toBe(-50000)
        ->and((int) $pointsRedeem->balance_after)->toBe(50000)
        ->and((int) $buyer->fresh()->loyalty_points)->toBe(50000);

    Mail::assertSent(GiftCardMail::class, function (GiftCardMail $mail) use ($card) {
        if (! $mail->hasTo('sara@example.com') || ! $mail->giftCard->is($card)) {
            return false;
        }

        $html = $mail->render();

        return str_contains($html, $card->code)
            && str_contains($html, '50,000')
            && str_contains($html, 'كل عام وأنت بخير')
            && str_contains($html, 'سارة أحمد')
            && str_contains($html, 'علي حسن');
    });

    $this->actingAs($recipient)
        ->get(route('gift-cards.index'))
        ->assertOk()
        ->assertSee($card->code)
        ->assertSee('بطاقات هدايا وصلتك')
        ->assertSee('سارة أحمد');
});

test('a customer can buy a gift card for themselves and see it on the gift cards page', function () {
    Mail::fake();

    $buyer = User::factory()->create(['name' => 'ليلى', 'email' => 'laila@example.com', 'loyalty_points' => 50000]);

    $this->actingAs($buyer)
        ->post(route('gift-cards.store'), [
            'amount' => 25000,
            'send_to' => 'self',
        ])
        ->assertRedirect(route('gift-cards.index'))
        ->assertSessionHasNoErrors();

    $card = GiftCard::sole();

    expect($card->recipient_user_id)->toBe($buyer->id)
        ->and($card->recipient_email)->toBe('laila@example.com')
        ->and($card->recipient_name)->toBe('ليلى')
        ->and($card->sender_name)->toBe('ليلى');

    Mail::assertSent(GiftCardMail::class, fn (GiftCardMail $mail) => $mail->hasTo('laila@example.com'));

    $this->actingAs($buyer)
        ->get(route('gift-cards.index'))
        ->assertOk()
        ->assertSee($card->code)
        ->assertSee('بطاقات هدايا اشتريتها')
        ->assertSee('25,000')
        ->assertSee('رصيد متاح للاستخدام');
});

test('buying a gift card validates amount and recipient fields', function () {
    Mail::fake();

    $buyer = User::factory()->create(['loyalty_points' => 10000]);

    $this->actingAs($buyer)
        ->from(route('gift-cards.index'))
        ->post(route('gift-cards.store'), [
            'amount' => 1000,
            'send_to' => 'gift',
            'recipient_name' => '',
            'recipient_email' => 'not-an-email',
        ])
        ->assertRedirect(route('gift-cards.index'))
        ->assertSessionHasErrors(['amount', 'recipient_name', 'recipient_email'])
        ->assertSessionHasErrors('amount', 'اختر إحدى قيم بطاقات الهدايا المتاحة.');

    $this->actingAs($buyer)
        ->from(route('gift-cards.index'))
        ->post(route('gift-cards.store'), [
            'amount' => 6000000,
            'send_to' => 'wrong',
        ])
        ->assertSessionHasErrors(['amount', 'send_to']);

    expect(GiftCard::count())->toBe(0)
        ->and(GiftCardTransaction::count())->toBe(0);

    Mail::assertNothingSent();
});

test('gift card exchange rejects an insufficient loyalty balance', function () {
    Mail::fake();

    $buyer = User::factory()->create(['loyalty_points' => 1000]);

    $this->actingAs($buyer)
        ->from(route('gift-cards.index'))
        ->post(route('gift-cards.store'), [
            'amount' => 5000,
            'send_to' => 'self',
        ])
        ->assertSessionHasErrors('amount')
        ->assertSessionHasErrors('amount', 'رصيد نقاطك الحالي 1,000 نقطة');

    expect(GiftCard::count())->toBe(0)
        ->and(GiftCardTransaction::count())->toBe(0)
        ->and(LoyaltyTransaction::count())->toBe(0)
        ->and((int) $buyer->fresh()->loyalty_points)->toBe(1000);

    Mail::assertNothingSent();
});

test('gift card purchase respects custom settings and can be disabled', function () {
    Mail::fake();

    GiftCardSetting::create([
        'is_enabled' => true,
        'min_amount' => 10000,
        'max_amount' => 100000,
        'expiry_days' => 30,
    ]);

    $buyer = User::factory()->create(['loyalty_points' => 100000]);

    $this->actingAs($buyer)
        ->from(route('gift-cards.index'))
        ->post(route('gift-cards.store'), [
            'amount' => 5000,
            'send_to' => 'self',
        ])
        ->assertSessionHasErrors('amount')
        ->assertSessionHasErrors('amount', 'اختر إحدى قيم بطاقات الهدايا المتاحة.');

    $this->actingAs($buyer)
        ->post(route('gift-cards.store'), [
            'amount' => 25000,
            'send_to' => 'self',
        ])
        ->assertSessionHasNoErrors();

    $card = GiftCard::sole();
    expect($card->expires_at->isSameDay(now()->addDays(30)))->toBeTrue();

    GiftCardSetting::query()->update(['is_enabled' => false]);

    $this->actingAs($buyer)
        ->get(route('gift-cards.index'))
        ->assertOk()
        ->assertSee('نظام بطاقات الهدايا متوقف حالياً');

    $this->actingAs($buyer)
        ->from(route('gift-cards.index'))
        ->post(route('gift-cards.store'), [
            'amount' => 20000,
            'send_to' => 'self',
        ])
        ->assertSessionHasErrors('amount');

    expect(GiftCard::count())->toBe(1);
});

test('applying a gift card to the cart validates the code and can be removed', function () {
    $user = User::factory()->create();
    $product = giftCardProduct(20000);

    $expired = giftCardMake([
        'expires_at' => now()->subDay(),
    ]);
    $disabled = giftCardMake([
        'status' => GiftCard::STATUS_DISABLED,
    ]);
    $used = giftCardMake([
        'status' => GiftCard::STATUS_USED,
        'balance' => 0,
    ]);
    $empty = giftCardMake([
        'balance' => 0,
    ]);
    $valid = giftCardMake([
        'code' => 'GC-GOOD-1234-5678',
        'balance' => 15000,
    ]);

    $this->actingAs($user)
        ->from(route('cart.index'))
        ->post(route('cart.applyGiftCard'), ['gift_card_code' => ''])
        ->assertSessionHasErrors('gift_card_code');

    foreach (['GC-NOPE-0000-0000', $expired->code, $disabled->code, $used->code, $empty->code] as $code) {
        $this->actingAs($user)
            ->from(route('cart.index'))
            ->post(route('cart.applyGiftCard'), ['gift_card_code' => $code])
            ->assertSessionHasErrors('gift_card_code');
    }

    $this->actingAs($user)
        ->from(route('cart.index'))
        ->post(route('cart.applyGiftCard'), ['gift_card_code' => strtolower($valid->code)])
        ->assertRedirect(route('cart.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(session('gift_card_code'))->toBe($valid->code);

    $this->actingAs($user)
        ->withSession([
            'gift_card_code' => $valid->code,
            'cart' => [
                $product->id => ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])
        ->get(route('cart.index'))
        ->assertOk()
        ->assertSee($valid->code)
        ->assertSee('15,000')
        ->assertSee('إزالة');

    $this->actingAs($user)
        ->withSession([
            'gift_card_code' => $valid->code,
            'cart' => [
                $product->id => ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])
        ->get(route('checkout.index'))
        ->assertOk()
        ->assertSee('formaction="'.route('cart.removeGiftCard').'"', false)
        ->assertSee('data-checkout-submit', false)
        ->assertDontSee('<form action="'.route('cart.removeGiftCard').'"', false);

    $this->actingAs($user)
        ->withSession(['gift_card_code' => $valid->code])
        ->post(route('cart.removeGiftCard'))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(session('gift_card_code'))->toBeNull();
    expect((float) $valid->fresh()->balance)->toBe(15000.0)
        ->and($valid->fresh()->status)->toBe(GiftCard::STATUS_ACTIVE);
});

test('removing a gift card at checkout leaves its balance usable for a later order', function () {
    $user = User::factory()->create();
    $product = giftCardProduct(20000);
    $card = giftCardMake([
        'initial_balance' => 10000,
        'balance' => 10000,
    ]);

    giftCardCheckout($user, $product, null)
        ->assertSessionHasNoErrors();

    $order = Order::sole();

    expect((float) $card->fresh()->balance)->toBe(10000.0)
        ->and($card->fresh()->status)->toBe(GiftCard::STATUS_ACTIVE)
        ->and((float) $order->gift_card_discount)->toBe(0.0);

    $this->actingAs($user)
        ->withSession(['gift_card_code' => $card->code])
        ->post(route('cart.removeGiftCard'))
        ->assertRedirect()
        ->assertSessionHas('success');

    giftCardCheckout($user->fresh(), $product, null)
        ->assertSessionHasNoErrors();

    expect(Order::count())->toBe(2)
        ->and((float) $card->fresh()->balance)->toBe(10000.0)
        ->and($card->fresh()->status)->toBe(GiftCard::STATUS_ACTIVE);
});

test('checkout redeems the gift card balance, records the transaction and shows it on the invoice', function () {
    $user = User::factory()->create();
    $product = giftCardProduct(20000);
    $card = giftCardMake([
        'code' => 'GC-ORDR-1111-2222',
        'initial_balance' => 40000,
        'balance' => 40000,
    ]);

    giftCardCheckout($user, $product, $card->code)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::sole();

    // 20,000 منتج + 5,000 توصيل = 25,000، البطاقة تغطيها ويبقى 15,000.
    expect((float) $order->total)->toBe(0.0)
        ->and((float) $order->shipping_cost)->toBe(5000.0)
        ->and($order->gift_card_id)->toBe($card->id)
        ->and($order->gift_card_code)->toBe($card->code)
        ->and((float) $order->gift_card_discount)->toBe(25000.0);

    $card->refresh();

    expect((float) $card->balance)->toBe(15000.0)
        ->and($card->status)->toBe(GiftCard::STATUS_ACTIVE)
        ->and($card->redeemed_at)->toBeNull();

    $redeem = GiftCardTransaction::where('type', 'redeem')->sole();

    expect($redeem->gift_card_id)->toBe($card->id)
        ->and($redeem->order_id)->toBe($order->id)
        ->and($redeem->user_id)->toBe($user->id)
        ->and((float) $redeem->amount)->toBe(-25000.0)
        ->and((float) $redeem->balance_after)->toBe(15000.0);

    expect(session('cart'))->toBeNull()
        ->and(session('gift_card_code'))->toBeNull();

    $this->actingAs($user)
        ->get(route('checkout.success', $order->id))
        ->assertOk()
        ->assertSee($card->code)
        ->assertSee('25,000')
        ->assertSee('15,000');

    $this->actingAs($user)
        ->get(route('orders.invoice', $order))
        ->assertOk()
        ->assertSee('خصم بطاقة الهدايا')
        ->assertSee($card->code)
        ->assertSee('25,000', false);
});

test('checkout exhausts a partially sufficient gift card and rejects reusing it', function () {
    $user = User::factory()->create();
    $product = giftCardProduct(20000);
    $card = giftCardMake([
        'initial_balance' => 10000,
        'balance' => 10000,
    ]);

    giftCardCheckout($user, $product, $card->code)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::sole();
    $card->refresh();

    expect((float) $order->total)->toBe(15000.0)
        ->and((float) $order->gift_card_discount)->toBe(10000.0)
        ->and((float) $card->balance)->toBe(0.0)
        ->and($card->status)->toBe(GiftCard::STATUS_USED)
        ->and($card->redeemed_at)->not->toBeNull();

    // إعادة استخدام بطاقة نفد رصيدها تُرفض برسالة بجانب الحقل.
    giftCardCheckout($user->fresh(), $product, $card->code)
        ->assertSessionHasErrors('gift_card_code')
        ->assertSessionHasErrors('gift_card_code', 'رصيد بطاقة الهدايا هذه صفر.');

    expect(Order::count())->toBe(1);

    // البطاقة المعطّلة والمجهولة والمنتهية تُرفض أيضاً.
    $disabled = giftCardMake(['status' => GiftCard::STATUS_DISABLED]);
    giftCardCheckout($user->fresh(), $product, $disabled->code)
        ->assertSessionHasErrors('gift_card_code');

    $expired = giftCardMake(['expires_at' => now()->subHour()]);
    giftCardCheckout($user->fresh(), $product, $expired->code)
        ->assertSessionHasErrors('gift_card_code');

    giftCardCheckout($user->fresh(), $product, 'GC-MISS-0000-0000')
        ->assertSessionHasErrors('gift_card_code');

    expect(Order::count())->toBe(1);
});

test('gift card discount is applied after coupon and loyalty points', function () {
    $user = User::factory()->create();
    $user->forceFill(['loyalty_points' => 1000])->save();

    $product = giftCardProduct(20000);
    $card = giftCardMake([
        'initial_balance' => 30000,
        'balance' => 30000,
    ]);

    $coupon = Coupon::create([
        'code' => 'SAVE2000',
        'discount_type' => 'fixed',
        'value' => 2000,
        'min_order' => 0,
        'expires_at' => now()->addDay(),
        'usage_limit' => 5,
        'used_count' => 0,
    ]);

    giftCardCheckout($user, $product, $card->code, ['points_to_redeem' => 1000], ['coupon' => $coupon->code])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::sole();
    $card->refresh();
    $coupon->refresh();

    // 20,000 - 2,000 كوبون = 18,000 - 1,000 نقاط = 17,000 + 5,000 توصيل = 22,000، تغطيها البطاقة بالكامل.
    expect((float) $order->total)->toBe(0.0)
        ->and($order->coupon_code)->toBe('SAVE2000')
        ->and((int) $order->points_redeemed)->toBe(1000)
        ->and((float) $order->points_discount)->toBe(1000.0)
        ->and((float) $order->gift_card_discount)->toBe(22000.0)
        ->and((int) $order->points_earned)->toBe(85)
        ->and((float) $card->balance)->toBe(8000.0)
        ->and((int) $coupon->used_count)->toBe(1)
        ->and($user->fresh()->loyalty_points)->toBe(0)
        ->and((float) GiftCardTransaction::where('type', 'redeem')->sole()->amount)->toBe(-22000.0);

    $this->actingAs(giftCardAdmin())
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect((int) $user->fresh()->loyalty_points)->toBe(85);

    $this->actingAs($user)
        ->get(route('orders.invoice', $order))
        ->assertOk()
        ->assertSee('خصم نقاط الولاء')
        ->assertSee('خصم بطاقة الهدايا')
        ->assertSee('SAVE2000')
        ->assertSee('22,000', false)
        ->assertSee('2,000', false);
});

test('cancelling and reactivating an order refunds and re-applies the gift card balance', function () {
    $admin = giftCardAdmin();
    $user = User::factory()->create();
    $product = giftCardProduct(20000, 10);
    $card = giftCardMake([
        'initial_balance' => 30000,
        'balance' => 30000,
    ]);

    giftCardCheckout($user, $product, $card->code)->assertSessionHasNoErrors();

    $order = Order::sole();
    expect((float) $order->gift_card_discount)->toBe(25000.0)
        ->and((float) $card->fresh()->balance)->toBe(5000.0)
        ->and($product->fresh()->stock)->toBe(9);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'cancelled', 'note' => 'إلغاء تجريبي'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $card->refresh();
    expect($order->fresh()->status)->toBe('cancelled')
        ->and((float) $card->balance)->toBe(30000.0)
        ->and($card->status)->toBe(GiftCard::STATUS_ACTIVE)
        ->and($product->fresh()->stock)->toBe(10)
        ->and((float) GiftCardTransaction::where('type', 'refund')->sole()->amount)->toBe(25000.0)
        ->and((float) GiftCardTransaction::where('type', 'refund')->sole()->balance_after)->toBe(30000.0);

    // تعطيل البطاقة يمنع إعادة تفعيل الطلب.
    $this->actingAs($admin)
        ->patch(route('admin.gift-cards.toggle', $card))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'pending'])
        ->assertSessionHas('error');

    expect($order->fresh()->status)->toBe('cancelled')
        ->and((float) $card->fresh()->balance)->toBe(30000.0)
        ->and($card->fresh()->status)->toBe(GiftCard::STATUS_DISABLED);

    // إعادة التفعيل مع رصيد غير كافٍ تمنع إعادة تفعيل الطلب.
    $this->actingAs($admin)
        ->patch(route('admin.gift-cards.toggle', $card))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->post(route('admin.gift-cards.adjust', $card), ['amount' => -10000, 'description' => 'خصم إداري'])
        ->assertSessionHas('success');

    expect((float) $card->fresh()->balance)->toBe(20000.0);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'pending'])
        ->assertSessionHas('error');

    expect($order->fresh()->status)->toBe('cancelled');

    // إعادة الرصيد ثم إعادة تفعيل الطلب يخصم الخصم مرة أخرى.
    $this->actingAs($admin)
        ->post(route('admin.gift-cards.adjust', $card), ['amount' => 10000])
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'pending'])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($order->fresh()->status)->toBe('pending')
        ->and((float) $card->fresh()->balance)->toBe(5000.0)
        ->and($card->fresh()->status)->toBe(GiftCard::STATUS_ACTIVE)
        ->and($product->fresh()->stock)->toBe(9)
        ->and(GiftCardTransaction::where('order_id', $order->id)->where('type', 'redeem')->count())->toBe(2);
});

test('deleting a non-cancelled order refunds the gift card and keeps transactions with null order id', function () {
    $admin = giftCardAdmin();
    $user = User::factory()->create();
    $product = giftCardProduct(20000);
    $card = giftCardMake([
        'initial_balance' => 50000,
        'balance' => 50000,
    ]);

    giftCardCheckout($user, $product, $card->code)->assertSessionHasNoErrors();

    $order = Order::sole();
    $orderNumber = $order->order_number;

    expect((float) $card->fresh()->balance)->toBe(25000.0);

    $this->actingAs($admin)
        ->delete(route('admin.orders.destroy', $order))
        ->assertRedirect(route('admin.orders.index'))
        ->assertSessionHas('success');

    expect(Order::count())->toBe(0)
        ->and((float) $card->fresh()->balance)->toBe(50000.0)
        ->and($card->fresh()->status)->toBe(GiftCard::STATUS_ACTIVE)
        ->and($product->fresh()->stock)->toBe(10);

    $refund = GiftCardTransaction::where('type', 'refund')->sole();

    expect((float) $refund->amount)->toBe(25000.0)
        ->and($refund->order_id)->toBeNull()
        ->and($refund->description)->toContain($orderNumber)
        ->and(GiftCardTransaction::where('type', 'redeem')->sole()->order_id)->toBeNull();
});

test('admin can view gift cards with stats, search and status filters', function () {
    $admin = giftCardAdmin();

    $active = giftCardMake(['code' => 'GC-ACTV-0001-0001', 'recipient_name' => 'سارة العميلة', 'initial_balance' => 50000, 'balance' => 30000]);
    $used = giftCardMake(['code' => 'GC-USED-0002-0002', 'recipient_name' => 'أحمد المستخدم', 'status' => GiftCard::STATUS_USED, 'balance' => 0]);
    $disabled = giftCardMake(['code' => 'GC-DISB-0003-0003', 'recipient_name' => 'ليلى المعطلة', 'status' => GiftCard::STATUS_DISABLED, 'balance' => 20000]);
    $expired = giftCardMake(['code' => 'GC-EXPR-0004-0004', 'recipient_name' => 'منتهية الصلاحية', 'expires_at' => now()->subDay()]);

    $this->actingAs($admin)
        ->get(route('admin.gift-cards.index'))
        ->assertOk()
        ->assertSee('إعدادات بطاقات الهدايا')
        ->assertSee('البطاقات الصادرة')
        ->assertSee($active->code)
        ->assertSee($used->code)
        ->assertSee($disabled->code)
        ->assertSee($expired->code)
        ->assertSee('سارة العميلة')
        ->assertViewHas('stats', function (array $stats) {
            return $stats['total'] === 4
                && $stats['active'] === 1
                && $stats['used'] === 1
                && $stats['disabled'] === 1
                && (float) $stats['total_issued'] === 200000.0
                && (float) $stats['total_remaining'] === 100000.0;
        });

    $this->actingAs($admin)
        ->get(route('admin.gift-cards.index', ['q' => 'سارة']))
        ->assertOk()
        ->assertSee($active->code)
        ->assertDontSee($used->code)
        ->assertDontSee($disabled->code);

    $this->actingAs($admin)
        ->get(route('admin.gift-cards.index', ['status' => 'used']))
        ->assertOk()
        ->assertSee($used->code)
        ->assertDontSee($active->code);

    $this->actingAs($admin)
        ->get(route('admin.gift-cards.index', ['status' => 'disabled']))
        ->assertOk()
        ->assertSee($disabled->code)
        ->assertDontSee($active->code);

    $this->actingAs($admin)
        ->get(route('admin.gift-cards.index', ['status' => 'expired']))
        ->assertOk()
        ->assertSee($expired->code)
        ->assertDontSee($active->code);
});

test('admin can manage gift card settings with validation and activity logging', function () {
    $admin = giftCardAdmin();

    $this->actingAs($admin)
        ->get(route('admin.gift-cards.index'))
        ->assertOk()
        ->assertSee('نظام بطاقات الهدايا مفعّل')
        ->assertDontSee('استعادة الافتراضي');

    $this->actingAs($admin)
        ->from(route('admin.gift-cards.index'))
        ->put(route('admin.gift-cards.settings.update'), [
            'is_enabled' => '0',
            'min_amount' => 50000,
            'max_amount' => 10000,
            'expiry_days' => -1,
        ])
        ->assertSessionHasErrors(['max_amount', 'expiry_days']);

    expect(GiftCardSetting::count())->toBe(0);

    $this->actingAs($admin)
        ->put(route('admin.gift-cards.settings.update'), [
            'is_enabled' => '0',
            'min_amount' => 10000,
            'max_amount' => 200000,
            'expiry_days' => 90,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $setting = GiftCardSetting::current();

    expect(GiftCardSetting::count())->toBe(1)
        ->and($setting->enabled())->toBeFalse()
        ->and((float) $setting->min_amount)->toBe(10000.0)
        ->and((float) $setting->max_amount)->toBe(200000.0)
        ->and($setting->expiry_days)->toBe(90)
        ->and(ActivityLog::where('subject_type', GiftCardSetting::class)->where('action', 'created')->count())->toBe(1);

    $this->actingAs($admin)
        ->get(route('admin.gift-cards.index'))
        ->assertOk()
        ->assertSee('نظام بطاقات الهدايا متوقف')
        ->assertSee('استعادة الافتراضي');

    $this->actingAs($admin)
        ->put(route('admin.gift-cards.settings.update'), [
            'is_enabled' => '1',
            'min_amount' => 15000,
            'max_amount' => 250000,
            'expiry_days' => 30,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $setting = GiftCardSetting::current();

    expect($setting->enabled())->toBeTrue()
        ->and((float) $setting->min_amount)->toBe(15000.0)
        ->and((float) $setting->max_amount)->toBe(250000.0)
        ->and($setting->expiry_days)->toBe(30);

    $updatedLog = ActivityLog::where('subject_type', GiftCardSetting::class)
        ->where('action', 'updated')
        ->latest('id')
        ->first();

    expect($updatedLog)->not->toBeNull()
        ->and($updatedLog->changes)->toHaveKeys(['is_enabled', 'min_amount', 'max_amount', 'expiry_days'])
        ->and($updatedLog->changes['is_enabled']['old'])->toBe('لا')
        ->and($updatedLog->changes['is_enabled']['new'])->toBe('نعم');

    $this->actingAs($admin)
        ->delete(route('admin.gift-cards.settings.reset'))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(GiftCardSetting::count())->toBe(0)
        ->and(GiftCardSetting::current()->enabled())->toBeTrue()
        ->and((float) GiftCardSetting::current()->min_amount)->toBe(5000.0)
        ->and((float) GiftCardSetting::current()->max_amount)->toBe(500000.0)
        ->and(GiftCardSetting::current()->expiry_days)->toBe(365)
        ->and(ActivityLog::where('subject_type', GiftCardSetting::class)->where('action', 'deleted')->count())->toBe(1);
});

test('admin can toggle a gift card and adjust its balance with transaction logging', function () {
    $admin = giftCardAdmin();
    $card = giftCardMake([
        'initial_balance' => 20000,
        'balance' => 20000,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.gift-cards.toggle', $card))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($card->fresh()->status)->toBe(GiftCard::STATUS_DISABLED)
        ->and(ActivityLog::where('subject_type', GiftCard::class)->where('subject_id', $card->id)->where('action', 'updated')->count())->toBe(1);

    $this->actingAs($admin)
        ->patch(route('admin.gift-cards.toggle', $card))
        ->assertSessionHas('success');

    expect($card->fresh()->status)->toBe(GiftCard::STATUS_ACTIVE);

    $this->actingAs($admin)
        ->from(route('admin.gift-cards.index'))
        ->post(route('admin.gift-cards.adjust', $card), ['amount' => 0])
        ->assertSessionHasErrors('amount');

    $this->actingAs($admin)
        ->from(route('admin.gift-cards.index'))
        ->post(route('admin.gift-cards.adjust', $card), ['amount' => -50000])
        ->assertSessionHasErrors('amount');

    expect((float) $card->fresh()->balance)->toBe(20000.0);

    $this->actingAs($admin)
        ->post(route('admin.gift-cards.adjust', $card), ['amount' => 5000, 'description' => 'مكافأة إدارية'])
        ->assertSessionHas('success');

    $card->refresh();
    $adjust = GiftCardTransaction::where('type', 'adjust')->latest('id')->first();

    expect((float) $card->balance)->toBe(25000.0)
        ->and($adjust->created_by)->toBe($admin->id)
        ->and((float) $adjust->amount)->toBe(5000.0)
        ->and((float) $adjust->balance_after)->toBe(25000.0)
        ->and($adjust->description)->toBe('مكافأة إدارية');

    // خصم كامل الرصيد يجعل البطاقة مستخدمة بالكامل ولا يمكن تعديلها بعدها بالتفعيل.
    $this->actingAs($admin)
        ->post(route('admin.gift-cards.adjust', $card), ['amount' => -25000])
        ->assertSessionHas('success');

    $card->refresh();

    expect((float) $card->balance)->toBe(0.0)
        ->and($card->status)->toBe(GiftCard::STATUS_USED)
        ->and($card->redeemed_at)->not->toBeNull();

    $this->actingAs($admin)
        ->patch(route('admin.gift-cards.toggle', $card))
        ->assertSessionHas('error');

    expect($card->fresh()->status)->toBe(GiftCard::STATUS_USED);

    // إضافة رصيد لبطاقة مستخدمة تعيد تفعيلها إن لم تكن منتهية.
    $this->actingAs($admin)
        ->post(route('admin.gift-cards.adjust', $card), ['amount' => 10000])
        ->assertSessionHas('success');

    $card->refresh();

    expect((float) $card->balance)->toBe(10000.0)
        ->and($card->status)->toBe(GiftCard::STATUS_ACTIVE)
        ->and($card->redeemed_at)->toBeNull();
});

test('gift card pages require authentication and admin pages require admin role', function () {
    $customer = User::factory()->create();

    $this->get(route('gift-cards.index'))->assertRedirect(route('login'));
    $this->post(route('gift-cards.store'), [])->assertRedirect(route('login'));

    $this->get(route('admin.gift-cards.index'))->assertRedirect(route('login'));

    $this->actingAs($customer)->get(route('admin.gift-cards.index'))->assertForbidden();
    $this->actingAs($customer)->put(route('admin.gift-cards.settings.update'), [])->assertForbidden();
    $this->actingAs($customer)->delete(route('admin.gift-cards.settings.reset'))->assertForbidden();

    $card = giftCardMake();
    $this->actingAs($customer)->patch(route('admin.gift-cards.toggle', $card))->assertForbidden();
    $this->actingAs($customer)->post(route('admin.gift-cards.adjust', $card), ['amount' => 1000])->assertForbidden();
});

test('gift card email template is listed and previewable in the admin mail center', function () {
    $admin = giftCardAdmin();

    $this->actingAs($admin)
        ->get(route('admin.settings.mail'))
        ->assertOk()
        ->assertSee('بطاقة هدايا');

    $this->actingAs($admin)
        ->get(route('admin.settings.mail.templates.preview', 'gift_card'))
        ->assertOk()
        ->assertSee('GC-DEMO-7K9M-2XQ4')
        ->assertSee('50,000')
        ->assertSee('صديق تجريبي');
});

test('gift cards cannot be issued with a zero or negative balance', function () {
    $buyer = User::factory()->create();

    expect(fn () => app(GiftCardService::class)->issue($buyer, [
        'amount' => 0,
        'send_to' => 'self',
    ]))->toThrow(ValidationException::class);

    expect(fn () => GiftCard::create([
        'code' => 'GC-ZERO-0000-0000',
        'initial_balance' => 0,
        'balance' => 0,
        'status' => GiftCard::STATUS_ACTIVE,
        'purchaser_id' => $buyer->id,
    ]))->toThrow(InvalidArgumentException::class);

    expect(GiftCard::count())->toBe(0);
});

test('gift card service generates unique codes and exposes usable state', function () {
    $codes = collect(range(1, 15))->map(fn () => GiftCard::generateCode());

    expect($codes->unique()->count())->toBe(15)
        ->and($codes->every(fn (string $code) => (bool) preg_match('/^GC-[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $code)))->toBeTrue();

    $active = giftCardMake(['expires_at' => now()->addDay(), 'balance' => 100]);
    $expired = giftCardMake(['expires_at' => now()->subMinute(), 'balance' => 100]);
    $used = giftCardMake(['status' => GiftCard::STATUS_USED, 'balance' => 0]);
    $disabled = giftCardMake(['status' => GiftCard::STATUS_DISABLED, 'balance' => 100]);

    expect($active->isUsable())->toBeTrue()
        ->and($active->effective_status)->toBe('active')
        ->and($expired->isUsable())->toBeFalse()
        ->and($expired->effective_status)->toBe('expired')
        ->and($used->isUsable())->toBeFalse()
        ->and($disabled->isUsable())->toBeFalse()
        ->and(app(GiftCardService::class)->enabled())->toBeTrue();
});

test('gift card issuance runs inside an atomic transaction when point deduction fails', function () {
    $buyer = User::factory()->create(['loyalty_points' => 100000]);

    $failingLoyalty = new class extends LoyaltyService
    {
        public function addPoints(
            User $user,
            int $delta,
            string $type,
            ?Order $order = null,
            ?string $description = null,
            ?int $createdBy = null,
            bool $allowNegative = false,
        ): ?LoyaltyTransaction {
            throw new RuntimeException('فشل خصم نقاط الولاء أثناء الاختبار');
        }
    };

    $this->app->instance(LoyaltyService::class, $failingLoyalty);
    $service = $this->app->make(GiftCardService::class);

    expect(fn () => $service->issue($buyer, [
        'amount' => 25000,
        'send_to' => 'self',
    ]))->toThrow(RuntimeException::class, 'فشل خصم نقاط الولاء أثناء الاختبار');

    expect(GiftCard::count())->toBe(0)
        ->and(GiftCardTransaction::count())->toBe(0)
        ->and(LoyaltyTransaction::count())->toBe(0)
        ->and($buyer->fresh()->loyalty_points)->toBe(100000);
});

test('gift card issuance is blocked while loyalty points system is disabled', function () {
    Mail::fake();

    LoyaltySetting::create(array_merge(LoyaltySetting::defaults(), ['is_enabled' => false]));
    $buyer = User::factory()->create(['loyalty_points' => 100000]);

    $this->actingAs($buyer)
        ->get(route('gift-cards.index'))
        ->assertOk()
        ->assertDontSee('data-gift-card-form', false);

    $this->actingAs($buyer)
        ->from(route('gift-cards.index'))
        ->post(route('gift-cards.store'), [
            'amount' => 25000,
            'send_to' => 'self',
        ])
        ->assertSessionHasErrors('amount');

    expect(GiftCard::count())->toBe(0)
        ->and(LoyaltyTransaction::count())->toBe(0)
        ->and($buyer->fresh()->loyalty_points)->toBe(100000);
});

test('gift card toggle switch controls issuance while issued cards remain usable', function () {
    $admin = giftCardAdmin();
    $buyer = User::factory()->create(['loyalty_points' => 100000]);
    $product = giftCardProduct(20000);

    $this->actingAs($admin)
        ->from(route('admin.gift-cards.index'))
        ->patch(route('admin.gift-cards.settings.toggle'))
        ->assertRedirect(route('admin.gift-cards.index'))
        ->assertSessionHas('success');

    $setting = GiftCardSetting::current();

    expect(GiftCardSetting::count())->toBe(1)
        ->and($setting->enabled())->toBeFalse()
        ->and((float) $setting->min_amount)->toBe(5000.0)
        ->and((float) $setting->max_amount)->toBe(500000.0)
        ->and($setting->expiry_days)->toBe(365)
        ->and(ActivityLog::where('subject_type', GiftCardSetting::class)->where('action', 'created')->count())->toBe(1);

    $this->actingAs($buyer)
        ->from(route('gift-cards.index'))
        ->post(route('gift-cards.store'), [
            'amount' => 25000,
            'send_to' => 'self',
        ])
        ->assertSessionHasErrors('amount');

    expect(GiftCard::count())->toBe(0);

    // إعادة التفعيل تسمح بإصدار بطاقة بالنقاط.
    $this->actingAs($admin)
        ->patch(route('admin.gift-cards.settings.toggle'))
        ->assertSessionHas('success');

    expect(GiftCardSetting::current()->enabled())->toBeTrue();

    $card = app(GiftCardService::class)->issue($buyer->fresh(), [
        'amount' => 25000,
        'send_to' => 'self',
    ]);

    expect((float) $card->balance)->toBe(25000.0)
        ->and($buyer->fresh()->loyalty_points)->toBe(75000);

    // إيقاف النظام مجدداً لا يمنع استخدام البطاقات الصادرة.
    $this->actingAs($admin)
        ->patch(route('admin.gift-cards.settings.toggle'))
        ->assertSessionHas('success');

    expect(GiftCardSetting::current()->enabled())->toBeFalse();

    $this->actingAs($buyer)
        ->post(route('cart.applyGiftCard'), ['gift_card_code' => $card->code])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(session('gift_card_code'))->toBe($card->code);

    giftCardCheckout($buyer, $product, $card->code)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::sole();

    expect((float) $order->gift_card_discount)->toBe(25000.0)
        ->and((float) $card->fresh()->balance)->toBe(0.0)
        ->and($card->fresh()->status)->toBe(GiftCard::STATUS_USED);
});

test('gift card settings toggle route is protected from guests and non-admin customers', function () {
    $customer = User::factory()->create();

    $this->patch(route('admin.gift-cards.settings.toggle'))->assertRedirect(route('login'));
    $this->actingAs($customer)->patch(route('admin.gift-cards.settings.toggle'))->assertForbidden();
    expect(GiftCardSetting::count())->toBe(0);
});
