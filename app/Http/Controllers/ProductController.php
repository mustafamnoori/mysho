<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        if ($request->has('category') && $request->category != '') {
            $categoryId = (int) $request->category;
            $childIds = Category::where('parent_id', $categoryId)->pluck('id');
            $query->whereIn('category_id', $childIds->prepend($categoryId));
        }

        $products = $query->latest()->paginate(12)->withQueryString()->fragment('products-grid');
        $categories = Category::with('children')->whereNull('parent_id')->orderBy('name')->get();
        $currentCategory = $request->filled('category')
            ? Category::with('children', 'parent')->find((int) $request->category)
            : null;

        return view('products.index', compact('products', 'categories', 'currentCategory'));
    }

    public function show(Product $product)
    {
        // منتجات مشابهة: من نفس التصنيف أولاً، ثم نكمل من باقي المتجر
        $relatedProducts = Product::where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        if ($relatedProducts->count() < 4) {
            $more = Product::where('id', '!=', $product->id)
                ->whereNotIn('id', $relatedProducts->pluck('id'))
                ->inRandomOrder()
                ->take(4 - $relatedProducts->count())
                ->get();
            $relatedProducts = $relatedProducts->concat($more);
        }

        return view('products.show', compact('product', 'relatedProducts'));
    }

    public function adminIndex()
    {
        $products = Product::with('category')->latest()->paginate(10);
        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $imagePaths[] = $file->store('products', 'public');
            }
        }

        $slug = Str::slug($request->name, '-', 'ar') ?: 'product';

        Product::create([
            'name' => $request->name,
            'slug' => $slug . '-' . time(),
            'description' => $request->description,
            'price' => $request->price,
            'sale_price' => $request->sale_price,
            'stock' => $request->stock,
            'category_id' => $request->category_id,
            'images' => count($imagePaths) > 0 ? $imagePaths : null,
        ]);

        return redirect()->route('admin.products.index')->with('success', 'تم إضافة المنتج بنجاح!');
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate($this->rules() + [
            'remove_images' => 'nullable|array',
            'remove_images.*' => 'string',
        ]);

        $images = $product->images ?? [];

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
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'sale_price' => $request->sale_price,
            'stock' => $request->stock,
            'category_id' => $request->category_id,
            'images' => count($images) > 0 ? $images : null,
        ]);

        return redirect()->route('admin.products.index')->with('success', 'تم تحديث المنتج بنجاح!');
    }

    public function destroy(Product $product)
    {
        $hasOrders = $product->orderItems()->exists();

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
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0|lte:price',
            'stock' => 'required|integer|min:0',
            'category_id' => 'required|exists:categories,id',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:3072',
        ];
    }
}
