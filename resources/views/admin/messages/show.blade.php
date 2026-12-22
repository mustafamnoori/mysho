@extends('layouts.admin')

@section('title', 'رسالة من ' . $message->name . ' | رسائل التواصل')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.messages.index') }}" class="mb-2 inline-flex items-center gap-1 text-xs font-bold text-sheinPink hover:underline">
                    <i class="fa-solid fa-arrow-right"></i> رجوع إلى رسائل التواصل
                </a>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">تفاصيل الرسالة</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    وصلت بتاريخ {{ $message->created_at?->format('Y/m/d h:i A') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if (! $message->is_read && auth()->user()->hasPermission('messages.read'))
                    <form action="{{ route('admin.messages.read', $message) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-sky-600">
                            <i class="fa-solid fa-check"></i> تعليم كمقروءة
                        </button>
                    </form>
                @endif
                <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('رد: ' . $message->subject) }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-sheinPink px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-red-600">
                    <i class="fa-solid fa-reply"></i> الرد بالبريد
                </a>
                @if(auth()->user()->hasPermission('messages.delete'))
                    <form action="{{ route('admin.messages.destroy', $message) }}" method="POST" data-confirm="سيتم حذف هذه الرسالة نهائياً. متابعة؟">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-bold text-red-600 transition hover:bg-red-50 dark:border-red-900/40 dark:bg-gray-800 dark:text-red-400 dark:hover:bg-red-900/20">
                            <i class="fa-solid fa-trash"></i> حذف
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="modern-admin-card overflow-hidden">
            <div class="border-b border-gray-100 bg-gray-50/70 p-6 dark:border-gray-700 dark:bg-gray-900/30">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold {{ $message->is_read ? 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' : 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300' }}">
                        <i class="fa-solid {{ $message->is_read ? 'fa-envelope-open' : 'fa-envelope' }}"></i>
                        {{ $message->is_read ? 'مقروءة' : 'جديدة غير مقروءة' }}
                    </span>
                </div>
                <h2 class="mt-3 text-xl font-extrabold text-gray-900 dark:text-white">{{ $message->subject }}</h2>
            </div>

            <div class="grid grid-cols-1 gap-4 border-b border-gray-100 p-6 dark:border-gray-700 sm:grid-cols-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">الاسم</p>
                    <p class="mt-1 font-bold text-gray-900 dark:text-white">{{ $message->name }}</p>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">البريد الإلكتروني</p>
                    <a href="mailto:{{ $message->email }}" class="mt-1 block break-all font-bold text-sky-600 hover:underline dark:text-sky-400" dir="ltr">{{ $message->email }}</a>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">رقم الهاتف</p>
                    @if (filled($message->phone))
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $message->phone) }}" class="mt-1 block font-bold text-gray-900 hover:text-sheinPink dark:text-white" dir="ltr">{{ $message->phone }}</a>
                    @else
                        <p class="mt-1 text-gray-400">غير مُدخل</p>
                    @endif
                </div>
            </div>

            <div class="p-6">
                <p class="mb-3 text-xs font-bold text-gray-500 dark:text-gray-400">نص الرسالة</p>
                <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-5 text-[15px] leading-8 text-gray-700 dark:border-gray-700 dark:bg-gray-900/30 dark:text-gray-200">
                    {!! nl2br(e($message->message)) !!}
                </div>
            </div>
        </div>
    </div>
@endsection
