@extends('layouts.admin')

@section('title', 'أسعار التوصيل | لوحة التحكم')

@section('content')
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">أسعار التوصيل</h1>
            <button class="bg-sheinPink hover:bg-red-600 text-white px-5 py-2.5 rounded-xl font-bold transition shadow-md flex items-center gap-2">
                <i class="fa-solid fa-plus"></i> إضافة محافظة
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                        <th class="p-4 font-bold rounded-r-xl">المحافظة / المدينة</th>
                        <th class="p-4 font-bold">سعر التوصيل</th>
                        <th class="p-4 font-bold rounded-l-xl">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- هذا مثال، يجب ربطه بالبيانات الحقيقية من قاعدة البيانات -->
                    <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                        <td class="p-4 font-bold text-gray-800 dark:text-gray-200">بغداد</td>
                        <td class="p-4 font-bold text-sheinPink">5,000 د.ع</td>
                        <td class="p-4 flex gap-2">
                            <button class="bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 p-2 rounded-lg hover:bg-blue-100 transition"><i class="fa-solid fa-pen-to-square"></i></button>
                            <button class="bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 p-2 rounded-lg hover:bg-red-100 transition"><i class="fa-solid fa-trash-can"></i></button>
                        </td>
                    </tr>
                    <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                        <td class="p-4 font-bold text-gray-800 dark:text-gray-200">أربيل</td>
                        <td class="p-4 font-bold text-sheinPink">7,000 د.ع</td>
                        <td class="p-4 flex gap-2">
                            <button class="bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 p-2 rounded-lg hover:bg-blue-100 transition"><i class="fa-solid fa-pen-to-square"></i></button>
                            <button class="bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 p-2 rounded-lg hover:bg-red-100 transition"><i class="fa-solid fa-trash-can"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection