@extends('layouts.admin')

@section('title', $definition['label'] . ' | البريد الإلكتروني')

@section('content')
    @php
        $canUpdateNotifications = auth()->user()->hasPermission('notifications.update');
        $canTestNotifications = auth()->user()->hasPermission('notifications.test');
    @endphp
    <div class="mx-auto max-w-4xl space-y-6">

        <div class="flex flex-col gap-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.settings.mail') }}" class="mb-2 inline-flex items-center gap-1 text-xs font-bold text-sheinPink hover:underline">
                    <i class="fa-solid fa-arrow-right"></i> رجوع إلى البريد الإلكتروني
                </a>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $definition['label'] }}</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $definition['group'] }} — المتغيّرات المتاحة:
                    <span class="font-mono text-xs">{{ \App\Models\EmailTemplate::placeholdersText($definition['placeholders']) }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.settings.mail.templates.preview', $key) }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-bold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fa-solid fa-eye"></i> معاينة
                </a>

                @if($canUpdateNotifications)
                <form action="{{ route('admin.settings.mail.templates.reset', $key) }}" method="POST"
                      data-confirm="سيتم حذف التخصيص والعودة إلى النص الافتراضي. متابعة؟">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-red-200 px-4 py-2.5 text-sm font-bold text-red-600 transition hover:bg-red-50 dark:border-red-900/40 dark:text-red-400 dark:hover:bg-red-900/20">
                        <i class="fa-solid fa-rotate-left"></i> النص الافتراضي
                    </button>
                </form>
                @endif
            </div>
        </div>

        @if(! $canUpdateNotifications)
            <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-4 text-sm font-bold leading-6 text-amber-800 dark:border-amber-900/30 dark:bg-amber-900/10 dark:text-amber-300">
                <i class="fa-solid fa-lock ml-1"></i> لا تملك صلاحية تعديل قوالب الإشعارات، يمكنك معاينتها فقط.
            </div>
        @endif

        <form action="{{ route('admin.settings.mail.templates.update', $key) }}" method="POST"
              class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800"
              @if(! $canUpdateNotifications) inert @endif>
            @csrf
            @method('PUT')

            <div class="space-y-5">
                <div>
                    <label for="subject" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">موضوع الرسالة</label>
                    <input id="subject" name="subject" type="text" required value="{{ old('subject', $template->subject) }}"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('subject')" class="mt-2" />
                </div>

                <div>
                    <label for="heading" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">العنوان الرئيسي</label>
                    <input id="heading" name="heading" type="text" required value="{{ old('heading', $template->heading) }}"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('heading')" class="mt-2" />
                </div>

                <div>
                    <label for="intro" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">المقدمة</label>
                    <textarea id="intro" name="intro" rows="3"
                              class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">{{ old('intro', $template->intro) }}</textarea>
                    <x-input-error :messages="$errors->get('intro')" class="mt-2" />
                </div>

                <div>
                    <label for="body" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">النص الأساسي</label>
                    <textarea id="body" name="body" rows="5" data-template-body
                              class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">{{ old('body', $template->body) }}</textarea>
                    <x-input-error :messages="$errors->get('body')" class="mt-2" />

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">إدراج متغيّر:</span>
                        @foreach (\App\Models\EmailTemplate::placeholderTokens($definition['placeholders']) as $placeholder => $token)
                            <button type="button" data-insert-token="{{ $token }}" data-insert-target="body"
                                    class="rounded-full bg-gray-100 px-3 py-1 font-mono text-[11px] font-bold text-gray-600 transition hover:bg-sheinPink hover:text-white dark:bg-gray-700 dark:text-gray-300">
                                {{ $token }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="cta_label" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">نص الزر</label>
                        <input id="cta_label" name="cta_label" type="text" value="{{ old('cta_label', $template->cta_label) }}"
                               class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <x-input-error :messages="$errors->get('cta_label')" class="mt-2" />
                    </div>

                    <div>
                        <label for="footer_note" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">ملاحظة أسفل الرسالة</label>
                        <input id="footer_note" name="footer_note" type="text" value="{{ old('footer_note', $template->footer_note) }}"
                               class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <x-input-error :messages="$errors->get('footer_note')" class="mt-2" />
                    </div>
                </div>

                @if (str_starts_with($key, 'order_'))
                    <div class="rounded-xl border border-gray-100 p-4 dark:border-gray-700">
                        <h3 class="mb-3 text-sm font-bold text-gray-800 dark:text-white">تفاصيل الطلب</h3>

                        <div class="flex flex-wrap gap-6">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <input type="checkbox" name="show_items" value="1" @checked(old('show_items', $template->show_items))
                                       class="rounded text-sheinPink focus:ring-sheinPink">
                                إظهار جدول المنتجات
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <input type="checkbox" name="show_address" value="1" @checked(old('show_address', $template->show_address))
                                       class="rounded text-sheinPink focus:ring-sheinPink">
                                إظهار عنوان التوصيل
                            </label>
                        </div>

                        @if ($key === 'order_placed')
                            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                                @foreach (['subtotal_label' => 'تسمية المجموع الفرعي', 'shipping_label' => 'تسمية الشحن', 'total_label' => 'تسمية الإجمالي'] as $field => $label)
                                    <div>
                                        <label for="{{ $field }}" class="mb-1.5 block text-xs font-bold text-gray-600 dark:text-gray-400">{{ $label }}</label>
                                        <input id="{{ $field }}" name="{{ $field }}" type="text" value="{{ old($field, $template->{$field}) }}"
                                               class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                        <x-input-error :messages="$errors->get($field)" class="mt-2" />
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                @if ($definition['can_disable'])
                    <label class="inline-flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 dark:border-gray-600">
                        <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $template->is_enabled))
                               class="rounded text-sheinPink focus:ring-sheinPink">
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">إرسال هذا النوع من الرسائل</span>
                    </label>
                @else
                    <p class="rounded-xl bg-gray-50 px-4 py-3 text-xs text-gray-500 dark:bg-gray-900/40 dark:text-gray-400">
                        هذه الرسالة ضرورية ولا يمكن تعطيلها.
                    </p>
                @endif

                <p class="text-xs leading-6 text-gray-500 dark:text-gray-400">
                    النصوص تُعرض كنص عادي (تُحوَّل أسطرها إلى فواصل تلقائياً)، ولا يمكن إدخال HTML — حمايةً لتصميم البريد ومنعاً للحقن.
                </p>
            </div>

            @if($canUpdateNotifications)
            <div class="mt-6">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-sheinPink px-6 py-3 font-bold text-white shadow-md transition hover:bg-red-600">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ القالب
                </button>
            </div>
            @endif
        </form>

        {{-- إرسال نسخة تجريبية --}}
        @if($canTestNotifications)
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h2 class="mb-1 text-lg font-bold text-gray-900 dark:text-white">إرسال نسخة تجريبية</h2>
            <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">تصل الرسالة ببيانات وهمية (عميل ومنتج تجريبي).</p>

            <form action="{{ route('admin.settings.mail.templates.test', $key) }}" method="POST" class="flex flex-col gap-3 sm:flex-row">
                @csrf
                <input type="email" name="email" dir="ltr" required value="{{ old('email', auth()->user()->email) }}"
                       class="w-full flex-1 rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-900 px-5 py-3 font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                    <i class="fa-solid fa-paper-plane"></i> إرسال
                </button>
            </form>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        @endif
    </div>
@endsection
