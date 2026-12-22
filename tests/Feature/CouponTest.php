<?php

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function couponTestAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function couponTestZone(float $cost = 5000): ShippingZone
{
    return ShippingZone::updateOrCreate(
        ['city' => 'بغداد'],
        ['cost' => $cost, 'is_active' => true],
    );
}

function couponTestProduct(float $price = 20000, array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج كوبون ' . $counter,
        'slug' => 'coupon-test-product-' . $counter,
        'price' => $price,
        'stock' => 10,
    ], $attributes));
}

function couponTestMake(array $attributes = []): Coupon
{
    static $counter = 0;
    $counter++;

    return Coupon::create(array_merge([
        'code' => 'CPN' . $counter,
        'discount_type' => 'fixed',
        'value' => 1000,
        'min_order' => 0,
        'is_active' => true,
        'used_count' => 0,
    ], $attributes));
}

/**
 * @param  array<int, array{0: Product, 1: int}>  $items
 */
function couponTestCheckout(User $user, array $items, ?string $couponCode = null, array $payload = [])
{
    $zone = couponTestZone();
    $cart = [];

    foreach ($items as [$product, $quantity]) {
        $cart[(string) $product->id] = [
            'product_id' => $product->id,
            'quantity' => $quantity,
        ];
    }

    $session = ['cart' => $cart];

    if ($couponCode !== null) {
        $session['coupon'] = $couponCode;
    }

    return test()->actingAs($user)
        ->withSession($session)
        ->post(route('checkout.store'), array_merge([
            'name' => $user->name,
            'phone' => '07700000000',
            'shipping_zone_id' => $zone->id,
            'address' => 'بغداد - شارع الاختبار 10',
            'whatsapp_opt_in' => 0,
        ], $payload));
}

function couponTestApplyCoupon(User $user, array $products, string $code)
{
    $cart = [];

    foreach ($products as $product) {
        $cart[(string) $product->id] = [
            'product_id' => $product->id,
            'quantity' => 1,
        ];
    }

    return test()->actingAs($user)
        ->withSession(['cart' => $cart])
        ->post(route('cart.applyCoupon'), ['code' => $code]);
}

test('percent coupon respects max discount cap and records its usage at checkout', function () {
    $customer = User::factory()->create();
    $product = couponTestProduct(100000);

    $coupon = couponTestMake([
        'code' => 'SAVE20',
        'discount_type' => 'percent',
        'value' => 20,
        'max_discount' => 15000,
    ]);

    couponTestCheckout($customer, [[$product, 1]], 'SAVE20')
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::sole();
    $coupon->refresh();

    expect((float) $order->coupon_discount)->toBe(15000.0)
        ->and((float) $order->total)->toBe(90000.0) // 100,000 - 15,000 + 5,000 شحن
        ->and($order->coupon_id)->toBe($coupon->id)
        ->and($order->coupon_code)->toBe('SAVE20')
        ->and((int) $coupon->used_count)->toBe(1);

    $usage = CouponUsage::where('order_id', $order->id)->sole();

    expect($usage->coupon_id)->toBe($coupon->id)
        ->and($usage->user_id)->toBe($customer->id)
        ->and((float) $usage->discount_amount)->toBe(15000.0)
        ->and((float) $usage->shipping_discount)->toBe(0.0);
});

test('product scoped coupon only discounts eligible items and checks minimum against them', function () {
    $customer = User::factory()->create();
    $eligible = couponTestProduct(60000);
    $other = couponTestProduct(40000);

    $coupon = couponTestMake([
        'code' => 'ONLYONE',
        'discount_type' => 'fixed',
        'value' => 10000,
        'min_order' => 50000,
        'apply_to' => Coupon::SCOPE_PRODUCTS,
    ]);
    $coupon->products()->attach($eligible->id);

    $this->actingAs($customer);

    $summary = app(CartService::class);
    $this->withSession(['cart' => [
        (string) $eligible->id => ['product_id' => $eligible->id, 'quantity' => 1],
        (string) $other->id => ['product_id' => $other->id, 'quantity' => 1],
    ], 'coupon' => 'ONLYONE']);

    $result = $summary->summary();

    expect((float) $result['discount'])->toBe(10000.0)
        ->and((float) $result['subtotal'])->toBe(100000.0)
        ->and((float) $result['total'])->toBe(90000.0);

    // الحد الأدنى يُحسب على المنتجات المؤهلة فقط (60,000 < 70,000)
    $coupon->update(['min_order' => 70000]);
    session()->put('coupon', 'ONLYONE');

    $result = $summary->summary();

    expect((float) $result['discount'])->toBe(0.0)
        ->and($result['couponCode'])->toBeNull()
        ->and(implode(' ', $result['notices']))->toContain('المنتجات المؤهلة');
});

test('category scoped coupon includes products from subcategories', function () {
    $customer = User::factory()->create();
    $parent = Category::create(['name' => 'إلكترونيات', 'slug' => 'electronics']);
    $child = Category::create(['name' => 'هواتف', 'slug' => 'phones', 'parent_id' => $parent->id]);
    $product = couponTestProduct(50000, ['category_id' => $child->id]);

    $coupon = couponTestMake([
        'code' => 'TECH10',
        'discount_type' => 'percent',
        'value' => 10,
        'apply_to' => Coupon::SCOPE_CATEGORIES,
    ]);
    $coupon->categories()->attach($parent->id);

    couponTestCheckout($customer, [[$product, 1]], 'TECH10')
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::sole();

    expect((float) $order->coupon_discount)->toBe(5000.0)
        ->and((float) $order->total)->toBe(50000.0); // 50,000 - 5,000 + 5,000
});

test('free shipping coupon waives shipping at checkout and is shown on the invoice', function () {
    $customer = User::factory()->create();
    $product = couponTestProduct(20000);

    $coupon = couponTestMake([
        'code' => 'FREESHIP',
        'discount_type' => 'free_shipping',
        'value' => 0,
    ]);

    $this->actingAs($customer)->withSession([
        'cart' => [
            (string) $product->id => ['product_id' => $product->id, 'quantity' => 1],
        ],
        'coupon' => 'FREESHIP',
    ]);

    $this->get(route('checkout.index'))
        ->assertOk()
        ->assertSee('data-coupon-free-shipping="1"', false)
        ->assertSee('شحن مجاني');

    couponTestCheckout($customer, [[$product, 1]], 'FREESHIP')
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::sole();
    $coupon->refresh();

    expect($order->coupon_free_shipping)->toBeTrue()
        ->and((float) $order->coupon_discount)->toBe(0.0)
        ->and((float) $order->shipping_cost)->toBe(5000.0)
        ->and((float) $order->total)->toBe(20000.0)
        ->and((int) $coupon->used_count)->toBe(1);

    $usage = CouponUsage::where('order_id', $order->id)->sole();
    expect((float) $usage->shipping_discount)->toBe(5000.0);

    $this->actingAs($customer)
        ->get(route('orders.invoice', $order))
        ->assertOk()
        ->assertSee('FREESHIP')
        ->assertSee('شحن مجاني')
        ->assertSee('5,000', false);
});

test('inactive scheduled exhausted and expired coupons are rejected when applied to cart', function (string $case, string $message) {
    $customer = User::factory()->create();
    $product = couponTestProduct(20000);

    $attributes = match ($case) {
        'inactive' => ['code' => 'INACTIVE', 'is_active' => false],
        'scheduled' => ['code' => 'SCHEDULED', 'starts_at' => now()->addDay()->toDateString()],
        'expired' => ['code' => 'EXPIRED', 'expires_at' => now()->subDay()->toDateString()],
        'exhausted' => ['code' => 'EXHAUSTED', 'usage_limit' => 1, 'used_count' => 1],
    };

    couponTestMake($attributes);

    couponTestApplyCoupon($customer, [$product], $attributes['code'])
        ->assertRedirect()
        ->assertSessionHasErrors('code');

    expect(session('errors')->first('code'))->toContain($message)
        ->and(session('coupon'))->toBeNull();
})->with([
    ['inactive', 'غير مفعّل'],
    ['scheduled', 'لم يبدأ سريانه'],
    ['expired', 'منتهي الصلاحية'],
    ['exhausted', 'الحد الأقصى'],
]);

test('per customer usage limit blocks repeat usage while allowing other customers', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $product = couponTestProduct(10000);

    $coupon = couponTestMake([
        'code' => 'ONCE',
        'discount_type' => 'percent',
        'value' => 10,
        'max_uses_per_user' => 1,
    ]);

    couponTestCheckout($first, [[$product, 1]], 'ONCE')
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Order::count())->toBe(1);

    // نفس العميل لا يستطيع استخدامه مرة أخرى
    couponTestApplyCoupon($first, [$product], 'ONCE')
        ->assertRedirect()
        ->assertSessionHasErrors('code');

    expect(session('errors')->first('code'))->toContain('الحد الأقصى لاستخدام');

    couponTestCheckout($first, [[$product, 1]], 'ONCE')->assertRedirect();

    expect(Order::count())->toBe(1)
        ->and((int) $coupon->fresh()->used_count)->toBe(1);

    // عميل آخر يمكنه استخدامه
    couponTestCheckout($second, [[$product, 1]], 'ONCE')
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Order::count())->toBe(2)
        ->and((int) $coupon->fresh()->used_count)->toBe(2)
        ->and(CouponUsage::where('coupon_id', $coupon->id)->count())->toBe(2);
});

test('first order only coupon rejects returning customers and allows new ones', function () {
    $returning = User::factory()->create();
    $newcomer = User::factory()->create();
    $product = couponTestProduct(20000);

    Order::create([
        'user_id' => $returning->id,
        'order_number' => 'ORD-OLD-1',
        'total' => 1000,
        'status' => 'delivered',
    ]);

    couponTestMake([
        'code' => 'WELCOME',
        'discount_type' => 'fixed',
        'value' => 2000,
        'first_order_only' => true,
    ]);

    couponTestApplyCoupon($returning, [$product], 'WELCOME')
        ->assertRedirect()
        ->assertSessionHasErrors('code');

    expect(session('errors')->first('code'))->toContain('للطلب الأول');

    couponTestApplyCoupon($newcomer, [$product], 'WELCOME')
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(session('coupon'))->toBe('WELCOME');
});

test('guest cannot apply coupon restricted to registered customers', function () {
    $coupon = couponTestMake([
        'code' => 'LOGINONLY',
        'discount_type' => 'fixed',
        'value' => 1000,
        'max_uses_per_user' => 1,
    ]);

    $this->post(route('cart.applyCoupon'), ['code' => $coupon->code])
        ->assertRedirect()
        ->assertSessionHasErrors('code');

    expect(session('errors')->first('code'))->toContain('للعملاء المسجلين');
});

test('admin can create edit toggle view usage log and delete advanced coupons', function () {
    $admin = couponTestAdmin();
    $product = couponTestProduct(25000);

    $this->actingAs($admin)->post(route('admin.coupons.store'), [
        'code' => 'advanced10',
        'description' => 'كوبون تجريبي متقدم',
        'discount_type' => 'percent',
        'value' => 15,
        'min_order' => 10000,
        'starts_at' => now()->toDateString(),
        'expires_at' => now()->addMonth()->toDateString(),
        'max_discount' => 5000,
        'usage_limit' => 100,
        'max_uses_per_user' => 2,
        'first_order_only' => 1,
        'is_active' => 1,
        'apply_to' => 'products',
        'product_ids' => [$product->id],
    ])->assertRedirect(route('admin.coupons.index'))->assertSessionHasNoErrors();

    $coupon = Coupon::where('code', 'ADVANCED10')->sole();

    expect($coupon->description)->toBe('كوبون تجريبي متقدم')
        ->and($coupon->discount_type)->toBe('percent')
        ->and((float) $coupon->value)->toBe(15.0)
        ->and((float) $coupon->max_discount)->toBe(5000.0)
        ->and($coupon->max_uses_per_user)->toBe(2)
        ->and($coupon->first_order_only)->toBeTrue()
        ->and($coupon->is_active)->toBeTrue()
        ->and($coupon->apply_to)->toBe(Coupon::SCOPE_PRODUCTS)
        ->and($coupon->products()->pluck('products.id')->all())->toBe([$product->id]);

    $this->actingAs($admin)->get(route('admin.coupons.index'))
        ->assertOk()
        ->assertSee('ADVANCED10')
        ->assertSee('كوبون تجريبي متقدم');

    $this->actingAs($admin)->get(route('admin.coupons.create'))
        ->assertOk()
        ->assertSee('نوع الخصم')
        ->assertSee('نطاق تطبيق الكوبون');

    $this->actingAs($admin)->get(route('admin.coupons.show', $coupon))
        ->assertOk()
        ->assertSee('ADVANCED10')
        ->assertSee('سجل الاستخدامات');

    $this->actingAs($admin)->get(route('admin.coupons.edit', $coupon))
        ->assertOk()
        ->assertSee('ADVANCED10');

    // التحقق: نطاق منتجات محدد بدون اختيار منتجات
    $this->actingAs($admin)->from(route('admin.coupons.create'))
        ->post(route('admin.coupons.store'), [
            'code' => 'NOPRODUCT',
            'discount_type' => 'fixed',
            'value' => 1000,
            'apply_to' => 'products',
        ])->assertRedirect(route('admin.coupons.create'))
        ->assertSessionHasErrors('product_ids');

    // التحقق: تاريخ الانتهاء قبل تاريخ البداية
    $this->actingAs($admin)->from(route('admin.coupons.create'))
        ->post(route('admin.coupons.store'), [
            'code' => 'BADDATES',
            'discount_type' => 'fixed',
            'value' => 1000,
            'starts_at' => now()->addDays(5)->toDateString(),
            'expires_at' => now()->toDateString(),
        ])->assertRedirect(route('admin.coupons.create'))
        ->assertSessionHasErrors('expires_at');

    // تعديل إلى شحن مجاني: يفرض النطاق الكامل ويفصل المنتجات
    $this->actingAs($admin)->put(route('admin.coupons.update', $coupon), [
        'code' => 'ADVANCED10',
        'description' => 'شحن مجاني',
        'discount_type' => 'free_shipping',
        'value' => '',
        'is_active' => 1,
        'apply_to' => 'products',
        'product_ids' => [$product->id],
    ])->assertRedirect(route('admin.coupons.index'))->assertSessionHasNoErrors();

    $coupon->refresh();

    expect($coupon->discount_type)->toBe('free_shipping')
        ->and((float) $coupon->value)->toBe(0.0)
        ->and($coupon->apply_to)->toBe(Coupon::SCOPE_ALL)
        ->and($coupon->products()->count())->toBe(0)
        ->and($coupon->description)->toBe('شحن مجاني');

    $this->actingAs($admin)->patch(route('admin.coupons.toggle', $coupon))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($coupon->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->delete(route('admin.coupons.destroy', $coupon))
        ->assertRedirect(route('admin.coupons.index'));

    expect(Coupon::whereKey($coupon->id)->exists())->toBeFalse();

    $log = ActivityLog::where('subject_type', Coupon::class)->where('action', 'deleted')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->subject_label)->toBe('ADVANCED10');
});

test('cancelling and reactivating an order releases and restores coupon usage', function () {
    $admin = couponTestAdmin();
    $customer = User::factory()->create();
    $product = couponTestProduct(10000);

    $coupon = couponTestMake([
        'code' => 'LIMITED',
        'discount_type' => 'fixed',
        'value' => 1000,
        'usage_limit' => 1,
    ]);

    couponTestCheckout($customer, [[$product, 1]], 'LIMITED')
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::sole();

    expect((int) $coupon->fresh()->used_count)->toBe(1)
        ->and(CouponUsage::where('order_id', $order->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'cancelled'])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect((int) $coupon->fresh()->used_count)->toBe(0)
        ->and(CouponUsage::where('order_id', $order->id)->exists())->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'pending'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $usage = CouponUsage::where('order_id', $order->id)->sole();

    expect((int) $coupon->fresh()->used_count)->toBe(1)
        ->and($usage->coupon_id)->toBe($coupon->id)
        ->and((float) $usage->discount_amount)->toBe(1000.0);
});

test('invoice displays explicit coupon discount for new orders', function () {
    $customer = User::factory()->create();
    $product = couponTestProduct(30000);

    couponTestMake([
        'code' => 'TENOFF',
        'discount_type' => 'fixed',
        'value' => 3000,
    ]);

    couponTestCheckout($customer, [[$product, 1]], 'TENOFF')
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $order = Order::sole();

    $this->actingAs($customer)
        ->get(route('orders.invoice', $order))
        ->assertOk()
        ->assertSee('TENOFF')
        ->assertSee('3,000', false)
        ->assertSee('32,000', false);
});
