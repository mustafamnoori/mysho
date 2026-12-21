<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\SeoSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function seoAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function seoCategory(string $name = 'إلكترونيات'): Category
{
    static $counter = 0;
    $counter++;

    return Category::create([
        'name' => $name,
        'slug' => 'seo-category-' . $counter,
    ]);
}

function seoProduct(array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج SEO رقم ' . $counter,
        'slug' => 'seo-product-' . $counter,
        'description' => 'وصف المنتج التجريبي',
        'price' => 100000,
        'stock' => 10,
    ], $attributes));
}

/**
 * يستخرج جميع عقد JSON-LD من الصفحة ويتحقق من صحة الصياغة.
 *
 * @return array<int, array<string, mixed>>
 */
function seoJsonLdGraph(string $html): array
{
    preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches);

    expect($matches[1])->not->toBeEmpty();

    $nodes = [];

    foreach ($matches[1] as $json) {
        $decoded = json_decode($json, true);

        expect(json_last_error())->toBe(JSON_ERROR_NONE)
            ->and($decoded)->toBeArray()
            ->and($decoded['@context'] ?? null)->toBe('https://schema.org')
            ->and($decoded['@graph'] ?? null)->toBeArray();

        foreach ($decoded['@graph'] as $node) {
            $nodes[] = $node;
        }
    }

    return $nodes;
}

/**
 * @param  array<int, array<string, mixed>>  $graph
 * @return array<int, array<string, mixed>>
 */
function seoNodesOfType(array $graph, string $type): array
{
    return array_values(array_filter(
        $graph,
        fn (array $node) => ($node['@type'] ?? null) === $type
    ));
}

function seoProductAdminPayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'name' => 'منتج إداري للـ SEO',
        'description' => 'وصف المنتج الإداري',
        'category_id' => $category->id,
        'price' => 150000,
        'stock' => 15,
        'is_featured' => 0,
    ], $overrides);
}

test('product page renders complete meta tags and schema.org json-ld with reviews', function () {
    $category = seoCategory('ملابس');
    $product = seoProduct([
        'name' => 'قميص قطني صيفي',
        'category_id' => $category->id,
        'description' => 'قميص قطني خفيف ومريح لفصل الصيف.',
        'price' => 100000,
        'sale_price' => 80000,
        'stock' => 7,
        'images' => ['products/shirt.jpg'],
    ]);
    $reviewer = User::factory()->create(['name' => 'سارة أحمد']);

    Review::create([
        'product_id' => $product->id,
        'user_id' => $reviewer->id,
        'rating' => 5,
        'comment' => 'جودة ممتازة ومريح جداً',
        'is_approved' => true,
    ]);

    $response = $this->get(route('products.show', $product))->assertOk();
    $html = $response->getContent();
    $canonical = route('products.show', $product);

    expect($html)
        ->toContain('<title>قميص قطني صيفي | متجري</title>')
        ->toContain('<meta name="description" content="قميص قطني خفيف ومريح لفصل الصيف.">')
        ->toContain('<meta name="keywords" content="قميص قطني صيفي, ملابس, متجري">')
        ->toContain('<meta name="robots" content="index, follow">')
        ->toContain('<link rel="canonical" href="' . $canonical . '">')
        ->toContain('<meta property="og:type" content="product">')
        ->toContain('<meta property="og:site_name" content="متجري">')
        ->toContain('<meta property="og:locale" content="ar_IQ">')
        ->toContain('<meta property="og:title" content="قميص قطني صيفي | متجري">')
        ->toContain('<meta property="og:description" content="قميص قطني خفيف ومريح لفصل الصيف.">')
        ->toContain('<meta property="og:url" content="' . $canonical . '">')
        ->toContain('<meta property="og:image" content="' . asset('storage/products/shirt.jpg') . '">')
        ->toContain('<meta property="product:price:amount" content="80000.00">')
        ->toContain('<meta property="product:price:currency" content="IQD">')
        ->toContain('<meta property="product:availability" content="in stock">')
        ->toContain('<meta property="product:brand" content="متجري">')
        ->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->toContain('<meta name="twitter:title" content="قميص قطني صيفي | متجري">')
        ->toContain('<meta name="twitter:image" content="' . asset('storage/products/shirt.jpg') . '">');

    $graph = seoJsonLdGraph($html);

    expect(seoNodesOfType($graph, 'OnlineStore'))->toHaveCount(1)
        ->and(seoNodesOfType($graph, 'WebSite'))->toHaveCount(1)
        ->and(seoNodesOfType($graph, 'Product'))->toHaveCount(1)
        ->and(seoNodesOfType($graph, 'BreadcrumbList'))->toHaveCount(1);

    $productNode = seoNodesOfType($graph, 'Product')[0];

    expect($productNode['name'])->toBe('قميص قطني صيفي')
        ->and($productNode['description'])->toBe('قميص قطني خفيف ومريح لفصل الصيف.')
        ->and($productNode['sku'])->toBe('SKU-' . $product->id)
        ->and($productNode['url'])->toBe($canonical)
        ->and($productNode['image'])->toBe([asset('storage/products/shirt.jpg')])
        ->and($productNode['category'])->toBe('ملابس')
        ->and($productNode['offers']['price'])->toEqual(80000.0)
        ->and($productNode['offers']['priceCurrency'])->toBe('IQD')
        ->and($productNode['offers']['availability'])->toBe('https://schema.org/InStock')
        ->and($productNode['offers']['url'])->toBe($canonical)
        ->and($productNode['aggregateRating']['ratingValue'])->toEqual(5.0)
        ->and($productNode['aggregateRating']['reviewCount'])->toBe(1)
        ->and($productNode['review'][0]['author']['name'])->toBe('سارة أحمد')
        ->and($productNode['review'][0]['reviewRating']['ratingValue'])->toBe(5)
        ->and($productNode['review'][0]['reviewBody'])->toBe('جودة ممتازة ومريح جداً');

    $breadcrumb = seoNodesOfType($graph, 'BreadcrumbList')[0];
    $names = array_column($breadcrumb['itemListElement'], 'name');

    expect($names)->toBe(['الرئيسية', 'ملابس', 'قميص قطني صيفي'])
        ->and(array_column($breadcrumb['itemListElement'], 'position'))->toBe([1, 2, 3]);
});

test('product custom meta fields override defaults and out-of-stock product is marked unavailable', function () {
    $product = seoProduct([
        'name' => 'سماعات لاسلكية',
        'description' => 'وصف طويل لا يجب أن يظهر لأن الوصف المخصص موجود.',
        'price' => 55000,
        'stock' => 0,
        'meta_title' => 'سماعات لاسلكية أصلية بسعر مميز | متجري',
        'meta_description' => 'اطلب السماعات اللاسلكية الأصلية الآن مع توصيل سريع لجميع المحافظات.',
        'meta_keywords' => 'سماعات, لاسلكية, بلوتوث',
    ]);

    $html = $this->get(route('products.show', $product))->assertOk()->getContent();

    expect($html)
        ->toContain('<title>سماعات لاسلكية أصلية بسعر مميز | متجري</title>')
        ->toContain('<meta name="description" content="اطلب السماعات اللاسلكية الأصلية الآن مع توصيل سريع لجميع المحافظات.">')
        ->toContain('<meta name="keywords" content="سماعات, لاسلكية, بلوتوث">')
        ->toContain('<meta property="product:availability" content="out of stock">');

    $productNode = seoNodesOfType(seoJsonLdGraph($html), 'Product')[0];

    expect($productNode['offers']['availability'])->toBe('https://schema.org/OutOfStock')
        ->and($productNode['offers']['price'])->toEqual(55000.0)
        ->and($productNode)->not->toHaveKey('aggregateRating')
        ->and($productNode)->not->toHaveKey('review');
});

test('products index page renders collection schema, breadcrumbs, canonical and search noindex', function () {
    SeoSetting::create([
        'allow_indexing' => true,
        'site_name' => 'سوق بغداد',
        'site_title' => 'سوق بغداد | تسوق أونلاين',
        'site_description' => 'وصف المتجر العام لمحركات البحث.',
        'site_keywords' => 'تسوق, بغداد, عروض',
    ]);

    $category = seoCategory('هواتف');
    $product = seoProduct([
        'name' => 'هاتف ذكي',
        'category_id' => $category->id,
        'price' => 400000,
    ]);

    $home = $this->get(route('products.index'))->assertOk()->getContent();
    $homeCanonical = route('products.index');

    expect($home)
        ->toContain('<title>سوق بغداد | تسوق أونلاين</title>')
        ->toContain('<meta name="description" content="وصف المتجر العام لمحركات البحث.">')
        ->toContain('<meta name="keywords" content="تسوق, بغداد, عروض">')
        ->toContain('<link rel="canonical" href="' . $homeCanonical . '">')
        ->toContain('<meta name="robots" content="index, follow">')
        ->toContain('<meta property="og:type" content="website">');

    $homeGraph = seoJsonLdGraph($home);
    $collection = seoNodesOfType($homeGraph, 'CollectionPage')[0];

    expect(seoNodesOfType($homeGraph, 'OnlineStore'))->toHaveCount(1)
        ->and(seoNodesOfType($homeGraph, 'WebSite')[0]['name'])->toBe('سوق بغداد')
        ->and(seoNodesOfType($homeGraph, 'WebSite')[0]['potentialAction']['target']['urlTemplate'])
            ->toContain('search={search_term_string}')
        ->and($collection['url'])->toBe($homeCanonical)
        ->and($collection['mainEntity']['numberOfItems'])->toBe(1)
        ->and($collection['mainEntity']['itemListElement'][0]['url'])->toBe(route('products.show', $product))
        ->and($collection['mainEntity']['itemListElement'][0]['name'])->toBe('هاتف ذكي');

    $categoryHtml = $this->get(route('products.index', ['category' => $category->id]))->assertOk()->getContent();
    $categoryCanonical = route('products.index', ['category' => $category->id]);

    expect($categoryHtml)
        ->toContain('<title>هواتف | سوق بغداد</title>')
        ->toContain('<link rel="canonical" href="' . $categoryCanonical . '">')
        ->toContain('<meta name="robots" content="index, follow">');

    $categoryGraph = seoJsonLdGraph($categoryHtml);
    $categoryBreadcrumbs = seoNodesOfType($categoryGraph, 'BreadcrumbList')[0];

    expect(array_column($categoryBreadcrumbs['itemListElement'], 'name'))->toBe(['الرئيسية', 'هواتف'])
        ->and($categoryBreadcrumbs['itemListElement'][1]['item'])->toBe($categoryCanonical);

    $searchHtml = $this->get(route('products.index', ['search' => 'هاتف']))->assertOk()->getContent();

    expect($searchHtml)
        ->toContain('نتائج البحث عن «هاتف» | سوق بغداد')
        ->toContain('<meta name="robots" content="noindex, follow">');

    $filteredHtml = $this->get(route('products.index', ['featured' => 1]))->assertOk()->getContent();

    expect($filteredHtml)->toContain('<meta name="robots" content="noindex, follow">');
});

test('admin can manage seo settings, upload og image, and changes reflect on storefront', function () {
    Storage::fake('public');

    $admin = seoAdmin();
    $regular = User::factory()->create();

    $this->get(route('admin.settings.seo'))->assertRedirect(route('login'));
    $this->actingAs($regular)->get(route('admin.settings.seo'))->assertForbidden();
    $this->actingAs($regular)->put(route('admin.settings.seo.update'), [])->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.settings.seo'))
        ->assertOk()
        ->assertSee('تحسين محركات البحث')
        ->assertSee('اسم المتجر')
        ->assertSee('عنوان الموقع الرئيسي');

    $image = UploadedFile::fake()->image('og-cover.jpg', 1200, 630);

    $this->actingAs($admin)
        ->put(route('admin.settings.seo.update'), [
            'allow_indexing' => '1',
            'site_name' => 'متجر النخبة',
            'site_title' => 'متجر النخبة | كل ما تحتاجه',
            'site_description' => 'وجهتك الأولى للتسوق الإلكتروني.',
            'site_keywords' => 'متجر النخبة, تسوق, عروض',
            'og_image' => $image,
            'twitter_handle' => 'eliteshop',
            'google_site_verification' => 'google-verify-123',
        ])
        ->assertRedirect()
        ->assertSessionHas('success')
        ->assertSessionHasNoErrors();

    $setting = SeoSetting::query()->firstOrFail();

    expect($setting->site_name)->toBe('متجر النخبة')
        ->and($setting->site_title)->toBe('متجر النخبة | كل ما تحتاجه')
        ->and($setting->site_description)->toBe('وجهتك الأولى للتسوق الإلكتروني.')
        ->and($setting->site_keywords)->toBe('متجر النخبة, تسوق, عروض')
        ->and($setting->twitter_handle)->toBe('eliteshop')
        ->and($setting->google_site_verification)->toBe('google-verify-123')
        ->and($setting->allow_indexing)->toBeTrue()
        ->and($setting->og_image)->toStartWith('seo/');

    Storage::disk('public')->assertExists($setting->og_image);

    $oldImage = $setting->og_image;
    $product = seoProduct();
    $productHtml = $this->get(route('products.show', $product))->assertOk()->getContent();

    expect($productHtml)
        ->toContain('<meta property="og:site_name" content="متجر النخبة">')
        ->toContain('<meta name="twitter:site" content="@eliteshop">')
        ->toContain('<meta name="google-site-verification" content="google-verify-123">')
        ->toContain('<meta property="og:image" content="' . asset('storage/' . $oldImage) . '">')
        ->toContain('<meta name="robots" content="index, follow">');

    $homeHtml = $this->get(route('products.index'))->assertOk()->getContent();
    expect($homeHtml)
        ->toContain('<title>متجر النخبة | كل ما تحتاجه</title>')
        ->toContain('<meta name="description" content="وجهتك الأولى للتسوق الإلكتروني.">');

    // استبدال الصورة يحذف القديمة ويحفظ الجديدة
    $newImage = UploadedFile::fake()->image('og-cover-2.png', 1200, 630);
    $this->actingAs($admin)
        ->put(route('admin.settings.seo.update'), [
            'allow_indexing' => '0',
            'site_name' => 'متجر النخبة',
            'site_title' => 'متجر النخبة | كل ما تحتاجه',
            'site_description' => 'وجهتك الأولى للتسوق الإلكتروني.',
            'site_keywords' => 'متجر النخبة, تسوق, عروض',
            'og_image' => $newImage,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $setting->refresh();
    Storage::disk('public')->assertMissing($oldImage);
    Storage::disk('public')->assertExists($setting->og_image);

    // عند تعطيل الفهرسة تصبح كل الصفحات العامة noindex, nofollow
    $noindexHtml = $this->get(route('products.show', $product))->assertOk()->getContent();
    expect($noindexHtml)->toContain('<meta name="robots" content="noindex, nofollow">');

    // إعادة التعيين تحذف الإعدادات والصورة وتعيد الافتراضي
    $currentImage = $setting->og_image;
    $this->actingAs($admin)
        ->delete(route('admin.settings.seo.reset'))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(SeoSetting::query()->count())->toBe(0)
        ->and(SeoSetting::current()->site_title)->toBe('متجري | أحدث صيحات الموضة');
    Storage::disk('public')->assertMissing($currentImage);

    $defaultsHtml = $this->get(route('products.index'))->assertOk()->getContent();
    expect($defaultsHtml)
        ->toContain('<title>متجري | أحدث صيحات الموضة</title>')
        ->toContain('<meta name="robots" content="index, follow">');
});

test('seo settings update validates required fields and image type', function () {
    $admin = seoAdmin();

    $this->actingAs($admin)
        ->from(route('admin.settings.seo'))
        ->put(route('admin.settings.seo.update'), [
            'site_name' => '',
            'site_title' => '',
            'og_image' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
            'twitter_handle' => str_repeat('a', 51),
            'google_site_verification' => str_repeat('b', 256),
        ])
        ->assertRedirect(route('admin.settings.seo'))
        ->assertSessionHasErrors(['site_name', 'site_title', 'og_image', 'twitter_handle', 'google_site_verification']);

    expect(SeoSetting::query()->count())->toBe(0);
});

test('admin product forms save seo fields and validate their limits', function () {
    $admin = seoAdmin();
    $category = seoCategory();

    $this->actingAs($admin)
        ->get(route('admin.products.create'))
        ->assertOk()
        ->assertSee('name="meta_title"', false)
        ->assertSee('name="meta_description"', false)
        ->assertSee('name="meta_keywords"', false);

    $this->actingAs($admin)
        ->post(route('admin.products.store'), seoProductAdminPayload($category, [
            'meta_title' => 'عنوان مخصص للمنتج',
            'meta_description' => 'وصف مخصص للمنتج يظهر في نتائج البحث.',
            'meta_keywords' => 'منتج, مخصص, SEO',
        ]))
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHasNoErrors();

    $product = Product::query()->latest('id')->firstOrFail();

    expect($product->meta_title)->toBe('عنوان مخصص للمنتج')
        ->and($product->meta_description)->toBe('وصف مخصص للمنتج يظهر في نتائج البحث.')
        ->and($product->meta_keywords)->toBe('منتج, مخصص, SEO');

    $this->actingAs($admin)
        ->get(route('admin.products.edit', $product))
        ->assertOk()
        ->assertSee('value="عنوان مخصص للمنتج"', false)
        ->assertSee('وصف مخصص للمنتج يظهر في نتائج البحث.');

    $this->actingAs($admin)
        ->put(route('admin.products.update', $product), seoProductAdminPayload($category, [
            'name' => $product->name,
            'meta_title' => 'عنوان محدّث',
            'meta_description' => 'وصف محدّث',
            'meta_keywords' => '',
        ]))
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHasNoErrors();

    $product->refresh();

    expect($product->meta_title)->toBe('عنوان محدّث')
        ->and($product->meta_description)->toBe('وصف محدّث')
        ->and($product->meta_keywords)->toBeNull();

    $showHtml = $this->get(route('products.show', $product))->assertOk()->getContent();
    expect($showHtml)
        ->toContain('<title>عنوان محدّث</title>')
        ->toContain('<meta name="description" content="وصف محدّث">');

    $this->actingAs($admin)
        ->from(route('admin.products.create'))
        ->post(route('admin.products.store'), seoProductAdminPayload($category, [
            'name' => 'منتج بحقول SEO طويلة',
            'meta_title' => str_repeat('ع', 256),
            'meta_description' => str_repeat('و', 501),
            'meta_keywords' => str_repeat('ك', 501),
        ]))
        ->assertRedirect(route('admin.products.create'))
        ->assertSessionHasErrors(['meta_title', 'meta_description', 'meta_keywords']);

    $this->actingAs($admin)
        ->from(route('admin.products.create'))
        ->post(route('admin.products.store'), seoProductAdminPayload($category, [
            'name' => 'منتج بحقول SEO طويلة',
            'meta_title' => str_repeat('ع', 256),
        ]))
        ->assertRedirect(route('admin.products.create'))
        ->assertSessionHasErrors(['meta_title']);
});

test('json-ld escapes dangerous product content safely', function () {
    $maliciousName = 'قميص </script><script>alert("xss")</script> & "مميز"';
    $maliciousDescription = 'وصف يحتوي </script><script>alert(1)</script> وعلامات "اقتباس".';

    $product = seoProduct([
        'name' => $maliciousName,
        'description' => $maliciousDescription,
        'meta_description' => $maliciousDescription,
    ]);

    $html = $this->get(route('products.show', $product))->assertOk()->getContent();

    expect($html)->not->toContain('</script><script>alert');

    $graph = seoJsonLdGraph($html);
    $productNode = seoNodesOfType($graph, 'Product')[0];

    expect($productNode['name'])->toBe($maliciousName)
        ->and($productNode['description'])->toBe($maliciousDescription);

    // الصفحة تعرض المحتوى مهروباً في HTML
    expect($html)->toContain(e($maliciousName));
});

test('storefront pages keep titles and private pages are noindex by default', function () {
    $html = $this->get(route('cart.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('<title>سلة المشتريات | متجري</title>')
        ->toContain('<meta name="robots" content="noindex, follow">')
        ->toContain('<meta name="description" content="' . SeoSetting::defaults()['site_description'] . '">')
        ->toContain('<link rel="canonical" href="' . route('cart.index') . '">');

    $graph = seoJsonLdGraph($html);

    expect(seoNodesOfType($graph, 'OnlineStore'))->toHaveCount(1)
        ->and(seoNodesOfType($graph, 'WebSite'))->toHaveCount(1);
});
