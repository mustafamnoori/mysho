@php
    $usable = $card->isUsable();
@endphp

<div class="flex flex-col gap-4 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900/40">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-bold text-gray-400">كود البطاقة</p>
            <p dir="ltr" class="mt-0.5 truncate font-mono text-base font-extrabold tracking-wider text-gray-900 dark:text-white">{{ $card->code }}</p>
        </div>
        <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $card->status_badge_classes }}">
            {{ $card->status_label }}
        </span>
    </div>

    <div class="flex items-end justify-between gap-3">
        <div>
            <p class="text-[11px] font-bold text-gray-400">الرصيد المتبقي</p>
            <p class="text-2xl font-extrabold text-sheinPink">
                {{ number_format((float) $card->balance, 0) }}
                <span class="text-xs font-bold text-gray-400">د.ع</span>
            </p>
        </div>
        <p class="text-[11px] text-gray-400">القيمة الأصلية: {{ number_format((float) $card->initial_balance, 0) }} د.ع</p>
    </div>

    <div class="space-y-1.5 text-xs leading-6 text-gray-500 dark:text-gray-400">
        @if(($mode ?? '') === 'purchased')
            <p>
                المستلم:
                <strong class="text-gray-800 dark:text-gray-200">{{ $card->recipient_name ?: '—' }}</strong>
                @if($card->recipient_email)
                    <span dir="ltr" class="text-[11px]">({{ $card->recipient_email }})</span>
                @endif
            </p>
        @else
            <p>
                من:
                <strong class="text-gray-800 dark:text-gray-200">{{ $card->sender_name ?: ($card->purchaser?->name ?? 'متجرنا') }}</strong>
            </p>
        @endif

        @if(filled($card->message))
            <p class="rounded-lg bg-gray-50 p-2 italic dark:bg-gray-800">«{{ $card->message }}»</p>
        @endif

        <p>
            تاريخ الإصدار: {{ $card->created_at?->format('Y-m-d') }}
            @if($card->expires_at)
                <span class="mx-1 text-gray-300 dark:text-gray-600">•</span>
                صالحة حتى: {{ $card->expires_at->format('Y-m-d') }}
            @endif
        </p>
    </div>

    <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3 dark:border-gray-800">
        @if($usable)
            <form action="{{ route('cart.applyGiftCard') }}" method="POST">
                @csrf
                <input type="hidden" name="gift_card_code" value="{{ $card->code }}">
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-gray-900 px-4 py-2 text-xs font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                    <i class="fa-solid fa-cart-plus"></i> تطبيق على السلة
                </button>
            </form>
        @else
            <span class="text-[11px] text-gray-400">
                {{ $card->isExpired() ? 'انتهت صلاحية هذه البطاقة.' : 'لا يمكن استخدام هذه البطاقة حالياً.' }}
            </span>
        @endif
    </div>
</div>
