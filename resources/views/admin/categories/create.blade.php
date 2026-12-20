@extends('layouts.admin')

@section('title', 'إضافة تصنيف | لوحة التحكم')

@section('content')
    <div class="max-w-2xl mx-auto bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">إضافة تصنيف جديد</h1>
            <a href="{{ route('admin.categories.index') }}" class="text-gray-500 hover:text-sheinPink transition text-sm font-bold"><i class="fa-solid fa-arrow-right"></i> عودة</a>
        </div>

        <form action="{{ route('admin.categories.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">اسم التصنيف</label>
                <input type="text" name="name" value="{{ old('name') }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" placeholder="مثال: إلكترونيات، ملابس رجالية..." required>
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">التصنيف الأساسي</label>
                <select name="parent_id" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">
                    <option value="">تصنيف رئيسي (بدون قسم أب)</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ (string) old('parent_id') === (string) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('parent_id')" class="mt-2" />
            </div>
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">صورة التصنيف</label>
                <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 file:ml-4 file:border-0 file:bg-sheinPink file:px-4 file:py-2 file:font-bold file:text-white">
                <x-input-error :messages="$errors->get('image')" class="mt-2" />
            </div>
            <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-3.5 rounded-xl transition shadow-lg text-lg">حفظ التصنيف</button>
        </form>
    </div>
@endsection