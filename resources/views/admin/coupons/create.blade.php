@extends('layouts.admin')

@section('title', 'إضافة كوبون | لوحة التحكم')

@section('content')
    <div class="max-w-3xl mx-auto bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">إضافة كوبون خصم جديد</h1>
            <a href="{{ route('admin.coupons.index') }}" class="text-gray-500 hover:text-sheinPink transition text-sm font-bold"><i class="fa-solid fa-arrow-right"></i> عودة</a>
        </div>

        <form action="{{ route('admin.coupons.store') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">كود الخصم (بالإنجليزية)</label>
                    <input type="text" name="code" value="{{ old('code') }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition uppercase" placeholder="مثال: WELCOME10" required>
                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                </div>
                
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">نوع الخصم</label>
                    <select name="discount_type" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                        <option value="percent" {{ old('discount_type') === 'fixed' ? '' : 'selected' }}>نسبة مئوية (%)</option>
                        <option value="fixed" {{ old('discount_type') === 'fixed' ? 'selected' : '' }}>مبلغ ثابت (د.ع)</option>
                    </select>
                    <x-input-error :messages="$errors->get('discount_type')" class="mt-2" />
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">قيمة الخصم</label>
                    <input type="number" step="1" name="value" value="{{ old('value') }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                    <x-input-error :messages="$errors->get('value')" class="mt-2" />
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">أقل مبلغ للطلب (اختياري)</label>
                    <input type="number" step="1" name="min_order" value="{{ old('min_order') }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" placeholder="0">
                    <x-input-error :messages="$errors->get('min_order')" class="mt-2" />
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">تاريخ الانتهاء (اختياري)</label>
                    <input type="date" name="expires_at" value="{{ old('expires_at') }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">
                    <x-input-error :messages="$errors->get('expires_at')" class="mt-2" />
                </div>
            </div>

            <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-3.5 rounded-xl transition shadow-lg text-lg">حفظ الكوبون</button>
        </form>
    </div>
@endsection