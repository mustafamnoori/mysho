<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminCategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with('children')->whereNull('parent_id')->latest()->get();
        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $categories = Category::whereNull('parent_id')->orderBy('name')->get();
        return view('admin.categories.create', compact('categories'));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|integer|exists:categories,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
        ]);
        
        $slug = Str::slug($request->name, '-', 'ar') ?: 'category';
        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('categories', 'public')
            : null;

        $category = Category::create([
            'name' => $request->name,
            'slug' => $slug . '-' . time(),
            'parent_id' => $request->parent_id,
            'image' => $imagePath,
        ]);

        $logger->created($category, $category->name);

        return redirect()->route('admin.categories.index')->with('success', 'تم إضافة التصنيف بنجاح!');
    }

    public function edit(Category $category)
    {
        $categories = Category::whereNull('parent_id')
            ->whereKeyNot($category->id)
            ->orderBy('name')
            ->get();

        return view('admin.categories.edit', compact('category', 'categories'));
    }

    public function update(Request $request, Category $category, ActivityLogger $logger)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->whereNull('parent_id')),
            ],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
        ]);

        if ($request->parent_id && $request->parent_id == $category->id) {
            return back()->withInput()->withErrors(['parent_id' => 'لا يمكن جعل التصنيف ضمن نفسه.']);
        }

        if ($request->parent_id && $category->children()->exists()) {
            return back()->withInput()->withErrors(['parent_id' => 'لا يمكن تحويل تصنيف رئيسي يحتوي أقساماً فرعية إلى قسم فرعي.']);
        }
        
        $slug = Str::slug($request->name, '-', 'ar') ?: 'category';
        $imagePath = $category->image;

        // لقطة من القيم قبل التعديل لسجل النشاطات
        $before = $category->getAttributes();

        if ($request->hasFile('image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('categories', 'public');
        }

        $category->update([
            'name' => $request->name,
            'slug' => $slug . '-' . time(),
            'parent_id' => $request->parent_id,
            'image' => $imagePath,
        ]);

        $logger->updated($category, $before, $category->name);

        return redirect()->route('admin.categories.index')->with('success', 'تم تحديث التصنيف بنجاح!');
    }

    public function destroy(Category $category, ActivityLogger $logger)
    {
        // منع الحذف إذا كان التصنيف مرتبطاً بمنتجات (بما فيها المحذوفة ناعماً) لتفادي خطأ المفتاح الأجنبي
        if ($category->products()->withTrashed()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'لا يمكن حذف هذا التصنيف لأنه يحتوي على منتجات. انقل المنتجات إلى تصنيف آخر أولاً.');
        }

        if ($category->children()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'لا يمكن حذف التصنيف الرئيسي لأنه يحتوي على أقسام فرعية.');
        }

        if ($category->image) {
            Storage::disk('public')->delete($category->image);
        }

        $category->delete();

        $logger->deleted($category, $category->name);

        return redirect()->route('admin.categories.index')->with('success', 'تم حذف التصنيف بنجاح!');
    }
}
