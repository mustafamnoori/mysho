@extends('layouts.admin')

@section('title', 'إضافة منتج | لوحة التحكم')

@section('content')
    <div class="max-w-3xl mx-auto bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">إضافة منتج جديد</h1>
            <a href="{{ route('admin.products.index') }}" class="text-gray-500 hover:text-sheinPink transition text-sm font-bold"><i class="fa-solid fa-arrow-right"></i> عودة</a>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 p-4 mb-6 rounded-xl">
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">اسم المنتج</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">التصنيف</label>
                    <select name="category_id" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                        <option value="">اختر التصنيف...</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">صور المنتج (يمكنك اختيار عدة صور)</label>
                    <input type="file" name="images[]" multiple class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-2.5 focus:ring-2 focus:ring-sheinPink outline-none transition text-sm" accept="image/*">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">الوصف</label>
                    <textarea name="description" rows="4" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">{{ old('description') }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">السعر الأساسي</label>
                    <input type="number" step="1" name="price" value="{{ old('price') }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">سعر الخصم (اختياري)</label>
                    <input type="number" step="1" name="sale_price" value="{{ old('sale_price') }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">الكمية (المخزون)</label>
                    <input type="number" name="stock" value="{{ old('stock') }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                </div>
            </div>
            <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-3.5 rounded-xl transition shadow-lg text-lg">حفظ المنتج</button>
        </form>
    </div>
@endsection