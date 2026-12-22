@extends('layouts.admin')

@section('title', 'تفاصيل الطلب | لوحة التحكم')

@section('content')
 <div class="max-w-4xl mx-auto">
 <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center text-sm font-bold text-gray-500 hover:text-sheinPink mb-6 transition">
 <i class="fa-solid fa-arrow-right ml-2"></i> العودة للطلبات
 </a>

 <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8 mb-6">
 <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b border-gray-100 dark:border-gray-700 pb-6 mb-6">
 <div>
 <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">الطلب: <span class="text-sheinPink">{{ $order->order_number }}</span></h1>
 <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">التاريخ: {{ $order->created_at->format('Y-m-d h:i A') }}</p>
 </div>

 @if(auth()->user()->hasPermission('orders.update_status'))
 <form action="{{ route('admin.orders.updateStatus', $order->id) }}" method="POST" class="w-full md:w-auto">
 @csrf
 @method('PATCH')

 <div class="flex flex-col gap-2 sm:flex-row">
 <select name="status" class="bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition font-bold text-sm">
 @foreach(\App\Models\Order::statusLabels() as $value => $label)
 <option value="{{ $value }}" {{ $order->status === $value ? 'selected' : '' }}>{{ $label }}</option>
 @endforeach
 </select>

 <input type="text" name="note" value="{{ old('note') }}" maxlength="255"
 placeholder="ملاحظة للتتبع (اختياري)"
 class="bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition text-sm sm:w-56">

 <button type="submit" class="bg-sheinPink text-white px-5 py-3 rounded-xl font-bold hover:bg-red-600 transition shadow-md">تحديث</button>
 </div>

 <x-input-error :messages="$errors->get('status')" class="mt-2" />
 <x-input-error :messages="$errors->get('note')" class="mt-2" />
 </form>
 @endif
 </div>

 <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
 <div class="bg-sheinLight dark:bg-gray-900/50 p-5 rounded-xl border border-gray-100 dark:border-gray-700">
 <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3"><i class="fa-solid fa-location-dot text-sheinPink ml-2"></i> بيانات الشحن</h2>
 <p class="mb-1 text-sm"><span class="text-gray-500">الاسم:</span> <strong>{{ $order->shipping_address['name'] ?? '—' }}</strong></p>
 <p class="mb-1 text-sm"><span class="text-gray-500">الهاتف:</span> {{ $order->shipping_address['phone'] ?? '—' }}</p>
 <p class="mb-1 text-sm"><span class="text-gray-500">المدينة:</span> {{ $order->shipping_address['city'] ?? '—' }}</p>
 <p class="text-sm"><span class="text-gray-500">العنوان:</span> {{ $order->shipping_address['address'] ?? '—' }}</p>
 </div>

 <div class="bg-sheinLight dark:bg-gray-900/50 p-5 rounded-xl border border-gray-100 dark:border-gray-700">
 <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3"><i class="fa-solid fa-credit-card text-sheinPink ml-2"></i> بيانات الدفع</h2>
 <p class="mb-1 text-sm"><span class="text-gray-500">طريقة الدفع:</span> {{ $order->payment_method }}</p>
 @if($order->coupon_code)
 <p class="mb-1 text-sm"><span class="text-gray-500">كوبون الخصم:</span> <strong dir="ltr">{{ $order->coupon_code }}</strong>
 @if((float) $order->coupon_discount > 0)
 <span class="font-bold text-green-600 dark:text-green-400">(- {{ number_format((float) $order->coupon_discount, 0) }} د.ع)</span>
 @endif
 @if($order->coupon_free_shipping)
 <span class="font-bold text-green-600 dark:text-green-400">(شحن مجاني)</span>
 @endif
 </p>
 @endif
 @if((float) $order->points_discount > 0)
 <p class="mb-1 text-sm"><span class="text-gray-500">خصم النقاط:</span> <span class="font-bold text-emerald-600 dark:text-emerald-400">- {{ number_format((float) $order->points_discount, 0) }} د.ع</span> ({{ number_format((int) $order->points_redeemed) }} نقطة)</p>
 @endif
 @if((int) $order->points_earned > 0)
 <p class="mb-1 text-sm"><span class="text-gray-500">نقاط مكتسبة:</span> <span class="font-bold text-amber-600 dark:text-amber-400">+ {{ number_format((int) $order->points_earned) }} نقطة</span></p>
 @endif
 <p class="mb-1 text-sm"><span class="text-gray-500">الإجمالي:</span> <strong class="text-sheinPink text-lg">{{ number_format($order->total, 0) }} د.ع</strong></p>
 <p class="text-sm"><span class="text-gray-500">العميل:</span> {{ $order->user ? $order->user->email : 'غير مسجل' }}</p>
 </div>
 </div>
 </div>

 <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8 mb-6">
 <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6">سجل حالة الطلب</h2>
 <x-order-timeline :order="$order" />
 </div>

 <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8">
 <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6">المنتجات المطلوبة</h2>
 <div class="overflow-x-auto">
 <table class="w-full text-right">
 <thead>
 <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
 <th class="p-3 font-bold rounded-r-xl">المنتج</th>
 <th class="p-3 font-bold">السعر</th>
 <th class="p-3 font-bold">الكمية</th>
 <th class="p-3 font-bold rounded-l-xl">المجموع</th>
 </tr>
 </thead>
 <tbody>
 @foreach($order->items as $item)
 <tr class="border-b border-gray-100 dark:border-gray-700">
 <td class="p-3 font-bold text-gray-800 dark:text-gray-200">
 {{ $item->product ? $item->product->name : 'منتج محذوف' }}
 @if($item->variant_label)
 <span class="mt-1 block text-xs font-normal text-sheinPink">{{ $item->variant_label }}</span>
 @endif
 </td>
 <td class="p-3 text-sm text-gray-600 dark:text-gray-400">{{ number_format($item->price, 0) }} د.ع</td>
 <td class="p-3 font-bold text-gray-800 dark:text-gray-200">{{ $item->quantity }}</td>
 <td class="p-3 font-bold text-sheinPink">{{ number_format($item->price * $item->quantity, 0) }} د.ع</td>
 </tr>
 @endforeach
 </tbody>
 </table>
 </div>
 </div>
 </div>
@endsection
