@extends('layouts.store')

@section('title', 'عناويني | متجري')

@section('content')
    <div class="container mx-auto max-w-5xl px-4 py-8 md:py-12">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white md:text-3xl">عناويني</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">احفظ أكثر من عنوان شحن واستخدمه مباشرة عند إتمام الطلب.</p>
            </div>

            <button type="button" data-address-form-toggle="address-form-new"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-sheinPink px-5 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-red-600">
                <i class="fa-solid fa-plus"></i> إضافة عنوان جديد
            </button>
        </div>

        @include('addresses.partials.form', [
            'address' => null,
            'makeDefaultChecked' => $addresses->isEmpty(),
        ])

        @if ($addresses->isEmpty())
            <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center shadow-sm dark:border-gray-700 dark:bg-sheinDark md:p-14">
                <span class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-sheinPink/10 text-2xl text-sheinPink">
                    <i class="fa-solid fa-map-location-dot"></i>
                </span>
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">لا توجد عناوين محفوظة بعد</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-gray-500 dark:text-gray-400">
                    أضف عنوانك الأول ليُحفظ في دفتر العناوين ويظهر تلقائياً في صفحة الدفع، ثم أضف عناوين أخرى للعمل أو العائلة.
                </p>
                <button type="button" data-address-form-toggle="address-form-new"
                        class="mt-6 inline-flex items-center gap-2 rounded-xl bg-sheinPink px-6 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-red-600">
                    <i class="fa-solid fa-plus"></i> أضف عنوانك الأول
                </button>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($addresses as $address)
                    <article class="flex flex-col rounded-2xl border border-gray-100 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-gray-800 dark:bg-sheinDark">
                        <div class="mb-4 flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sheinPink/10 text-sheinPink">
                                    <i class="fa-solid {{ $address->icon }}"></i>
                                </span>
                                <div class="min-w-0">
                                    <h2 class="truncate text-base font-bold text-gray-900 dark:text-white">{{ $address->display_label }}</h2>
                                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $address->city }}</p>
                                </div>
                            </div>

                            @if ($address->is_default)
                                <span class="shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                                    <i class="fa-solid fa-circle-check ml-1"></i> افتراضي
                                </span>
                            @endif
                        </div>

                        <dl class="mb-5 space-y-2 text-sm">
                            <div class="flex items-start gap-2 text-gray-600 dark:text-gray-300">
                                <i class="fa-solid fa-user mt-1 w-4 shrink-0 text-xs text-gray-400"></i>
                                <span class="font-semibold">{{ $address->recipient_name }}</span>
                            </div>
                            <div class="flex items-start gap-2 text-gray-600 dark:text-gray-300">
                                <i class="fa-solid fa-phone mt-1 w-4 shrink-0 text-xs text-gray-400"></i>
                                <span dir="ltr">{{ $address->phone }}</span>
                            </div>
                            <div class="flex items-start gap-2 text-gray-600 dark:text-gray-300">
                                <i class="fa-solid fa-location-dot mt-1 w-4 shrink-0 text-xs text-gray-400"></i>
                                <span>{{ $address->address }}</span>
                            </div>
                            <div class="flex items-start gap-2 text-gray-500 dark:text-gray-400">
                                <i class="fa-solid fa-truck-fast mt-1 w-4 shrink-0 text-xs text-gray-400"></i>
                                <span>
                                    التوصيل: {{ $address->shippingZone ? number_format($address->shippingZone->cost, 0) . ' د.ع' : 'غير متاح حالياً' }}
                                </span>
                            </div>
                        </dl>

                        <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                            @unless ($address->is_default)
                                <form action="{{ route('addresses.default', $address) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg px-3 py-2 text-xs font-bold text-emerald-600 transition hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-900/20">
                                        <i class="fa-solid fa-star ml-1"></i> تعيين كافتراضي
                                    </button>
                                </form>
                            @endunless

                            <button type="button" data-address-form-toggle="address-form-edit-{{ $address->id }}"
                                    class="rounded-lg px-3 py-2 text-xs font-bold text-gray-600 transition hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
                                <i class="fa-solid fa-pen ml-1"></i> تعديل
                            </button>

                            <form action="{{ route('addresses.destroy', $address) }}" method="POST" data-confirm="هل تريد حذف هذا العنوان؟"
                                  class="mr-auto">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg px-3 py-2 text-xs font-bold text-red-500 transition hover:bg-red-50 dark:hover:bg-red-900/20">
                                    <i class="fa-solid fa-trash-can ml-1"></i> حذف
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            @foreach ($addresses as $address)
                @include('addresses.partials.form', [
                    'address' => $address,
                    'makeDefaultChecked' => $address->is_default,
                ])
            @endforeach
        @endif

        <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-500">
            <i class="fa-solid fa-circle-info ml-1"></i>
            يمكنك حفظ حتى 10 عناوين، ويُستخدم العنوان الافتراضي تلقائياً عند إتمام الطلب.
        </p>
    </div>
@endsection
