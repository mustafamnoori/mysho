@extends('layouts.admin')

@section('title', 'إدارة التصنيفات | لوحة التحكم')

@section('content')
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">إدارة التصنيفات</h1>
            @if(auth()->user()->hasPermission('categories.create'))
                <a href="{{ route('admin.categories.create') }}" class="bg-sheinPink hover:bg-red-600 text-white px-5 py-2.5 rounded-xl font-bold transition shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-plus"></i> إضافة تصنيف
                </a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                        <th class="p-4 font-bold rounded-r-xl">الصورة</th>
                        <th class="p-4 font-bold rounded-r-xl">اسم التصنيف</th>
                        <th class="p-4 font-bold">الرابط (Slug)</th>
                        <th class="p-4 font-bold rounded-l-xl">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr class="border-b border-gray-100 dark:border-gray-700 bg-sheinLight/40 dark:bg-gray-900/30">
                            <td class="p-4">
                                @if($category->image)
                                    <img src="{{ asset('storage/' . $category->image) }}" alt="{{ $category->name }}" class="h-12 w-12 rounded-lg object-cover">
                                @else
                                    <div class="h-12 w-12 rounded-lg bg-gray-200 dark:bg-gray-700"></div>
                                @endif
                            </td>
                            <td class="p-4 font-bold text-gray-800 dark:text-gray-200">{{ $category->name }} <span class="text-xs text-sheinPink">رئيسي</span></td>
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400">{{ $category->slug }}</td>
                            <td class="p-4 flex gap-2">
                                @if(auth()->user()->hasPermission('categories.edit'))
                                    <a href="{{ route('admin.categories.edit', $category->id) }}" class="bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 p-2 rounded-lg" title="تعديل"><i class="fa-solid fa-pen-to-square"></i></a>
                                @endif
                                @if(auth()->user()->hasPermission('categories.delete'))
                                    <form action="{{ route('admin.categories.destroy', $category->id) }}" method="POST" data-confirm="هل أنت متأكد من الحذف؟">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 p-2 rounded-lg" title="حذف"><i class="fa-solid fa-trash-can"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                        @foreach($category->children as $child)
                        <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <td class="p-4">
                                @if($child->image)
                                    <img src="{{ asset('storage/' . $child->image) }}" alt="{{ $child->name }}" class="h-12 w-12 rounded-lg object-cover">
                                @else
                                    <div class="h-12 w-12 rounded-lg bg-gray-200 dark:bg-gray-700"></div>
                                @endif
                            </td>
                            <td class="p-4 pr-8 font-bold text-gray-700 dark:text-gray-300">↳ {{ $child->name }}</td>
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400">{{ $child->slug }}</td>
                            <td class="p-4 flex gap-2">
                                @if(auth()->user()->hasPermission('categories.edit'))
                                    <a href="{{ route('admin.categories.edit', $child->id) }}" class="bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 p-2 rounded-lg" title="تعديل"><i class="fa-solid fa-pen-to-square"></i></a>
                                @endif
                                @if(auth()->user()->hasPermission('categories.delete'))
                                    <form action="{{ route('admin.categories.destroy', $child->id) }}" method="POST" data-confirm="هل أنت متأكد من الحذف؟">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 p-2 rounded-lg hover:bg-red-100 transition" title="حذف"><i class="fa-solid fa-trash-can"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="3" class="p-8 text-center text-gray-500 dark:text-gray-400">لا توجد تصنيفات حالياً.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection