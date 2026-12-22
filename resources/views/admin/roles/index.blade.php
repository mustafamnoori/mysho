@extends('layouts.admin')

@section('title', 'الأدوار والصلاحيات | لوحة التحكم')

@section('content')
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">الأدوار والصلاحيات</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">أنشئ أدواراً مخصصة وحدّد لكل دور صلاحيات مفصلة لكل إجراء داخل لوحة التحكم.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(auth()->user()->hasPermission('staff.view'))
                <a href="{{ route('admin.staff.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-5 py-2.5 font-bold text-gray-700 shadow-sm transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <i class="fa-solid fa-users"></i> الموظفون
                </a>
            @endif
            @if(auth()->user()->hasPermission('roles.create'))
                <a href="{{ route('admin.roles.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-sheinPink px-5 py-2.5 font-bold text-white shadow-md transition hover:bg-red-600">
                    <i class="fa-solid fa-plus"></i> إضافة دور جديد
                </a>
            @endif
        </div>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">إجمالي الأدوار</p>
                    <p class="mt-1 text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <i class="fa-solid fa-layer-group"></i>
                </span>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">الأدوار القابلة للتعديل</p>
                    <p class="mt-1 text-2xl font-extrabold text-sheinPink">{{ number_format($stats['custom']) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-pink-50 text-sheinPink dark:bg-pink-900/20">
                    <i class="fa-solid fa-user-pen"></i>
                </span>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">الحسابات المرتبطة بالأدوار</p>
                    <p class="mt-1 text-2xl font-extrabold text-sky-600 dark:text-sky-400">{{ number_format($stats['assigned_staff']) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-900/30 dark:text-sky-400">
                    <i class="fa-solid fa-users-gear"></i>
                </span>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">الصلاحيات المفصلة القابلة للمنح</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($assignableCount) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                    <i class="fa-solid fa-shield-halved"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="mb-6 rounded-2xl border border-sky-100 bg-sky-50/70 p-4 text-sm leading-6 text-sky-800 dark:border-sky-900/30 dark:bg-sky-900/10 dark:text-sky-300">
        <i class="fa-solid fa-circle-info ml-1"></i>
        تعديل صلاحيات الدور يؤثر فوراً على الموظفين الذين يستخدمون «صلاحيات الدور الافتراضية»، بينما يحتفظ الموظفون ذوو «الصلاحيات المخصصة» بصلاحياتهم الخاصة.
        <span class="font-bold">({{ $totalPermissions }} صلاحية إجمالية، منها {{ $assignableCount }} قابلة للمنح للأدوار)</span>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        @forelse($roles as $role)
            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm transition hover:border-pink-200 dark:border-gray-700 dark:bg-gray-800 dark:hover:border-pink-900/40">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">{{ $role->label }}</h2>
                            <code class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-bold text-gray-500 dark:bg-gray-700 dark:text-gray-300" dir="ltr">{{ $role->key }}</code>
                            @if($role->is_locked || $role->isAdmin())
                                <span class="inline-flex items-center gap-1 rounded-full bg-pink-50 px-2.5 py-1 text-[11px] font-bold text-sheinPink dark:bg-pink-900/20">
                                    <i class="fa-solid fa-lock"></i> دور محمي
                                </span>
                            @else
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">قابل للتعديل</span>
                            @endif
                        </div>
                        <p class="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
                            {{ $role->description ?: 'لا يوجد وصف لهذا الدور.' }}
                        </p>
                    </div>
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $role->isAdmin() ? 'bg-pink-50 text-sheinPink dark:bg-pink-900/20' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300' }}">
                        <i class="fa-solid {{ $role->isAdmin() ? 'fa-crown' : 'fa-user-shield' }} text-lg"></i>
                    </span>
                </div>

                <div class="mt-4 grid grid-cols-3 gap-2">
                    <div class="rounded-xl bg-gray-50 p-3 text-center dark:bg-gray-900/50">
                        <p class="text-lg font-extrabold text-gray-900 dark:text-white">
                            @if($role->isAdmin())
                                <i class="fa-solid fa-infinity text-sheinPink"></i>
                            @else
                                {{ count($role->permissions ?? []) }}
                            @endif
                        </p>
                        <p class="mt-0.5 text-[11px] font-bold text-gray-500 dark:text-gray-400">صلاحية</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3 text-center dark:bg-gray-900/50">
                        <p class="text-lg font-extrabold text-gray-900 dark:text-white">{{ number_format($role->users_count) }}</p>
                        <p class="mt-0.5 text-[11px] font-bold text-gray-500 dark:text-gray-400">موظف</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3 text-center dark:bg-gray-900/50">
                        <p class="text-lg font-extrabold {{ $role->users_count > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }}">
                            {{ $role->users_count > 0 ? 'مستخدم' : 'غير مستخدم' }}
                        </p>
                        <p class="mt-0.5 text-[11px] font-bold text-gray-500 dark:text-gray-400">الحالة</p>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-4 dark:border-gray-700">
                    @if(auth()->user()->hasPermission('roles.edit'))
                        <a href="{{ route('admin.roles.edit', $role) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 px-3 py-2 text-xs font-bold text-gray-700 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200">
                            <i class="fa-solid {{ $role->isAdmin() ? 'fa-eye' : 'fa-pen' }}"></i>
                            {{ $role->isAdmin() ? 'عرض الصلاحيات' : 'تعديل الدور والصلاحيات' }}
                        </a>
                    @endif
                    @if($role->isEditable() && auth()->user()->hasPermission('roles.delete'))
                        <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="inline" data-confirm="سيتم حذف الدور نهائياً. متابعة؟">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-red-50 px-3 py-2 text-xs font-bold text-red-600 transition hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-red-900/20 dark:text-red-400"
                                    @if($role->users_count > 0) title="لا يمكن حذف دور مسند لموظفين" @endif>
                                <i class="fa-solid fa-trash-can"></i> حذف
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-gray-100 bg-white p-10 text-center text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 xl:col-span-2">
                <i class="fa-solid fa-user-shield mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                لا توجد أدوار حالياً.
            </div>
        @endforelse
    </div>
@endsection
