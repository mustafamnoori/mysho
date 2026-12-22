@extends('layouts.admin')

@section('title', 'إدارة الطلبات | لوحة التحكم')

@section('content')
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">جميع الطلبات</h1>
                @if($unreadCount > 0)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-xs font-extrabold text-red-600 dark:bg-red-900/20 dark:text-red-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                        {{ $unreadCount }} غير مقروء
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if(auth()->user()->hasPermission('reports.export'))
                    <a href="{{ route('admin.reports.orders.export', array_filter(['format' => 'xlsx', 'status' => $status, 'unread' => $unread ? 1 : null, 'q' => $search ?: null])) }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-700 transition hover:border-emerald-400 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300" title="تصدير الطلبات المعروضة إلى Excel">
                        <i class="fa-solid fa-file-excel"></i> Excel
                    </a>
                    <a href="{{ route('admin.reports.orders.export', array_filter(['format' => 'pdf', 'status' => $status, 'unread' => $unread ? 1 : null, 'q' => $search ?: null])) }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-sm font-bold text-red-700 transition hover:border-red-400 hover:bg-red-100 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300" title="تصدير الطلبات المعروضة إلى PDF">
                        <i class="fa-solid fa-file-pdf"></i> PDF
                    </a>
                @endif

                @if($unreadCount > 0 && auth()->user()->hasPermission('orders.mark_read'))
                    <form action="{{ route('admin.orders.markAllRead') }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-4 py-2 text-sm font-bold text-gray-700 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">
                            <i class="fa-solid fa-check-double"></i>
                            تحديد الكل كمقروء
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="mb-6 flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.orders.index') }}"
               class="rounded-full px-4 py-2 text-sm font-bold transition {{ ! $status && ! $unread ? 'bg-sheinPink text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300' }}">
                الكل ({{ $counts->sum() }})
            </a>
            <a href="{{ route('admin.orders.index', ['unread' => 1]) }}"
               class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-bold transition {{ $unread ? 'bg-sheinPink text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300' }}">
                <span class="h-1.5 w-1.5 rounded-full {{ $unread ? 'bg-white' : 'bg-red-500' }}"></span>
                غير المقروءة ({{ $unreadCount }})
            </a>
            @foreach(['pending' => 'قيد الانتظار', 'paid' => 'تم الدفع', 'shipped' => 'تم الشحن', 'delivered' => 'تم التوصيل', 'cancelled' => 'ملغي'] as $key => $label)
                <a href="{{ route('admin.orders.index', ['status' => $key]) }}"
                   class="rounded-full px-4 py-2 text-sm font-bold transition {{ $status === $key ? 'bg-sheinPink text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300' }}">
                    {{ $label }} ({{ $counts[$key] ?? 0 }})
                </a>
            @endforeach

            <form action="{{ route('admin.orders.index') }}" method="GET" class="ms-auto flex w-full gap-2 sm:w-auto">
                @if($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                @if($unread)
                    <input type="hidden" name="unread" value="1">
                @endif
                <input type="search" name="q" value="{{ $search }}" placeholder="ابحث برقم الطلب أو اسم العميل..."
                       class="w-full rounded-xl border-gray-300 bg-sheinLight text-sm focus:border-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-900 sm:w-64">
                <button type="submit" class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700">بحث</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                        <th class="p-4 font-bold rounded-r-xl">رقم الطلب</th>
                        <th class="p-4 font-bold">العميل</th>
                        <th class="p-4 font-bold">الإجمالي</th>
                        <th class="p-4 font-bold">الحالة</th>
                        <th class="p-4 font-bold">التاريخ</th>
                        <th class="p-4 font-bold rounded-l-xl">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition {{ $order->is_unread ? 'bg-red-50/50 dark:bg-red-900/10' : '' }}" @if($order->is_unread) data-unread-order @endif>
                            <td class="p-4 font-bold text-sheinPink">
                                <span class="inline-flex items-center gap-2">
                                    @if($order->is_unread)
                                        <span class="h-2 w-2 rounded-full bg-red-500 ring-4 ring-red-100 dark:ring-red-900/30" title="طلب جديد غير مقروء"></span>
                                    @endif
                                    <a href="{{ route('admin.orders.show', $order->id) }}" class="hover:underline">{{ $order->order_number }}</a>
                                    @if($order->is_unread)
                                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-extrabold text-red-600 dark:bg-red-900/40 dark:text-red-300">جديد</span>
                                    @endif
                                </span>
                            </td>
                            <td class="p-4 font-semibold text-gray-800 dark:text-gray-200">{{ $order->user ? $order->user->name : 'زائر' }}</td>
                            <td class="p-4 font-bold text-gray-900 dark:text-white">{{ number_format($order->total, 0) }} د.ع</td>
                            <td class="p-4">
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->status_badge_classes }}">{{ $order->status_label }}</span>
                            </td>
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400">{{ $order->created_at->format('Y-m-d') }}</td>
                            <td class="p-4">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="bg-gray-900 dark:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-black transition">عرض التفاصيل</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-gray-500 dark:text-gray-400">{{ $unread ? 'لا توجد طلبات غير مقروءة.' : 'لا توجد طلبات حتى الآن.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $orders->links() }}</div>
    </div>
@endsection
