@extends('layouts.admin')

@section('title', 'صفحة جديدة | صفحات المحتوى')

@section('content')
    <div class="mx-auto max-w-6xl">
        <div class="mb-6">
            <a href="{{ route('admin.pages.index') }}" class="mb-2 inline-flex items-center gap-1 text-xs font-bold text-sheinPink hover:underline">
                <i class="fa-solid fa-arrow-right"></i> رجوع إلى الصفحات
            </a>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">إضافة صفحة جديدة</h1>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">اكتب محتوى الصفحة بلغة Markdown وسيُعرض بتنسيق عربي أنيق في المتجر.</p>
        </div>

        @include('admin.pages._form', ['page' => $page])
    </div>
@endsection
