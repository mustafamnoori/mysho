@extends('layouts.admin')

@section('title', 'إدارة البانرات | لوحة التحكم')

@section('content')
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">إدارة البانرات</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">صور ونصوص السلايدر الذي يظهر أعلى الصفحة الرئيسية في المتجر.</p>
            </div>
            @if(auth()->user()->hasPermission('banners.create'))
                <a href="{{ route('admin.banners.create') }}" class="bg-sheinPink hover:bg-red-600 text-white px-5 py-2.5 rounded-xl font-bold transition shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-plus"></i> إضافة بانر
                </a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                        <th class="p-4 font-bold rounded-r-xl">الصورة</th>
                        <th class="p-4 font-bold">العنوان</th>
                        <th class="p-4 font-bold">الرابط</th>
                        <th class="p-4 font-bold">الترتيب</th>
                        <th class="p-4 font-bold">الحالة</th>
                        <th class="p-4 font-bold rounded-l-xl">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($banners as $banner)
                        <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <td class="p-4">
                                <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" class="h-14 w-24 rounded-lg object-cover">
                            </td>
                            <td class="p-4">
                                <p class="font-bold text-gray-800 dark:text-gray-200">{{ $banner->title }}</p>
                                @if ($banner->badge)
                                    <p class="mt-0.5 text-xs text-sheinPink">{{ $banner->badge }}</p>
                                @endif
                            </td>
                            <td class="p-4">
                                @if ($banner->link_url)
                                    <span class="font-mono text-xs text-gray-500 dark:text-gray-400" dir="ltr">{{ $banner->link_url }}</span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="p-4 text-sm font-bold text-gray-700 dark:text-gray-300">{{ $banner->sort_order }}</td>
                            <td class="p-4">
                                <span class="rounded-full px-3 py-1 text-[11px] font-bold {{ $banner->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' }}">
                                    {{ $banner->is_active ? 'مفعّل' : 'معطّل' }}
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex items-center gap-2">
                                    @if(auth()->user()->hasPermission('banners.edit'))
                                        <form action="{{ route('admin.banners.toggle', $banner->id) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="{{ $banner->is_active ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400' : 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400' }} p-2 rounded-lg"
                                                    title="{{ $banner->is_active ? 'تعطيل' : 'تفعيل' }}">
                                                <i class="fa-solid {{ $banner->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                            </button>
                                        </form>
                                        <a href="{{ route('admin.banners.edit', $banner->id) }}" class="bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 p-2 rounded-lg" title="تعديل"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @endif
                                    @if(auth()->user()->hasPermission('banners.delete'))
                                        <form action="{{ route('admin.banners.destroy', $banner->id) }}" method="POST" data-confirm="هل أنت متأكد من حذف هذا البانر؟ لا يمكن التراجع.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 p-2 rounded-lg" title="حذف"><i class="fa-solid fa-trash-can"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500 dark:text-gray-400">
                                لا توجد بانرات حالياً. أضف أول بانر لعرضه في الصفحة الرئيسية.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
