@extends('layouts.admin')

@section('title', 'تعديل صفحة: ' . $page->title)

@section('content')
    <div class="mx-auto max-w-6xl">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('admin.pages.index') }}" class="mb-2 inline-flex items-center gap-1 text-xs font-bold text-sheinPink hover:underline">
                    <i class="fa-solid fa-arrow-right"></i> رجوع إلى الصفحات
                </a>
                <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">تعديل الصفحة: {{ $page->title }}</h1>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">عدّل النصوص وبيانات SEO ثم احفظ التغييرات.</p>
            </div>
            @if ($page->slug === 'faq')
                <a href="{{ route('admin.faqs.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-bold text-gray-700 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <i class="fa-solid fa-circle-question"></i> إدارة الأسئلة الشائعة
                </a>
            @endif
        </div>

        @include('admin.pages._form', ['page' => $page])
    </div>
@endsection
