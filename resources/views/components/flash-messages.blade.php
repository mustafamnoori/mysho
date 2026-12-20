@php
    $toasts = [];

    if (session('success')) {
        $toasts[] = ['type' => 'success', 'message' => session('success')];
    }

    if (session('error')) {
        $toasts[] = ['type' => 'error', 'message' => session('error')];
    }

    if ($errors->any()) {
        $count = $errors->count();
        $toasts[] = [
            'type' => 'error',
            'message' => $count === 1
                ? $errors->first()
                : "يرجى تصحيح الحقول المحددة بالأحمر ({$count} أخطاء).",
        ];
    }
@endphp

@if (! empty($toasts))
    <div data-toast-stack
         class="pointer-events-none fixed inset-x-0 bottom-4 z-[120] flex flex-col items-center gap-3 px-4">
        @foreach ($toasts as $toast)
            @php
                $isSuccess = $toast['type'] === 'success';
            @endphp
            <div data-toast
                 data-toast-duration="{{ $isSuccess ? 4500 : 7000 }}"
                 role="status"
                 aria-live="polite"
                 class="pointer-events-auto relative w-full max-w-md overflow-hidden rounded-2xl border border-gray-100 bg-white/95 p-4 shadow-2xl shadow-gray-900/10 backdrop-blur dark:border-gray-700 dark:bg-gray-800/95">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $isSuccess ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400' }}">
                        <i class="fa-solid {{ $isSuccess ? 'fa-circle-check' : 'fa-circle-exclamation' }}"></i>
                    </span>

                    <p class="min-w-0 flex-1 pt-1.5 text-sm font-bold {{ $isSuccess ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-700 dark:text-red-300' }}">
                        {{ $toast['message'] }}
                    </p>

                    <button type="button"
                            data-toast-close
                            class="shrink-0 rounded-full p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200"
                            aria-label="إغلاق الإشعار">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <span data-toast-progress
                      class="absolute inset-x-0 bottom-0 h-1 origin-right {{ $isSuccess ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
            </div>
        @endforeach
    </div>
@endif
