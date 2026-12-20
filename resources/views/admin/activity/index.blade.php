@extends('layouts.admin')

@section('title', 'سجل النشاطات | لوحة التحكم')

@section('content')
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">سجل النشاطات</h1>
        <p class="text-gray-500 dark:text-gray-400 mt-2">تتبّع من أضاف أو عدّل أو حذف في لوحة التحكم، مع تفاصيل التغييرات.</p>
    </div>

    <!-- بطاقات الملخص -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="modern-admin-card p-5 flex items-center justify-between">
            <div>
                <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">إجمالي النشاطات</p>
                <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($counts['total']) }}</h3>
            </div>
            <div class="w-12 h-12 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 rounded-xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
        </div>

        <div class="modern-admin-card p-5 flex items-center justify-between">
            <div>
                <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">نشاطات اليوم</p>
                <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($counts['today']) }}</h3>
            </div>
            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
        </div>

        <div class="modern-admin-card p-5 flex items-center justify-between">
            <div>
                <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">عمليات الحذف</p>
                <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($counts['deleted']) }}</h3>
            </div>
            <div class="w-12 h-12 bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-trash-can"></i>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <!-- الفلاتر -->
        <form action="{{ route('admin.activity.index') }}" method="GET"
              class="mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 border-b border-gray-100 dark:border-gray-700 pb-6">
            <div class="lg:col-span-2">
                <label for="filter-action" class="mb-1.5 block text-xs font-bold text-gray-600 dark:text-gray-400">العملية</label>
                <select id="filter-action" name="action"
                        class="w-full rounded-xl border-gray-300 bg-sheinLight text-sm focus:border-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-900">
                    <option value="">كل العمليات</option>
                    @foreach($actionLabels as $value => $label)
                        <option value="{{ $value }}" @selected($action === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="filter-type" class="mb-1.5 block text-xs font-bold text-gray-600 dark:text-gray-400">نوع العنصر</label>
                <select id="filter-type" name="type"
                        class="w-full rounded-xl border-gray-300 bg-sheinLight text-sm focus:border-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-900">
                    <option value="">كل الأنواع</option>
                    @foreach($subjectTypes as $key => $subjectType)
                        <option value="{{ $key }}" @selected($type === $key)>{{ $subjectType['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="filter-user" class="mb-1.5 block text-xs font-bold text-gray-600 dark:text-gray-400">المستخدم</label>
                <select id="filter-user" name="user"
                        class="w-full rounded-xl border-gray-300 bg-sheinLight text-sm focus:border-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-900">
                    <option value="">كل المستخدمين</option>
                    @foreach($admins as $admin)
                        <option value="{{ $admin->id }}" @selected((int) $userId === $admin->id)>{{ $admin->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="filter-from" class="mb-1.5 block text-xs font-bold text-gray-600 dark:text-gray-400">من تاريخ</label>
                <input id="filter-from" type="date" name="from" value="{{ $from }}"
                       class="w-full rounded-xl border-gray-300 bg-sheinLight text-sm focus:border-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-900">
            </div>

            <div class="lg:col-span-2">
                <label for="filter-to" class="mb-1.5 block text-xs font-bold text-gray-600 dark:text-gray-400">إلى تاريخ</label>
                <input id="filter-to" type="date" name="to" value="{{ $to }}"
                       class="w-full rounded-xl border-gray-300 bg-sheinLight text-sm focus:border-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-900">
            </div>

            <div class="lg:col-span-2">
                <label for="filter-q" class="mb-1.5 block text-xs font-bold text-gray-600 dark:text-gray-400">بحث</label>
                <input id="filter-q" type="search" name="q" value="{{ $search }}" placeholder="اسم العنصر أو المستخدم..."
                       class="w-full rounded-xl border-gray-300 bg-sheinLight text-sm focus:border-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-900">
            </div>

            <div class="sm:col-span-2 lg:col-span-12 flex flex-wrap items-center gap-2">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gray-900 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700">
                    <i class="fa-solid fa-filter"></i> تصفية
                </button>
                @if($action || $type || $userId || $search !== '' || $from || $to)
                    <a href="{{ route('admin.activity.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-bold text-gray-600 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-600 dark:text-gray-300">
                        <i class="fa-solid fa-rotate-left"></i> مسح الفلاتر
                    </a>
                @endif
            </div>
        </form>

        <!-- الجدول -->
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                        <th class="p-4 font-bold rounded-r-xl">العملية</th>
                        <th class="p-4 font-bold">العنصر</th>
                        <th class="p-4 font-bold">الاسم</th>
                        <th class="p-4 font-bold">تفاصيل التغيير</th>
                        <th class="p-4 font-bold">المستخدم</th>
                        <th class="p-4 font-bold rounded-l-xl">التاريخ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition align-top">
                            <td class="p-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-extrabold {{ $log->action_badge_classes }}">
                                    <i class="fa-solid {{ $log->action === 'created' ? 'fa-plus' : ($log->action === 'deleted' ? 'fa-trash' : 'fa-pen') }}"></i>
                                    {{ $log->action_label }}
                                </span>
                            </td>
                            <td class="p-4">
                                <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold {{ $log->type_badge_classes }}">
                                    <i class="fa-solid {{ $log->type_icon }}"></i>
                                    {{ $log->type_label }}
                                </span>
                            </td>
                            <td class="p-4 font-bold text-gray-900 dark:text-white">{{ $log->subject_label ?? '—' }}</td>
                            <td class="p-4 text-sm">
                                @if($log->changes_list !== [])
                                    <details class="group">
                                        <summary class="cursor-pointer list-none text-xs font-bold text-sheinPink hover:underline">
                                            {{ count($log->changes_list) }} {{ count($log->changes_list) === 1 ? 'تغيير' : 'تغييرات' }}
                                        </summary>
                                        <ul class="mt-2 space-y-1 text-xs text-gray-600 dark:text-gray-300">
                                            @foreach($log->changes_list as $change)
                                                <li class="flex flex-wrap items-center gap-1">
                                                    <span class="font-bold">{{ $change['label'] }}:</span>
                                                    <span class="text-gray-400 dark:text-gray-500 line-through">{{ $change['old'] ?? '—' }}</span>
                                                    <i class="fa-solid fa-arrow-left text-[10px] text-gray-400"></i>
                                                    <span class="font-bold text-gray-800 dark:text-gray-100">{{ $change['new'] ?? '—' }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @else
                                    <span class="text-xs text-gray-400 dark:text-gray-500">
                                        {{ $log->action === 'created' ? 'تمت إضافة العنصر' : ($log->action === 'deleted' ? 'تم حذف العنصر' : '—') }}
                                    </span>
                                @endif
                            </td>
                            <td class="p-4">
                                <div class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ $log->user?->name ?? 'مستخدم محذوف' }}</div>
                                @if($log->user?->email)
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $log->user->email }}</div>
                                @endif
                                @if($log->ip_address)
                                    <div class="mt-1 text-[11px] text-gray-400 dark:text-gray-500" dir="ltr">{{ $log->ip_address }}</div>
                                @endif
                            </td>
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400">
                                <div>{{ $log->created_at->format('Y-m-d') }}</div>
                                <div class="text-xs">{{ $log->created_at->format('h:i A') }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-10 text-center text-gray-500 dark:text-gray-400">
                                <i class="fa-solid fa-clock-rotate-left text-4xl mb-3 block text-gray-300 dark:text-gray-600"></i>
                                لا توجد نشاطات مطابقة للفلاتر الحالية.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $logs->links() }}</div>
    </div>
@endsection
