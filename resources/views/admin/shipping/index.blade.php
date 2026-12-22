@extends('layouts.admin')

@section('title', 'أسعار التوصيل | لوحة التحكم')

@section('content')
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        @php
            $canCreateShipping = auth()->user()->hasPermission('shipping.create');
            $canEditShipping = auth()->user()->hasPermission('shipping.edit');
            $canDeleteShipping = auth()->user()->hasPermission('shipping.delete');
        @endphp
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">أسعار التوصيل</h1>
            @if($canCreateShipping)
                <button type="button" data-shipping-add-open class="bg-sheinPink hover:bg-red-600 text-white px-5 py-2.5 rounded-xl font-bold transition shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-plus"></i> إضافة محافظة
                </button>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                        <th class="p-4 font-bold rounded-r-xl">المحافظة / المدينة</th>
                        <th class="p-4 font-bold">سعر التوصيل</th>
                        <th class="p-4 font-bold">الحالة</th>
                        <th class="p-4 font-bold rounded-l-xl">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($zones as $zone)
                        <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <td class="p-4">
                                <input form="shipping-edit-{{ $zone->id }}" type="text" name="city" value="{{ old('city', $zone->city) }}" @disabled(! $canEditShipping) class="w-full rounded-lg border-gray-300 disabled:opacity-70 dark:border-gray-600 dark:bg-gray-700">
                                @if(old('form_context') === 'edit-' . $zone->id)
                                    <x-input-error :messages="$errors->get('city')" class="mt-2" />
                                @endif
                            </td>
                            <td class="p-4">
                                <input form="shipping-edit-{{ $zone->id }}" type="number" name="cost" value="{{ old('cost', $zone->cost) }}" min="0" step="0.01" @disabled(! $canEditShipping) class="w-40 rounded-lg border-gray-300 disabled:opacity-70 dark:border-gray-600 dark:bg-gray-700" required>
                                @if(old('form_context') === 'edit-' . $zone->id)
                                    <x-input-error :messages="$errors->get('cost')" class="mt-2" />
                                @endif
                            </td>
                            <td class="p-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $zone->is_active ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">
                                    {{ $zone->is_active ? 'مفعلة' : 'متوقفة' }}
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex gap-2">
                                    @if($canEditShipping)
                                        <button type="submit" form="shipping-edit-{{ $zone->id }}" class="bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400 p-2 rounded-lg hover:bg-green-100 transition" title="حفظ">
                                            <i class="fa-solid fa-check"></i>
                                        </button>

                                        <form id="shipping-edit-{{ $zone->id }}" action="{{ route('admin.shipping.update', $zone) }}" method="POST" class="contents">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="form_context" value="edit-{{ $zone->id }}">
                                            <label class="inline-flex items-center gap-1 text-xs text-gray-600 dark:text-gray-300">
                                                <input type="checkbox" name="is_active" value="1" {{ $zone->is_active ? 'checked' : '' }} class="rounded text-sheinPink focus:ring-sheinPink">
                                                مفعلة
                                            </label>
                                        </form>
                                    @endif

                                    @if($canDeleteShipping)
                                        <form action="{{ route('admin.shipping.destroy', $zone) }}" method="POST" data-confirm="هل تريد حذف هذه المحافظة؟">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 p-2 rounded-lg hover:bg-red-100 transition" title="حذف">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-8 text-center text-gray-500 dark:text-gray-400">لا توجد محافظات مضافة حالياً.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canCreateShipping)
        <div data-shipping-add-modal {{ old('form_context') === 'create' ? '' : 'hidden' }} class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/60" data-shipping-add-close></div>
            <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800">
                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">إضافة محافظة</h2>
                    <button type="button" data-shipping-add-close class="text-gray-500 hover:text-sheinPink" aria-label="إغلاق">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form action="{{ route('admin.shipping.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="form_context" value="create">
                    <div class="mb-4">
                        <label for="shipping-city" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم المحافظة</label>
                        <input id="shipping-city" type="text" name="city" value="{{ old('city') }}" class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700" required>
                        <x-input-error :messages="$errors->get('city')" class="mt-2" />
                    </div>
                    <div class="mb-6">
                        <label for="shipping-cost" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">سعر التوصيل</label>
                        <input id="shipping-cost" type="number" name="cost" value="{{ old('cost', 0) }}" min="0" step="0.01" class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700" required>
                        <x-input-error :messages="$errors->get('cost')" class="mt-2" />
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-sheinPink px-5 py-3 font-bold text-white transition hover:bg-red-600">حفظ المحافظة</button>
                </form>
            </div>
        </div>
        @endif
    </div>
@endsection