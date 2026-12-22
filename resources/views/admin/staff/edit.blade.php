@extends('layouts.admin')

@section('title', 'تعديل موظف | لوحة التحكم')

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-6 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">تعديل الموظف {{ $member->name }}</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">حدّث بيانات الموظف أو دوره أو صلاحياته أو حالة حسابه.</p>
            </div>
            <a href="{{ route('admin.staff.index') }}" class="text-sm font-bold text-gray-500 transition hover:text-sheinPink">
                <i class="fa-solid fa-arrow-right ml-1"></i> عودة
            </a>
        </div>

        @include('admin.staff._form')
    </div>
@endsection
