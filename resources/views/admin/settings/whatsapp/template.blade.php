@extends('layouts.admin')

@section('title', $definition['label'] . ' | واتساب')

@section('content')
    @php
        $canUpdateNotifications = auth()->user()->hasPermission('notifications.update');
        $canTestNotifications = auth()->user()->hasPermission('notifications.test');
    @endphp
    <div class="mx-auto max-w-4xl space-y-6">

        <div class="flex flex-col gap-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.settings.whatsapp') }}" class="mb-2 inline-flex items-center gap-1 text-xs font-bold text-sheinPink hover:underline">
                    <i class="fa-solid fa-arrow-right"></i> رجوع إلى واتساب
                </a>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $definition['label'] }}</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $definition['group'] }} —
                    {{ $definition['audience'] === 'admin' ? 'تُرسل إلى رقم المدير' : 'تُرسل إلى رقم العميل' }}.
                    المتغيّرات:
                    <span class="font-mono text-xs">{{ \App\Models\WhatsAppTemplate::placeholdersText($definition['placeholders']) }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.settings.whatsapp.templates.preview', $key) }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-bold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fa-solid fa-eye"></i> معاينة
                </a>

                @if($canUpdateNotifications)
                <form action="{{ route('admin.settings.whatsapp.templates.reset', $key) }}" method="POST"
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

        <form action="{{ route('admin.settings.whatsapp.templates.update', $key) }}" method="POST"
              class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800"
              @if(! $canUpdateNotifications) inert @endif>
            @csrf
            @method('PUT')

            <div class="space-y-5">
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="template_name" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم القالب في Meta</label>
                        <input id="template_name" name="template_name" type="text" dir="ltr"
                               value="{{ old('template_name', $template->template_name) }}" placeholder="order_placed"
                               class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <x-input-error :messages="$errors->get('template_name')" class="mt-2" />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">نفس الاسم المعتمد في Meta (يُستخدم فقط عند اختيار Cloud API).</p>
                    </div>

                    <div>
                        <label for="language" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">لغة القالب</label>
                        <input id="language" name="language" type="text" dir="ltr"
                               value="{{ old('language', $template->language ?: 'ar') }}" placeholder="ar"
                               class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <x-input-error :messages="$errors->get('language')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <label for="body" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">نص الرسالة (UltraMsg)</label>
                    <textarea id="body" name="body" rows="6" required data-template-body
                              class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">{{ old('body', $template->body) }}</textarea>
                    <x-input-error :messages="$errors->get('body')" class="mt-2" />

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">إدراج متغيّر:</span>
                        @foreach (\App\Models\WhatsAppTemplate::placeholderTokens($definition['placeholders']) as $placeholder => $token)
                            <button type="button" data-insert-token="{{ $token }}" data-insert-target="body"
                                    class="rounded-full bg-gray-100 px-3 py-1 font-mono text-[11px] font-bold text-gray-600 transition hover:bg-[#25d366] hover:text-white dark:bg-gray-700 dark:text-gray-300">
                                {{ $token }}
                            </button>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs leading-6 text-gray-500 dark:text-gray-400">
                        تُعرض النصوص كنص عادي فقط (بدون HTML)، وتُحوَّل أسطرها تلقائياً.
                    </p>
                </div>

                <div class="rounded-xl border border-gray-100 p-4 dark:border-gray-700">
                    <h3 class="mb-1 text-sm font-bold text-gray-800 dark:text-white">متغيّرات قالب Meta (بالترتيب)</h3>
                    <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">
                        اختر المتغيّرات التي يحتويها قالبك المعتمد في Meta. سيُرسل المتغيّر الأول كـ
                        <span class="font-mono">&#123;&#123;1&#125;&#125;</span>، والثاني كـ
                        <span class="font-mono">&#123;&#123;2&#125;&#125;</span>… بنفس هذا الترتيب.
                    </p>

                    @php
                        $selectedParams = old('param_keys', $template->params ?: []);
                    @endphp

                    <div class="flex flex-wrap gap-4">
                        @foreach ($definition['placeholders'] as $placeholder)
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <input type="checkbox" name="param_keys[]" value="{{ $placeholder }}"
                                       @checked(in_array($placeholder, $selectedParams, true))
                                       class="rounded text-[#25d366] focus:ring-[#25d366]">
                                <span class="font-mono text-xs">{{ $placeholder }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('param_keys')" class="mt-2" />
                </div>

                <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4 dark:border-emerald-900/30 dark:bg-emerald-900/10">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-emerald-800 dark:text-emerald-300">نص مقترح لإنشاء القالب في Meta</h3>
                        <button type="button" data-copy-target="meta-suggestion"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-[11px] font-bold text-emerald-700 shadow-sm transition hover:bg-emerald-100 dark:bg-gray-800 dark:text-emerald-300">
                            <i class="fa-regular fa-copy"></i> نسخ
                        </button>
                    </div>
                    <pre id="meta-suggestion" class="overflow-x-auto whitespace-pre-wrap rounded-lg bg-white p-3 font-sans text-xs leading-6 text-gray-700 dark:bg-gray-900/60 dark:text-gray-300">{{ \App\Models\WhatsAppTemplate::metaBody($key) }}</pre>
                    <p class="mt-2 text-[11px] leading-5 text-emerald-700 dark:text-emerald-400">
                        في Meta: أنشئ قالباً من فئة Utility بهذا النص، ثم استخدم اسمه هنا. Meta لا تسمح بتعديل نص القالب من موقعنا.
                    </p>
                </div>

                @if ($definition['can_disable'])
                    <label class="inline-flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 dark:border-gray-600">
                        <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $template->is_enabled))
                               class="rounded text-[#25d366] focus:ring-[#25d366]">
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">إرسال هذا النوع من الرسائل</span>
                    </label>
                @endif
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
            <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">تصل الرسالة ببيانات وهمية (عميل وطلب تجريبي).</p>

            <form action="{{ route('admin.settings.whatsapp.templates.test', $key) }}" method="POST" class="flex flex-col gap-3 sm:flex-row">
                @csrf
                <input type="text" name="phone" dir="ltr" required value="{{ old('phone', auth()->user()->phone) }}"
                       placeholder="07701234567"
                       class="w-full flex-1 rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#25d366] px-5 py-3 font-bold text-white transition hover:bg-[#1ebe5b]">
                    <i class="fa-brands fa-whatsapp"></i> إرسال
                </button>
            </form>
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>
        @endif
    </div>
@endsection
