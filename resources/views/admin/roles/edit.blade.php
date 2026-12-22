@extends('layouts.admin')

@section('title', 'تعديل دور | لوحة التحكم')

@section('content')
    <div class="mx-auto max-w-5xl">
        <div class="mb-6 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">
                    {{ $role->isAdmin() ? 'صلاحيات مدير النظام' : 'تعديل الدور: ' . $role->label }}
                </h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $role->isAdmin() ? 'دور مدير النظام محمي ويمتلك جميع الصلاحيات تلقائياً.' : 'حدّث اسم الدور ووصفه وصلاحياته المفصلة.' }}
                </p>
            </div>
            <a href="{{ route('admin.roles.index') }}" class="text-sm font-bold text-gray-500 transition hover:text-sheinPink">
                <i class="fa-solid fa-arrow-right ml-1"></i> عودة
            </a>
        </div>

        @include('admin.roles._form')
    </div>
@endsection
