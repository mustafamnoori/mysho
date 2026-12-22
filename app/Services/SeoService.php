<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Product;
use App\Models\SeoSetting;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * بناء وسوم تحسين محركات البحث (Meta tags) وبيانات Schema.org المنظّمة
 * لصفحات المتجر والمنتجات مع القيم الافتراضية القادمة من إعدادات SEO.
 */
class SeoService
{
    private ?SeoSetting $settings = null;

    public function settings(): SeoSetting
    {
        return $this->settings ??= SeoSetting::current();
    }

    public function forgetSettings(): void
    {
        $this->settings = null;
    }

    /**
     * بيانات SEO الافتراضية للصفحات العامة (السلة، الحساب، صفحات الدخول...).
     *
     * @return array<string, mixed>
     */
    public function forDefaults(?string $title = null): array
    {
        $settings = $this->settings();
        $siteName = $this->siteName($settings);
        $pageTitle = filled($title) ? trim((string) $title) : ($settings->site_title ?: $siteName);
        $description = (string) ($settings->site_description ?? '');
        $canonical = request()->isMethod('get') ? url()->current() : null;
        $noindex = request()->routeIs(
            'cart.*', 'checkout.*', 'wishlist.*', 'profile.*', 'addresses.*',
            'customer.orders.*', 'orders.invoice', 'loyalty.index', 'referrals.index',
            'gift-cards.index', 'gift-cards.store', 'login', 'register', 'password.*',
            'dashboard', 'referrals.join', 'admin.*',
        );

        return $this->build(
            title: $pageTitle,
            description: $description,
            keywords: (string) ($settings->site_keywords ?? ''),
            canonical: $canonical,
            robots: $this->robots($settings, ! $noindex),
            images: [$this->settingImage($settings)],
            jsonLd: [
                $this->organizationSchema($settings),
                $this->websiteSchema($settings),
            ],
        );
    }

    /**
     * بيانات SEO لصفحة المنتجات الرئيسية / التصنيفات / البحث والفلاتر.
     *
     * @return array<string, mixed>
     */
    public function forProductsIndex(
        Request $request,
        ?Category $currentCategory,
        bool $isHome,
        LengthAwarePaginator $products,
    ): array {
        $settings = $this->settings();
        $siteName = $this->siteName($settings);
        $search = trim((string) $request->query('search', ''));
        $page = max(1, (int) $request->query('page', 1));
        $hasFilters = $request->filled('min_price')
            || $request->filled('max_price')
            || $request->filled('size')
            || $request->filled('color')
            || $request->filled('featured')
            || $request->filled('best_sellers');

        $baseParams = $currentCategory ? ['category' => $currentCategory->id] : [];
        $canonical = route('products.index', $baseParams);

        if ($search === '' && ! $hasFilters && $page > 1) {
            $canonical = route('products.index', $baseParams + ['page' => $page]);
        }

        if ($search !== '') {
            $title = 'نتائج البحث عن «' . Str::limit($search, 50) . '» | ' . $siteName;
            $description = 'تصفح نتائج البحث عن «' . Str::limit($search, 70) . '» في ' . $siteName
                . ' واكتشف أفضل المنتجات بأسعار مناسبة وتوصيل سريع.';
            $keywords = implode(', ', array_filter([$search, $settings->site_keywords]));
        } elseif ($currentCategory) {
            $categoryName = $currentCategory->name;
            $title = $categoryName . ' | ' . $siteName;
            $baseDescription = 'تسوق ' . $categoryName . ' أونلاين من ' . $siteName
                . ' مع تشكيلة واسعة وأسعار مناسبة وتوصيل سريع. '
                . (string) ($settings->site_description ?? '');
            $description = Str::limit(preg_replace('/\s+/u', ' ', trim($baseDescription)), 160);
            $keywords = implode(', ', array_filter([$categoryName, $settings->site_keywords]));
        } elseif ($request->filled('featured')) {
            $title = 'المنتجات المميزة | ' . $siteName;
            $description = 'تشكيلة مختارة من المنتجات المميزة في ' . $siteName
                . ' بأحدث الصيحات وأفضل الأسعار.';
            $keywords = implode(', ', array_filter(['منتجات مميزة', $settings->site_keywords]));
        } elseif ($request->filled('best_sellers')) {
            $title = 'الأكثر مبيعاً | ' . $siteName;
            $description = 'اكتشف المنتجات الأكثر مبيعاً وطلباً من عملاء ' . $siteName . '.';
            $keywords = implode(', ', array_filter(['الأكثر مبيعاً', $settings->site_keywords]));
        } elseif ($hasFilters) {
            $title = 'المنتجات | ' . $siteName;
            $description = (string) ($settings->site_description ?? '');
            $keywords = (string) ($settings->site_keywords ?? '');
        } elseif ($isHome) {
            $title = $settings->site_title ?: $siteName;
            $description = (string) ($settings->site_description ?? '');
            $keywords = (string) ($settings->site_keywords ?? '');
        } else {
            $title = 'المنتجات | ' . $siteName;
            $description = (string) ($settings->site_description ?? '');
            $keywords = (string) ($settings->site_keywords ?? '');
        }

        $allowIndex = $search === '' && ! $hasFilters;

        $categoryTrail = $currentCategory ? $this->categoryTrail($currentCategory) : [];
        $breadcrumbs = [
            ['name' => 'الرئيسية', 'url' => route('products.index')],
        ];

        foreach ($categoryTrail as $category) {
            $breadcrumbs[] = [
                'name' => $category->name,
                'url' => route('products.index', ['category' => $category->id]),
            ];
        }

        $itemList = $products->getCollection()->values()->map(function (Product $product, int $index) use ($products) {
            return [
                '@type' => 'ListItem',
                'position' => (int) $products->firstItem() + $index,
                'url' => route('products.show', $product),
                'name' => $product->name,
            ];
        })->all();

        $collectionSchema = $this->clean([
            '@type' => 'CollectionPage',
            '@id' => $canonical . '#webpage',
            'name' => $title,
            'description' => $description,
            'url' => $canonical,
            'inLanguage' => 'ar-IQ',
            'isPartOf' => ['@id' => url('/') . '#website'],
            'about' => $currentCategory ? ['@type' => 'Thing', 'name' => $currentCategory->name] : null,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $products->total(),
                'itemListElement' => $itemList,
            ],
        ]);

        $jsonLd = [
            $this->organizationSchema($settings),
            $this->websiteSchema($settings),
            $collectionSchema,
        ];

        if (count($breadcrumbs) > 1) {
            $jsonLd[] = $this->breadcrumbSchema($canonical . '#breadcrumb', $breadcrumbs);
        }

        return $this->build(
            title: $title,
            description: $description,
            keywords: $keywords,
            canonical: $canonical,
            robots: $this->robots($settings, $allowIndex),
            images: [$this->settingImage($settings)],
            jsonLd: $jsonLd,
        );
    }

    /**
     * بيانات SEO وصفحة Schema.org الكاملة لصفحة منتج محدد.
     *
     * @param  Collection<int, \App\Models\Review>  $reviews
     * @return array<string, mixed>
     */
    public function forProduct(
        Product $product,
        float $averageRating,
        int $ratingCount,
        Collection $reviews,
    ): array {
        $settings = $this->settings();
        $siteName = $this->siteName($settings);
        $canonical = route('products.show', $product);

        $metaTitle = trim((string) ($product->meta_title ?? ''));
        $metaDescription = trim((string) ($product->meta_description ?? ''));
        $metaKeywords = trim((string) ($product->meta_keywords ?? ''));

        $title = $metaTitle !== '' ? $metaTitle : ($product->name . ' | ' . $siteName);

        $description = $metaDescription;
        if ($description === '') {
            $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $product->description)) ?? '');
            $description = $plain !== ''
                ? Str::limit($plain, 160)
                : ($product->name . ' متوفر الآن للطلب أونلاين من ' . $siteName . ' مع توصيل سريع لجميع المحافظات.');
        }

        $keywords = $metaKeywords !== ''
            ? $metaKeywords
            : implode(', ', array_filter([$product->name, $product->category?->name, $siteName]));

        $productImages = array_values(array_filter(array_map(
            fn (string $image) => asset('storage/' . $image),
            is_array($product->images) ? $product->images : []
        )));

        $images = $productImages !== [] ? $productImages : [$this->settingImage($settings)];
        $primaryImage = $images[0] ?? null;

        $availability = $product->available_stock > 0
            ? 'https://schema.org/InStock'
            : 'https://schema.org/OutOfStock';

        $productSchema = $this->clean([
            '@type' => 'Product',
            '@id' => $canonical . '#product',
            'name' => $product->name,
            'description' => $description,
            'sku' => 'SKU-' . $product->id,
            'url' => $canonical,
            'image' => $productImages !== [] ? $productImages : null,
            'category' => $product->category?->name,
            'brand' => ['@type' => 'Brand', 'name' => $siteName],
            'offers' => [
                '@type' => 'Offer',
                'url' => $canonical,
                'price' => round((float) $product->final_price, 2),
                'priceCurrency' => 'IQD',
                'availability' => $availability,
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@type' => 'Organization', 'name' => $siteName],
                'priceValidUntil' => ($product->flash_sale_active && $product->flash_sale_ends_at)
                    ? $product->flash_sale_ends_at->toDateString()
                    : null,
            ],
            'aggregateRating' => $ratingCount > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => round($averageRating, 1),
                'reviewCount' => $ratingCount,
                'bestRating' => 5,
                'worstRating' => 1,
            ] : null,
            'review' => $ratingCount > 0 ? $this->reviewSchemas($reviews) : null,
        ]);

        $breadcrumbs = [
            ['name' => 'الرئيسية', 'url' => route('products.index')],
        ];

        foreach ($this->categoryTrail($product->category) as $category) {
            $breadcrumbs[] = [
                'name' => $category->name,
                'url' => route('products.index', ['category' => $category->id]),
            ];
        }

        $breadcrumbs[] = [
            'name' => $product->name,
            'url' => $canonical,
        ];

        $jsonLd = [
            $this->organizationSchema($settings),
            $this->websiteSchema($settings),
            $productSchema,
            $this->breadcrumbSchema($canonical . '#breadcrumb', $breadcrumbs),
        ];

        return $this->build(
            title: $title,
            description: $description,
            keywords: $keywords,
            canonical: $canonical,
            robots: $this->robots($settings, true),
            images: $images,
            jsonLd: $jsonLd,
            ogType: 'product',
            productMeta: [
                'price' => round((float) $product->final_price, 2),
                'currency' => 'IQD',
                'availability' => $product->available_stock > 0 ? 'in stock' : 'out of stock',
                'brand' => $siteName,
            ],
        );
    }

    /**
     * بيانات SEO وSchema لصفحات المحتوى (من نحن، اتصل بنا، الأسئلة الشائعة، السياسات...).
     *
     * @param  Collection<int, \App\Models\Faq>|null  $faqs
     * @return array<string, mixed>
     */
    public function forPage(ContentPage $page, ?Collection $faqs = null): array
    {
        $settings = $this->settings();
        $siteName = $this->siteName($settings);
        $canonical = route('pages.show', $page->slug);

        $metaTitle = trim((string) ($page->meta_title ?? ''));
        $title = $metaTitle !== '' ? $metaTitle : ($page->title . ' | ' . $siteName);

        $metaDescription = trim((string) ($page->meta_description ?? ''));
        $description = $metaDescription !== ''
            ? $metaDescription
            : ($page->excerpt(160) ?: $page->title . ' | ' . $siteName);

        $keywords = implode(', ', array_filter([$page->title, $settings->site_keywords]));

        $schemaType = match ($page->slug) {
            'about' => 'AboutPage',
            'contact' => 'ContactPage',
            'faq' => 'FAQPage',
            default => 'WebPage',
        };

        $mainEntity = null;

        if ($page->slug === 'faq' && $faqs !== null && $faqs->isNotEmpty()) {
            $mainEntity = $faqs->values()->map(function ($faq) {
                return [
                    '@type' => 'Question',
                    'name' => trim((string) $faq->question),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => trim(strip_tags((string) $faq->answer)),
                    ],
                ];
            })->all();
        }

        $pageSchema = $this->clean([
            '@type' => $schemaType,
            '@id' => $canonical . '#webpage',
            'name' => $page->title,
            'description' => $description,
            'url' => $canonical,
            'inLanguage' => 'ar-IQ',
            'isPartOf' => ['@id' => url('/') . '#website'],
            'publisher' => ['@id' => url('/') . '#organization'],
            'mainEntity' => $mainEntity,
        ]);

        $breadcrumbs = [
            ['name' => 'الرئيسية', 'url' => route('products.index')],
            ['name' => $page->title, 'url' => $canonical],
        ];

        $jsonLd = [
            $this->organizationSchema($settings),
            $this->websiteSchema($settings),
            $pageSchema,
            $this->breadcrumbSchema($canonical . '#breadcrumb', $breadcrumbs),
        ];

        return $this->build(
            title: $title,
            description: $description,
            keywords: $keywords,
            canonical: $canonical,
            robots: $this->robots($settings, true),
            images: [$this->settingImage($settings)],
            jsonLd: $jsonLd,
        );
    }

    /**
     * @param  array<int, string|null>  $images
     * @param  array<int, array<string, mixed>>  $jsonLd
     * @param  array<string, mixed>|null  $productMeta
     * @return array<string, mixed>
     */
    private function build(
        string $title,
        string $description,
        string $keywords,
        ?string $canonical,
        string $robots,
        array $images = [],
        array $jsonLd = [],
        string $ogType = 'website',
        ?array $productMeta = null,
    ): array {
        $settings = $this->settings();
        $image = $images[0] ?? null;
        $handle = trim((string) ($settings->twitter_handle ?? ''));

        if ($handle !== '' && ! str_starts_with($handle, '@')) {
            $handle = '@' . $handle;
        }

        $og = [
            'type' => $ogType,
            'site_name' => $this->siteName($settings),
            'locale' => 'ar_IQ',
            'title' => $title,
            'description' => $description,
            'url' => $canonical,
            'image' => $image,
        ];

        if ($productMeta) {
            $og = array_merge($og, $productMeta);
        }

        $twitter = [
            'card' => $image ? 'summary_large_image' : 'summary',
            'site' => $handle !== '' ? $handle : null,
            'title' => $title,
            'description' => $description,
            'image' => $image,
        ];

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical' => $canonical,
            'robots' => $robots,
            'og' => $og,
            'twitter' => $twitter,
            'verification' => filled($settings->google_site_verification)
                ? (string) $settings->google_site_verification
                : null,
            'json_ld' => array_values(array_filter($jsonLd)),
        ];
    }

    private function robots(SeoSetting $settings, bool $allowIndex): string
    {
        if (! $settings->allowIndexing()) {
            return 'noindex, nofollow';
        }

        return $allowIndex ? 'index, follow' : 'noindex, follow';
    }

    private function siteName(SeoSetting $settings): string
    {
        return filled($settings->site_name) ? (string) $settings->site_name : 'متجري';
    }

    /**
     * رابط صورة المشاركة المحفوظة في الإعدادات.
     */
    public function settingImage(SeoSetting $settings): ?string
    {
        $path = trim((string) ($settings->og_image ?? ''));

        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    /**
     * سلسلة التصنيفات من الجذر إلى التصنيف الحالي.
     *
     * @return array<int, Category>
     */
    private function categoryTrail(?Category $category): array
    {
        $trail = [];
        $current = $category;
        $guard = 0;

        while ($current && $guard < 10) {
            array_unshift($trail, $current);
            $current = $current->parent;
            $guard++;
        }

        return $trail;
    }

    /**
     * @param  Collection<int, \App\Models\Review>  $reviews
     * @return array<int, array<string, mixed>>
     */
    private function reviewSchemas(Collection $reviews): array
    {
        return $reviews->take(5)->map(function ($review) {
            $comment = trim((string) ($review->comment ?? ''));

            return $this->clean([
                '@type' => 'Review',
                'author' => [
                    '@type' => 'Person',
                    'name' => $review->user?->name ?: 'عميل',
                ],
                'datePublished' => $review->created_at?->toDateString(),
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => (int) $review->rating,
                    'bestRating' => 5,
                    'worstRating' => 1,
                ],
                'reviewBody' => $comment !== '' ? Str::limit($comment, 500) : null,
            ]);
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function organizationSchema(SeoSetting $settings): array
    {
        $siteName = $this->siteName($settings);
        $image = $this->settingImage($settings);
        $handle = trim((string) ($settings->twitter_handle ?? ''));
        $sameAs = array_values(array_filter([
            $handle !== '' ? 'https://twitter.com/' . ltrim($handle, '@') : null,
            trim((string) ($settings->social_facebook ?? '')) ?: null,
            trim((string) ($settings->social_instagram ?? '')) ?: null,
            trim((string) ($settings->social_tiktok ?? '')) ?: null,
        ]));
        $phone = trim((string) ($settings->contact_phone ?? ''));
        $email = trim((string) ($settings->contact_email ?? ''));
        $contactPoint = ($phone !== '' || $email !== '') ? [[
            '@type' => 'ContactPoint',
            'contactType' => 'customer service',
            'telephone' => $phone !== '' ? $phone : null,
            'email' => $email !== '' ? $email : null,
            'availableLanguage' => ['Arabic'],
        ]] : null;

        return $this->clean([
            '@type' => 'OnlineStore',
            '@id' => url('/') . '#organization',
            'name' => $siteName,
            'url' => url('/'),
            'description' => $settings->site_description,
            'image' => $image,
            'logo' => $image,
            'currenciesAccepted' => 'IQD',
            'paymentAccepted' => 'الدفع عند الاستلام',
            'areaServed' => ['@type' => 'Country', 'name' => 'العراق'],
            'sameAs' => $sameAs !== [] ? $sameAs : null,
            'contactPoint' => $contactPoint,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function websiteSchema(SeoSetting $settings): array
    {
        return $this->clean([
            '@type' => 'WebSite',
            '@id' => url('/') . '#website',
            'url' => url('/'),
            'name' => $this->siteName($settings),
            'description' => $settings->site_description,
            'inLanguage' => 'ar-IQ',
            'publisher' => ['@id' => url('/') . '#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('products.index') . '?search={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ]);
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    private function breadcrumbSchema(string $id, array $items): array
    {
        return $this->clean([
            '@type' => 'BreadcrumbList',
            '@id' => $id,
            'itemListElement' => collect($items)->values()->map(fn (array $item, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ])->all(),
        ]);
    }

    /**
     * إزالة القيم الفارغة من مصفوفة Schema مع الإبقاء على القيم الرقمية الصفرية.
     *
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    private function clean(array $data): array
    {
        foreach ($data as $key => $value) {
            if ($value === null || $value === '') {
                unset($data[$key]);

                continue;
            }

            if (is_array($value)) {
                $value = $this->clean($value);

                if ($value === []) {
                    unset($data[$key]);
                } else {
                    $data[$key] = $value;
                }
            }
        }

        return $data;
    }
}
