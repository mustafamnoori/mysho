<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Product;
use App\Models\SeoSetting;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    private const CACHE_KEY = 'sitemap.xml';

    private const CACHE_TTL_HOURS = 6;

    public function index(): Response
    {
        abort_unless(SeoSetting::current()->allowIndexing(), 404);

        $xml = Cache::remember(
            self::CACHE_KEY,
            now()->addHours(self::CACHE_TTL_HOURS),
            fn () => view('seo.sitemap', ['urls' => $this->urls()])->render(),
        );

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * @return array<int, array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function urls(): array
    {
        $urls = [[
            'loc' => route('products.index'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'daily',
            'priority' => '1.0',
        ]];

        foreach (Product::query()->orderBy('id')->get(['id', 'updated_at']) as $product) {
            $urls[] = [
                'loc' => route('products.show', $product),
                'lastmod' => $product->updated_at?->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];
        }

        foreach (Category::query()->orderBy('id')->get(['id', 'updated_at']) as $category) {
            $urls[] = [
                'loc' => route('products.index', ['category' => $category->id]),
                'lastmod' => $category->updated_at?->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.6',
            ];
        }

        foreach (ContentPage::query()->published()->orderBy('sort_order')->orderBy('id')->get(['id', 'slug', 'updated_at']) as $page) {
            $urls[] = [
                'loc' => route('pages.show', $page->slug),
                'lastmod' => $page->updated_at?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.5',
            ];
        }

        return $urls;
    }
}
