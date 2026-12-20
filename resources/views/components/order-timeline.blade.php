@props(['order', 'showLog' => true])

@php
    $events = $order->timelineEvents();
    $labels = \App\Models\Order::statusLabels();
    $stages = ['pending', 'paid', 'shipped', 'delivered'];
    $isCancelled = $order->status === 'cancelled';
    $eventsByStatus = $events->groupBy('status');

    $currentIndex = array_search($order->status, $stages, true);

    if ($currentIndex === false) {
        // الطلب الملغي: نعرض آخر مرحلة وصل إليها قبل الإلغاء.
        $lastReached = $events->where('status', '!=', 'cancelled')->last();
        $currentIndex = $lastReached ? (int) array_search($lastReached->status, $stages, true) : 0;
    }

    $progressWidth = round(($currentIndex / (count($stages) - 1)) * 75, 2);

    $icons = [
        'pending' => 'fa-receipt',
        'paid' => 'fa-credit-card',
        'shipped' => 'fa-truck-fast',
        'delivered' => 'fa-box-open',
        'cancelled' => 'fa-ban',
    ];
@endphp

<div>
    @if ($isCancelled)
        <div class="mb-6 flex items-start gap-3 rounded-xl border border-red-100 bg-red-50 p-4 text-red-700 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-300">
            <i class="fa-solid fa-ban mt-0.5"></i>
            <div>
                <p class="font-bold">تم إلغاء هذا الطلب</p>
                <p class="mt-0.5 text-sm opacity-80">يمكنك التواصل مع خدمة العملاء مع رقم الطلب للاستفسار.</p>
            </div>
        </div>
    @endif

    <div class="relative">
        <div class="absolute top-[18px] h-1 rounded-full bg-gray-200 dark:bg-gray-700"
             style="inset-inline-start: 12.5%; inset-inline-end: 12.5%;"></div>
        <div class="absolute top-[18px] h-1 rounded-full {{ $isCancelled ? 'bg-red-400' : 'bg-sheinPink' }}"
             style="inset-inline-start: 12.5%; width: {{ $progressWidth }}%;"></div>

        <ol class="relative flex items-start justify-between">
            @foreach ($stages as $index => $stage)
                @php
                    $done = $index <= $currentIndex;
                    $isCurrent = ! $isCancelled && $index === $currentIndex;
                    $event = $eventsByStatus->get($stage)?->first();
                @endphp

                <li class="flex flex-1 flex-col items-center text-center"
                    @if ($isCurrent) aria-current="step" @endif>
                    <span class="flex h-10 w-10 items-center justify-center rounded-full border-2 transition
                        {{ $done
                            ? ($isCancelled ? 'border-red-400 bg-red-400 text-white' : 'border-sheinPink bg-sheinPink text-white')
                            : 'border-gray-200 bg-white text-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-500' }}
                        {{ $isCurrent ? 'ring-4 ring-sheinPink/20' : '' }}">
                        <i class="fa-solid {{ $icons[$stage] }} text-sm"></i>
                    </span>

                    <span class="mt-2 text-[11px] font-bold sm:text-xs {{ $done ? 'text-gray-800 dark:text-gray-200' : 'text-gray-400 dark:text-gray-500' }}">
                        {{ $labels[$stage] }}
                    </span>

                    @if ($event?->created_at)
                        <span class="mt-0.5 text-[10px] text-gray-400 dark:text-gray-500">{{ $event->created_at->format('m/d') }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>

    @if ($showLog && $events->isNotEmpty())
        <div class="mt-8 border-t border-gray-100 pt-6 dark:border-gray-700">
            <h3 class="mb-5 text-sm font-bold text-gray-500 dark:text-gray-400">سجل تحديثات الطلب</h3>

            <ol>
                @foreach ($events as $event)
                    <li class="relative flex gap-3 pb-5 last:pb-0">
                        @if (! $loop->last)
                            <span class="absolute bottom-0 top-8 w-px bg-gray-200 dark:bg-gray-700" style="inset-inline-start: 1rem;"></span>
                        @endif

                        <span class="z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $event->status === 'cancelled' ? 'bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400' : 'bg-sheinPink/10 text-sheinPink' }}">
                            <i class="fa-solid {{ $icons[$event->status] ?? 'fa-circle' }} text-[11px]"></i>
                        </span>

                        <div class="pt-0.5">
                            <p class="text-sm font-bold {{ $event->status === 'cancelled' ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">
                                {{ $labels[$event->status] ?? $event->status }}
                            </p>
                            <p class="text-xs text-gray-400 dark:text-gray-500">{{ $event->created_at?->format('Y-m-d h:i A') }}</p>
                            @if ($event->note)
                                <p class="mt-1 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600 dark:bg-gray-800/60 dark:text-gray-300">{{ $event->note }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</div>
