@extends('layouts.admin')

@section('title', 'صفحات المحتوى | لوحة التحكم')

@section('content')
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">صفحات المحتوى</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">
                تحكم في صفحات الثقة مثل «من نحن» و«سياسة الشحن» و«الأسئلة الشائعة» و«اتصل بنا»، وعدّل نصوصها بصيغة Markdown.
            </p>
        </div>
        @if(auth()->user()->hasPermission('pages.create'))
            <a href="{{ route('admin.pages.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-sheinPink px-5 py-2.5 font-bold text-white shadow-md transition hover:bg-red-600">
                <i class="fa-solid fa-plus"></i> صفحة جديدة
            </a>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        @if ($pages->isEmpty())
            <div class="p-10 text-center">
                <i class="fa-regular fa-file-lines mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                <p class="font-bold text-gray-700 dark:text-gray-300">لا توجد صفحات محتوى بعد.</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">ابدأ بإضافة صفحة «من نحن» أو «سياسة الاستبدال».</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-right">
                    <thead>
                        <tr class="bg-gray-50 text-sm text-gray-600 dark:bg-gray-900/50 dark:text-gray-400">
                            <th class="p-4 font-bold">الصفحة</th>
                            <th class="p-4 font-bold">الرابط</th>
                            <th class="p-4 font-bold">النشر</th>
                            <th class="p-4 font-bold">الفوتر</th>
                            <th class="p-4 font-bold">الترتيب</th>
                            <th class="p-4 font-bold">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm dark:divide-gray-700">
                        @foreach ($pages as $page)
                            <tr class="transition hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                                <td class="p-4">
                                    <p class="font-bold text-gray-900 dark:text-white">{{ $page->title }}</p>
                                    @if (filled($page->meta_description))
                                        <p class="mt-1 max-w-xs truncate text-xs text-gray-400">{{ $page->meta_description }}</p>
                                    @endif
                                </td>
                                <td class="p-4">
                                    @if ($page->is_published)
                                        <a href="{{ route('pages.show', $page->slug) }}" target="_blank" rel="noopener noreferrer" class="font-mono text-xs text-sheinPink hover:underline" dir="ltr">/{{ $page->slug }}</a>
                                    @else
                                        <span class="font-mono text-xs text-gray-400" dir="ltr">/{{ $page->slug }}</span>
                                    @endif
                                </td>
                                <td class="p-4">
                                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold {{ $page->is_published ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">
                                        {{ $page->is_published ? 'منشورة' : 'مسودة' }}
                                    </span>
                                </td>
                                <td class="p-4">
                                    @if ($page->show_in_footer)
                                        <span class="text-emerald-600 dark:text-emerald-400"><i class="fa-solid fa-check"></i> نعم</span>
                                    @else
                                        <span class="text-gray-400">لا</span>
                                    @endif
                                </td>
                                <td class="p-4 font-bold text-gray-700 dark:text-gray-300">{{ $page->sort_order }}</td>
                                <td class="p-4">
                                    <div class="flex items-center gap-2">
                                        @if(auth()->user()->hasPermission('pages.edit'))
                                            <a href="{{ route('admin.pages.edit', $page) }}" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-700 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                                <i class="fa-solid fa-pen"></i> تعديل
                                            </a>
                                        @endif
                                        @if(auth()->user()->hasPermission('pages.delete'))
                                            <form action="{{ route('admin.pages.destroy', $page) }}" method="POST" data-confirm="سيتم حذف الصفحة «{{ $page->title }}» نهائياً. متابعة؟" class="inline">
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
