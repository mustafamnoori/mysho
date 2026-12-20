<?php

use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusChangedMail;
use App\Mail\WelcomeMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

function mailTestZone(): ShippingZone
{
    return ShippingZone::updateOrCreate(
        ['city' => 'بغداد'],
        ['cost' => 5000, 'is_active' => true],
    );
}

function mailTestProduct(array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج بريد ' . $counter,
        'slug' => 'mail-product-' . $counter,
        'price' => 2750,
        'stock' => 10,
    ], $attributes));
}

function mailTestCart(Product $product, int $quantity = 2): array
{
    return [
        $product->id => [
            'name' => $product->name,
            'price' => (float) $product->price,
            'quantity' => $quantity,
            'image' => null,
        ],
    ];
}

function mailTestOrder(User $user, Product $product, array $attributes = []): Order
{
    $order = Order::create(array_merge([
        'user_id' => $user->id,
        'order_number' => 'ORD-TEST-' . strtoupper(Str::random(6)),
        'total' => 10500,
        'shipping_cost' => 5000,
        'status' => 'pending',
        'shipping_address' => [
            'name' => $user->name,
            'phone' => '07701234567',
            'city' => 'بغداد',
            'address' => 'شارع الرشيد، بناية 12',
        ],
        'payment_method' => 'Cash on Delivery',
    ], $attributes));

    $order->items()->create([
        'product_id' => $product->id,
        'quantity' => 2,
        'price' => 2750,
    ]);

    return $order;
}

test('registration sends a welcome email to the new customer', function () {
    Mail::fake();

    $this->post(route('register'), [
        'name' => 'سارة أحمد',
        'email' => 'sara@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect('/products');

    $user = User::where('email', 'sara@example.com')->firstOrFail();

    Mail::assertSent(WelcomeMail::class, function (WelcomeMail $mail) use ($user) {
        return $mail->hasTo($user->email) && $mail->user->is($user);
    });
});

test('a completed checkout sends an order confirmation email', function () {
    Mail::fake();

    $customer = User::factory()->create(['email' => 'buyer@example.com']);
    $product = mailTestProduct();
    $zone = mailTestZone();

    $this->actingAs($customer)
        ->withSession(['cart' => mailTestCart($product)])
        ->post(route('checkout.store'), [
            'name' => 'أحمد علي',
            'phone' => '07701234567',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع الرشيد، بناية 12',
        ])
        ->assertRedirect();

    $order = Order::latest('id')->firstOrFail();

    Mail::assertSent(OrderPlacedMail::class, function (OrderPlacedMail $mail) use ($order, $customer) {
        return $mail->hasTo($customer->email) && $mail->order->id === $order->id;
    });
});

test('changing the order status notifies the customer with the old and new labels', function () {
    Mail::fake();

    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    $customer = User::factory()->create(['email' => 'status@example.com']);
    $order = mailTestOrder($customer, mailTestProduct());

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), [
            'status' => 'shipped',
            'note' => 'تم تسليم الشحنة لشركة التوصيل',
        ])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe('shipped');

    Mail::assertSent(OrderStatusChangedMail::class, function (OrderStatusChangedMail $mail) use ($order, $customer) {
        return $mail->hasTo($customer->email)
            && $mail->order->id === $order->id
            && $mail->oldStatus === 'pending'
            && $mail->order->status === 'shipped'
            && $mail->note === 'تم تسليم الشحنة لشركة التوصيل';
    });
});

test('adding an admin note without changing the status sends no email', function () {
    Mail::fake();

    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    $order = mailTestOrder(User::factory()->create(), mailTestProduct());

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), [
            'status' => 'pending',
            'note' => 'تواصلنا مع العميل هاتفياً',
        ])
        ->assertRedirect();

    Mail::assertNothingSent();
    expect($order->statusEvents()->count())->toBe(1);
});

test('the welcome email renders in Arabic with the customer name', function () {
    $user = User::factory()->create(['name' => 'ليلى محمد']);

    $html = (new WelcomeMail($user))->render();

    expect($html)
        ->toContain('ليلى محمد')
        ->toContain('dir="rtl"')
        ->toContain('متجري')
        ->toContain('ابدأ التسوق الآن');
});

test('the order confirmation email renders the items, address and totals', function () {
    $customer = User::factory()->create();
    $product = mailTestProduct(['name' => 'حقيبة جلدية']);
    $order = mailTestOrder($customer, $product);

    $html = (new OrderPlacedMail($order->load('items.product', 'user')))->render();

    expect($html)
        ->toContain($order->order_number)
        ->toContain('حقيبة جلدية')
        ->toContain('شارع الرشيد')
        ->toContain('الإجمالي')
        ->toContain('د.ع')
        ->toContain('تتبّع طلبك');
});

test('the status email renders the new status badge and the admin note', function () {
    $customer = User::factory()->create();
    $order = mailTestOrder($customer, mailTestProduct(), ['status' => 'shipped']);

    $html = (new OrderStatusChangedMail($order, 'pending', 'المندوب سيصل غداً'))->render();

    expect($html)
        ->toContain('تم الشحن')
        ->toContain('قيد الانتظار')
        ->toContain('المندوب سيصل غداً')
        ->toContain('متابعة تفاصيل الطلب');
});

test('a mail failure never blocks checkout', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP غير متاح'));

    $customer = User::factory()->create();
    $product = mailTestProduct();
    $zone = mailTestZone();

    $this->actingAs($customer)
        ->withSession(['cart' => mailTestCart($product)])
        ->post(route('checkout.store'), [
            'name' => 'أحمد علي',
            'phone' => '07701234567',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع الرشيد، بناية 12',
        ])
        ->assertRedirect();

    expect(Order::count())->toBe(1);
});

test('a mail failure never blocks registration', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP غير متاح'));

    $this->post(route('register'), [
        'name' => 'عمر خالد',
        'email' => 'omar@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect('/products');

    expect(User::where('email', 'omar@example.com')->exists())->toBeTrue();
});
