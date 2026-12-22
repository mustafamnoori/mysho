@extends('layouts.admin')

@section('title', 'إضافة كوبون | لوحة التحكم')

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-6 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">إضافة كوبون خصم جديد</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">أنشئ كوبوناً بنسبة أو مبلغ ثابت أو شحن مجاني مع شروط استخدام متقدمة.</p>
            </div>
            <a href="{{ route('admin.coupons.index') }}" class="text-sm font-bold text-gray-500 transition hover:text-sheinPink">
                <i class="fa-solid fa-arrow-right ml-1"></i> عودة
            </a>
        </div>

        @include('admin.coupons._form')
    </div>
@endsection
