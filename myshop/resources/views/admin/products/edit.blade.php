@extends('layouts.admin')

@section('title', 'تعديل منتج | لوحة التحكم')

@section('content')
    <div class="max-w-3xl mx-auto bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">تعديل: {{ $product->name }}</h1>
            <a href="{{ route('admin.products.index') }}" class="text-gray-500 hover:text-sheinPink transition text-sm font-bold"><i class="fa-solid fa-arrow-right"></i> عودة</a>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 p-4 mb-6 rounded-xl">
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">اسم المنتج</label>
                    <input type="text" name="name" value="{{ $product->name }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">التصنيف</label>
                    <select name="category_id" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ $product->category_id == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">صور المنتج (اتركها فارغة للإبقاء على الحالية)</label>
                    <div class="flex gap-2 mb-2 flex-wrap">
                        @if($product->images)
                            @foreach($product->images as $img)
                                <img src="{{ asset('storage/' . $img) }}" class="w-12 h-12 object-cover rounded-lg border border-gray-200 dark:border-gray-700">
                            @endforeach
                        @endif
                    </div>
                    <input type="file" name="images[]" multiple class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-2.5 focus:ring-2 focus:ring-sheinPink outline-none transition text-sm" accept="image/*">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">الوصف</label>
                    <textarea name="description" rows="4" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">{{ $product->description }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">السعر الأساسي</label>
                    <input type="number" step="1" name="price" value="{{ $product->price }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">سعر الخصم (اختياري)</label>
                    <input type="number" step="1" name="sale_price" value="{{ $product->sale_price }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">الكمية (المخزون)</label>
                    <input type="number" name="stock" value="{{ $product->stock }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                </div>
            </div>
            <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-3.5 rounded-xl transition shadow-lg text-lg">تحديث المنتج</button>
        </form>
    </div>
@endsection