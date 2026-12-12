@extends('layouts.admin')

@section('title', 'تعديل تصنيف | لوحة التحكم')

@section('content')
    <div class="max-w-2xl mx-auto bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">تعديل التصنيف</h1>
            <a href="{{ route('admin.categories.index') }}" class="text-gray-500 hover:text-sheinPink transition text-sm font-bold"><i class="fa-solid fa-arrow-right"></i> عودة</a>
        </div>

        <form action="{{ route('admin.categories.update', $category->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">اسم التصنيف</label>
                <input type="text" name="name" value="{{ $category->name }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
            </div>
            <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-3.5 rounded-xl transition shadow-lg text-lg">تحديث التصنيف</button>
        </form>
    </div>
@endsection