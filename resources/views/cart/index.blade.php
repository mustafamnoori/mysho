@extends('layouts.store')

@section('title', 'سلة المشتريات | متجري')

@section('content')
    <div class="container mx-auto px-4 py-8 md:py-12">
        <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900 dark:text-white mb-8">سلة المشتريات</h1>

        @if(!empty($notices))
            <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 text-yellow-800 dark:text-yellow-300 p-4 mb-6 rounded-xl text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($notices as $notice) <li>{{ $notice }}</li> @endforeach
                </ul>
            </div>
        @endif

        @if(empty($cart))
            <div class="bg-white dark:bg-sheinDark p-16 text-center rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
                <i class="fa-solid fa-bag-shopping text-6xl text-gray-300 dark:text-gray-600 mb-6"></i>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">سلتك فارغة!</h2>
                <p class="text-gray-500 dark:text-gray-400 mb-8">يبدو أنك لم تقم بإضافة أي منتجات إلى السلة بعد.</p>
                <a href="{{ route('products.index') }}" class="inline-block bg-sheinPink hover:bg-red-600 text-white px-8 py-3 rounded-full font-bold transition shadow-lg">تصفح المنتجات</a>
            </div>
        @else
            <div class="flex flex-col lg:flex-row gap-8">
                
                <!-- قائمة المنتجات -->
                <div class="w-full lg:w-2/3">
                    <div class="bg-white dark:bg-sheinDark rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden">
                        @foreach($cart as $key => $details)
                            @php($productId = $details['product_id'] ?? $key)
                            <div class="flex flex-col sm:flex-row items-center gap-4 p-4 md:p-6 border-b border-gray-100 dark:border-gray-800 last:border-b-0">
                                
                                <!-- الصورة -->
                                <a href="{{ route('products.show', $productId) }}" class="w-full sm:w-24 h-32 sm:h-24 bg-gray-100 dark:bg-gray-800 rounded-xl overflow-hidden flex-shrink-0 group">
                                    @if(!empty($details['image']))
                                        <img src="{{ asset('storage/' . $details['image']) }}" alt="{{ $details['name'] }}" class="w-full h-full object-cover group-hover:opacity-90 transition-opacity">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center"><i class="fa-solid fa-image text-3xl text-gray-400"></i></div>
                                    @endif
                                </a>
                                
                                <div class="flex-grow text-center sm:text-right">
                                    <a href="{{ route('products.show', $productId) }}">
                                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1 hover:text-sheinPink transition">{{ $details['name'] }}</h3>
                                    </a>
                                    @if(!empty($details['variant_label']))
                                        <p class="mb-2 text-xs font-bold text-gray-500 dark:text-gray-400">
                                            <i class="fa-solid fa-tag ml-1 text-sheinPink"></i> {{ $details['variant_label'] }}
                                        </p>
                                    @endif
                                    <p class="text-sheinPink font-extrabold text-xl mb-4">{{ number_format($details['price'], 0) }} د.ع</p>
                                    
                                    <div class="flex items-center justify-center sm:justify-start gap-4">
                                        <!-- التحديث التلقائي للكمية عند التغيير -->
                                        <form action="{{ route('cart.update') }}" method="POST" class="flex items-center border border-gray-300 dark:border-gray-700 rounded-lg overflow-hidden bg-sheinLight dark:bg-gray-800">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="key" value="{{ $key }}">
                                            <input type="number" name="quantity" value="{{ $details['quantity'] }}" min="1" max="{{ $details['stock'] }}" 
                                                   data-auto-submit
                                                   class="w-16 text-center py-2 bg-transparent outline-none font-bold dark:text-white focus:ring-0 border-none">
                                            <div class="px-3 py-2 text-xs text-gray-500 border-r border-gray-300 dark:border-gray-600">الكمية</div>
                                        </form>
                                        
                                        <form action="{{ route('cart.remove', $key) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-gray-400 hover:text-red-500 transition-colors p-2" title="حذف"><i class="fa-solid fa-trash-can text-lg"></i></button>
                                        </form>
                                    </div>
                                </div>
                                
                                <div class="text-center sm:text-left w-full sm:w-auto mt-4 sm:mt-0 pt-4 sm:pt-0 border-t sm:border-t-0 border-gray-100 dark:border-gray-800">
                                    <p class="text-sm text-gray-500 mb-1">الإجمالي</p>
                                    <p class="text-lg font-extrabold text-gray-900 dark:text-white">{{ number_format($details['price'] * $details['quantity'], 0) }} د.ع</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- ملخص الطلب -->
                <div class="w-full lg:w-1/3">
                    <div class="bg-white dark:bg-sheinDark p-6 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 sticky top-24">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6 pb-4 border-b border-gray-100 dark:border-gray-800">ملخص الطلب</h2>
                        
                        <div class="mb-6">
                            @if($couponCode)
                                <div class="flex justify-between items-center bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-3 rounded-xl gap-2">
                                    <div class="min-w-0">
                                        <span class="block text-green-700 dark:text-green-400 font-bold text-sm" dir="ltr"><i class="fa-solid fa-tag ml-1"></i> {{ $couponCode }}</span>
                                        @if(!empty($couponFreeShipping))
                                            <span class="mt-0.5 block text-[11px] font-bold text-green-600 dark:text-green-300"><i class="fa-solid fa-truck-fast ml-1"></i> شحن مجاني على هذا الطلب</span>
                                        @endif
                                    </div>
                                    <form action="{{ route('cart.removeCoupon') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-red-500 text-sm hover:underline font-bold">إزالة</button>
                                    </form>
                                </div>
                            @else
                                <form action="{{ route('cart.applyCoupon') }}" method="POST">
                                    @csrf
                                    <div class="flex gap-2">
                                        <input type="text" name="code" value="{{ old('code') }}" placeholder="كود الخصم" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 text-sm focus:ring-2 focus:ring-sheinPink outline-none uppercase font-bold">
                                        <button type="submit" class="bg-gray-900 dark:bg-gray-700 text-white px-5 py-2 rounded-xl text-sm font-bold hover:bg-black transition">تطبيق</button>
                                    </div>
                                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                                </form>
                            @endif
                        </div>

                        <!-- بطاقة الهدايا -->
                        <div class="mb-6">
                            @if(($giftCard ?? null))
                                <div class="flex justify-between items-center bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800 p-3 rounded-xl gap-2">
                                    <div class="min-w-0">
                                        <span class="block text-rose-700 dark:text-rose-300 font-bold text-sm"><i class="fa-solid fa-gift ml-1"></i> بطاقة هدايا</span>
                                        <span class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 truncate" dir="ltr">{{ $giftCard->code }}</span>
                                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">الرصيد المتاح: {{ number_format((float) $giftCard->balance, 0) }} د.ع</span>
                                    </div>
                                    <form action="{{ route('cart.removeGiftCard') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-red-500 text-sm hover:underline font-bold">إزالة</button>
                                    </form>
                                </div>
                            @else
                                <form action="{{ route('cart.applyGiftCard') }}" method="POST">
                                    @csrf
                                    <div class="flex gap-2">
                                        <input type="text" name="gift_card_code" value="{{ old('gift_card_code') }}" placeholder="كود بطاقة الهدايا" dir="ltr" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 text-sm focus:ring-2 focus:ring-sheinPink outline-none uppercase font-bold">
                                        <button type="submit" class="bg-gray-900 dark:bg-gray-700 text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-black transition">تطبيق</button>
                                    </div>
                                    <x-input-error :messages="$errors->get('gift_card_code')" class="mt-2" />
                                </form>
                            @endif
                        </div>

                        @auth
                            @if(($loyaltySetting ?? null)?->enabled())
                                <div class="mb-6 rounded-xl border border-amber-200/70 bg-amber-50/70 p-3 text-xs dark:border-amber-900/30 dark:bg-amber-900/10">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-amber-800 dark:text-amber-300"><i class="fa-solid fa-coins ml-1"></i> نقاط الولاء</span>
                                        <span class="font-extrabold text-amber-700 dark:text-amber-300">{{ number_format((int) auth()->user()->loyalty_points) }} نقطة</span>
                                    </div>
                                    <p class="mt-1 leading-6 text-gray-600 dark:text-gray-400">
                                        يمكنك استبدال نقاطك بخصم على طلبك في صفحة الدفع.
                                        <a href="{{ route('loyalty.index') }}" class="font-bold text-sheinPink hover:underline">تفاصيل النقاط</a>
                                    </p>
                                </div>
                            @endif
                        @endauth

                        <div class="space-y-3 mb-6 text-sm">
                            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                                <span>المجموع الفرعي</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ number_format($total, 0) }} د.ع</span>
                            </div>
                            
                            @if($discount > 0)
                                <div class="flex justify-between text-green-600 dark:text-green-400">
                                    <span>الخصم</span>
                                    <span class="font-bold">- {{ number_format($discount, 0) }} د.ع</span>
                                </div>
                            @endif

                            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                                <span>الشحن</span>
                                <span class="font-bold text-gray-500 text-xs mt-1">يُحسب في الخطوة التالية</span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center border-t border-gray-100 dark:border-gray-800 pt-4 mb-8">
                            <span class="text-lg font-bold text-gray-900 dark:text-white">الإجمالي</span>
                            <span class="text-3xl font-extrabold text-sheinPink">{{ number_format($finalTotal, 0) }} د.ع</span>
                        </div>

                        <a href="{{ route('checkout.index') }}" class="block text-center w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-4 rounded-xl transition shadow-lg text-lg">
                            إتمام الطلب
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection