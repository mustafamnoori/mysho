@extends('layouts.store')

@section('title', 'بطاقات الهدايا | متجري')

@section('content')
    @php
        $programEnabled = $settings->enabled();
        $loyaltyEnabled = $loyaltySetting->enabled() && $pointValue > 0;
        $defaultSendTo = old('send_to', 'gift');
        $minAmount = (float) $settings->min_amount;
        $maxAmount = (float) $settings->max_amount;
    @endphp

    <div class="container mx-auto max-w-6xl px-4 py-10 md:py-12">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white md:text-3xl">بطاقات الهدايا</h1>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">استبدل نقاط الولاء ببطاقات هدايا محددة وأرسلها لمن تحب عبر البريد الإلكتروني.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('cart.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-bold text-gray-700 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <i class="fa-solid fa-bag-shopping"></i> السلة
                </a>
                <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-sheinPink px-4 py-2.5 text-sm font-bold text-white shadow-lg transition hover:bg-red-600">
                    <i class="fa-solid fa-store"></i> تسوق الآن
                </a>
            </div>
        </div>

        @if(! $programEnabled)
            <div class="mb-8 rounded-2xl border border-yellow-200 bg-yellow-50 p-5 text-sm leading-7 text-yellow-800 dark:border-yellow-900/30 dark:bg-yellow-900/10 dark:text-yellow-300">
                <i class="fa-solid fa-circle-info ml-1"></i>
                نظام بطاقات الهدايا متوقف حالياً من قبل إدارة المتجر. يمكنك الاطلاع على بطاقاتك السابقة، لكن استبدال بطاقات جديدة غير متاح مؤقتاً.
            </div>
        @endif

        <!-- إحصائيات -->
        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <p class="text-xs font-bold text-gray-500 dark:text-gray-400">بطاقات اشتريتها</p>
                <p class="mt-2 text-3xl font-extrabold text-sky-600 dark:text-sky-400">{{ number_format((int) $stats['purchased']) }}</p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <p class="text-xs font-bold text-gray-500 dark:text-gray-400">بطاقات وصلتك كهدية</p>
                <p class="mt-2 text-3xl font-extrabold text-rose-600 dark:text-rose-400">{{ number_format((int) $stats['received']) }}</p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <p class="text-xs font-bold text-gray-500 dark:text-gray-400">إجمالي بطاقاتك</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-900 dark:text-white">{{ number_format((int) $stats['total_cards']) }}</p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <p class="text-xs font-bold text-gray-500 dark:text-gray-400">رصيد متاح للاستخدام</p>
                <p class="mt-2 text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format((float) $stats['available_balance'], 0) }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">د.ع</p>
            </div>
        </div>

        <div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-5">
            <!-- نموذج الشراء والإهداء -->
            <div class="lg:col-span-3">
                <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                    <div class="border-b border-gray-100 bg-gradient-to-l from-rose-50 via-pink-50 to-amber-50 p-6 dark:border-gray-800 dark:from-rose-900/20 dark:via-pink-900/10 dark:to-amber-900/10">
                        <h2 class="flex items-center gap-2 text-lg font-extrabold text-gray-900 dark:text-white">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-sheinPink shadow-sm dark:bg-gray-900">
                                <i class="fa-solid fa-gift"></i>
                            </span>
                            استبدل نقاطك ببطاقة هدايا
                        </h2>
                        <p class="mt-2 text-xs leading-6 text-gray-600 dark:text-gray-400">
                            رصيد نقاطك: <strong>{{ number_format((int) $loyaltyBalance) }} نقطة</strong>.
                            كل نقطة = {{ rtrim(rtrim(number_format($pointValue, 2, '.', ''), '0'), '.') }} د.ع.
                            @if((int) $settings->expiry_days > 0)
                                صلاحية البطاقة {{ number_format((int) $settings->expiry_days) }} يوماً من تاريخ الإصدار.
                            @else
                                البطاقة صالحة بدون تاريخ انتهاء.
                            @endif
                        </p>
                    </div>

                    @if($programEnabled && $loyaltyEnabled)
                        <form action="{{ route('gift-cards.store') }}" method="POST" class="space-y-5 p-6" data-gift-card-form>
                            @csrf

                            <div>
                                <label for="amount" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اختر قيمة بطاقة الهدايا</label>
                                <select id="amount" name="amount" required
                                        class="w-full rounded-xl border-2 {{ $errors->has('amount') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-extrabold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-800">
                                    @foreach($denominations as $denomination)
                                        @php
                                            $requiredPoints = (int) ceil($denomination / $pointValue);
                                        @endphp
                                        <option value="{{ (int) $denomination }}" @selected((string) old('amount', (int) $denominations[0]) === (string) (int) $denomination)>
                                            {{ number_format((float) $denomination, 0) }} د.ع — {{ number_format($requiredPoints) }} نقطة
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                            </div>

                            <div>
                                <label for="send_to" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">طريقة الاستلام</label>
                                <select id="send_to" name="send_to" required data-gift-card-send-to
                                        class="w-full rounded-xl border-2 {{ $errors->has('send_to') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-800">
                                    <option value="gift" @selected($defaultSendTo === 'gift')>إرسالها كهدية لشخص آخر</option>
                                    <option value="self" @selected($defaultSendTo === 'self')>استلامها للاستخدام الشخصي</option>
                                </select>
                                <x-input-error :messages="$errors->get('send_to')" class="mt-2" />
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2" data-gift-card-recipient-field @if($defaultSendTo === 'self') hidden @endif>
                                <div>
                                    <label for="recipient_name" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم المستلم</label>
                                    <input id="recipient_name" type="text" name="recipient_name" maxlength="120" data-gift-card-recipient
                                           value="{{ old('recipient_name') }}" placeholder="مثال: أحمد محمد"
                                           @if($defaultSendTo !== 'self') required @endif
                                           class="w-full rounded-xl border-2 {{ $errors->has('recipient_name') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-800">
                                    <x-input-error :messages="$errors->get('recipient_name')" class="mt-2" />
                                </div>
                                <div>
                                    <label for="recipient_email" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">بريد المستلم الإلكتروني</label>
                                    <input id="recipient_email" type="email" name="recipient_email" maxlength="190" dir="ltr" data-gift-card-recipient
                                           value="{{ old('recipient_email') }}" placeholder="friend@example.com"
                                           @if($defaultSendTo !== 'self') required @endif
                                           class="w-full rounded-xl border-2 {{ $errors->has('recipient_email') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-800">
                                    <x-input-error :messages="$errors->get('recipient_email')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <label for="sender_name" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم المرسل <span class="text-xs font-normal text-gray-400">(اختياري)</span></label>
                                <input id="sender_name" type="text" name="sender_name" maxlength="120"
                                       value="{{ old('sender_name') }}" placeholder="{{ auth()->user()->name }}"
                                       class="w-full rounded-xl border-2 {{ $errors->has('sender_name') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-800">
                                <x-input-error :messages="$errors->get('sender_name')" class="mt-2" />
                            </div>

                            <div>
                                <label for="message" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رسالة الهدية <span class="text-xs font-normal text-gray-400">(اختياري)</span></label>
                                <textarea id="message" name="message" rows="3" maxlength="500"
                                          placeholder="اكتب تهنئة أو رسالة قصيرة ترفق مع البطاقة..."
                                          class="w-full rounded-xl border-2 {{ $errors->has('message') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-800">{{ old('message') }}</textarea>
                                <x-input-error :messages="$errors->get('message')" class="mt-2" />
                            </div>

                            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-sheinPink py-3.5 font-bold text-white shadow-lg transition hover:bg-red-600">
                                <i class="fa-solid fa-coins"></i> استبدال النقاط وإرسال البطاقة
                            </button>
                        </form>
                    @else
                        <div class="p-6 text-sm leading-7 text-gray-500 dark:text-gray-400">
                            يمكنك العودة لاحقاً عند تفعيل النظام من إدارة المتجر.
                        </div>
                    @endif
                </div>
            </div>

            <!-- كيف تعمل -->
            <div class="lg:col-span-2">
                <div class="h-full rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                    <h2 class="mb-4 text-lg font-bold text-gray-900 dark:text-white"><i class="fa-solid fa-circle-info ml-1 text-sheinPink"></i> كيف تعمل بطاقات الهدايا؟</h2>
                    <ol class="space-y-3 text-sm leading-7 text-gray-600 dark:text-gray-400">
                        <li><strong class="text-gray-900 dark:text-white">1.</strong> اختر قيمة البطاقة وأدخل بيانات المستلم ورسالتك.</li>
                        <li><strong class="text-gray-900 dark:text-white">2.</strong> يصلك كود البطاقة في صفحتك، ويصل للمستلم بريد إلكتروني يحتوي الكود وقيمة الهدية.</li>
                        <li><strong class="text-gray-900 dark:text-white">3.</strong> يُدخل المستلم الكود في السلة أو صفحة الدفع ليُخصم الرصيد من إجمالي طلبه.</li>
                        <li><strong class="text-gray-900 dark:text-white">4.</strong> إذا كان الرصيد أكبر من قيمة الطلب يبقى المتبقي في البطاقة للطلبات القادمة، وإذا أُلغي الطلب يعود المبلغ المستخدم إليها.</li>
                    </ol>
                    <div class="mt-5 rounded-xl border border-amber-200/70 bg-amber-50/70 p-4 text-xs leading-6 text-amber-800 dark:border-amber-900/30 dark:bg-amber-900/10 dark:text-amber-300">
                        <i class="fa-solid fa-shield-halved ml-1"></i>
                        احتفظ بكود البطاقة ولا تشاركه إلا مع من تريد إهداءه؛ من يملك الكود يستطيع استخدام رصيده.
                    </div>
                </div>
            </div>
        </div>

        <!-- بطاقات اشتريتها -->
        <div class="mb-8 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-sheinDark">
            <div class="border-b border-gray-100 p-6 dark:border-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white"><i class="fa-solid fa-paper-plane ml-1 text-sheinPink"></i> بطاقات هدايا اشتريتها</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">البطاقات التي أصدرتها من حسابك (سواء لنفسك أو كهدية).</p>
            </div>
            <div class="p-6">
                @if($purchasedCards->isEmpty())
                    <div class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        <i class="fa-solid fa-gift mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                        لم تشترِ أي بطاقة هدايا حتى الآن.
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @foreach($purchasedCards as $card)
                            @include('gift-cards._card', ['card' => $card, 'mode' => 'purchased'])
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- بطاقات وصلتك -->
        <div class="mb-8 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-sheinDark">
            <div class="border-b border-gray-100 p-6 dark:border-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white"><i class="fa-solid fa-hand-holding-heart ml-1 text-sheinPink"></i> بطاقات هدايا وصلتك</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">البطاقات التي أرسلها لك آخرون إلى بريدك الإلكتروني.</p>
            </div>
            <div class="p-6">
                @if($receivedCards->isEmpty())
                    <div class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        <i class="fa-solid fa-envelope-open-text mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                        لم تصلك أي بطاقة هدايا من الآخرين بعد.
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @foreach($receivedCards as $card)
                            @include('gift-cards._card', ['card' => $card, 'mode' => 'received'])
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- سجل الحركات -->
        <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-sheinDark">
            <div class="border-b border-gray-100 p-6 dark:border-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white"><i class="fa-solid fa-clock-rotate-left ml-1 text-sheinPink"></i> آخر حركات بطاقات الهدايا</h2>
            </div>

            @if($transactions->isEmpty())
                <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">لا توجد حركات على بطاقاتك حتى الآن.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
                            <tr>
                                <th class="whitespace-nowrap px-5 py-3 font-bold">التاريخ</th>
                                <th class="whitespace-nowrap px-5 py-3 font-bold">النوع</th>
                                <th class="whitespace-nowrap px-5 py-3 font-bold">البطاقة</th>
                                <th class="whitespace-nowrap px-5 py-3 font-bold">المبلغ</th>
                                <th class="whitespace-nowrap px-5 py-3 font-bold">الرصيد بعدها</th>
                                <th class="px-5 py-3 font-bold">الوصف</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach($transactions as $transaction)
                                <tr class="transition hover:bg-gray-50/60 dark:hover:bg-gray-800/30">
                                    <td class="whitespace-nowrap px-5 py-3 text-xs text-gray-500 dark:text-gray-400">{{ $transaction->created_at?->format('Y-m-d h:i A') }}</td>
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $transaction->type_badge_classes }}">
                                            {{ $transaction->type_label }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-bold text-gray-700 dark:text-gray-300" dir="ltr">{{ $transaction->giftCard?->code ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 font-extrabold {{ (float) $transaction->amount >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ (float) $transaction->amount > 0 ? '+' : '' }}{{ number_format((float) $transaction->amount, 0) }} د.ع
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 font-bold text-gray-800 dark:text-gray-200">{{ number_format((float) $transaction->balance_after, 0) }} د.ع</td>
                                    <td class="px-5 py-3 text-xs text-gray-600 dark:text-gray-400">{{ $transaction->description ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
