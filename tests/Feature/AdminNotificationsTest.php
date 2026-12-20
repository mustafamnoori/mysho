<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use App\Models\WhatsAppSetting;

function notifAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function notifProduct(array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج تنبيه ' . $counter,
        'slug' => 'notif-product-' . $counter,
        'price' => 100,
        'stock' => 20,
    ], $attributes));
}

function notifOrder(User $user, ?Product $product = null, array $attributes = []): Order
{
    static $counter = 0;
    $counter++;
    $product ??= notifProduct();

    $order = Order::create(array_merge([
        'user_id' => $user->id,
        'order_number' => 'ORD-NOTIF-' . $counter . '-' . uniqid(),
        'total' => 100,
        'shipping_cost' => 0,
        'status' => 'pending',
        'shipping_address' => [
            'name' => $user->name,
            'phone' => '07700000000',
            'city' => 'بغداد',
            'address' => 'شارع الاختبار',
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

function notifThreshold(int $threshold): void
{
    WhatsAppSetting::create([
        'provider' => 'log',
        'country_code' => '964',
        'admin_phone' => '07700000000',
        'low_stock_threshold' => $threshold,
        'store_name' => 'متجر الاختبار',
        'is_enabled' => false,
    ]);
}

test('a new order is unread and shows a badge with the unread count in the admin panel', function () {
    $admin = notifAdmin();
    $order = notifOrder(User::factory()->create());

    expect($order->is_unread)->toBeTrue();
    expect($order->admin_read_at)->toBeNull();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-unread-orders-badge', false)
        ->assertSee('data-unread-orders-summary', false)
        ->assertSee('1 طلب غير مقروء')
        ->assertSee('data-unread-order', false)
        ->assertSee($order->order_number)
        ->assertSee('جديد');
});

test('opening an order marks it as read and clears the unread indicator', function () {
    $admin = notifAdmin();
    $order = notifOrder(User::factory()->create());

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk();

    expect($order->fresh()->admin_read_at)->not->toBeNull();
    expect($order->fresh()->is_unread)->toBeFalse();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('data-unread-orders-badge', false)
        ->assertDontSee('data-unread-orders-summary', false)
        ->assertDontSee('data-unread-order', false);

    // فتح الطلب مرة أخرى لا يغيّر وقت القراءة.
    $readAt = $order->fresh()->admin_read_at;
    $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk();
    expect($order->fresh()->admin_read_at->equalTo($readAt))->toBeTrue();
});

test('unread filter shows only unread orders and mark all read clears them', function () {
    $admin = notifAdmin();
    $customer = User::factory()->create();
    $unreadA = notifOrder($customer);
    $unreadB = notifOrder($customer);
    $read = notifOrder($customer);
    $read->forceFill(['admin_read_at' => now()->subHour()])->save();

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['unread' => 1]))
        ->assertOk()
        ->assertSee($unreadA->order_number)
        ->assertSee($unreadB->order_number)
        ->assertDontSee($read->order_number)
        ->assertSee('غير المقروءة (2)')
        ->assertSee('تحديد الكل كمقروء');

    $this->actingAs($admin)
        ->from(route('admin.orders.index'))
        ->post(route('admin.orders.markAllRead'))
        ->assertRedirect(route('admin.orders.index'))
        ->assertSessionHas('success', 'تم تحديد 2 طلب كمقروء.');

    expect(Order::whereNull('admin_read_at')->count())->toBe(0);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('data-unread-orders-badge', false);
});

test('customers cannot mark orders as read', function () {
    $customer = User::factory()->create();
    notifOrder($customer);

    $this->actingAs($customer)
        ->post(route('admin.orders.markAllRead'))
        ->assertForbidden();

    expect(Order::whereNull('admin_read_at')->count())->toBe(1);
});

test('an order created through checkout starts unread with the correct badge count', function () {
    $admin = notifAdmin();
    $customer = User::factory()->create();
    $product = notifProduct(['stock' => 10]);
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
            'address' => 'شارع الاختبار 123',
        ])
        ->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();
    expect($order->admin_read_at)->toBeNull();

    notifOrder($customer, $product);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('2 طلب غير مقروء');
});

test('the dashboard shows a low stock alert using the configured threshold', function () {
    $admin = notifAdmin();
    notifThreshold(3);
    $low = notifProduct(['name' => 'منتج كميته منخفضة', 'stock' => 3]);
    $empty = notifProduct(['name' => 'منتج نفدت كميته', 'stock' => 0]);
    notifProduct(['name' => 'منتج كميته كافية', 'stock' => 4]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-low-stock-alert', false)
        ->assertSee('data-low-stock-badge', false)
        ->assertSee('تنبيه: منتجات منخفضة المخزون')
        ->assertSee('2 منتجات كميته 3 قطع أو أقل')
        ->assertSee($low->name)
        ->assertSee('متبقي 3')
        ->assertSee($empty->name)
        ->assertSee('نفدت الكمية')
        ->assertDontSee('منتج كميته كافية');
});

test('low stock alert and notifications are hidden when no product is low or unread', function () {
    $admin = notifAdmin();
    notifProduct(['stock' => 10]);
    notifThreshold(5);
    $order = notifOrder(User::factory()->create());
    $order->forceFill(['admin_read_at' => now()])->save();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('data-low-stock-alert', false)
        ->assertDontSee('data-low-stock-badge', false)
        ->assertDontSee('data-unread-orders-badge', false)
        ->assertDontSee('data-notifications-count', false)
        ->assertSee('لا توجد إشعارات جديدة حالياً.');
});

test('low stock and unread counts appear in the notifications bell across admin pages', function () {
    $admin = notifAdmin();
    notifThreshold(5);
    $low = notifProduct(['name' => 'منتج مخزون منخفض للجرس', 'stock' => 2]);
    notifOrder(User::factory()->create());

    $this->actingAs($admin)
        ->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee('data-notifications-count', false)
        ->assertSee('data-low-stock-badge', false)
        ->assertSee('data-unread-orders-badge', false)
        ->assertSee('2 جديد')
        ->assertSee($low->name);
});
