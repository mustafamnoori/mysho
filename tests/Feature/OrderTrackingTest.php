<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;

function trackingAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function trackingProduct(array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج تتبع ' . $counter,
        'slug' => 'tracking-product-' . $counter,
        'price' => 100,
        'stock' => 10,
    ], $attributes));
}

function trackingOrder(User $user, array $attributes = [], ?Product $product = null): Order
{
    $product ??= trackingProduct();

    $order = Order::create(array_merge([
        'user_id' => $user->id,
        'order_number' => 'ORD-TRK-' . uniqid(),
        'total' => 100,
        'shipping_cost' => 0,
        'status' => 'pending',
        'shipping_address' => [
            'name' => $user->name,
            'phone' => '07700000000',
            'city' => 'بغداد',
            'address' => 'شارع التتبع',
        ],
        'payment_method' => 'Cash on Delivery',
    ], $attributes));

    OrderItem::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 1,
        'price' => 100,
    ]);

    return $order;
}

test('checkout records the first tracking event', function () {
    $customer = User::factory()->create();
    $product = trackingProduct(['stock' => 5]);
    $zone = ShippingZone::updateOrCreate(
        ['city' => 'بغداد'],
        ['cost' => 5000, 'is_active' => true],
    );

    $this->actingAs($customer)
        ->withSession(['cart' => [
            $product->id => ['name' => $product->name, 'price' => 100, 'quantity' => 1, 'image' => null],
        ]])
        ->post(route('checkout.store'), [
            'name' => $customer->name,
            'phone' => '07700000000',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع الاختبار',
        ])
        ->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect($order->statusEvents()->count())->toBe(1);
    expect($order->statusEvents()->first()->status)->toBe('pending');
});

test('admin status update adds a timeline event with the note', function () {
    $admin = trackingAdmin();
    $order = trackingOrder(User::factory()->create());

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), [
            'status' => 'shipped',
            'note' => 'تم تسليم الشحنة لشركة التوصيل',
        ])
        ->assertRedirect();

    $order->refresh();

    expect($order->status)->toBe('shipped');
    expect($order->statusEvents()->count())->toBe(1);
    expect($order->statusEvents()->first()->note)->toBe('تم تسليم الشحنة لشركة التوصيل');
});

test('an admin note without a status change is still recorded', function () {
    $admin = trackingAdmin();
    $order = trackingOrder(User::factory()->create());

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), [
            'status' => 'pending',
            'note' => 'تم التواصل مع العميل لتأكيد العنوان',
        ]);

    $order->refresh();

    expect($order->status)->toBe('pending');
    expect($order->statusEvents()->count())->toBe(1);
    expect($order->statusEvents()->first()->note)->toBe('تم التواصل مع العميل لتأكيد العنوان');
});

test('submitting the same status without a note does not duplicate events', function () {
    $admin = trackingAdmin();
    $order = trackingOrder(User::factory()->create());

    $this->actingAs($admin)->patch(route('admin.orders.updateStatus', $order), ['status' => 'pending']);
    $this->actingAs($admin)->patch(route('admin.orders.updateStatus', $order), ['status' => 'pending']);

    expect($order->statusEvents()->count())->toBe(0);
});

test('a customer sees the timeline on the tracking page', function () {
    $customer = User::factory()->create();
    $order = trackingOrder($customer);

    $order->recordStatusEvent('pending', 'تم استلام الطلب');
    $order->recordStatusEvent('shipped', 'رقم التتبع: TRK-123');

    $this->actingAs($customer)
        ->get(route('customer.orders.track', $order->id))
        ->assertOk()
        ->assertSee('تتبع الطلب')
        ->assertSee('تم استلام الطلب')
        ->assertSee('رقم التتبع: TRK-123')
        ->assertSee($order->order_number);
});

test('the order details page includes the tracking timeline', function () {
    $customer = User::factory()->create();
    $order = trackingOrder($customer);

    $order->recordStatusEvent('pending', 'تم استلام الطلب');

    $this->actingAs($customer)
        ->get(route('customer.orders.show', $order->id))
        ->assertOk()
        ->assertSee('تتبع الطلب')
        ->assertSee('تفاصيل التتبع');
});

test('a customer cannot track another customer order', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $order = trackingOrder($owner);

    $this->actingAs($other)->get(route('customer.orders.track', $order->id))->assertNotFound();
});

test('guests are redirected to login from tracking', function () {
    $order = trackingOrder(User::factory()->create());

    $this->get(route('customer.orders.track', $order->id))->assertRedirect(route('login'));
});

test('an order without recorded events still shows a fallback timeline', function () {
    $customer = User::factory()->create();
    $order = trackingOrder($customer, ['status' => 'shipped']);

    $this->actingAs($customer)
        ->get(route('customer.orders.track', $order->id))
        ->assertOk()
        ->assertSee('تم إنشاء الطلب')
        ->assertSee('تم الشحن');
});

test('a cancelled order shows the cancellation state in the timeline', function () {
    $admin = trackingAdmin();
    $customer = User::factory()->create();
    $order = trackingOrder($customer);

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'cancelled'])
        ->assertRedirect();

    $this->actingAs($customer)
        ->get(route('customer.orders.track', $order->id))
        ->assertOk()
        ->assertSee('تم إلغاء هذا الطلب')
        ->assertSee('ملغي');
});
