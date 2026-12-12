@extends('layouts.admin')

@section('title', 'إدارة المنتجات | لوحة التحكم')

@section('content')
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">إدارة المنتجات</h1>
            <a href="{{ route('admin.products.create') }}" class="bg-sheinPink hover:bg-red-600 text-white px-5 py-2.5 rounded-xl font-bold transition shadow-md flex items-center gap-2">
                <i class="fa-solid fa-plus"></i> إضافة منتج
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                        <th class="p-4 font-bold rounded-r-xl">الصورة</th>
                        <th class="p-4 font-bold">الاسم</th>
                        <th class="p-4 font-bold">التصنيف</th>
                        <th class="p-4 font-bold">السعر</th>
                        <th class="p-4 font-bold">المخزون</th>
                        <th class="p-4 font-bold rounded-l-xl">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <td class="p-4">
                                @if($product->images && isset($product->images[0]))
                                    <img src="{{ asset('storage/' . $product->images[0]) }}" class="w-14 h-14 rounded-lg object-cover border border-gray-200 dark:border-gray-600">
                                @else
                                    <div class="w-14 h-14 bg-gray-100 dark:bg-gray-700 rounded-lg flex items-center justify-center border border-gray-200 dark:border-gray-600"><i class="fa-solid fa-image text-gray-400"></i></div>
                                @endif
                            </td>
                            <td class="p-4 font-bold text-gray-800 dark:text-gray-200">{{ $product->name }}</td>
                            <td class="p-4"><span class="bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 px-3 py-1 rounded-full text-xs font-bold">{{ $product->category ? $product->category->name : 'غير محدد' }}</span></td>
                            <td class="p-4 font-bold text-sheinPink">{{ number_format($product->price, 0) }} د.ع</td>
                            <td class="p-4 font-semibold text-gray-700 dark:text-gray-300">{{ $product->stock }}</td>
                            <td class="p-4 flex gap-2">
                                <a href="{{ route('admin.products.edit', $product->id) }}" class="bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 p-2 rounded-lg hover:bg-blue-100 transition" title="تعديل"><i class="fa-solid fa-pen-to-square"></i></a>
                                <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من الحذف؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 p-2 rounded-lg hover:bg-red-100 transition" title="حذف"><i class="fa-solid fa-trash-can"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-gray-500 dark:text-gray-400">لا توجد منتجات حالياً.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $products->links() }}</div>
    </div>
@endsection