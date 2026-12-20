<?php

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;

function smokeAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function smokeProduct(array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج اختبار ' . $counter,
        'slug' => 'test-product-' . $counter,
        'price' => 100,
        'stock' => 10,
    ], $attributes));
}

function smokeOrder(User $user, Product $product): Order
{
    $order = Order::create([
        'user_id' => $user->id,
        'order_number' => 'ORD-TEST-' . $product->id,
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
    ]);

    OrderItem::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 1,
        'price' => 100,
    ]);

    return $order;
}

test('all public pages load without errors', function () {
    $product = smokeProduct();

    $this->get(route('products.index'))->assertOk();
    $this->get(route('products.index', ['search' => 'اختبار']))->assertOk();
    $this->get(route('products.index', ['category' => 999]))->assertOk();
    $this->get(route('products.show', $product))->assertOk();
    $this->get(route('cart.index'))->assertOk();
    $this->get(route('login'))->assertOk();
    $this->get(route('register'))->assertOk();
    $this->get(route('password.request'))->assertOk();
});

test('guest is redirected away from protected pages', function () {
    $product = smokeProduct();
    $order = smokeOrder(User::factory()->create(), $product);

    $this->get(route('checkout.index'))->assertRedirect(route('login'));
    $this->get(route('wishlist.index'))->assertRedirect(route('login'));
    $this->get(route('addresses.index'))->assertRedirect(route('login'));
    $this->get(route('customer.orders.index'))->assertRedirect(route('login'));
    $this->get(route('customer.orders.track', $order->id))->assertRedirect(route('login'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('orders.invoice', $order))->assertRedirect(route('login'));
});

test('customer pages load without errors', function () {
    $customer = User::factory()->create();
    $product = smokeProduct();
    $order = smokeOrder($customer, $product);
    ShippingZone::firstOrCreate(
        ['city' => 'بغداد'],
        ['cost' => 5000, 'is_active' => true],
    );

    $this->actingAs($customer);

    $this->get(route('wishlist.index'))->assertOk();
    $this->get(route('addresses.index'))->assertOk();
    $this->get(route('profile.edit'))->assertOk();
    $this->get(route('customer.orders.index'))->assertOk();
    $this->get(route('customer.orders.show', $order->id))->assertOk();
    $this->get(route('customer.orders.track', $order->id))->assertOk();
    $this->get(route('orders.invoice', $order))->assertOk();
    $this->get(route('checkout.success', $order->id))->assertOk();

    $this->withSession(['cart' => [
        $product->id => ['name' => $product->name, 'price' => 100, 'quantity' => 1, 'image' => null],
    ]])->get(route('checkout.index'))->assertOk()->assertSee('بغداد');
});

test('customer cannot open another customer order', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $product = smokeProduct();
    $order = smokeOrder($owner, $product);

    $this->actingAs($other)->get(route('customer.orders.show', $order->id))->assertNotFound();
    $this->actingAs($other)->get(route('orders.invoice', $order))->assertForbidden();
});

test('admin pages load without errors', function () {
    $admin = smokeAdmin();
    $product = smokeProduct();
    $order = smokeOrder(User::factory()->create(), $product);
    $category = Category::create(['name' => 'اختبار', 'slug' => 'cat-test']);
    Coupon::create([
        'code' => 'TEST10',
        'discount_type' => 'percent',
        'value' => 10,
        'min_order' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($admin);

    $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    $this->get(route('admin.dashboard'))->assertOk();
    $this->get(route('admin.products.index'))->assertOk();
    $this->get(route('admin.products.create'))->assertOk();
    $this->get(route('admin.products.edit', $product))->assertOk();
    $this->get(route('admin.orders.index'))->assertOk();
    $this->get(route('admin.orders.show', $order))->assertOk();
    $this->get(route('admin.categories.index'))->assertOk();
    $this->get(route('admin.categories.create'))->assertOk();
    $this->get(route('admin.categories.edit', $category))->assertOk();
    $this->get(route('admin.coupons.index'))->assertOk();
    $this->get(route('admin.coupons.create'))->assertOk();
    $this->get(route('admin.shipping.index'))->assertOk();
});

test('login errors render inline and as a toast', function () {
    $this->from(route('products.index'))
        ->post(route('login'), [
            'email' => 'nobody@example.com',
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('products.index'));

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSee('data-field-error', false)
        ->assertSee('data-toast-stack', false)
        ->assertSee('بيانات الدخول غير صحيحة');
});

test('admin validation errors render next to their fields', function () {
    $admin = smokeAdmin();

    $this->actingAs($admin)
        ->from(route('admin.products.create'))
        ->post(route('admin.products.store'), [])
        ->assertRedirect(route('admin.products.create'));

    $this->actingAs($admin)
        ->get(route('admin.products.create'))
        ->assertOk()
        ->assertSee('data-field-error', false)
        ->assertSee('حقل الاسم مطلوب');
});

test('shipping validation errors render inside the add modal', function () {
    $admin = smokeAdmin();

    $this->actingAs($admin)
        ->from(route('admin.shipping.index'))
        ->post(route('admin.shipping.store'), ['city' => '', 'cost' => ''])
        ->assertRedirect(route('admin.shipping.index'));

    $this->actingAs($admin)
        ->get(route('admin.shipping.index'))
        ->assertOk()
        ->assertSee('data-field-error', false)
        ->assertSee('حقل المحافظة مطلوب');
});

test('invalid coupon shows its error next to the coupon field', function () {
    $product = smokeProduct();
    $cart = [
        $product->id => ['name' => $product->name, 'price' => 100, 'quantity' => 1, 'image' => null],
    ];

    $this->withSession(['cart' => $cart])
        ->post(route('cart.applyCoupon'), ['code' => 'NOPE'])
        ->assertRedirect();

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('data-field-error', false)
        ->assertSee('كود الخصم غير صحيح');
});

test('checkout creates the order, decreases stock and clears the cart', function () {
    $customer = User::factory()->create();
    $product = smokeProduct(['stock' => 5]);
    $zone = ShippingZone::updateOrCreate(
        ['city' => 'بغداد'],
        ['cost' => 5000, 'is_active' => true],
    );

    $response = $this->actingAs($customer)
        ->withSession(['cart' => [
            $product->id => ['name' => $product->name, 'price' => 100, 'quantity' => 2, 'image' => null],
        ]])
        ->post(route('checkout.store'), [
            'name' => $customer->name,
            'phone' => '07700000000',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع الاختبار 123',
        ]);

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    $response->assertRedirect(route('checkout.success', $order->id));

    expect((float) $order->total)->toBe(5200.0);
    expect($product->fresh()->stock)->toBe(3);
    expect($order->items()->count())->toBe(1);

    $this->assertNull(session('cart'));
});
