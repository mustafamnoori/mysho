@extends('layouts.admin')

@section('title', 'الأسئلة الشائعة | لوحة التحكم')

@section('content')
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">الأسئلة الشائعة</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">
                أدر الأسئلة والإجابات التي تظهر في صفحة «الأسئلة الشائعة»، وتُستخدم تلقائياً في بيانات FAQPage المنظّمة لمحركات البحث.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pages.show', 'faq') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-bold text-gray-700 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                <i class="fa-solid fa-eye"></i> معاينة الصفحة
            </a>
            @if(auth()->user()->hasPermission('faqs.create'))
                <a href="{{ route('admin.faqs.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-sheinPink px-5 py-2.5 font-bold text-white shadow-md transition hover:bg-red-600">
                    <i class="fa-solid fa-plus"></i> سؤال جديد
                </a>
            @endif
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        @if ($faqs->isEmpty())
            <div class="p-10 text-center">
                <i class="fa-regular fa-circle-question mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                <p class="font-bold text-gray-700 dark:text-gray-300">لا توجد أسئلة شائعة بعد.</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">أضف أول سؤال ليظهر في صفحة الأسئلة الشائعة.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-right">
                    <thead>
                        <tr class="bg-gray-50 text-sm text-gray-600 dark:bg-gray-900/50 dark:text-gray-400">
                            <th class="p-4 font-bold">السؤال والإجابة</th>
                            <th class="p-4 font-bold">الحالة</th>
                            <th class="p-4 font-bold">الترتيب</th>
                            <th class="p-4 font-bold">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm dark:divide-gray-700">
                        @foreach ($faqs as $faq)
                            <tr class="transition hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                                <td class="p-4">
                                    <p class="font-bold text-gray-900 dark:text-white">{{ $faq->question }}</p>
                                    <p class="mt-1 max-w-xl text-xs leading-6 text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($faq->answer, 140) }}</p>
                                </td>
                                <td class="p-4">
                                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold {{ $faq->is_published ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">
                                        {{ $faq->is_published ? 'منشور' : 'مخفي' }}
                                    </span>
                                </td>
                                <td class="p-4 font-bold text-gray-700 dark:text-gray-300">{{ $faq->sort_order }}</td>
                                <td class="p-4">
                                    <div class="flex items-center gap-2">
                                        @if(auth()->user()->hasPermission('faqs.edit'))
                                            <a href="{{ route('admin.faqs.edit', $faq) }}" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-700 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                                <i class="fa-solid fa-pen"></i> تعديل
                                            </a>
                                        @endif
                                        @if(auth()->user()->hasPermission('faqs.delete'))
                                            <form action="{{ route('admin.faqs.destroy', $faq) }}" method="POST" data-confirm="سيتم حذف هذا السؤال نهائياً. متابعة؟" class="inline">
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
        @endif
    </div>
@endsection
