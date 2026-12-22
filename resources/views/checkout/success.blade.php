@extends('layouts.store')

@section('title', 'تم الطلب بنجاح | متجري')

@section('content')
    <style>
        @keyframes scaleIn {
            0% { transform: scale(0); opacity: 0; }
            80% { transform: scale(1.1); }
            100% { transform: scale(1); opacity: 1; }
        }
        .animate-success {
            animation: scaleIn 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }
    </style>

    <div class="container mx-auto px-4 py-12 flex justify-center">
        <div class="w-full max-w-2xl bg-white dark:bg-sheinDark rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden">
            
            <div class="bg-green-50 dark:bg-green-900/20 p-8 text-center border-b border-gray-100 dark:border-gray-800">
                <div class="w-20 h-20 bg-green-100 dark:bg-green-800 text-green-500 dark:text-green-400 rounded-full flex items-center justify-center mx-auto mb-4 shadow-sm animate-success">
                    <i class="fa-solid fa-check text-4xl"></i>
                </div>
                <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">شكراً لك! تم استلام طلبك.</h1>
                <p class="text-gray-500 dark:text-gray-400">رقم الطلب الخاص بك هو: <strong class="text-sheinPink text-lg">{{ $order->order_number }}</strong></p>
            </div>
            
            <div class="p-6 md:p-8">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">ملخص المنتجات</h2>
                
                <div class="space-y-4 mb-6">
                    @foreach($order->items as $item)
                        <div class="flex items-center gap-4">
                            <a href="{{ $item->product ? route('products.show', $item->product->id) : '#' }}" class="w-16 h-20 bg-gray-100 dark:bg-gray-800 rounded-lg overflow-hidden flex-shrink-0">
                                @if($item->product && $item->product->images && isset($item->product->images[0]))
                                    <img src="{{ asset('storage/' . $item->product->images[0]) }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center"><i class="fa-solid fa-image text-gray-400"></i></div>
                                @endif
                            </a>
                            <div class="flex-grow">
                                <a href="{{ $item->product ? route('products.show', $item->product->id) : '#' }}" class="text-sm font-bold text-gray-800 dark:text-gray-200 hover:text-sheinPink transition">
                                    {{ $item->product ? $item->product->name : 'منتج محذوف' }}
                                </a>
                                @if($item->variant_label)
                                    <p class="text-xs font-bold text-sheinPink mt-0.5">{{ $item->variant_label }}</p>
                                @endif
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">الكمية: {{ $item->quantity }}</p>
                            </div>
                            <div class="font-bold text-gray-800 dark:text-gray-200 text-sm">
                                {{ number_format($item->price * $item->quantity, 0) }} د.ع
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($order->coupon_code && ((float) $order->coupon_discount > 0 || $order->coupon_free_shipping))
                    <div class="mb-4 flex flex-col gap-2 rounded-xl border border-green-100 bg-green-50 p-4 text-sm dark:border-green-900/30 dark:bg-green-900/10 sm:flex-row sm:items-center sm:justify-between">
                        <span class="font-bold text-green-700 dark:text-green-400">
                            <i class="fa-solid fa-ticket ml-1"></i>
                            تم تطبيق كوبون الخصم <span class="font-mono" dir="ltr">{{ $order->coupon_code }}</span>
                            @if((float) $order->coupon_discount > 0)
                                — خصم {{ number_format((float) $order->coupon_discount, 0) }} د.ع
                            @endif
                            @if($order->coupon_free_shipping)
                                — شحن مجاني
                            @endif
                        </span>
                    </div>
                @endif

                @if((int) $order->points_redeemed > 0 || (float) $order->points_discount > 0)
                    <div class="mb-4 flex flex-col gap-2 rounded-xl border border-emerald-100 bg-emerald-50 p-4 text-sm dark:border-emerald-900/30 dark:bg-emerald-900/10 sm:flex-row sm:items-center sm:justify-between">
                        <span class="font-bold text-emerald-700 dark:text-emerald-400">
                            <i class="fa-solid fa-coins ml-1"></i>
                            تم استبدال {{ number_format((int) $order->points_redeemed) }} نقطة بخصم {{ number_format((float) $order->points_discount, 0) }} د.ع
                        </span>
                        <a href="{{ route('loyalty.index') }}" class="text-xs font-bold text-sheinPink hover:underline">عرض رصيد نقاطي</a>
                    </div>
                @endif

                @if((float) $order->gift_card_discount > 0)
                    <div class="mb-4 flex flex-col gap-2 rounded-xl border border-rose-100 bg-rose-50 p-4 text-sm dark:border-rose-900/30 dark:bg-rose-900/10 sm:flex-row sm:items-center sm:justify-between">
                        <span class="font-bold text-rose-700 dark:text-rose-300">
                            <i class="fa-solid fa-gift ml-1"></i>
                            تم خصم {{ number_format((float) $order->gift_card_discount, 0) }} د.ع باستخدام بطاقة الهدايا
                            <span class="font-mono" dir="ltr">{{ $order->gift_card_code }}</span>
                        </span>
                        @if($order->giftCard)
                            <span class="text-xs font-bold text-gray-600 dark:text-gray-300">
                                الرصيد المتبقي بالبطاقة: {{ number_format((float) $order->giftCard->balance, 0) }} د.ع
                            </span>
                        @endif
                    </div>
                @endif

                @if((int) $order->points_earned > 0)
                    <div class="mb-6 flex items-center gap-3 rounded-xl border border-amber-200/80 bg-amber-50 p-4 text-sm dark:border-amber-900/30 dark:bg-amber-900/10">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-900/40 dark:text-amber-400">
                            <i class="fa-solid fa-gift"></i>
                        </span>
                        <span class="font-bold text-amber-800 dark:text-amber-300">
                            مبروك! اكتسبت <span class="text-lg font-extrabold">{{ number_format((int) $order->points_earned) }}</span> نقطة ولاء من هذا الطلب.
                        </span>
                    </div>
                @endif

                <div class="bg-sheinLight dark:bg-gray-800 p-4 rounded-xl flex justify-between items-center mb-8 border border-gray-100 dark:border-gray-700">
                    <span class="font-bold text-gray-800 dark:text-gray-200">الإجمالي المدفوع (عند الاستلام):</span>
                    <span class="text-2xl font-extrabold text-sheinPink">{{ number_format($order->total, 0) }} د.ع</span>
                </div>

                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="{{ route('customer.orders.track', $order->id) }}" class="flex-1 text-center bg-sheinLight dark:bg-gray-800 text-gray-900 dark:text-white font-bold py-3 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-700 transition">
                        تتبع الطلب
                    </a>
                    <a href="{{ route('products.index') }}" class="flex-1 text-center bg-sheinPink hover:bg-red-600 text-white font-bold py-3 rounded-xl transition shadow-lg">
                        مواصلة التسوق
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection