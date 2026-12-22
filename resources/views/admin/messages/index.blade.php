@extends('layouts.admin')

@section('title', 'رسائل التواصل | لوحة التحكم')

@section('content')
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">رسائل التواصل</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">
                الرسائل الواردة من نموذج صفحة «اتصل بنا». لديك
                <span class="font-extrabold text-sky-600 dark:text-sky-400">{{ $unreadCount }}</span>
                {{ $unreadCount === 1 ? 'رسالة غير مقروءة' : 'رسالة غير مقروءة' }}.
            </p>
        </div>

        @if ($unreadCount > 0 && auth()->user()->hasPermission('messages.read'))
            <form action="{{ route('admin.messages.markAllRead') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-sm font-bold text-sky-700 transition hover:bg-sky-100 dark:border-sky-900/40 dark:bg-sky-900/20 dark:text-sky-300 dark:hover:bg-sky-900/40">
                    <i class="fa-solid fa-check-double"></i> تعليم الكل كمقروء
                </button>
            </form>
        @endif
    </div>

    <div class="mb-5 flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.messages.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold transition {{ $filter === 'all' ? 'bg-gray-900 text-white dark:bg-gray-700' : 'border border-gray-200 bg-white text-gray-600 hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
            <i class="fa-solid fa-inbox"></i> كل الرسائل
        </a>
        <a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}"
           class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold transition {{ $filter === 'unread' ? 'bg-gray-900 text-white dark:bg-gray-700' : 'border border-gray-200 bg-white text-gray-600 hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
            <i class="fa-regular fa-envelope"></i> غير المقروءة
            @if ($unreadCount > 0)
                <span class="rounded-full bg-sky-500 px-2 py-0.5 text-[11px] font-extrabold text-white">{{ $unreadCount }}</span>
            @endif
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        @if ($messages->isEmpty())
            <div class="p-10 text-center">
                <i class="fa-regular fa-envelope-open mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                <p class="font-bold text-gray-700 dark:text-gray-300">
                    {{ $filter === 'unread' ? 'لا توجد رسائل غير مقروءة.' : 'لا توجد رسائل تواصل حتى الآن.' }}
                </p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">عند إرسال أي زائر رسالة من صفحة «اتصل بنا» ستظهر هنا فوراً.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-right">
                    <thead>
                        <tr class="bg-gray-50 text-sm text-gray-600 dark:bg-gray-900/50 dark:text-gray-400">
                            <th class="p-4 font-bold">المرسل</th>
                            <th class="p-4 font-bold">الموضوع والرسالة</th>
                            <th class="p-4 font-bold">التاريخ</th>
                            <th class="p-4 font-bold">الحالة</th>
                            <th class="p-4 font-bold">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm dark:divide-gray-700">
                        @foreach ($messages as $message)
                            <tr class="transition hover:bg-gray-50/70 dark:hover:bg-gray-700/30 {{ $message->is_read ? '' : 'bg-sky-50/40 dark:bg-sky-900/10' }}">
                                <td class="p-4">
                                    <p class="font-bold text-gray-900 dark:text-white">{{ $message->name }}</p>
                                    <a href="mailto:{{ $message->email }}" class="mt-1 block text-xs text-sky-600 hover:underline dark:text-sky-400" dir="ltr">{{ $message->email }}</a>
                                    @if (filled($message->phone))
                                        <p class="mt-1 text-xs text-gray-400" dir="ltr">{{ $message->phone }}</p>
                                    @endif
                                </td>
                                <td class="p-4">
                                    <a href="{{ route('admin.messages.show', $message) }}" class="font-bold text-gray-900 transition hover:text-sheinPink dark:text-white">
                                        {{ $message->subject }}
                                    </a>
                                    <p class="mt-1 max-w-sm text-xs leading-6 text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($message->message, 110) }}</p>
                                </td>
                                <td class="whitespace-nowrap p-4 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $message->created_at?->format('Y/m/d') }}
                                    <span class="mt-1 block text-[11px] text-gray-400">{{ $message->created_at?->format('h:i A') }}</span>
                                </td>
                                <td class="p-4">
                                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold {{ $message->is_read ? 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' : 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300' }}">
                                        {{ $message->is_read ? 'مقروءة' : 'جديدة' }}
                                    </span>
                                </td>
                                <td class="p-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.messages.show', $message) }}" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-700 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                            <i class="fa-solid fa-eye"></i> عرض
                                        </a>
                                        @if (! $message->is_read && auth()->user()->hasPermission('messages.read'))
                                            <form action="{{ route('admin.messages.read', $message) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 transition hover:bg-sky-100 dark:bg-sky-900/30 dark:text-sky-300 dark:hover:bg-sky-900/50">
                                                    <i class="fa-solid fa-check"></i> كمقروءة
                                                </button>
                                            </form>
                                        @endif
                                        @if(auth()->user()->hasPermission('messages.delete'))
                                            <form action="{{ route('admin.messages.destroy', $message) }}" method="POST" data-confirm="سيتم حذف رسالة «{{ $message->subject }}» نهائياً. متابعة؟" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-100 dark:bg-red-900/30 dark:text-red-400 dark:hover:bg-red-900/50">
                                                    <i class="fa-solid fa-trash"></i> حذف
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($messages->hasPages())
                <div class="border-t border-gray-100 p-4 dark:border-gray-700">
                    {{ $messages->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
