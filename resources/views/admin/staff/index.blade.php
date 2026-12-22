@extends('layouts.admin')

@section('title', 'الموظفون والصلاحيات | لوحة التحكم')

@section('content')
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">الموظفون والصلاحيات</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">أضف موظفين وأسند لهم أدواراً وصلاحيات محددة، أو خصّص صلاحيات كل موظف على حدة.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(auth()->user()->hasPermission('roles.view'))
                <a href="{{ route('admin.roles.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-5 py-2.5 font-bold text-gray-700 shadow-sm transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <i class="fa-solid fa-user-shield"></i> إدارة الأدوار والصلاحيات
                </a>
            @endif
            @if(auth()->user()->hasPermission('staff.create'))
                <a href="{{ route('admin.staff.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-sheinPink px-5 py-2.5 font-bold text-white shadow-md transition hover:bg-red-600">
                    <i class="fa-solid fa-user-plus"></i> إضافة موظف
                </a>
            @endif
        </div>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">إجمالي الحسابات الإدارية</p>
                    <p class="mt-1 text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <i class="fa-solid fa-users-gear"></i>
                </span>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">الحسابات النشطة</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($stats['active']) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">مديرو النظام</p>
                    <p class="mt-1 text-2xl font-extrabold text-sheinPink">{{ number_format($stats['admins']) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-pink-50 text-sheinPink dark:bg-pink-900/20">
                    <i class="fa-solid fa-user-shield"></i>
                </span>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">الموظفون</p>
                    <p class="mt-1 text-2xl font-extrabold text-sky-600 dark:text-sky-400">{{ number_format($stats['employees']) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-900/30 dark:text-sky-400">
                    <i class="fa-solid fa-user-tie"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="mb-5 flex flex-col gap-3 border-b border-gray-100 pb-4 dark:border-gray-700 lg:flex-row lg:items-center lg:justify-between">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">قائمة الموظفين</h2>
            <form action="{{ route('admin.staff.index') }}" method="GET" class="flex w-full flex-wrap gap-2 lg:w-auto">
                <select name="role" class="rounded-xl bg-sheinLight p-2.5 text-sm outline-none transition focus:ring-2 focus:ring-sheinPink dark:bg-gray-900">
                    <option value="">كل الأدوار</option>
                    @foreach($staffRoles as $roleKey => $roleLabel)
                        <option value="{{ $roleKey }}" @selected($roleFilter === $roleKey)>{{ $roleLabel }}</option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $search }}" placeholder="ابحث بالاسم أو البريد أو الهاتف..."
                       class="min-w-0 flex-1 rounded-xl bg-sheinLight p-2.5 text-sm outline-none transition focus:ring-2 focus:ring-sheinPink dark:bg-gray-900 lg:w-64 lg:flex-none">
                <button type="submit" class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                    بحث
                </button>
                @if($search !== '' || $roleFilter !== '')
                    <a href="{{ route('admin.staff.index') }}" class="inline-flex items-center rounded-xl border border-gray-200 px-3 text-sm font-bold text-gray-600 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:text-gray-300">
                        مسح
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-right">
                <thead>
                    <tr class="bg-gray-50 text-sm text-gray-600 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="rounded-r-xl p-4 font-bold">الموظف</th>
                        <th class="p-4 font-bold">الدور</th>
                        <th class="p-4 font-bold">الصلاحيات</th>
                        <th class="p-4 font-bold">الحالة</th>
                        <th class="rounded-l-xl p-4 font-bold">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm dark:divide-gray-700">
                    @forelse($staff as $member)
                        <tr class="transition hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sheinPink/10 text-sm font-extrabold text-sheinPink">
                                        {{ mb_substr($member->name, 0, 1) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-bold text-gray-900 dark:text-white">
                                            {{ $member->name }}
                                            @if($member->is(auth()->user()))
                                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-500 dark:bg-gray-700 dark:text-gray-300">أنت</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-xs text-gray-500 dark:text-gray-400" dir="ltr">{{ $member->email }}</p>
                                        @if($member->phone)
                                            <p class="text-xs text-gray-400" dir="ltr">{{ $member->phone }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="p-4">
                                @php
                                    $roleClasses = match ($member->role) {
                                        'admin' => 'bg-pink-50 text-sheinPink dark:bg-pink-900/20',
                                        'orders_staff' => 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300',
                                        'inventory_staff' => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
                                        'content_manager' => 'bg-violet-50 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300',
                                        default => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
                                    };
                                @endphp
                                <span class="inline-flex items-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $roleClasses }}">
                                    {{ $member->role_label }}
                                </span>
                            </td>
                            <td class="p-4 text-xs leading-6 text-gray-600 dark:text-gray-300">
                                @if($member->isAdmin())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 font-bold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">
                                        <i class="fa-solid fa-infinity"></i> جميع الصلاحيات
                                    </span>
                                @else
                                    <span class="block font-bold text-gray-800 dark:text-gray-100">
                                        {{ count($member->effectivePermissions()) }} صلاحية
                                    </span>
                                    <span class="block text-gray-500 dark:text-gray-400">
                                        {{ $member->usesCustomPermissions() ? 'صلاحيات مخصصة' : 'صلاحيات الدور الافتراضية' }}
                                    </span>
                                @endif
                            </td>
                            <td class="p-4">
                                @if($member->is_active)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> نشط
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-700 dark:bg-red-900/30 dark:text-red-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span> معطّل
                                    </span>
                                @endif
                            </td>
                            <td class="p-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if(auth()->user()->hasPermission('staff.edit'))
                                        <a href="{{ route('admin.staff.edit', $member) }}" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-700 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200">
                                            <i class="fa-solid fa-pen"></i> تعديل الصلاحيات
                                        </a>
                                    @endif
                                    @if(! $member->is(auth()->user()))
                                        @if(auth()->user()->hasPermission('staff.edit'))
                                            <form action="{{ route('admin.staff.toggle', $member) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $member->is_active ? 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-900/30 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-300' }}">
                                                    <i class="fa-solid {{ $member->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                                    {{ $member->is_active ? 'تعطيل' : 'تفعيل' }}
                                                </button>
                                            </form>
                                        @endif
                                        @if(auth()->user()->hasPermission('staff.delete'))
                                            <form action="{{ route('admin.staff.destroy', $member) }}" method="POST" class="inline" data-confirm="سيتم حذف حساب الموظف نهائياً. متابعة؟">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-100 dark:bg-red-900/30 dark:text-red-400" title="حذف">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-10 text-center text-gray-500 dark:text-gray-400">
                                <i class="fa-solid fa-user-shield mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                                {{ $search !== '' || $roleFilter !== '' ? 'لا توجد نتائج تطابق البحث.' : 'لا يوجد موظفون حالياً.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $staff->links() }}
        </div>
    </div>
@endsection
