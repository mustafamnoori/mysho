<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ActivityLogger;
use App\Services\SeoService;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()
            ->with('category')
            ->withCount('reviews as reviews_count')
            ->withAvg('reviews as reviews_avg_rating', 'rating');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        $currentCategory = null;

        if ($request->filled('category')) {
            $currentCategory = Category::with('children', 'parent')->find((int) $request->category);

            if ($currentCategory) {
                // يشمل التصنيف نفسه وكل الأبناء والأحفاد (إلكترونيات ← هواتف ← سامسونج)
                $categoryIds = array_merge([$currentCategory->id], $currentCategory->descendantIds());
                $query->whereIn('category_id', $categoryIds);
            }
        }

        // السعر الفعلي في قاعدة البيانات: سعر العرض المحدود النشط، ثم سعر الخصم الدائم، ثم السعر الأساسي.
        // "+ 0" يفرض مقارنة رقمية أيضاً على SQLite حيث تُربط القيم النصية كنص.
        $effectivePriceSql = 'CASE
            WHEN flash_sale_price IS NOT NULL AND flash_sale_ends_at IS NOT NULL AND flash_sale_ends_at > ?
                 AND flash_sale_price + 0 < price + 0
                 AND (sale_price IS NULL OR sale_price + 0 >= price + 0 OR flash_sale_price + 0 < sale_price + 0)
            THEN flash_sale_price + 0
            WHEN sale_price IS NOT NULL AND sale_price + 0 < price + 0 THEN sale_price + 0
            ELSE price + 0
        END';
        $nowString = now()->toDateTimeString();

        if ($request->filled('min_price') && is_numeric($request->min_price)) {
            $query->whereRaw("({$effectivePriceSql}) >= ? + 0", [$nowString, (float) $request->min_price]);
        }

        if ($request->filled('max_price') && is_numeric($request->max_price)) {
            $query->whereRaw("({$effectivePriceSql}) <= ? + 0", [$nowString, (float) $request->max_price]);
        }

        if ($request->filled('size')) {
            $query->whereHas('variants', fn ($q) => $q->where('size', $request->size));
        }

        if ($request->filled('color')) {
            $query->whereHas('variants', fn ($q) => $q->where('color', $request->color));
        }

        if ($request->filled('featured')) {
            $query->where('is_featured', true);
        }

        if ($request->filled('on_sale')) {
            $query->where(function ($q) use ($nowString) {
                $q->where(function ($regular) {
                    $regular->whereNotNull('sale_price')
                        ->whereRaw('sale_price + 0 < price + 0');
                })->orWhere(function ($flash) use ($nowString) {
                    $flash->whereNotNull('flash_sale_price')
                        ->whereNotNull('flash_sale_ends_at')
                        ->where('flash_sale_ends_at', '>', $nowString)
                        ->whereRaw('flash_sale_price + 0 < price + 0')
                        ->where(function ($priceCheck) {
                            $priceCheck->whereNull('sale_price')
                                ->orWhereRaw('sale_price + 0 >= price + 0')
                                ->orWhereRaw('flash_sale_price + 0 < sale_price + 0');
                        });
                });
            });
        }

        $sort = (string) $request->input('sort', '');
        $allowedSorts = ['latest', 'price_asc', 'price_desc', 'best_selling', 'discount', 'name'];

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = $request->filled('best_sellers') ? 'best_selling' : 'latest';
        }

        if ($request->filled('best_sellers')) {
            $query->has('orderItems');
        }

        if ($sort === 'price_asc') {
            $query->orderByRaw("({$effectivePriceSql}) ASC", [$nowString]);
        } elseif ($sort === 'price_desc') {
            $query->orderByRaw("({$effectivePriceSql}) DESC", [$nowString]);
        } elseif ($sort === 'discount') {
            $query->orderByRaw("CASE WHEN price + 0 > 0 THEN ((price + 0 - ({$effectivePriceSql})) / (price + 0)) ELSE 0 END DESC", [$nowString]);
        } elseif ($sort === 'name') {
            $query->orderBy('name');
        } elseif ($sort === 'best_selling' || $request->filled('best_sellers')) {
            $query->withCount('orderItems as sold_count')
                ->orderByDesc('sold_count');
        } else {
            $query->latest();
        }

        if ($sort !== 'latest' || $request->filled('best_sellers')) {
            // ترتيب ثانوي ثابت لتجنب تبدّل النتائج بين الصفحات.
            $query->orderByDesc('id');
        }

        $isHome = ! $request->hasAny(['search', 'category', 'min_price', 'max_price', 'size', 'color', 'featured', 'best_sellers', 'on_sale', 'sort']);

        $featuredProducts = collect();
        $bestSellers = collect();
        $flashSaleProducts = collect();

        if ($isHome) {
            $flashSaleProducts = Product::query()
                ->with('category')
                ->withCount('reviews as reviews_count')
                ->withAvg('reviews as reviews_avg_rating', 'rating')
                ->withActiveFlashSale()
                ->orderBy('flash_sale_ends_at')
                ->take(8)
                ->get();

            $featuredProducts = Product::query()
                ->with('category')
                ->withCount('reviews as reviews_count')
                ->withAvg('reviews as reviews_avg_rating', 'rating')
                ->where('is_featured', true)
                ->latest()
                ->take(8)
                ->get();

            $bestSellers = Product::query()
                ->with('category')
                ->withCount(['orderItems as sold_count', 'reviews as reviews_count'])
                ->withAvg('reviews as reviews_avg_rating', 'rating')
                ->has('orderItems')
                ->orderByDesc('sold_count')
                ->take(8)
                ->get();
        }

        $products = $query->paginate(12)->withQueryString()->fragment('products-grid');
        $banners = Banner::active()->get();
        $categories = Category::with('childrenRecursive')->whereNull('parent_id')->orderBy('name')->get();

        $sizes = ProductVariant::query()
            ->whereNotNull('size')
            ->where('size', '!=', '')
            ->distinct()
            ->orderBy('size')
            ->pluck('size');

        $colors = ProductVariant::query()
            ->whereNotNull('color')
            ->where('color', '!=', '')
            ->distinct()
            ->orderBy('color')
            ->pluck('color');

        $seo = app(SeoService::class)->forProductsIndex(
            $request,
            $currentCategory,
            $isHome,
            $products,
        );

        return view('products.index', compact(
            'products',
            'banners',
            'categories',
            'currentCategory',
            'flashSaleProducts',
            'featuredProducts',
            'bestSellers',
            'sizes',
            'colors',
            'isHome',
            'seo',
        ));
    }

    public function show(Product $product)
    {
        $product->load([
            'variants' => fn ($q) => $q->orderBy('size')->orderBy('color'),
            'category.parent.parent',
        ]);

        $recentlyViewed = $this->trackRecentlyViewed($product);

        $reviews = $product->reviews()->with('user')->latest()->get();
        $userReview = auth()->check()
            ? $reviews->firstWhere('user_id', auth()->id())
            : null;

        // منتجات مشابهة: من نفس التصنيف أولاً، ثم نكمل من باقي المتجر
        $relatedProducts = Product::where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->withCount('reviews as reviews_count')
            ->withAvg('reviews as reviews_avg_rating', 'rating')
            ->inRandomOrder()
            ->take(4)
            ->get();

        if ($relatedProducts->count() < 4) {
            $more = Product::where('id', '!=', $product->id)
                ->whereNotIn('id', $relatedProducts->pluck('id'))
                ->withCount('reviews as reviews_count')
                ->withAvg('reviews as reviews_avg_rating', 'rating')
                ->inRandomOrder()
                ->take(4 - $relatedProducts->count())
                ->get();
            $relatedProducts = $relatedProducts->concat($more);
        }

        $averageRating = round((float) ($reviews->avg('rating') ?? 0), 1);
        $ratingCount = $reviews->count();

        $seo = app(SeoService::class)->forProduct(
            $product,
            $averageRating,
            $ratingCount,
            $reviews,
        );

        return view('products.show', compact(
            'product',
            'relatedProducts',
            'reviews',
            'userReview',
            'averageRating',
            'ratingCount',
            'recentlyViewed',
            'seo',
        ));
    }

    /**
     * يسجّل المنتج الحالي في سجل المشاهدة (جلسة) ويعيد المنتجات السابقة للشريط.
     *
     * @return Collection<int, Product>
     */
    private function trackRecentlyViewed(Product $product): Collection
    {
        $history = collect(session('recently_viewed', []))
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => $id === (int) $product->id)
            ->prepend((int) $product->id)
            ->unique()
            ->take(12)
            ->values();

        session(['recently_viewed' => $history->all()]);

        $previousIds = $history
            ->reject(fn ($id) => $id === (int) $product->id)
            ->take(10)
            ->values();

        if ($previousIds->isEmpty()) {
            return collect();
        }

        return Product::query()
            ->whereIn('id', $previousIds)
            ->withCount('reviews as reviews_count')
            ->withAvg('reviews as reviews_avg_rating', 'rating')
            ->get()
            ->sortBy(fn (Product $item) => $previousIds->search($item->id))
            ->values();
    }

    public function adminIndex()
    {
        $products = Product::with('category')->withCount('variants')->latest()->paginate(10);

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request, WhatsAppNotifier $whatsapp, ActivityLogger $logger)
    {
        $request->validate($this->rules(), $this->messages(), $this->attributes());

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $imagePaths[] = $file->store('products', 'public');
            }
        }

        $slug = Str::slug($request->name, '-', 'ar') ?: 'product';

        $product = Product::create([
            'name'        => $request->name,
            'slug'        => $slug . '-' . time(),
            'description' => $request->description,
            'price'       => $request->price,
            'sale_price'  => $request->sale_price,
            'flash_sale_price'    => $request->filled('flash_sale_price') ? $request->flash_sale_price : null,
            'flash_sale_ends_at'  => $request->filled('flash_sale_ends_at') ? $request->flash_sale_ends_at : null,
            'stock'       => $request->stock,
            'category_id' => $request->category_id,
            'images'      => count($imagePaths) > 0 ? $imagePaths : null,
            'is_featured' => $request->boolean('is_featured'),
            'meta_title'       => $this->metaValue($request->input('meta_title')),
            'meta_description' => $this->metaValue($request->input('meta_description')),
            'meta_keywords'    => $this->metaValue($request->input('meta_keywords')),
        ]);

        $this->createVariants($product, $request->input('new_variants', []));
        $this->syncProductStockWithVariants($product);

        $whatsapp->adminLowStock($product->refresh());

        $logger->created($product, $product->name);

        return redirect()->route('admin.products.index')->with('success', 'تم إضافة المنتج بنجاح!');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();
        $product->load('variants');

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product, WhatsAppNotifier $whatsapp, ActivityLogger $logger)
    {
        $request->validate($this->rules() + [
            'variants'          => 'nullable|array',
            'variants.*.id'     => 'integer',
            'variants.*.size'   => 'nullable|string|max:50',
            'variants.*.color'  => 'nullable|string|max:50',
            'variants.*.stock'  => 'nullable|integer|min:0',
            'remove_variants'   => 'nullable|array',
            'remove_variants.*' => 'integer',
        ], $this->messages(), $this->attributes());

        $images = $product->images ?? [];

        // لقطة من القيم قبل التعديل لسجل النشاطات
        $before = $product->getAttributes();

        // 1) حذف الصور التي علّم عليها المشرف (فقط التي تخص هذا المنتج فعلاً)
        $toRemove = array_values(array_intersect($request->input('remove_images', []), $images));
        foreach ($toRemove as $path) {
            Storage::disk('public')->delete($path);
        }
        $images = array_values(array_diff($images, $toRemove));

        // 2) إضافة الصور الجديدة إلى الصور الحالية (بدون حذف القديمة)
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $images[] = $file->store('products', 'public');
            }
        }

        $product->update([
            'name'        => $request->name,
            'description' => $request->description,
            'price'       => $request->price,
            'sale_price'  => $request->sale_price,
            'flash_sale_price'    => $request->filled('flash_sale_price') ? $request->flash_sale_price : null,
            'flash_sale_ends_at'  => $request->filled('flash_sale_ends_at') ? $request->flash_sale_ends_at : null,
            'stock'       => $request->stock,
            'category_id' => $request->category_id,
            'images'      => count($images) > 0 ? $images : null,
            'is_featured' => $request->boolean('is_featured'),
            'meta_title'       => $this->metaValue($request->input('meta_title')),
            'meta_description' => $this->metaValue($request->input('meta_description')),
            'meta_keywords'    => $this->metaValue($request->input('meta_keywords')),
        ]);

        $this->updateVariants(
            $product,
            $request->input('variants', []),
            $request->input('remove_variants', []),
            $request->input('new_variants', []),
        );
        $this->syncProductStockWithVariants($product);

        $whatsapp->adminLowStock($product->refresh());

        $logger->updated($product, $before, $product->name);

        return redirect()->route('admin.products.index')->with('success', 'تم تحديث المنتج بنجاح!');
    }

    public function destroy(Product $product, ActivityLogger $logger)
    {
        $hasOrders = $product->orderItems()->exists();
        $productName = $product->name;

        DB::transaction(function () use ($product, $hasOrders) {
            // المنتج المحذوف لا يجب أن يبقى في قوائم المفضلة
            $product->wishlists()->delete();

            if ($hasOrders) {
                // حذف ناعم: يختفي من المتجر وتبقى الطلبات القديمة سليمة (بصورها وأسمائها)
                $product->delete();
            } else {
                $product->forceDelete();
            }
        });

        $logger->deleted($product, $productName);

        if ($hasOrders) {
            return redirect()->route('admin.products.index')
                ->with('success', 'تم حذف المنتج من المتجر. ولأنه مرتبط بطلبات سابقة فقد بقي محفوظاً في سجل تلك الطلبات حتى لا تتأثر.');
        }

        // لا توجد طلبات: حذف نهائي مع صوره
        if ($product->images) {
            foreach ($product->images as $image) {
                Storage::disk('public')->delete($image);
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'تم حذف المنتج بنجاح!');
    }

    private function rules(): array
    {
        return [
            'name'             => 'required|string|max:255',
            'description'      => 'nullable|string',
            'price'            => 'required|numeric|min:0',
            'sale_price'       => 'nullable|numeric|min:0|lte:price',
            'flash_sale_price' => [
                'nullable',
                'numeric',
                'min:0',
                'required_with:flash_sale_ends_at',
                'lt:price',
                function ($attribute, $value, $fail) {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $salePrice = request()->input('sale_price');
                    $price = (float) request()->input('price');

                    if ($salePrice !== null && $salePrice !== ''
                        && (float) $salePrice < $price
                        && (float) $value >= (float) $salePrice) {
                        $fail('سعر العرض المحدود يجب أن يكون أقل من سعر الخصم الحالي.');
                    }
                },
            ],
            'flash_sale_ends_at' => 'nullable|date|after:now|required_with:flash_sale_price',
            'stock'            => 'required|integer|min:0',
            'category_id'      => 'required|exists:categories,id',
            'is_featured'      => 'nullable|boolean',
            'images'           => 'nullable|array|max:10',
            'images.*'         => 'image|mimes:jpeg,png,jpg,gif,webp|max:3072',
            'new_variants'     => 'nullable|array',
            'new_variants.*.size'  => 'nullable|string|max:50',
            'new_variants.*.color' => 'nullable|string|max:50',
            'new_variants.*.stock' => 'nullable|integer|min:0',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords'    => 'nullable|string|max:500',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'meta_title.string'       => 'عنوان محرك البحث يجب أن يكون نصاً.',
            'meta_title.max'          => 'عنوان محرك البحث يجب ألا يتجاوز 255 حرفاً.',
            'meta_description.string' => 'وصف محرك البحث يجب أن يكون نصاً.',
            'meta_description.max'    => 'وصف محرك البحث يجب ألا يتجاوز 500 حرف.',
            'meta_keywords.string'    => 'الكلمات المفتاحية يجب أن تكون نصاً.',
            'meta_keywords.max'       => 'الكلمات المفتاحية يجب ألا تتجاوز 500 حرف.',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'meta_title'       => 'عنوان محرك البحث',
            'meta_description' => 'وصف محرك البحث',
            'meta_keywords'    => 'الكلمات المفتاحية',
        ];
    }

    private function metaValue(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    /**
     * إنشاء متغيرات جديدة من صفوف النموذج، وتجاهل الصفوف الفارغة.
     */
    private function createVariants(Product $product, array $rows): void
    {
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $size = trim((string) ($row['size'] ?? ''));
            $color = trim((string) ($row['color'] ?? ''));

            if ($size === '' && $color === '') {
                continue;
            }

            $product->variants()->create([
                'size'  => $size !== '' ? $size : null,
                'color' => $color !== '' ? $color : null,
                'stock' => max(0, (int) ($row['stock'] ?? 0)),
            ]);
        }
    }

    /**
     * تحديث/حذف المتغيرات الموجودة وإضافة الجديدة.
     */
    private function updateVariants(Product $product, array $rows, array $removeIds, array $newRows): void
    {
        $own = $product->variants()->get()->keyBy('id');

        foreach ($removeIds as $id) {
            $variant = $own->get((int) $id);

            if ($variant) {
                $variant->delete();
            }
        }

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $variant = $own->get((int) ($row['id'] ?? 0));

            if (! $variant) {
                continue;
            }

            $size = trim((string) ($row['size'] ?? ''));
            $color = trim((string) ($row['color'] ?? ''));

            if ($size === '' && $color === '') {
                $variant->delete();

                continue;
            }

            $variant->update([
                'size'  => $size !== '' ? $size : null,
                'color' => $color !== '' ? $color : null,
                'stock' => max(0, (int) ($row['stock'] ?? 0)),
            ]);
        }

        $this->createVariants($product, $newRows);
    }

    /**
     * إذا كان للمنتج متغيرات، يصبح مخزون المنتج مجموع مخزون المتغيرات.
     */
    private function syncProductStockWithVariants(Product $product): void
    {
        if ($product->variants()->exists()) {
            $product->updateQuietly([
                'stock' => (int) $product->variants()->sum('stock'),
            ]);
        }
    }
}
