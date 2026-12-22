<?php

use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Product;
use App\Models\SeoSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('sitemap includes homepage products categories and published pages only', function () {
    $category = Category::create([
        'name' => 'إلكترونيات السايت ماب',
        'slug' => 'sitemap-category',
    ]);

    $product = Product::create([
        'name' => 'منتج خريطة الموقع',
        'slug' => 'sitemap-product',
        'description' => 'وصف المنتج',
        'price' => 50000,
        'stock' => 8,
    ]);

    ContentPage::create([
        'slug' => 'sitemap-visible-page',
        'title' => 'صفحة ظاهرة في الخريطة',
        'content' => 'محتوى',
        'is_published' => true,
        'show_in_footer' => true,
        'sort_order' => 30,
    ]);

    ContentPage::create([
        'slug' => 'sitemap-hidden-page',
        'title' => 'صفحة مخفية في الخريطة',
        'content' => 'محتوى',
        'is_published' => false,
        'show_in_footer' => true,
        'sort_order' => 31,
    ]);

    $response = $this->get('/sitemap.xml')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('application/xml');

    $xml = $response->getContent();

    expect($xml)
        ->toContain('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">')
        ->toContain('<loc>' . route('products.index') . '</loc>')
        ->toContain('<loc>' . route('products.show', $product) . '</loc>')
        ->toContain('<loc>' . route('products.index', ['category' => $category->id]) . '</loc>')
        ->toContain('<loc>' . route('pages.show', 'about') . '</loc>')
        ->toContain('<loc>' . route('pages.show', 'sitemap-visible-page') . '</loc>')
        ->not->toContain('sitemap-hidden-page');

    $parsed = simplexml_load_string($xml);

    expect($parsed)->not->toBeFalse()
        ->and($parsed->url)->not->toBeEmpty();
});

test('sitemap cache is invalidated when products and pages change', function () {
    $first = $this->get('/sitemap.xml')->assertOk()->getContent();

    $product = Product::create([
        'name' => 'منتج جديد بعد الكاش',
        'slug' => 'sitemap-cached-product',
        'description' => 'وصف',
        'price' => 25000,
        'stock' => 5,
    ]);

    expect($first)->not->toContain('<loc>' . route('products.show', $product) . '</loc>');

    $second = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($second)->toContain('<loc>' . route('products.show', $product) . '</loc>');

    ContentPage::create([
        'slug' => 'sitemap-new-page',
        'title' => 'صفحة جديدة بعد الكاش',
        'content' => 'محتوى',
        'is_published' => true,
        'show_in_footer' => false,
        'sort_order' => 32,
    ]);

    $third = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($third)->toContain('<loc>' . route('pages.show', 'sitemap-new-page') . '</loc>');
});

test('robots.txt is dynamic and disallows private paths while pointing to sitemap', function () {
    $response = $this->get('/robots.txt')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/plain');

    $content = $response->getContent();
    $lines = preg_split('/\r\n|\r|\n/', trim($content));

    expect($content)
        ->toContain('User-agent: *')
        ->toContain('Allow: /')
        ->toContain('Disallow: /cart')
        ->toContain('Disallow: /checkout')
        ->toContain('Disallow: /admin')
        ->toContain('Disallow: /my-orders')
        ->toContain('Sitemap: ' . url('/sitemap.xml'));

    expect($lines)
        ->not->toContain('Disallow: /')
        ->not->toContain('Disallow: /about');
});

test('disabling indexing returns 404 for sitemap and blocks all crawling in robots.txt', function () {
    SeoSetting::query()->delete();
    SeoSetting::create(array_merge(SeoSetting::defaults(), [
        'allow_indexing' => false,
    ]));

    $this->get('/sitemap.xml')->assertNotFound();

    $robots = $this->get('/robots.txt')->assertOk()->getContent();

    expect(trim($robots))->toBe("User-agent: *\nDisallow: /");
});
