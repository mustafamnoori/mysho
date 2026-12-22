@extends('layouts.admin')

@section('title', 'إدارة المنتجات | لوحة التحكم')

@section('content')
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex flex-wrap justify-between items-center gap-3 mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">إدارة المنتجات</h1>
            <div class="flex flex-wrap items-center gap-2">
                @if(auth()->user()->hasPermission('reports.export'))
                    <a href="{{ route('admin.reports.products.export', 'xlsx') }}" class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-700 transition hover:border-emerald-400 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300" title="تصدير المنتجات إلى Excel">
                        <i class="fa-solid fa-file-excel"></i> Excel
                    </a>
                    <a href="{{ route('admin.reports.products.export', 'pdf') }}" class="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-sm font-bold text-red-700 transition hover:border-red-400 hover:bg-red-100 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300" title="تصدير المنتجات إلى PDF">
                        <i class="fa-solid fa-file-pdf"></i> PDF
                    </a>
                @endif
                @if(auth()->user()->hasPermission('products.create'))
                    <a href="{{ route('admin.products.create') }}" class="bg-sheinPink hover:bg-red-600 text-white px-5 py-2.5 rounded-xl font-bold transition shadow-md flex items-center gap-2">
                        <i class="fa-solid fa-plus"></i> إضافة منتج
                    </a>
                @endif
            </div>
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
                            <td class="p-4 font-bold text-gray-800 dark:text-gray-200">
                                {{ $product->name }}
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if($product->is_featured)
                                        <span class="rounded-full bg-yellow-100 px-2 py-0.5 text-[10px] font-bold text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300">مميز</span>
                                    @endif
                                    @if($product->flash_sale_active)
                                        <span class="rounded-full bg-sheinPink/10 px-2 py-0.5 text-[10px] font-bold text-sheinPink dark:bg-sheinPink/20">عرض نشط</span>
                                    @elseif($product->flash_sale_price !== null && $product->flash_sale_ends_at !== null)
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-500 dark:bg-gray-700 dark:text-gray-400">عرض منتهي</span>
                                    @endif
                                    @if(($product->variants_count ?? 0) > 0)
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ $product->variants_count }} متغير</span>
                                    @endif
                                </div>
                            </td>
                            <td class="p-4"><span class="bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 px-3 py-1 rounded-full text-xs font-bold">{{ $product->category ? $product->category->name : 'غير محدد' }}</span></td>
                            <td class="p-4 font-bold text-sheinPink">{{ number_format($product->price, 0) }} د.ع</td>
                            <td class="p-4 font-semibold text-gray-700 dark:text-gray-300">{{ $product->stock }}</td>
                            <td class="p-4 flex gap-2">
                                @if(auth()->user()->hasPermission('products.edit'))
                                    <a href="{{ route('admin.products.edit', $product->id) }}" class="bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 p-2 rounded-lg hover:bg-blue-100 transition" title="تعديل"><i class="fa-solid fa-pen-to-square"></i></a>
                                @endif
                                @if(auth()->user()->hasPermission('products.delete'))
                                    <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST" data-confirm="هل أنت متأكد من الحذف؟">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 p-2 rounded-lg hover:bg-red-100 transition" title="حذف"><i class="fa-solid fa-trash-can"></i></button>
                                    </form>
                                @endif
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