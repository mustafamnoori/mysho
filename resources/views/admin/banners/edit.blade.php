@extends('layouts.admin')

@section('title', 'تعديل بانر | لوحة التحكم')

@section('content')
    <div class="max-w-2xl mx-auto bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">تعديل البانر</h1>
            <a href="{{ route('admin.banners.index') }}" class="text-gray-500 hover:text-sheinPink transition text-sm font-bold"><i class="fa-solid fa-arrow-right"></i> عودة</a>
        </div>

        <form action="{{ route('admin.banners.update', $banner->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('admin.banners.partials.form')
            <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-3.5 rounded-xl transition shadow-lg text-lg">تحديث البانر</button>
        </form>
    </div>
@endsection
