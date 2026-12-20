<?php

use App\Models\Product;

function recentProduct(array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج مشاهدة ' . $counter,
        'slug' => 'recent-product-' . $counter,
        'price' => 100,
        'stock' => 10,
    ], $attributes));
}

test('the first viewed product does not show the recently viewed strip', function () {
    $product = recentProduct();

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertDontSee('data-recently-viewed', false);

    expect(session('recently_viewed'))->toBe([$product->id]);
});

test('previously viewed products appear on the next product page without the current one', function () {
    $first = recentProduct(['name' => 'منتج أول مشاهد']);
    $second = recentProduct(['name' => 'منتج ثانٍ مشاهد']);

    $this->get(route('products.show', $first))->assertOk();

    $response = $this->get(route('products.show', $second))->assertOk();

    $response->assertSee('data-recently-viewed', false)
        ->assertSee('data-recent-product-id="' . $first->id . '"', false)
        ->assertDontSee('data-recent-product-id="' . $second->id . '"', false);

    expect(session('recently_viewed'))->toBe([$second->id, $first->id]);
});

test('revisiting a product moves it to the front without duplicates', function () {
    $first = recentProduct();
    $second = recentProduct();

    $this->get(route('products.show', $first));
    $this->get(route('products.show', $second));
    $this->get(route('products.show', $first));

    expect(session('recently_viewed'))->toBe([$first->id, $second->id]);
});

test('the history keeps only the twelve most recent products', function () {
    $previous = collect(range(1, 12))
        ->map(fn ($index) => recentProduct(['name' => 'منتج رقم ' . $index]));

    $newest = recentProduct(['name' => 'أحدث منتج']);

    $this->withSession(['recently_viewed' => $previous->pluck('id')->all()])
        ->get(route('products.show', $newest))
        ->assertOk();

    $history = session('recently_viewed');

    expect($history)->toHaveCount(12);
    expect($history[0])->toBe($newest->id);
    expect($history)->not->toContain($previous->last()->id);
});

test('the strip displays at most ten previous products', function () {
    $previous = collect(range(1, 12))
        ->map(fn ($index) => recentProduct(['name' => 'منتج شريط ' . $index]));

    $response = $this->withSession(['recently_viewed' => $previous->pluck('id')->all()])
        ->get(route('products.show', recentProduct()))
        ->assertOk();

    expect(substr_count($response->getContent(), 'data-recent-item'))->toBe(10);
});

test('a deleted product disappears from the recently viewed strip', function () {
    $deleted = recentProduct(['name' => 'منتج سيُحذف']);
    $other = recentProduct(['name' => 'منتج بديل']);

    $this->get(route('products.show', $deleted))->assertOk();

    $deleted->delete();

    $this->get(route('products.show', $other))
        ->assertOk()
        ->assertDontSee('data-recent-product-id="' . $deleted->id . '"', false);
});
