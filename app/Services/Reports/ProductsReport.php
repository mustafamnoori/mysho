<?php

namespace App\Services\Reports;

use App\Models\Product;
use App\Models\WhatsAppSetting;

class ProductsReport extends Report
{
    /** @var array<int, array<string, mixed>>|null */
    private ?array $rowsCache = null;

    public function title(): string
    {
        return 'تقرير المنتجات';
    }

    public function sheetName(): string
    {
        return 'المنتجات';
    }

    public function fileName(): string
    {
        return 'products-report';
    }

    public function orientation(): string
    {
        return 'L';
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'اسم المنتج', 'type' => 'text', 'width' => 28],
            ['key' => 'category', 'label' => 'التصنيف', 'type' => 'text', 'width' => 16],
            ['key' => 'price', 'label' => 'السعر الأساسي', 'type' => 'money', 'width' => 14],
            ['key' => 'sale_price', 'label' => 'سعر التخفيض', 'type' => 'money', 'width' => 14],
            ['key' => 'flash_sale_price', 'label' => 'سعر العرض المحدود', 'type' => 'money', 'width' => 17],
            ['key' => 'final_price', 'label' => 'السعر النهائي', 'type' => 'money', 'width' => 14],
            ['key' => 'stock', 'label' => 'المخزون', 'type' => 'int', 'width' => 9],
            ['key' => 'variants', 'label' => 'المتغيرات', 'type' => 'int', 'width' => 10],
            ['key' => 'rating', 'label' => 'التقييم', 'type' => 'rating', 'width' => 9],
            ['key' => 'featured', 'label' => 'مميز', 'type' => 'text', 'width' => 8],
            ['key' => 'created_at', 'label' => 'تاريخ الإضافة', 'type' => 'text', 'width' => 13],
        ];
    }

    public function rows(array $filters = []): array
    {
        if ($this->rowsCache !== null) {
            return $this->rowsCache;
        }

        return $this->rowsCache = Product::query()
            ->with('category')
            ->withCount('variants')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews as reviews_count')
            ->orderBy('id')
            ->get()
            ->map(fn (Product $product) => [
                'name' => $product->name,
                'category' => $product->category?->name ?? 'غير محدد',
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price !== null ? (float) $product->sale_price : null,
                'flash_sale_price' => $product->flash_sale_active ? (float) $product->flash_sale_price : null,
                'final_price' => (float) $product->final_price,
                'stock' => (int) $product->stock,
                'variants' => (int) ($product->variants_count ?? 0),
                'rating' => $product->average_rating,
                'featured' => $product->is_featured ? 'نعم' : 'لا',
                'created_at' => $product->created_at?->format('Y-m-d') ?? '—',
            ])
            ->all();
    }

    public function totals(array $filters = []): array
    {
        $rows = $this->rows($filters);

        return [
            'stock' => array_sum(array_column($rows, 'stock')),
            'variants' => array_sum(array_column($rows, 'variants')),
        ];
    }

    public function meta(array $filters = []): array
    {
        return ['جميع المنتجات'];
    }

    /**
     * @return array{total: int, stock_units: int, low_stock: int, out_of_stock: int, featured: int, threshold: int}
     */
    public function stats(): array
    {
        $threshold = (int) (WhatsAppSetting::current()?->threshold() ?? 5);

        return [
            'total' => Product::count(),
            'stock_units' => (int) Product::sum('stock'),
            'low_stock' => Product::where('stock', '<=', $threshold)->count(),
            'out_of_stock' => Product::where('stock', '<=', 0)->count(),
            'featured' => Product::where('is_featured', true)->count(),
            'threshold' => $threshold,
        ];
    }
}
