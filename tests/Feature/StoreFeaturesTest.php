<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\ShippingZone;
use App\Models\User;

function featureCategory(string $name, ?int $parentId = null): Category
{
    static $counter = 0;
    $counter++;

    return Category::create([
        'name' => $name,
        'slug' => 'feature-cat-' . $counter,
        'parent_id' => $parentId,
    ]);
}

function featureProduct(array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج ميزات ' . $counter,
        'slug' => 'feature-product-' . $counter,
        'price' => 100,
        'stock' => 10,
    ], $attributes));
}

test('a customer can add a review and the average rating is updated', function () {
    $customer = User::factory()->create();
    $product = featureProduct();

    $this->actingAs($customer)
        ->from(route('products.show', $product))
        ->post(route('reviews.store', $product), [
            'rating' => 5,
            'comment' => 'جودة ممتازة وسعر مناسب',
        ])
        ->assertRedirect(route('products.show', $product))
        ->assertSessionHasNoErrors();

    expect(Review::where('product_id', $product->id)->count())->toBe(1);

    $product->refresh();
    expect((float) $product->rating)->toBe(5.0);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('جودة ممتازة وسعر مناسب')
        ->assertSee('بناءً على 1 تقييم');
});

test('the same customer updating a review keeps only one review', function () {
    $customer = User::factory()->create();
    $product = featureProduct();

    $this->actingAs($customer)->post(route('reviews.store', $product), ['rating' => 4]);
    $this->actingAs($customer)->post(route('reviews.store', $product), ['rating' => 2]);

    expect(Review::where('product_id', $product->id)->count())->toBe(1);
    expect((float) $product->fresh()->rating)->toBe(2.0);
});

test('an invalid rating shows an inline field error', function () {
    $customer = User::factory()->create();
    $product = featureProduct();

    $this->actingAs($customer)
        ->from(route('products.show', $product))
        ->post(route('reviews.store', $product), ['rating' => 9])
        ->assertRedirect(route('products.show', $product));

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('data-field-error', false)
        ->assertSee('يجب ألا تتجاوز قيمة حقل rating 5');
});

test('guests cannot post reviews', function () {
    $product = featureProduct();

    $this->post(route('reviews.store', $product), ['rating' => 5])
        ->assertRedirect(route('login'));
});

test('a guest sees the login prompt in the reviews section', function () {
    $product = featureProduct();

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('سجّل الدخول لتتمكن من إضافة تقييمك');
});

test('checkout uses and decrements the stock of the selected variant', function () {
    $customer = User::factory()->create();
    $product = featureProduct(['stock' => 0]);
    $variant = $product->variants()->create(['size' => 'M', 'color' => 'أحمر', 'stock' => 3]);

    $zone = ShippingZone::updateOrCreate(
        ['city' => 'بغداد'],
        ['cost' => 5000, 'is_active' => true],
    );

    $key = $product->id . ':' . $variant->id;

    $this->actingAs($customer)
        ->withSession(['cart' => [
            $key => [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'name' => $product->name,
                'price' => 100,
                'quantity' => 2,
                'image' => null,
            ],
        ]])
        ->post(route('checkout.store'), [
            'name' => $customer->name,
            'phone' => '07700000000',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع الاختبار 123',
        ])
        ->assertSessionHasNoErrors();

    $order = Order::where('user_id', $customer->id)->firstOrFail();
    $item = $order->items()->firstOrFail();

    expect($variant->fresh()->stock)->toBe(1);
    expect($item->variant_id)->toBe($variant->id);
    expect($item->variant_label)->toContain('المقاس: M');
    expect((float) $order->total)->toBe(5200.0);
});

test('two variants of the same product stay as separate cart lines', function () {
    $customer = User::factory()->create();
    $product = featureProduct(['stock' => 0]);
    $red = $product->variants()->create(['size' => 'M', 'color' => 'أحمر', 'stock' => 2]);
    $blue = $product->variants()->create(['size' => 'L', 'color' => 'أزرق', 'stock' => 2]);

    $this->actingAs($customer)->post(route('cart.add', $product), ['variant_id' => $red->id]);
    $this->actingAs($customer)->post(route('cart.add', $product), ['variant_id' => $blue->id]);

    $cart = session('cart');

    expect($cart)->toHaveCount(2);
    expect($cart)->toHaveKeys([$product->id . ':' . $red->id, $product->id . ':' . $blue->id]);
});

test('adding a variant product without choosing a variant is rejected', function () {
    $customer = User::factory()->create();
    $product = featureProduct(['stock' => 10]);
    $product->variants()->create(['size' => 'M', 'color' => 'أحمر', 'stock' => 2]);

    $this->actingAs($customer)
        ->from(route('products.show', $product))
        ->post(route('cart.add', $product))
        ->assertRedirect(route('products.show', $product))
        ->assertSessionHas('error');

    expect(session('cart'))->toBeNull();
});

test('products can be filtered by price, size and color', function () {
    $cheap = featureProduct(['name' => 'منتج رخيص', 'price' => 50]);
    $cheap->variants()->create(['size' => 'S', 'color' => 'أبيض', 'stock' => 4]);

    $expensive = featureProduct(['name' => 'منتج غالي', 'price' => 900]);
    $expensive->variants()->create(['size' => 'XL', 'color' => 'أسود', 'stock' => 4]);

    $this->get(route('products.index', ['max_price' => 100]))
        ->assertOk()
        ->assertSee('منتج رخيص')
        ->assertDontSee('منتج غالي');

    $this->get(route('products.index', ['size' => 'XL']))
        ->assertOk()
        ->assertSee('منتج غالي')
        ->assertDontSee('منتج رخيص');

    $this->get(route('products.index', ['color' => 'أبيض']))
        ->assertOk()
        ->assertSee('منتج رخيص')
        ->assertDontSee('منتج غالي');
});

test('filtering a parent category includes products of all descendants', function () {
    $electronics = featureCategory('إلكترونيات');
    $phones = featureCategory('هواتف', $electronics->id);
    $samsung = featureCategory('سامسونج', $phones->id);

    $phone = featureProduct(['name' => 'هاتف سامسونج جالكسي', 'category_id' => $samsung->id]);
    featureProduct(['name' => 'منتج آخر بلا تصنيف']);

    $this->get(route('products.index', ['category' => $electronics->id]))
        ->assertOk()
        ->assertSee($phone->name)
        ->assertDontSee('منتج آخر بلا تصنيف');
});

test('the home page shows all products in place of featured while best sellers and the trending grid appear only when requested', function () {
    $featured = featureProduct(['name' => 'منتج مميز جداً', 'is_featured' => true]);
    $bestSeller = featureProduct(['name' => 'منتج يباع كثيراً']);
    $order = Order::create([
        'user_id' => User::factory()->create()->id,
        'order_number' => 'ORD-FEATURE-1',
        'total' => 100,
        'shipping_cost' => 0,
        'status' => 'pending',
    ]);
    $order->items()->create([
        'product_id' => $bestSeller->id,
        'quantity' => 3,
        'price' => 100,
    ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSee('جميع المنتجات')
        ->assertSee('id="home-products"', false)
        ->assertSee($featured->name)
        ->assertDontSee('id="featured"', false)
        ->assertDontSee('id="best-sellers"', false)
        ->assertDontSee('المنتجات الرائجة')
        ->assertDontSee('data-product-gallery', false)
        ->assertDontSee('data-filter-form', false);

    $this->get(route('products.index', ['best_sellers' => 1]))
        ->assertOk()
        ->assertSee('الأكثر مبيعاً')
        ->assertSee($bestSeller->name)
        ->assertSee('data-filter-form', false);

    $this->get(route('products.index', ['browse' => 1]))
        ->assertOk()
        ->assertSee('المنتجات الرائجة')
        ->assertSee($featured->name)
        ->assertSee($bestSeller->name)
        ->assertSee('data-filter-form', false);
});

test('the featured filter returns only featured products', function () {
    $featured = featureProduct(['name' => 'منتج مميز فقط', 'is_featured' => true]);
    $normal = featureProduct(['name' => 'منتج عادي فقط']);

    $this->get(route('products.index', ['featured' => 1]))
        ->assertOk()
        ->assertSee($featured->name)
        ->assertDontSee($normal->name);
});

test('an admin can create a product with variants and the featured flag', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $category = featureCategory('ملابس');

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => 'قميص قطن',
            'description' => 'قميص صيفي',
            'price' => 100,
            'stock' => 0,
            'category_id' => $category->id,
            'is_featured' => 1,
            'new_variants' => [
                ['size' => 'L', 'color' => 'أزرق', 'stock' => 4],
                ['size' => 'XL', 'color' => 'أزرق', 'stock' => 6],
            ],
        ])
        ->assertRedirect(route('admin.products.index'));

    $product = Product::where('name', 'قميص قطن')->firstOrFail();

    expect($product->variants()->count())->toBe(2);
    expect($product->is_featured)->toBeTrue();
    expect((int) $product->stock)->toBe(10);
    expect($product->available_stock)->toBe(10);
});

test('an admin can update and remove variants', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $category = featureCategory('أحذية');
    $product = featureProduct(['category_id' => $category->id, 'stock' => 5]);
    $keep = $product->variants()->create(['size' => '42', 'color' => 'أسود', 'stock' => 3]);
    $remove = $product->variants()->create(['size' => '43', 'color' => 'أسود', 'stock' => 2]);

    $this->actingAs($admin)
        ->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'price' => 100,
            'stock' => 5,
            'category_id' => $category->id,
            'variants' => [
                ['id' => $keep->id, 'size' => '42', 'color' => 'بني', 'stock' => 9],
            ],
            'remove_variants' => [$remove->id],
        ])
        ->assertRedirect(route('admin.products.index'));

    expect($product->variants()->count())->toBe(1);
    expect($keep->fresh()->color)->toBe('بني');
    expect((int) $product->fresh()->stock)->toBe(9);
});

test('a product without variants still uses its own stock', function () {
    $product = featureProduct(['stock' => 5]);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('متوفر في المخزون')
        ->assertDontSee('غير متوفر');

    expect($product->fresh()->available_stock)->toBe(5);
});

test('the product page lists variants with their own stock', function () {
    $product = featureProduct(['stock' => 0]);
    $product->variants()->create(['size' => 'M', 'color' => 'أحمر', 'stock' => 3]);
    $product->variants()->create(['size' => 'L', 'color' => 'أزرق', 'stock' => 0]);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('اختر المقاس / اللون')
        ->assertSee('المقاس: M')
        ->assertSee('نفد');
});

test('home product cards show an icon add to cart action and a labeled buy now action', function () {
    $product = featureProduct(['name' => 'منتج سريع الشراء']);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSee('data-card-add-to-cart', false)
        ->assertSee('data-card-buy-now', false)
        ->assertSee('action="' . route('cart.add', $product->id) . '"', false)
        ->assertSee('action="' . route('cart.buy', $product->id) . '"', false)
        ->assertSee('title="إضافة إلى السلة"', false)
        ->assertSee('title="اشتري الآن"', false)
        ->assertSee('اشتري الآن')
        ->assertSee('bg-amber-400', false);
});

test('the product details page shows add to cart and buy now labels with icons', function () {
    $product = featureProduct(['name' => 'منتج بتفاصيل كاملة']);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('id="product-purchase"', false)
        ->assertSee('إضافة إلى السلة')
        ->assertSee('اشتري الآن')
        ->assertSee('formaction="' . route('cart.buy', $product->id) . '"', false)
        ->assertSee('bg-amber-400', false)
        ->assertSee('fa-cart-plus', false)
        ->assertSee('fa-bolt', false);
});

test('buy now adds the product to the cart and redirects to checkout', function () {
    $product = featureProduct(['name' => 'منتج شراء مباشر', 'price' => 75]);

    $this->post(route('cart.buy', $product))
        ->assertRedirect(route('checkout.index'));

    $cart = session('cart');

    expect($cart)->toHaveKey((string) $product->id)
        ->and($cart[(string) $product->id]['quantity'])->toBe(1)
        ->and($cart[(string) $product->id]['price'])->toEqual(75.0);
});

test('buy now requires choosing a variant when the product has variants', function () {
    $product = featureProduct(['stock' => 10]);
    $product->variants()->create(['size' => 'M', 'color' => 'أحمر', 'stock' => 2]);

    $this->from(route('products.show', $product))
        ->post(route('cart.buy', $product))
        ->assertRedirect(route('products.show', $product))
        ->assertSessionHas('error');

    expect(session('cart'))->toBeNull();
});
