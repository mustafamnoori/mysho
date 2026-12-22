@extends('layouts.admin')

@section('title', 'البريد الإلكتروني | لوحة التحكم')

@php
    $hasPassword = filled($setting->getRawOriginal('password'));
    $hasApiKey = filled($setting->getRawOriginal('api_key'));
    $effectiveMailer = config('mail.default');
    $isLogMailer = $effectiveMailer === 'log';
    $canUpdateNotifications = auth()->user()->hasPermission('notifications.update');
    $canTestNotifications = auth()->user()->hasPermission('notifications.test');
@endphp

@section('content')
    <div class="mx-auto max-w-6xl space-y-6">

        @include('admin.settings.notifications-tabs')

        {{-- الترويسة --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">البريد الإلكتروني</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        اختر طريقة الإرسال، عدّل نصوص كل الرسائل، واختبر الإعدادات — كل ذلك دون لمس ملفات المشروع.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold {{ $isLogMailer ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' }}">
                        <i class="fa-solid {{ $isLogMailer ? 'fa-flask' : 'fa-paper-plane' }}"></i>
                        {{ $isLogMailer ? 'تسجيل فقط (لا يُسلَّم)' : 'الإرسال مفعّل: ' . $effectiveMailer }}
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                        {{ $setting->providerLabel() }}
                    </span>
                </div>
            </div>

            @if ($isLogMailer)
                <div class="mt-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900/40 dark:bg-amber-900/20 dark:text-amber-300">
                    <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                    <p class="leading-7">
                        الرسائل تُكتب حالياً في ملف السجل <code class="rounded bg-amber-100 px-1 dark:bg-amber-900/40">storage/logs/laravel.log</code> ولا تصل إلى بريد العملاء.
                        اختر Gmail أو خادم SMTP آخر ثم اضغط «حفظ الإعدادات».
                    </p>
                </div>
            @endif
        </div>

        {{-- إعدادات الإرسال --}}
        @if(! $canUpdateNotifications)
            <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-4 text-sm font-bold leading-6 text-amber-800 dark:border-amber-900/30 dark:bg-amber-900/10 dark:text-amber-300">
                <i class="fa-solid fa-lock ml-1"></i> لا تملك صلاحية تعديل إعدادات الإشعارات، يمكنك الاطلاع عليها فقط.
            </div>
        @endif
        <form action="{{ route('admin.settings.mail.update') }}" method="POST"
              class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800"
              @if(! $canUpdateNotifications) inert @endif>
            @csrf
            @method('PUT')

            <h2 class="mb-1 text-lg font-bold text-gray-900 dark:text-white">إعدادات الإرسال</h2>
            <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">بيانات الخادم الذي سيُرسل منه المتجر رسائله.</p>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="provider" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">طريقة الإرسال</label>
                    <select id="provider" name="provider" data-mail-provider
                            class="w-full rounded-xl border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700">
                        <option value="gmail" @selected(old('provider', $setting->provider) === 'gmail')>Gmail (كلمة مرور تطبيق)</option>
                        <option value="custom" @selected(old('provider', $setting->provider) === 'custom')>خادم SMTP آخر</option>
                        <option value="resend" @selected(old('provider', $setting->provider) === 'resend')>Resend (مفتاح API)</option>
                        <option value="log" @selected(old('provider', $setting->provider) === 'log')>تسجيل فقط (بدون إرسال)</option>
                    </select>
                    <x-input-error :messages="$errors->get('provider')" class="mt-2" />
                </div>

                <div class="flex items-end">
                    <label class="inline-flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 dark:border-gray-600">
                        <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $setting->is_enabled))
                               class="rounded text-sheinPink focus:ring-sheinPink">
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">تفعيل إرسال البريد</span>
                    </label>
                </div>
            </div>

            {{-- حقول SMTP --}}
            <div data-mail-group="smtp" class="mt-5 grid grid-cols-1 gap-5 rounded-xl border border-gray-100 p-4 dark:border-gray-700 md:grid-cols-2">
                <div>
                    <label for="host" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">خادم البريد (Host)</label>
                    <input id="host" name="host" type="text" dir="ltr" value="{{ old('host', $setting->host) }}"
                           placeholder="smtp.gmail.com"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('host')" class="mt-2" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="port" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">المنفذ</label>
                        <input id="port" name="port" type="number" dir="ltr" min="1" max="65535"
                               value="{{ old('port', $setting->port) }}" placeholder="587"
                               class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <x-input-error :messages="$errors->get('port')" class="mt-2" />
                    </div>
                    <div>
                        <label for="scheme" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">التشفير</label>
                        <select id="scheme" name="scheme"
                                class="w-full rounded-xl border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700">
                            <option value="tls" @selected(old('scheme', $setting->scheme) === 'tls')>TLS (587)</option>
                            <option value="ssl" @selected(old('scheme', $setting->scheme) === 'ssl')>SSL (465)</option>
                            <option value="none" @selected(old('scheme', $setting->scheme) === 'none')>بدون تشفير</option>
                        </select>
                        <x-input-error :messages="$errors->get('scheme')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <label for="username" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم المستخدم</label>
                    <input id="username" name="username" type="text" dir="ltr" value="{{ old('username', $setting->username) }}"
                           placeholder="you@gmail.com" autocomplete="off"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('username')" class="mt-2" />
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">كلمة المرور</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" dir="ltr" value=""
                               placeholder="{{ $hasPassword ? '•••••••• (محفوظة — اتركها فارغة للإبقاء)' : 'كلمة مرور التطبيق أو الخادم' }}"
                               autocomplete="new-password"
                               class="w-full rounded-xl border-gray-300 pl-11 dark:border-gray-600 dark:bg-gray-700">
                        <button type="button" data-password-toggle="password"
                                class="absolute inset-y-0 left-0 flex w-11 items-center justify-center text-gray-400 hover:text-sheinPink"
                                aria-label="إظهار كلمة المرور">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <div class="md:col-span-2 rounded-xl bg-blue-50 p-4 text-xs leading-6 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300">
                    <p class="font-bold"><i class="fa-brands fa-google ml-1"></i> Gmail:</p>
                    <p>
                        فعّل «التحقق بخطوتين» في حساب Google، ثم أنشئ
                        <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer" class="font-bold underline">كلمة مرور تطبيق</a>
                        وضعها هنا (وليس كلمة مرور الحساب). بريد المرسل يُضبط تلقائياً على نفس الحساب.
                    </p>
                </div>
            </div>

            {{-- حقول Resend --}}
            <div data-mail-group="resend" class="mt-5 hidden rounded-xl border border-gray-100 p-4 dark:border-gray-700">
                <label for="api_key" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">مفتاح Resend API</label>
                <div class="relative">
                    <input id="api_key" name="api_key" type="password" dir="ltr" value=""
                           placeholder="{{ $hasApiKey ? '•••••••• (محفوظ — اتركه فارغاً للإبقاء)' : 're_...' }}"
                           autocomplete="new-password"
                           class="w-full rounded-xl border-gray-300 pl-11 dark:border-gray-600 dark:bg-gray-700">
                    <button type="button" data-password-toggle="api_key"
                            class="absolute inset-y-0 left-0 flex w-11 items-center justify-center text-gray-400 hover:text-sheinPink"
                            aria-label="إظهار المفتاح">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('api_key')" class="mt-2" />
                <p class="mt-2 text-xs leading-6 text-gray-500 dark:text-gray-400">
                    يتطلب نطاقاً موثقاً في Resend. للتجربة يمكنك استخدام بريد Resend التجريبي.
                </p>
            </div>

            <hr class="my-6 border-gray-100 dark:border-gray-700">

            <h3 class="mb-4 font-bold text-gray-900 dark:text-white">هوية البريد</h3>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="from_name" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم المرسل</label>
                    <input id="from_name" name="from_name" type="text" value="{{ old('from_name', $setting->from_name) }}"
                           placeholder="متجري"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('from_name')" class="mt-2" />
                </div>

                <div>
                    <label for="from_address" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">بريد المرسل</label>
                    <input id="from_address" name="from_address" type="email" dir="ltr"
                           value="{{ old('from_address', $setting->from_address) }}" placeholder="no-reply@example.com"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('from_address')" class="mt-2" />
                </div>

                <div>
                    <label for="store_name" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم المتجر في البريد</label>
                    <input id="store_name" name="store_name" type="text" value="{{ old('store_name', $setting->store_name) }}"
                           required class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('store_name')" class="mt-2" />
                </div>

                <div>
                    <label for="brand_color" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اللون الأساسي</label>
                    <div class="flex items-center gap-3">
                        <input id="brand_color" name="brand_color" type="color" value="{{ old('brand_color', $setting->brand_color ?: '#ff3351') }}"
                               class="h-11 w-16 cursor-pointer rounded-lg border border-gray-300 bg-white p-1 dark:border-gray-600 dark:bg-gray-700">
                        <span class="text-xs text-gray-500 dark:text-gray-400">اللون المستخدم في ترويسة البريد والأزرار.</span>
                    </div>
                    <x-input-error :messages="$errors->get('brand_color')" class="mt-2" />
                </div>

                <div>
                    <label for="support_email" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">بريد الدعم (اختياري)</label>
                    <input id="support_email" name="support_email" type="email" dir="ltr"
                           value="{{ old('support_email', $setting->support_email) }}"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('support_email')" class="mt-2" />
                </div>

                <div>
                    <label for="footer_text" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">نص تذييل البريد</label>
                    <input id="footer_text" name="footer_text" type="text" value="{{ old('footer_text', $setting->footer_text) }}"
                           placeholder="هذا بريد آلي — يرجى عدم الرد عليه."
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('footer_text')" class="mt-2" />
                </div>
            </div>

            @if($canUpdateNotifications)
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-sheinPink px-6 py-3 font-bold text-white shadow-md transition hover:bg-red-600">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ الإعدادات
                </button>

                @if (\App\Models\MailSetting::current())
                    <button type="submit" form="mail-settings-reset"
                            class="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-5 py-3 text-sm font-bold text-gray-600 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        <i class="fa-solid fa-rotate-left"></i> العودة لإعدادات .env
                    </button>
                @endif
            </div>
            @endif
        </form>

        @if($canUpdateNotifications)
            <form id="mail-settings-reset" action="{{ route('admin.settings.mail.reset') }}" method="POST" class="hidden"
                  data-confirm="سيتم حذف الإعدادات المحفوظة والعودة إلى قيم ملف .env. متابعة؟">
                @csrf
                @method('DELETE')
            </form>
        @endif

        {{-- رسالة تجريبية --}}
        @if($canTestNotifications)
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h2 class="mb-1 text-lg font-bold text-gray-900 dark:text-white">إرسال رسالة تجريبية</h2>
            <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">تأكد من وصول البريد قبل الاعتماد على الإعدادات.</p>

            <form action="{{ route('admin.settings.mail.test') }}" method="POST" class="flex flex-col gap-3 sm:flex-row">
                @csrf
                <input type="email" name="email" dir="ltr" required value="{{ old('email', auth()->user()->email) }}"
                       class="w-full flex-1 rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-900 px-5 py-3 font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                    <i class="fa-solid fa-paper-plane"></i> إرسال الآن
                </button>
            </form>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        @endif

        {{-- القوالب --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">قوالب الرسائل</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">عدّل موضوع ونصوص كل رسالة، ثم عاينها قبل الحفظ.</p>
                </div>
                <a href="{{ route('admin.settings.mail') }}#templates" class="text-sm font-bold text-sheinPink hover:underline">تحديث القائمة</a>
            </div>

            <div id="templates" class="overflow-x-auto">
                <table class="w-full border-collapse text-right">
                    <thead>
                        <tr class="bg-gray-50 text-sm text-gray-600 dark:bg-gray-900/50 dark:text-gray-400">
                            <th class="rounded-r-xl p-4 font-bold">الرسالة</th>
                            <th class="p-4 font-bold">الموضوع</th>
                            <th class="p-4 font-bold">الحالة</th>
                            <th class="rounded-l-xl p-4 font-bold">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($templates as $key => $item)
                            @php
                                $template = $item['template'];
                                $definition = $item['definition'];
                            @endphp
                            <tr class="border-b border-gray-100 transition hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800/50">
                                <td class="p-4">
                                    <p class="font-bold text-gray-900 dark:text-white">{{ $definition['label'] }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $definition['group'] }}</p>
                                </td>
                                <td class="max-w-xs p-4">
                                    <p class="truncate text-sm text-gray-600 dark:text-gray-300" title="{{ $template->subject }}">
                                        {{ $template->subject }}
                                    </p>
                                </td>
                                <td class="p-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span class="rounded-full px-3 py-1 text-[11px] font-bold {{ $template->exists ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">
                                            {{ $template->exists ? 'مخصص' : 'افتراضي' }}
                                        </span>
                                        @if (! $template->is_enabled)
                                            <span class="rounded-full bg-red-100 px-3 py-1 text-[11px] font-bold text-red-700 dark:bg-red-900/30 dark:text-red-300">
                                                معطّل
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.settings.mail.templates.edit', $key) }}"
                                           class="rounded-lg bg-green-50 p-2 text-green-600 transition hover:bg-green-100 dark:bg-green-900/30 dark:text-green-400" title="تعديل">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <a href="{{ route('admin.settings.mail.templates.preview', $key) }}" target="_blank" rel="noopener noreferrer"
                                           class="rounded-lg bg-gray-100 p-2 text-gray-600 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300" title="معاينة">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
