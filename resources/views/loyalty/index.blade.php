@extends('layouts.store')

@section('title', 'نقاطي | متجري')

@section('content')
    <div class="container mx-auto max-w-5xl px-4 py-10 md:py-12">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white md:text-3xl">نقاط الولاء</h1>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">اكسب النقاط بعد تأكيد الدفع أو التسليم واستبدلها كخصم على مشترياتك القادمة.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('referrals.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm font-bold text-amber-700 transition hover:border-amber-300 hover:bg-amber-100 dark:border-amber-900/40 dark:bg-amber-900/20 dark:text-amber-300">
                    <i class="fa-solid fa-user-plus"></i> دعوة الأصدقاء واكسب نقاطاً
                </a>
                <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-sheinPink px-5 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-red-600">
                    <i class="fa-solid fa-bag-shopping"></i> تسوق الآن
                </a>
            </div>
        </div>

        @if($settings->enabled())
            @php
                $balance = (int) $user->loyalty_points;
                $negativeBalance = $balance < 0;
            @endphp
            <div class="mb-8 grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-2xl border {{ $negativeBalance ? 'border-red-200/70 bg-gradient-to-br from-red-50 to-rose-50 dark:border-red-900/30 dark:from-red-900/20 dark:to-rose-900/10' : 'border-amber-200/70 bg-gradient-to-br from-amber-50 to-orange-50 dark:border-amber-900/30 dark:from-amber-900/20 dark:to-orange-900/10' }} p-6">
                    <p class="text-xs font-bold {{ $negativeBalance ? 'text-red-700 dark:text-red-400' : 'text-amber-700 dark:text-amber-400' }}">الرصيد الحالي</p>
                    <p class="mt-2 text-4xl font-extrabold {{ $negativeBalance ? 'text-red-900 dark:text-red-300' : 'text-amber-900 dark:text-amber-300' }}">{{ number_format($balance) }}</p>
                    @if($negativeBalance)
                        <p class="mt-1 text-sm font-bold text-red-700 dark:text-red-400">رصيد مدين (أقل من الصفر)</p>
                        <p class="mt-3 text-xs leading-6 text-red-700 dark:text-red-300">
                            لا يمكنك استخدام النقاط حالياً قبل تسوية الرصيد السالب. تواصل مع إدارة المتجر إن كنت تعتقد أن ذلك حدث بالخطأ.
                        </p>
                    @else
                        <p class="mt-1 text-sm font-bold text-amber-700 dark:text-amber-400">نقطة متاحة للاستبدال</p>
                        <p class="mt-3 text-xs text-gray-600 dark:text-gray-400">
                            قيمتها الحالية: {{ number_format((int) round($balance * (float) $settings->point_value), 0) }} د.ع خصم
                        </p>
                    @endif
                </div>

                <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">إجمالي النقاط المكتسبة</p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($totalEarned) }}</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">نقطة</p>
                </div>

                <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">إجمالي النقاط المستبدلة</p>
                    <p class="mt-2 text-3xl font-extrabold text-sky-600 dark:text-sky-400">{{ number_format($totalRedeemed) }}</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">نقطة</p>
                </div>
            </div>

            <div class="mb-8 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <h2 class="mb-4 text-lg font-bold text-gray-900 dark:text-white"><i class="fa-solid fa-circle-info ml-1 text-sheinPink"></i> كيف يعمل نظام النقاط؟</h2>
                <ul class="space-y-2 text-sm leading-7 text-gray-600 dark:text-gray-400">
                    <li>• تكسب <strong class="text-gray-900 dark:text-white">{{ rtrim(rtrim(number_format((float) $settings->earn_rate, 2, '.', ''), '0'), '.') }} نقطة</strong> عن كل <strong>1,000 د.ع</strong> بعد تأكيد دفع الطلب أو تسليمه، وقيمة مشترياتك بعد الخصومات (بدون التوصيل).</li>
                    <li>• كل نقطة تساوي <strong class="text-gray-900 dark:text-white">{{ rtrim(rtrim(number_format((float) $settings->point_value, 2, '.', ''), '0'), '.') }} د.ع</strong> عند استبدالها كخصم في صفحة إتمام الطلب.</li>
                    <li>• الحد الأدنى لاستخدام النقاط هو {{ number_format((int) $settings->min_redeem_points) }} نقطة، وبحد أقصى {{ (int) $settings->max_redeem_percent }}% من قيمة الطلب بعد الكوبون.</li>
                    <li>• عند إلغاء أي طلب تُعاد النقاط التي استبدلتها ويُسحب ما اكتسبته من ذلك الطلب.</li>
                </ul>
            </div>
        @else
            <div class="mb-8 rounded-2xl border border-yellow-200 bg-yellow-50 p-5 text-sm text-yellow-800 dark:border-yellow-900/30 dark:bg-yellow-900/10 dark:text-yellow-300">
                نظام نقاط الولاء متوقف حالياً من قبل إدارة المتجر. يبقى رصيدك محفوظاً ويمكنك استخدامه عند إعادة تفعيله.
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-sheinDark">
            <div class="border-b border-gray-100 p-6 dark:border-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white"><i class="fa-solid fa-clock-rotate-left ml-1 text-sheinPink"></i> سجل حركات النقاط</h2>
            </div>

            @if($transactions->isEmpty())
                <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    <i class="fa-solid fa-coins mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                    لا توجد حركات نقاط حتى الآن. ابدأ بالتسوق لكسب أول نقاطك!
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
                            <tr>
                                <th class="px-5 py-3 font-bold">الحركة</th>
                                <th class="px-5 py-3 font-bold">الطلب</th>
                                <th class="px-5 py-3 font-bold">النقاط</th>
                                <th class="px-5 py-3 font-bold">الرصيد بعدها</th>
                                <th class="px-5 py-3 font-bold">التاريخ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach($transactions as $transaction)
                                <tr class="transition hover:bg-gray-50/60 dark:hover:bg-gray-800/30">
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $transaction->type_badge_classes }}">
                                            {{ $transaction->type_label }}
                                        </span>
                                        @if($transaction->description)
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $transaction->description }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-xs font-bold text-gray-600 dark:text-gray-300">
                                        @if($transaction->order)
                                            <a href="{{ route('customer.orders.show', $transaction->order->id) }}" class="text-sheinPink hover:underline" dir="ltr">{{ $transaction->order->order_number }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 font-extrabold {{ $transaction->points >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}" dir="ltr">
                                        {{ $transaction->points > 0 ? '+' : '' }}{{ number_format($transaction->points) }}
                                    </td>
                                    <td class="px-5 py-4 font-bold text-gray-700 dark:text-gray-300">{{ number_format((int) $transaction->balance_after) }}</td>
                                    <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400">{{ $transaction->created_at?->format('Y-m-d h:i A') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-gray-100 p-4 dark:border-gray-800">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
