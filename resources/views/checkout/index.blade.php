@extends('layouts.store')

@section('title', 'إتمام الطلب | متجري')

@section('content')
    @php
        $oldPoints = max(0, (int) old('points_to_redeem', 0));
        $maxPoints = (int) ($loyalty['max_points'] ?? 0);
        $initialPoints = $maxPoints > 0 ? min($oldPoints, $maxPoints) : 0;
        $initialPointsDiscount = $maxPoints > 0
            ? min((float) $finalTotal, round($initialPoints * (float) $loyalty['point_value'], 2))
            : 0.0;
        $initialGrandTotal = round(max(0, (float) $finalTotal - $initialPointsDiscount), 2);
        $initialEstimatedEarn = (int) floor(max(0, round((float) $finalTotal - $initialPointsDiscount, 2)) / 1000 * (float) $loyalty['earn_rate']);
        $giftCardApplied = $giftCard ?? null;
        $initialGiftCardDiscount = $giftCardApplied
            ? round(min((float) $giftCardApplied->balance, $initialGrandTotal), 2)
            : 0.0;
        $initialGrandTotal = round(max(0, $initialGrandTotal - $initialGiftCardDiscount), 2);
        $earnRateText = rtrim(rtrim(number_format((float) $loyalty['earn_rate'], 2, '.', ''), '0'), '.');
        $pointValueText = rtrim(rtrim(number_format((float) $loyalty['point_value'], 2, '.', ''), '0'), '.');
    @endphp

    <div class="container mx-auto px-4 py-8 md:py-12" data-checkout-base-total="{{ (float) $finalTotal }}">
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
                    @php
                        $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
                        $selectedAddressId = old('address_id', $defaultAddress?->id);
                    @endphp

                    <div class="mb-6 flex items-center justify-between gap-3 border-b border-gray-100 pb-4 dark:border-gray-800">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">بيانات الشحن</h2>
                        <a href="{{ route('addresses.index') }}" class="text-xs font-bold text-sheinPink hover:underline">
                            <i class="fa-solid fa-address-book ml-1"></i> إدارة العناوين
                        </a>
                    </div>

                    <form action="{{ route('checkout.store') }}" method="POST">
                        @csrf

                        <div data-checkout-address>
                            <x-input-error :messages="$errors->get('address_id')" class="mb-4" />

                            @if ($addresses->isNotEmpty())
                                <p class="mb-3 text-sm font-bold text-gray-700 dark:text-gray-300">اختر عنوان الشحن</p>

                                <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @foreach ($addresses as $address)
                                        <label class="relative block cursor-pointer rounded-xl border-2 border-gray-200 bg-white p-4 transition hover:border-sheinPink dark:border-gray-700 dark:bg-gray-800">
                                            <input type="radio" name="address_id" value="{{ $address->id }}"
                                                   data-address-zone="{{ $address->shipping_zone_id }}"
                                                   @checked((string) $selectedAddressId === (string) $address->id)
                                                   class="peer sr-only">
                                            <span aria-hidden="true" class="pointer-events-none absolute inset-0 rounded-xl border-2 border-transparent transition peer-checked:border-sheinPink peer-checked:bg-sheinPink/5"></span>
                                            <i class="fa-solid fa-circle-check absolute left-4 top-4 hidden text-sheinPink peer-checked:block" aria-hidden="true"></i>
                                            <span class="relative block min-w-0">
                                                <span class="block text-sm font-bold text-gray-900 dark:text-white">
                                                    {{ $address->display_label }}
                                                    @if ($address->is_default)
                                                        <span class="mr-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">افتراضي</span>
                                                    @endif
                                                </span>
                                                <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">{{ $address->recipient_name }} — <span dir="ltr">{{ $address->phone }}</span></span>
                                                <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">{{ $address->city }} — {{ $address->address }}</span>
                                            </span>
                                        </label>
                                    @endforeach

                                    <label class="relative block cursor-pointer rounded-xl border-2 border-dashed border-gray-300 bg-white p-4 transition hover:border-sheinPink dark:border-gray-700 dark:bg-gray-800">
                                        <input type="radio" name="address_id" value=""
                                               data-address-zone=""
                                               @checked((string) $selectedAddressId === '')
                                               class="peer sr-only">
                                        <span aria-hidden="true" class="pointer-events-none absolute inset-0 rounded-xl border-2 border-transparent transition peer-checked:border-sheinPink peer-checked:bg-sheinPink/5"></span>
                                        <span class="relative flex items-center gap-3">
                                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-sheinPink/10 text-sheinPink">
                                                <i class="fa-solid fa-plus"></i>
                                            </span>
                                            <span>
                                                <span class="block text-sm font-bold text-gray-900 dark:text-white">إضافة عنوان جديد</span>
                                                <span class="block text-xs text-gray-500 dark:text-gray-400">أدخل عنواناً آخر لهذا الطلب</span>
                                            </span>
                                        </span>
                                    </label>
                                </div>
                            @else
                                <input type="hidden" name="address_id" value="">
                            @endif

                            <div data-checkout-manual>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">الاسم الكامل</label>
                                        <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}"
                                               class="w-full bg-sheinLight dark:bg-gray-800 border-2 {{ $errors->has('name') ? 'border-red-500' : 'border-transparent' }} rounded-xl p-3 focus:ring-0 focus:border-sheinPink outline-none transition" required>
                                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">رقم الهاتف</label>
                                        <input type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}"
                                               class="w-full bg-sheinLight dark:bg-gray-800 border-2 {{ $errors->has('phone') ? 'border-red-500' : 'border-transparent' }} rounded-xl p-3 focus:ring-0 focus:border-sheinPink outline-none transition" required>
                                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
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
                                    <x-input-error :messages="$errors->get('shipping_zone_id')" class="mt-2" />
                                </div>

                                <div class="mb-6">
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">العنوان بالتفصيل (المنطقة، أقرب نقطة دالة)</label>
                                    <textarea name="address" rows="3"
                                              class="w-full bg-sheinLight dark:bg-gray-800 border-2 {{ $errors->has('address') ? 'border-red-500' : 'border-transparent' }} rounded-xl p-3 focus:ring-0 focus:border-sheinPink outline-none transition" required>{{ old('address') }}</textarea>
                                    <x-input-error :messages="$errors->get('address')" class="mt-2" />
                                </div>

                                <div class="mb-8 rounded-xl border border-gray-100 bg-sheinLight p-4 dark:border-gray-800 dark:bg-gray-800">
                                    <label class="flex cursor-pointer items-center gap-2 text-sm font-bold text-gray-700 dark:text-gray-300">
                                        <input type="checkbox" name="save_address" value="1" @checked(! $errors->any() || old('save_address')) class="h-5 w-5 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
                                        حفظ هذا العنوان في دفتر العناوين
                                    </label>
                                    <div class="mt-3">
                                        <input type="text" name="label" maxlength="50" value="{{ old('label') }}" placeholder="اسم العنوان (اختياري): المنزل، العمل..."
                                               class="w-full rounded-xl border-2 {{ $errors->has('label') ? 'border-red-500' : 'border-transparent' }} bg-white p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                        <x-input-error :messages="$errors->get('label')" class="mt-2" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6 pb-4 border-b border-gray-100 dark:border-gray-800">طريقة الدفع</h2>
                        <div class="bg-sheinLight dark:bg-gray-800 p-4 rounded-xl mb-8 flex items-center gap-3 border-2 border-sheinPink cursor-pointer">
                            <input type="radio" checked disabled class="w-5 h-5 text-sheinPink focus:ring-sheinPink">
                            <span class="font-bold text-gray-900 dark:text-white">الدفع عند الاستلام (Cash on Delivery)</span>
                        </div>

                        <div class="mb-6 rounded-xl border border-green-100 bg-green-50/60 p-4 dark:border-green-900/30 dark:bg-green-900/10">
                            <label class="flex cursor-pointer items-start gap-3 text-sm leading-6 text-gray-700 dark:text-gray-300">
                                <input type="checkbox" name="whatsapp_opt_in" value="1" @checked(old('whatsapp_opt_in', true))
                                       class="mt-1 h-5 w-5 rounded border-gray-300 text-[#25d366] focus:ring-[#25d366] dark:border-gray-600 dark:bg-gray-800">
                                <span>
                                    <span class="font-bold"><i class="fa-brands fa-whatsapp text-[#25d366]"></i> أرسل لي تحديثات الطلب عبر واتساب</span>
                                    <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">تأكيد الطلب وتغيّر حالته فقط، على رقم الهاتف أعلاه.</span>
                                </span>
                            </label>
                        </div>

                        @if($loyalty['enabled'])
                            <div data-points-widget
                                 data-point-value="{{ (float) $loyalty['point_value'] }}"
                                 data-earn-rate="{{ (float) $loyalty['earn_rate'] }}"
                                 data-base-total="{{ (float) $finalTotal }}"
                                 data-max-points="{{ $maxPoints }}"
                                 class="mb-6 rounded-xl border border-amber-200/80 bg-amber-50/70 p-4 dark:border-amber-900/30 dark:bg-amber-900/10">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-sm font-bold text-amber-900 dark:text-amber-300"><i class="fa-solid fa-coins ml-1"></i> نقاط الولاء</h3>
                                    <span class="rounded-full bg-white/80 px-3 py-1 text-xs font-extrabold text-amber-800 shadow-sm dark:bg-gray-800 dark:text-amber-300">
                                        رصيدك: {{ number_format((int) $loyalty['balance']) }} نقطة
                                    </span>
                                </div>

                                @if($maxPoints > 0 && $maxPoints >= (int) $loyalty['min_redeem_points'])
                                    <p class="mt-2 text-xs leading-6 text-gray-600 dark:text-gray-400">
                                        كل نقطة = {{ $pointValueText }} د.ع خصم. يمكنك استخدام حتى <strong>{{ number_format($maxPoints) }} نقطة</strong>
                                        (بحد أدنى {{ number_format((int) $loyalty['min_redeem_points']) }} نقطة، وبما لا يتجاوز {{ (int) $loyalty['max_redeem_percent'] }}% من قيمة الطلب بعد الكوبون).
                                    </p>
                                    <div class="mt-3 flex flex-wrap items-end gap-3">
                                        <div class="min-w-[10rem] flex-1">
                                            <label for="points_to_redeem" class="mb-1.5 block text-xs font-bold text-gray-700 dark:text-gray-300">عدد النقاط المراد استبدالها</label>
                                            <input id="points_to_redeem" type="number" name="points_to_redeem" inputmode="numeric" min="0" max="{{ $maxPoints }}" step="1"
                                                   value="{{ old('points_to_redeem', 0) }}" data-points-input
                                                   class="w-full rounded-xl border-2 {{ $errors->has('points_to_redeem') ? 'border-red-500' : 'border-transparent' }} bg-white p-3 text-sm font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-800">
                                            <x-input-error :messages="$errors->get('points_to_redeem')" class="mt-2" />
                                        </div>
                                        <button type="button" data-points-max class="rounded-xl bg-gray-900 px-4 py-3 text-xs font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                                            استخدام أقصى عدد
                                        </button>
                                    </div>
                                    <p class="mt-2 text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                        قيمة الخصم من النقاط: <span data-points-value-preview>{{ number_format($initialPointsDiscount, 0) }}</span> د.ع
                                        <span class="mx-1 text-gray-300 dark:text-gray-600">•</span>
                                        نقاط ستكسبها من الطلب: <span data-points-earn-preview>{{ $initialEstimatedEarn }}</span> نقطة
                                    </p>
                                @elseif((int) $loyalty['balance'] < (int) $loyalty['min_redeem_points'])
                                    <p class="mt-2 text-xs leading-6 text-gray-600 dark:text-gray-400">
                                        أجمع {{ number_format(max(0, (int) $loyalty['min_redeem_points'] - max(0, (int) $loyalty['balance']))) }} نقطة إضافية على الأقل لتتمكن من استبدال نقاطك كخصم على طلبك القادم.
                                        (كل 1,000 د.ع مشتريات = {{ $earnRateText }} نقطة)
                                    </p>
                                @else
                                    <p class="mt-2 text-xs leading-6 text-gray-600 dark:text-gray-400">
                                        رصيدك الحالي لا يسمح بالاستبدال في هذا الطلب حسب حدود النظام (الحد الأدنى {{ number_format((int) $loyalty['min_redeem_points']) }} نقطة وبحد أقصى {{ (int) $loyalty['max_redeem_percent'] }}% من قيمة الطلب).
                                    </p>
                                @endif
                            </div>
                        @endif

                        <div class="mb-6 rounded-xl border border-gray-100 bg-sheinLight/60 p-4 dark:border-gray-800 dark:bg-gray-800/40">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200"><i class="fa-solid fa-ticket ml-1 text-sheinPink"></i> كود الخصم</h3>
                                @if($couponCode)
                                    <button type="submit"
                                            formaction="{{ route('cart.removeCoupon') }}"
                                            formmethod="POST"
                                            class="text-xs font-bold text-red-500 hover:underline">
                                        إزالة الكوبون
                                    </button>
                                @endif
                            </div>
                            @if($couponCode)
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="rounded-lg border border-green-200 bg-green-50 px-3 py-1.5 text-sm font-extrabold tracking-wider text-green-700 dark:border-green-800 dark:bg-green-900/20 dark:text-green-400" dir="ltr">{{ $couponCode }}</span>
                                    @if(!empty($couponFreeShipping))
                                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700 dark:bg-green-900/30 dark:text-green-300"><i class="fa-solid fa-truck-fast ml-1"></i> شحن مجاني</span>
                                    @endif
                                </div>
                            @else
                                <div class="mt-3 flex gap-2">
                                    <input type="text" name="code" value="{{ old('code') }}" placeholder="أدخل كود الخصم" dir="ltr"
                                           class="w-full rounded-xl border-2 {{ $errors->has('code') ? 'border-red-500' : 'border-transparent' }} bg-white p-3 text-sm font-bold uppercase outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                    <button type="submit"
                                            formaction="{{ route('cart.applyCoupon') }}"
                                            formmethod="POST"
                                            class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                                        تطبيق
                                    </button>
                                </div>
                            @endif
                            <x-input-error :messages="$errors->get('code')" class="mt-2" />
                            <p class="mt-2 text-[11px] leading-5 text-gray-500 dark:text-gray-400">أدخل كود خصم لتطبيقه على الطلب قبل التأكيد.</p>
                        </div>

                        @if($giftCardApplied)
                            <div class="mb-6 rounded-xl border border-rose-200/80 bg-rose-50/70 p-4 dark:border-rose-900/30 dark:bg-rose-900/10">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-sm font-bold text-rose-800 dark:text-rose-300"><i class="fa-solid fa-gift ml-1"></i> بطاقة الهدايا</h3>
                                    <button type="submit"
                                            formaction="{{ route('cart.removeGiftCard') }}"
                                            formmethod="POST"
                                            class="text-xs font-bold text-red-500 hover:underline">
                                        إزالة البطاقة
                                    </button>
                                </div>
                                <p class="mt-2 font-mono text-sm font-extrabold tracking-wider text-gray-900 dark:text-white" dir="ltr">{{ $giftCardApplied->code }}</p>
                                <p class="mt-1 text-xs leading-6 text-gray-600 dark:text-gray-400">
                                    الرصيد المتاح: <strong class="text-rose-700 dark:text-rose-300">{{ number_format((float) $giftCardApplied->balance, 0) }} د.ع</strong>.
                                    يُخصم من إجمالي الطلب بعد النقاط والشحن، ويبقى أي رصيد متبقٍ للطلبات القادمة.
                                </p>
                                <x-input-error :messages="$errors->get('gift_card_code')" class="mt-2" />
                            </div>
                        @else
                            <div class="mb-6 rounded-xl border border-gray-100 bg-sheinLight/60 p-4 dark:border-gray-800 dark:bg-gray-800/40">
                                <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200"><i class="fa-solid fa-gift ml-1 text-sheinPink"></i> بطاقة الهدايا</h3>
                                <div class="mt-3">
                                    <div class="flex gap-2">
                                        <input type="text" name="gift_card_code" value="{{ old('gift_card_code') }}" placeholder="GC-XXXX-XXXX-XXXX" dir="ltr"
                                               class="w-full rounded-xl border-2 {{ $errors->has('gift_card_code') ? 'border-red-500' : 'border-transparent' }} bg-white p-3 text-sm font-bold uppercase outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                        <button type="submit"
                                                formaction="{{ route('cart.applyGiftCard') }}"
                                                formmethod="POST"
                                                class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                                            تطبيق
                                        </button>
                                    </div>
                                    <x-input-error :messages="$errors->get('gift_card_code')" class="mt-2" />
                                </div>
                                <p class="mt-2 text-[11px] leading-5 text-gray-500 dark:text-gray-400">أدخل كود بطاقة هدايا لاستخدام رصيدها كخصم على هذا الطلب.</p>
                            </div>
                        @endif

                        <button type="submit"
                                data-checkout-submit
                                class="w-full bg-sheinPink hover:bg-red-600 text-white text-lg font-bold py-4 rounded-xl transition shadow-lg flex justify-center items-center gap-2">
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
                                    @if(!empty($details['variant_label']))
                                        <p class="mt-0.5 text-[11px] font-bold text-gray-500 dark:text-gray-400">{{ $details['variant_label'] }}</p>
                                    @endif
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

                        @if(!empty($couponFreeShipping))
                            <div class="flex justify-between text-green-600 dark:text-green-400">
                                <span>الكوبون ({{ $couponCode }})</span>
                                <span class="font-bold">شحن مجاني</span>
                            </div>
                        @endif

                        @if($loyalty['enabled'])
                            <div class="flex justify-between text-emerald-600 dark:text-emerald-400" data-points-discount-row @if($initialPointsDiscount <= 0) hidden @endif>
                                <span>خصم النقاط (<span data-points-used-label>{{ $initialPoints }}</span> نقطة)</span>
                                <span class="font-bold" data-points-discount-display>- {{ number_format($initialPointsDiscount, 0) }} د.ع</span>
                            </div>
                        @endif

                        @if($giftCardApplied)
                            <div class="flex justify-between text-rose-600 dark:text-rose-400" data-gift-card-discount-row @if($initialGiftCardDiscount <= 0) hidden @endif>
                                <span>بطاقة الهدايا (<span dir="ltr">{{ $giftCardApplied->code }}</span>)</span>
                                <span class="font-bold" data-gift-card-discount-display>- {{ number_format($initialGiftCardDiscount, 0) }} د.ع</span>
                            </div>
                        @endif

                        <div class="flex justify-between text-gray-600 dark:text-gray-400">
                            <span>تكلفة التوصيل</span>
                            <span id="shipping_cost_display" class="font-bold text-gray-900 dark:text-white">اختر المحافظة</span>
                        </div>
                    </div>

                    <div class="flex justify-between items-center border-t border-gray-100 dark:border-gray-800 pt-4">
                        <span class="text-lg font-bold text-gray-900 dark:text-white">الإجمالي</span>
                        <span id="grand_total_display" class="text-3xl font-extrabold text-sheinPink">{{ number_format($initialGrandTotal, 0) }} د.ع</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection