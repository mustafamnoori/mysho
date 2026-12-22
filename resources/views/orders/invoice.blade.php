<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>فاتورة رقم {{ $order->order_number }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .invoice-box { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 font-sans py-8 px-4">

    <div class="max-w-3xl mx-auto mb-4 flex justify-between items-center no-print">
        <a href="{{ url()->previous() }}" class="text-sm font-bold text-gray-600 hover:text-gray-900">← العودة</a>
        <button type="button" data-print-invoice class="bg-pink-600 hover:bg-pink-700 text-white font-bold px-6 py-2.5 rounded-xl shadow transition">
            طباعة / حفظ كـ PDF
        </button>
    </div>

    <div class="invoice-box max-w-3xl mx-auto bg-white p-8 md:p-10 rounded-2xl shadow-sm border border-gray-200">
        <div class="flex justify-between items-start border-b border-gray-200 pb-6 mb-6">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900">{{ config('app.name', 'MyShop') }}</h1>
                <p class="text-sm text-gray-500 mt-1">فاتورة مبيعات إلكترونية</p>
            </div>
            <div class="text-left">
                <p class="text-sm text-gray-500">رقم الفاتورة / الطلب</p>
                <p class="text-lg font-extrabold text-pink-600">{{ $order->order_number }}</p>
                <p class="text-xs text-gray-500 mt-1">التاريخ: {{ $order->created_at->format('Y-m-d h:i A') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6 bg-gray-50 p-5 rounded-xl mb-8 text-sm">
            <div>
                <h2 class="font-bold text-gray-900 mb-2">بيانات العميل والشحن:</h2>
                <p><strong>الاسم:</strong> {{ $order->shipping_address['name'] ?? '-' }}</p>
                <p><strong>الهاتف:</strong> {{ $order->shipping_address['phone'] ?? '-' }}</p>
                <p><strong>المحافظة:</strong> {{ $order->shipping_address['city'] ?? '-' }}</p>
                <p><strong>العنوان:</strong> {{ $order->shipping_address['address'] ?? '-' }}</p>
            </div>
            <div>
                <h2 class="font-bold text-gray-900 mb-2">تفاصيل الدفع:</h2>
                <p><strong>طريقة الدفع:</strong> {{ $order->payment_method }}</p>
                <p><strong>حالة الطلب:</strong> {{ $order->status }}</p>
                @if($order->coupon_code)
                    <p><strong>كود الخصم:</strong> {{ $order->coupon_code }}</p>
                @endif
            </div>
        </div>

        <table class="w-full text-right border-collapse mb-8 text-sm">
            <thead>
                <tr class="bg-gray-900 text-white">
                    <th class="p-3 rounded-r-lg">#</th>
                    <th class="p-3">المنتج</th>
                    <th class="p-3">سعر الوحدة</th>
                    <th class="p-3">الكمية</th>
                    <th class="p-3 rounded-l-lg">المجموع</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $index => $item)
                    <tr class="border-b border-gray-200">
                        <td class="p-3">{{ $index + 1 }}</td>
                        <td class="p-3 font-bold">
                            {{ $item->product ? $item->product->name : 'منتج محذوف' }}
                            @if($item->variant_label)
                                <span class="mt-1 block text-xs font-normal text-gray-500">{{ $item->variant_label }}</span>
                            @endif
                        </td>
                        <td class="p-3">{{ number_format($item->price, 0) }} د.ع</td>
                        <td class="p-3">{{ $item->quantity }}</td>
                        <td class="p-3 font-bold">{{ number_format($item->price * $item->quantity, 0) }} د.ع</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="w-full md:w-1/2 mr-auto space-y-2 text-sm">
            <div class="flex justify-between text-gray-600">
                <span>المجموع الفرعي:</span>
                <span class="font-bold">{{ number_format($subtotal, 0) }} د.ع</span>
            </div>
            @php
                $couponDiscountValue = $couponDiscount ?? $discount;
                $pointsDiscountValue = $pointsDiscount ?? (float) ($order->points_discount ?? 0);
                $giftCardDiscountValue = $giftCardDiscount ?? (float) ($order->gift_card_discount ?? 0);
            @endphp
            @if($pointsDiscountValue > 0)
                <div class="flex justify-between text-emerald-600">
                    <span>خصم نقاط الولاء ({{ number_format((int) $order->points_redeemed) }} نقطة):</span>
                    <span class="font-bold">- {{ number_format($pointsDiscountValue, 0) }} د.ع</span>
                </div>
            @endif
            @if($giftCardDiscountValue > 0)
                <div class="flex justify-between text-rose-600">
                    <span>خصم بطاقة الهدايا{{ $order->gift_card_code ? ' (' . $order->gift_card_code . ')' : '' }}:</span>
                    <span class="font-bold">- {{ number_format($giftCardDiscountValue, 0) }} د.ع</span>
                </div>
            @endif
            @if($couponDiscountValue > 0)
                <div class="flex justify-between text-green-600">
                    <span>الخصم{{ $order->coupon_code ? ' (' . $order->coupon_code . ')' : '' }}:</span>
                    <span class="font-bold">- {{ number_format($couponDiscountValue, 0) }} د.ع</span>
                </div>
            @endif
            @if(($freeShippingDiscount ?? 0) > 0)
                <div class="flex justify-between text-green-600">
                    <span>شحن مجاني{{ $order->coupon_code ? ' (' . $order->coupon_code . ')' : '' }}:</span>
                    <span class="font-bold">- {{ number_format($freeShippingDiscount, 0) }} د.ع</span>
                </div>
            @endif
            <div class="flex justify-between text-gray-600">
                <span>تكلفة التوصيل ({{ $order->shipping_address['city'] ?? '' }}):</span>
                <span class="font-bold">{{ number_format($shipping, 0) }} د.ع</span>
            </div>
            <div class="flex justify-between text-lg font-extrabold text-gray-900 border-t border-gray-300 pt-3">
                <span>الإجمالي النهائي:</span>
                <span class="text-pink-600">{{ number_format($order->total, 0) }} د.ع</span>
            </div>
        </div>

        <div class="mt-10 pt-6 border-t border-gray-200 text-center text-xs text-gray-400">
            شكراً لتسوقكم معنا!
        </div>
    </div>

</body>
</html>
