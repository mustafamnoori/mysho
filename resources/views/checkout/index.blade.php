@extends('layouts.store')

@section('title', 'إتمام الطلب | متجري')

@section('content')
    <div class="container mx-auto px-4 py-8 md:py-12">
        <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900 dark:text-white mb-8">إتمام الطلب</h1>

        @if(!empty($notices))
            <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 text-yellow-800 dark:text-yellow-300 p-4 mb-6 rounded-xl text-sm">
                <p class="font-bold mb-2">تم تحديث سلتك قبل التأكيد، يرجى مراجعتها:</p>
                <ul class="list-disc list-inside space-y-1">
                    @foreach($notices as $notice) <li>{{ $notice }}</li> @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-col lg:flex-row gap-8">
            <div class="w-full lg:w-2/3">
                <div class="bg-white dark:bg-sheinDark p-6 md:p-8 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6 pb-4 border-b border-gray-100 dark:border-gray-800">بيانات الشحن</h2>
                    
                    <form action="{{ route('checkout.store') }}" method="POST">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">الاسم الكامل</label>
                                <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" 
                                       class="w-full bg-sheinLight dark:bg-gray-800 border-2 {{ $errors->has('name') ? 'border-red-500' : 'border-transparent' }} rounded-xl p-3 focus:ring-0 focus:border-sheinPink outline-none transition" required>
                                @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">رقم الهاتف</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" 
                                       class="w-full bg-sheinLight dark:bg-gray-800 border-2 {{ $errors->has('phone') ? 'border-red-500' : 'border-transparent' }} rounded-xl p-3 focus:ring-0 focus:border-sheinPink outline-none transition" required>
                                @error('phone') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">المدينة / المحافظة</label>
                            <select name="shipping_zone_id" id="shipping_zone_select" 
                                    class="w-full bg-sheinLight dark:bg-gray-800 border-2 {{ $errors->has('shipping_zone_id') ? 'border-red-500' : 'border-transparent' }} rounded-xl p-3 focus:ring-0 focus:border-sheinPink outline-none transition font-bold" required>
                                <option value="" data-cost="0">-- اختر المحافظة لحساب التوصيل --</option>
                                @foreach($shippingZones as $zone)
                                    <option value="{{ $zone->id }}" data-cost="{{ $zone->cost }}" {{ old('shipping_zone_id') == $zone->id ? 'selected' : '' }}>
                                        {{ $zone->city }} ({{ number_format($zone->cost, 0) }} د.ع)
                                    </option>
                                @endforeach
                            </select>
                            @error('shipping_zone_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-8">
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">العنوان بالتفصيل (المنطقة، أقرب نقطة دالة)</label>
                            <textarea name="address" rows="3" 
                                      class="w-full bg-sheinLight dark:bg-gray-800 border-2 {{ $errors->has('address') ? 'border-red-500' : 'border-transparent' }} rounded-xl p-3 focus:ring-0 focus:border-sheinPink outline-none transition" required>{{ old('address') }}</textarea>
                            @error('address') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6 pb-4 border-b border-gray-100 dark:border-gray-800">طريقة الدفع</h2>
                        <div class="bg-sheinLight dark:bg-gray-800 p-4 rounded-xl mb-8 flex items-center gap-3 border-2 border-sheinPink cursor-pointer">
                            <input type="radio" checked disabled class="w-5 h-5 text-sheinPink focus:ring-sheinPink">
                            <span class="font-bold text-gray-900 dark:text-white">الدفع عند الاستلام (Cash on Delivery)</span>
                        </div>

                        <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white text-lg font-bold py-4 rounded-xl transition shadow-lg flex justify-center items-center gap-2">
                            <i class="fa-solid fa-shield-check"></i> تأكيد الطلب النهائي
                        </button>
                    </form>
                </div>
            </div>

            <div class="w-full lg:w-1/3">
                <div class="bg-white dark:bg-sheinDark p-6 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 sticky top-24">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6 pb-4 border-b border-gray-100 dark:border-gray-800">ملخص الطلب</h2>

                    <div class="space-y-4 mb-6 max-h-80 overflow-y-auto pl-1 scrollbar-hide">
                        @foreach($cart as $id => $details)
                            <div class="flex items-center gap-3">
                                <div class="relative w-16 h-20 bg-gray-100 dark:bg-gray-800 rounded-lg overflow-hidden flex-shrink-0">
                                    @if(!empty($details['image']))
                                        <img src="{{ asset('storage/' . $details['image']) }}" alt="{{ $details['name'] }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center"><i class="fa-solid fa-image text-gray-400"></i></div>
                                    @endif
                                    <span class="absolute top-0 right-0 bg-gray-900 text-white text-xs font-bold px-2 py-0.5 rounded-bl-lg">{{ $details['quantity'] }}</span>
                                </div>
                                <div class="flex-grow min-w-0">
                                    <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 truncate">{{ $details['name'] }}</h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ number_format($details['price'], 0) }} د.ع</p>
                                </div>
                                <div class="font-bold text-gray-800 dark:text-gray-200 text-sm">{{ number_format($details['price'] * $details['quantity'], 0) }} د.ع</div>
                            </div>
                        @endforeach
                        <a href="{{ route('cart.index') }}" class="block text-center text-xs text-sheinPink hover:underline pt-1">تعديل السلة</a>
                    </div>

                    <div class="space-y-3 mb-6 text-sm border-t border-gray-100 dark:border-gray-800 pt-4">
                        <div class="flex justify-between text-gray-600 dark:text-gray-400">
                            <span>المجموع الفرعي</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ number_format($total, 0) }} د.ع</span>
                        </div>
                        
                        @if($discount > 0)
                            <div class="flex justify-between text-green-600 dark:text-green-400">
                                <span>الخصم ({{ $couponCode }})</span>
                                <span class="font-bold">- {{ number_format($discount, 0) }} د.ع</span>
                            </div>
                        @endif

                        <div class="flex justify-between text-gray-600 dark:text-gray-400">
                            <span>تكلفة التوصيل</span>
                            <span id="shipping_cost_display" class="font-bold text-gray-900 dark:text-white">اختر المحافظة</span>
                        </div>
                    </div>

                    <div class="flex justify-between items-center border-t border-gray-100 dark:border-gray-800 pt-4">
                        <span class="text-lg font-bold text-gray-900 dark:text-white">الإجمالي</span>
                        <span id="grand_total_display" class="text-3xl font-extrabold text-sheinPink">{{ number_format($finalTotal, 0) }} د.ع</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const select = document.getElementById('shipping_zone_select');
            const shippingDisplay = document.getElementById('shipping_cost_display');
            const totalDisplay = document.getElementById('grand_total_display');
            const baseTotal = {{ (float) $finalTotal }};

            function formatIQD(num) {
                return Math.round(num).toLocaleString('en-US') + ' د.ع';
            }

            function updateShipping() {
                const option = select.options[select.selectedIndex];
                if (!option || !option.value) {
                    shippingDisplay.textContent = 'اختر المحافظة';
                    totalDisplay.textContent = formatIQD(baseTotal);
                    return;
                }
                const cost = parseFloat(option.dataset.cost || 0);
                shippingDisplay.textContent = cost === 0 ? 'مجاني' : formatIQD(cost);
                totalDisplay.textContent = formatIQD(baseTotal + cost);
            }

            select.addEventListener('change', updateShipping);
            updateShipping();
        });
    </script>
@endsection