@extends('layouts.admin')

@section('title', 'إضافة دور جديد | لوحة التحكم')

@section('content')
    <div class="mx-auto max-w-5xl">
        <div class="mb-6 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">إضافة دور جديد</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">أنشئ دوراً مخصصاً وحدّد صلاحياته المفصلة لكل إجراء في لوحة التحكم.</p>
            </div>
            <a href="{{ route('admin.roles.index') }}" class="text-sm font-bold text-gray-500 transition hover:text-sheinPink">
                <i class="fa-solid fa-arrow-right ml-1"></i> عودة
            </a>
        </div>

        @include('admin.roles._form')
    </div>
@endsection
