@extends('layouts.store')

@section('title', 'دعوة الأصدقاء | متجري')

@section('content')

    <div class="container mx-auto max-w-5xl px-4 py-10 md:py-12">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white md:text-3xl">برنامج الإحالة</h1>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">شارك رابطك الخاص مع أصدقائك؛ بعد تأكيد أول طلب مدفوع أو تسليمه تحصلان معاً على نقاط ولاء.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('loyalty.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm font-bold text-amber-700 transition hover:bg-amber-100 dark:border-amber-900/40 dark:bg-amber-900/20 dark:text-amber-300">
                    <i class="fa-solid fa-coins"></i> نقاطي
                </a>
                <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-sheinPink px-4 py-2.5 text-sm font-bold text-white shadow-lg transition hover:bg-red-600">
                    <i class="fa-solid fa-bag-shopping"></i> تسوق الآن
                </a>
            </div>
        </div>

        @if(! $programEnabled)
            <div class="mb-8 rounded-2xl border border-yellow-200 bg-yellow-50 p-5 text-sm leading-7 text-yellow-800 dark:border-yellow-900/30 dark:bg-yellow-900/10 dark:text-yellow-300">
                <i class="fa-solid fa-circle-info ml-1"></i>
                @if(! $loyaltyEnabled)
                    نظام نقاط الولاء متوقف حالياً من قبل إدارة المتجر، لذا لا تُمنح مكافآت الإحالة الجديدة حتى إعادة تفعيله. يمكنك مشاركة رابطك، وسيتم ربط الدعوات الجديدة.
                @else
                    برنامج الإحالة متوقف حالياً من قبل إدارة المتجر. يمكنك مشاركة رابطك، وسيتم ربط الدعوات الجديدة، لكن مكافآت النقاط لا تُمنح أثناء التوقف.
                @endif
            </div>
        @endif

        <!-- رابط الدعوة الخاص -->
        <div class="mb-8 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-sheinDark">
            <div class="border-b border-gray-100 bg-gradient-to-l from-pink-50 via-rose-50 to-amber-50 p-6 dark:border-gray-800 dark:from-pink-900/20 dark:via-rose-900/10 dark:to-amber-900/10">
                <h2 class="flex items-center gap-2 text-lg font-extrabold text-gray-900 dark:text-white">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-sheinPink shadow-sm dark:bg-gray-900">
                        <i class="fa-solid fa-link"></i>
                    </span>
                    رابط الإحالة الخاص بك
                </h2>
                <p class="mt-2 text-xs leading-6 text-gray-600 dark:text-gray-400">
                    هذا الرابط خاص بحسابك. كل صديق يسجّل من خلاله ويُدفع ويُسلّم أول طلب يمنحك
                    <strong class="text-amber-700 dark:text-amber-400">{{ number_format((int) $settings->referrer_points) }} نقطة</strong>
                    ويمنحه
                    <strong class="text-sheinPink">{{ number_format((int) $settings->referred_points) }} نقطة</strong>.
                </p>
            </div>

            <div class="p-6">
                <div class="flex flex-col gap-3 lg:flex-row">
                    <label for="referral-link" class="sr-only">رابط الإحالة</label>
                    <input id="referral-link" type="text" readonly value="{{ $link }}" dir="ltr"
                           class="w-full flex-grow rounded-xl border border-gray-200 bg-sheinLight px-4 py-3 text-sm font-bold text-gray-700 outline-none transition focus:border-sheinPink dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-copy-target="referral-link"
                                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-gray-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600 lg:flex-none">
                            <i class="fa-solid fa-copy"></i> نسخ الرابط
                        </button>
                        <a href="{{ $whatsappShareUrl }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-600 lg:flex-none">
                            <i class="fa-brands fa-whatsapp text-lg"></i> مشاركة عبر واتساب
                        </a>
                    </div>
                </div>
                <p class="mt-3 text-[11px] text-gray-400" dir="ltr">كود الإحالة: {{ $code }}</p>
            </div>
        </div>

        <!-- إحصائيات العميل -->
        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <p class="text-xs font-bold text-gray-500 dark:text-gray-400">الأصدقاء المدعوون</p>
                <p class="mt-2 text-3xl font-extrabold text-sky-600 dark:text-sky-400">{{ number_format($stats['invited']) }}</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">حساب مسجّل عبر رابطك</p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <p class="text-xs font-bold text-gray-500 dark:text-gray-400">إحالات مكتملة</p>
                <p class="mt-2 text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($stats['rewarded']) }}</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">نفّذوا أول طلب بنجاح</p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <p class="text-xs font-bold text-gray-500 dark:text-gray-400">نقاط كسبتها من الإحالة</p>
                <p class="mt-2 text-3xl font-extrabold text-amber-600 dark:text-amber-400">{{ number_format($stats['points_earned']) }}</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">نقطة</p>
            </div>
        </div>

        @if($received)
            <!-- حالة الدعوة التي وصل بها العميل -->
            <div class="mb-8 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <h2 class="mb-3 flex items-center gap-2 text-lg font-bold text-gray-900 dark:text-white">
                    <i class="fa-solid fa-hand-holding-heart text-sheinPink"></i> دعوة وصلت إليك
                </h2>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm leading-7 text-gray-600 dark:text-gray-400">
                        تم تسجيلك عبر دعوة من
                        <strong class="text-gray-900 dark:text-white">{{ $received->referrer?->name ?? 'صديقك' }}</strong>.
                        @if($received->status === \App\Models\Referral::STATUS_PENDING)
                            نفّذ أول طلب لتحصل على <strong class="text-sheinPink">{{ number_format((int) $settings->referred_points) }} نقطة</strong> مكافأة.
                        @elseif($received->status === \App\Models\Referral::STATUS_REWARDED)
                            حصلت على <strong class="text-emerald-600 dark:text-emerald-400">{{ number_format((int) $received->referred_points) }} نقطة</strong> مكافأة إحالة.
                        @else
                            تم عكس مكافأة الإحالة ({{ number_format((int) $received->referred_points) }} نقطة) بسبب إلغاء الطلب الأول.
                        @endif
                    </p>
                    <span class="inline-flex w-fit rounded-full px-3 py-1.5 text-xs font-bold {{ $received->status_badge_classes }}">
                        {{ $received->status_label }}
                    </span>
                </div>
            </div>
        @endif

        <!-- كيف يعمل البرنامج -->
        <div class="mb-8 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
            <h2 class="mb-4 text-lg font-bold text-gray-900 dark:text-white"><i class="fa-solid fa-circle-info ml-1 text-sheinPink"></i> كيف يعمل برنامج الإحالة؟</h2>
            <ol class="space-y-2 text-sm leading-7 text-gray-600 dark:text-gray-400">
                <li>1. انسخ رابطك الخاص أو شاركه مباشرة مع أصدقائك عبر واتساب.</li>
                <li>2. يسجّل صديقك حساباً جديداً من خلال رابطك، فيُربط تلقائياً بدعوتك.</li>
                <li>3. عند تأكيد دفع صديقك لأول طلب أو تسليمه، تُضاف إلى رصيدك <strong class="text-amber-700 dark:text-amber-400">{{ number_format((int) $settings->referrer_points) }} نقطة</strong> وإلى رصيده <strong class="text-sheinPink">{{ number_format((int) $settings->referred_points) }} نقطة</strong>.</li>
                <li>4. إذا أُلغي ذلك الطلب تُسحب المكافأة من الطرفين وتُعاد عند إعادة تفعيل الطلب.</li>
            </ol>
        </div>

        <!-- قائمة الإحالات -->
        <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-sheinDark">
            <div class="border-b border-gray-100 p-6 dark:border-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white"><i class="fa-solid fa-user-group ml-1 text-sheinPink"></i> الأصدقاء الذين دعوتهم</h2>
            </div>

            @if($invited->isEmpty())
                <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    <i class="fa-solid fa-user-plus mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                    لم تدعُ أي صديق بعد. انسخ رابطك وشاركه لتبدأ بكسب النقاط!
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
                            <tr>
                                <th class="px-5 py-3 font-bold">الصديق</th>
                                <th class="px-5 py-3 font-bold">الحالة</th>
                                <th class="px-5 py-3 font-bold">مكافأتك</th>
                                <th class="px-5 py-3 font-bold">تاريخ التسجيل</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach($invited as $referral)
                                <tr class="transition hover:bg-gray-50/60 dark:hover:bg-gray-800/30">
                                    <td class="px-5 py-4">
                                        <p class="font-bold text-gray-900 dark:text-white">{{ $referral->referred?->name ?? 'عميل' }}</p>
                                        <p class="mt-0.5 text-xs text-gray-400">{{ $referral->referred?->email }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $referral->status_badge_classes }}">
                                            {{ $referral->status_label }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 font-extrabold {{ $referral->status === \App\Models\Referral::STATUS_REWARDED ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }}">
                                        {{ $referral->status === \App\Models\Referral::STATUS_REWARDED ? '+' . number_format((int) $referral->referrer_points) . ' نقطة' : '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-xs text-gray-500 dark:text-gray-400">{{ $referral->created_at?->format('Y-m-d') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-gray-100 p-4 dark:border-gray-800">
                    {{ $invited->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
