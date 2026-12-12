<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCategoryController extends Controller
{
    public function index()
    {
        $categories = Category::latest()->get();
        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);
        
        $slug = Str::slug($request->name, '-', 'ar') ?: 'category';

        Category::create([
            'name' => $request->name,
            'slug' => $slug . '-' . time(),
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'تم إضافة التصنيف بنجاح!');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $request->validate(['name' => 'required|string|max:255']);
        
        $slug = Str::slug($request->name, '-', 'ar') ?: 'category';

        $category->update([
            'name' => $request->name,
            'slug' => $slug . '-' . time(),
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'تم تحديث التصنيف بنجاح!');
    }

    public function destroy(Category $category)
    {
        // منع الحذف إذا كان التصنيف مرتبطاً بمنتجات (بما فيها المحذوفة ناعماً) لتفادي خطأ المفتاح الأجنبي
        if ($category->products()->withTrashed()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'لا يمكن حذف هذا التصنيف لأنه يحتوي على منتجات. انقل المنتجات إلى تصنيف آخر أولاً.');
        }

        $category->delete();
        return redirect()->route('admin.categories.index')->with('success', 'تم حذف التصنيف بنجاح!');
    }
}
