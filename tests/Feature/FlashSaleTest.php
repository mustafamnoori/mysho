<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;

function flashCategory(): Category
{
    static $counter = 0;
    $counter++;

    return Category::create([
        'name' => 'تصنيف عرض ' . $counter,
        'slug' => 'flash-cat-' . $counter,
    ]);
}

function flashProduct(array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج عرض محدود ' . $counter,
        'slug' => 'flash-product-' . $counter,
        'price' => 100000,
        'stock' => 10,
    ], $attributes));
}

function flashAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function flashPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'منتج عرض محدود',
        'price' => 100000,
        'stock' => 5,
        'category_id' => flashCategory()->id,
    ], $overrides);
}

test('an active flash sale becomes the final price and discount', function () {
    $product = flashProduct([
        'price' => 100000,
        'sale_price' => 90000,
        'flash_sale_price' => 70000,
        'flash_sale_ends_at' => now()->addHour(),
    ]);

    expect($product->flash_sale_active)->toBeTrue()
        ->and($product->on_sale)->toBeTrue()
        ->and((float) $product->regular_price)->toBe(90000.0)
        ->and((float) $product->final_price)->toBe(70000.0)
        ->and($product->discount_percent)->toBe(30);
});

test('an expired flash sale is ignored and falls back to the regular price', function () {
    $withSale = flashProduct([
        'price' => 100000,
        'sale_price' => 90000,
        'flash_sale_price' => 70000,
        'flash_sale_ends_at' => now()->subMinute(),
    ]);

    $plain = flashProduct([
        'price' => 50000,
        'flash_sale_price' => 40000,
        'flash_sale_ends_at' => now()->subDay(),
    ]);

    expect($withSale->flash_sale_active)->toBeFalse()
        ->and($withSale->on_sale)->toBeTrue()
        ->and((float) $withSale->final_price)->toBe(90000.0)
        ->and($withSale->discount_percent)->toBe(10);

    expect($plain->flash_sale_active)->toBeFalse()
        ->and($plain->on_sale)->toBeFalse()
        ->and((float) $plain->final_price)->toBe(50000.0);
});

test('a flash sale that is not cheaper than the regular price is not activated', function () {
    $product = flashProduct([
        'price' => 100000,
        'sale_price' => 80000,
        'flash_sale_price' => 85000,
        'flash_sale_ends_at' => now()->addHour(),
    ]);

    expect($product->flash_sale_active)->toBeFalse()
        ->and((float) $product->final_price)->toBe(80000.0);
});

test('an admin can set a flash sale on a product and clear it later', function () {
    $admin = flashAdmin();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), flashPayload([
            'sale_price' => 90000,
            'flash_sale_price' => 65000,
            'flash_sale_ends_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ]))
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHasNoErrors();

    $product = Product::where('name', 'منتج عرض محدود')->firstOrFail();

    expect((float) $product->flash_sale_price)->toBe(65000.0)
        ->and($product->flash_sale_ends_at)->not->toBeNull()
        ->and($product->flash_sale_active)->toBeTrue();

    $this->actingAs($admin)
        ->put(route('admin.products.update', $product), flashPayload([
            'name' => $product->name,
            'sale_price' => 90000,
            'flash_sale_price' => '',
            'flash_sale_ends_at' => '',
        ]))
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHasNoErrors();

    $product->refresh();

    expect($product->flash_sale_price)->toBeNull()
        ->and($product->flash_sale_ends_at)->toBeNull()
        ->and($product->flash_sale_active)->toBeFalse();
});

test('flash sale fields are validated together and against the price', function () {
    $admin = flashAdmin();
    $tomorrow = now()->addDay()->format('Y-m-d\TH:i');

    // سعر بلا تاريخ
    $this->actingAs($admin)
        ->from(route('admin.products.create'))
        ->post(route('admin.products.store'), flashPayload(['flash_sale_price' => 50000]))
        ->assertRedirect(route('admin.products.create'))
        ->assertSessionHasErrors('flash_sale_ends_at');

    // تاريخ بلا سعر
    $this->actingAs($admin)
        ->from(route('admin.products.create'))
        ->post(route('admin.products.store'), flashPayload(['flash_sale_ends_at' => $tomorrow]))
        ->assertSessionHasErrors('flash_sale_price');

    // تاريخ في الماضي
    $this->actingAs($admin)
        ->from(route('admin.products.create'))
        ->post(route('admin.products.store'), flashPayload([
            'flash_sale_price' => 50000,
            'flash_sale_ends_at' => now()->subHour()->format('Y-m-d\TH:i'),
        ]))
        ->assertSessionHasErrors('flash_sale_ends_at');

    // سعر العرض أعلى من السعر الأساسي
    $this->actingAs($admin)
        ->from(route('admin.products.create'))
        ->post(route('admin.products.store'), flashPayload([
            'price' => 100000,
            'flash_sale_price' => 120000,
            'flash_sale_ends_at' => $tomorrow,
        ]))
        ->assertSessionHasErrors('flash_sale_price');

    // سعر العرض أعلى من سعر الخصم الدائم
    $this->actingAs($admin)
        ->from(route('admin.products.create'))
        ->post(route('admin.products.store'), flashPayload([
            'price' => 100000,
            'sale_price' => 80000,
            'flash_sale_price' => 90000,
            'flash_sale_ends_at' => $tomorrow,
        ]))
        ->assertSessionHasErrors('flash_sale_price');
});

test('normal users cannot set a flash sale', function () {
    $user = User::factory()->create();
    $product = flashProduct(['flash_sale_price' => 60000, 'flash_sale_ends_at' => now()->addHour()]);

    $this->actingAs($user)
        ->put(route('admin.products.update', $product), flashPayload([
            'name' => $product->name,
            'flash_sale_price' => 1000,
            'flash_sale_ends_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ]))
        ->assertForbidden();

    expect((float) $product->fresh()->flash_sale_price)->toBe(60000.0);
});

test('the homepage shows only active flash sales with countdown data', function () {
    $active = flashProduct([
        'name' => 'منتج عرض نشط',
        'price' => 80000,
        'flash_sale_price' => 50000,
        'flash_sale_ends_at' => now()->addHours(3),
    ]);

    $expired = flashProduct([
        'name' => 'منتج عرض منتهي',
        'price' => 80000,
        'flash_sale_price' => 50000,
        'flash_sale_ends_at' => now()->subHour(),
    ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSee('data-flash-section', false)
        ->assertSee('عروض محدودة')
        ->assertSee('data-flash-countdown', false)
        ->assertSee('data-flash-product-id="' . $active->id . '"', false)
        ->assertSee('data-flash-ends-at="' . $active->flashSaleEndsAtIso() . '"', false)
        ->assertSee('50,000 د.ع')
        ->assertDontSee('data-flash-product-id="' . $expired->id . '"', false);
});

test('the flash sale section is hidden when no flash sale is active', function () {
    flashProduct([
        'price' => 80000,
        'flash_sale_price' => 50000,
        'flash_sale_ends_at' => now()->subMinute(),
    ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertDontSee('data-flash-section', false)
        ->assertDontSee('data-flash-countdown', false);
});

test('the product page shows the flash price and countdown only while active', function () {
    $active = flashProduct([
        'name' => 'منتج صفحة العرض النشط',
        'price' => 100000,
        'flash_sale_price' => 60000,
        'flash_sale_ends_at' => now()->addHours(2),
    ]);

    $this->get(route('products.show', $active))
        ->assertOk()
        ->assertSee('60,000 د.ع')
        ->assertSee('100,000 د.ع')
        ->assertSee('عرض محدود')
        ->assertSee('data-flash-countdown', false)
        ->assertSee('data-flash-ends-at="' . $active->flashSaleEndsAtIso() . '"', false);

    $expired = flashProduct([
        'name' => 'منتج صفحة العرض المنتهي',
        'price' => 100000,
        'flash_sale_price' => 45000,
        'flash_sale_ends_at' => now()->subMinutes(5),
    ]);

    $this->get(route('products.show', $expired))
        ->assertOk()
        ->assertSee('100,000 د.ع')
        ->assertDontSee('45,000 د.ع')
        ->assertDontSee('data-flash-product-id="' . $expired->id . '"', false);
});

test('the cart uses the flash price while active and returns to the regular price after expiry', function () {
    $product = flashProduct([
        'price' => 100000,
        'flash_sale_price' => 60000,
        'flash_sale_ends_at' => now()->addHour(),
    ]);

    $this->post(route('cart.add', $product))->assertRedirect();

    $summary = app(CartService::class)->summary();

    expect((float) $summary['cart'][(string) $product->id]['price'])->toBe(60000.0)
        ->and((float) $summary['subtotal'])->toBe(60000.0);

    // نُقدّم الوقت بعد انتهاء العرض
    $this->travel(2)->hours();

    $summary = app(CartService::class)->summary();

    expect((float) $summary['cart'][(string) $product->id]['price'])->toBe(100000.0)
        ->and((float) $summary['subtotal'])->toBe(100000.0);
});

test('price filters use the active flash sale price', function () {
    flashProduct([
        'name' => 'منتج رخيص بالعرض',
        'price' => 100000,
        'flash_sale_price' => 40000,
        'flash_sale_ends_at' => now()->addHour(),
    ]);

    flashProduct([
        'name' => 'منتج غالي للاختبار',
        'price' => 100000,
    ]);

    $this->get(route('products.index', ['max_price' => 50000]))
        ->assertOk()
        ->assertSee('منتج رخيص بالعرض')
        ->assertDontSee('منتج غالي للاختبار')
        ->assertDontSee('data-flash-section', false);
});
