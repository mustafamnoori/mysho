@extends('layouts.admin')

@section('title', 'تعديل سؤال شائع')

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="mb-6">
            <a href="{{ route('admin.faqs.index') }}" class="mb-2 inline-flex items-center gap-1 text-xs font-bold text-sheinPink hover:underline">
                <i class="fa-solid fa-arrow-right"></i> رجوع إلى الأسئلة الشائعة
            </a>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">تعديل السؤال</h1>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">عدّل نص السؤال أو الإجابة ثم احفظ التغييرات.</p>
        </div>

        @include('admin.faqs._form', ['faq' => $faq])
    </div>
@endsection
