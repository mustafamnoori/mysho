@extends('layouts.admin')

@section('title', 'واتساب | إعدادات الإشعارات')

@php
    $hasAccessToken = filled($setting->getRawOriginal('access_token'));
    $hasInstanceToken = filled($setting->getRawOriginal('instance_token'));
    $adminPhoneFormatted = \App\Services\WhatsApp\PhoneNormalizer::format($setting->admin_phone, $setting->country_code);
    $definitions = \App\Models\WhatsAppTemplate::definitions();
    $providerLabels = ['cloud' => 'Meta Cloud API', 'ultramsg' => 'UltraMsg', 'log' => 'تسجيل فقط'];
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
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">واتساب</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        نفس فكرة إعدادات البريد: اختر المزوّد، عدّل نصوص الرسائل، وأنشئ تنبيهات الطلبات والمخزون من مكان واحد.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold {{ $isActive ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' }}">
                        <i class="fa-brands fa-whatsapp"></i>
                        {{ $isActive ? 'الإرسال مفعّل' : 'الإرسال غير مفعّل' }}
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                        {{ $setting->providerLabel() }}
                    </span>
                </div>
            </div>

            @if (! $setting->is_enabled)
                <div class="mt-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900/40 dark:bg-amber-900/20 dark:text-amber-300">
                    <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                    <p class="leading-7">
                        إرسال واتساب متوقف حالياً. اختر المزوّد وأدخل بياناته ثم فعّل «تفعيل إرسال واتساب» واحفظ.
                        يمكنك دائماً التجربة أولاً عبر وضع «تسجيل فقط» ثم التحويل إلى مزوّد حقيقي.
                    </p>
                </div>
            @elseif ($setting->provider === 'log')
                <div class="mt-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900/40 dark:bg-amber-900/20 dark:text-amber-300">
                    <i class="fa-solid fa-flask mt-0.5"></i>
                    <p class="leading-7">
                        وضع التسجيل مفعّل: الرسائل تُكتب في السجل فقط ولا تصل إلى واتساب. اختر UltraMsg أو Meta Cloud API لتشغيل الإرسال الحقيقي.
                    </p>
                </div>
            @endif
        </div>

        {{-- الإعدادات --}}
        @if(! $canUpdateNotifications)
            <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-4 text-sm font-bold leading-6 text-amber-800 dark:border-amber-900/30 dark:bg-amber-900/10 dark:text-amber-300">
                <i class="fa-solid fa-lock ml-1"></i> لا تملك صلاحية تعديل إعدادات الإشعارات، يمكنك الاطلاع عليها فقط.
            </div>
        @endif
        <form action="{{ route('admin.settings.whatsapp.update') }}" method="POST"
              class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800"
              @if(! $canUpdateNotifications) inert @endif>
            @csrf
            @method('PUT')

            <h2 class="mb-1 text-lg font-bold text-gray-900 dark:text-white">إعدادات الإرسال</h2>
            <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">بيانات الحساب الذي سيُرسل منه المتجر رسائل واتساب.</p>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="provider" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">طريقة الإرسال</label>
                    <select id="provider" name="provider" data-wa-provider
                            class="w-full rounded-xl border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700">
                        <option value="ultramsg" @selected(old('provider', $setting->provider) === 'ultramsg')>UltraMsg (مسح QR — نص حر)</option>
                        <option value="cloud" @selected(old('provider', $setting->provider) === 'cloud')>Meta WhatsApp Cloud API (قوالب معتمدة)</option>
                        <option value="log" @selected(old('provider', $setting->provider) === 'log')>تسجيل فقط (بدون إرسال)</option>
                    </select>
                    <x-input-error :messages="$errors->get('provider')" class="mt-2" />
                </div>

                <div class="flex items-end">
                    <label class="inline-flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 dark:border-gray-600">
                        <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $setting->is_enabled))
                               class="rounded text-sheinPink focus:ring-sheinPink">
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">تفعيل إرسال واتساب</span>
                    </label>
                </div>
            </div>

            {{-- UltraMsg --}}
            <div data-wa-group="ultramsg" class="mt-5 grid grid-cols-1 gap-5 rounded-xl border border-gray-100 p-4 dark:border-gray-700 md:grid-cols-2">
                <div>
                    <label for="instance_id" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">Instance ID</label>
                    <input id="instance_id" name="instance_id" type="text" dir="ltr" value="{{ old('instance_id', $setting->instance_id) }}"
                           placeholder="instance12345" autocomplete="off"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('instance_id')" class="mt-2" />
                </div>

                <div>
                    <label for="instance_token" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">UltraMsg Token</label>
                    <div class="relative">
                        <input id="instance_token" name="instance_token" type="password" dir="ltr" value=""
                               placeholder="{{ $hasInstanceToken ? '•••••••• (محفوظ — اتركه فارغاً للإبقاء)' : 'التوكن من لوحة UltraMsg' }}"
                               autocomplete="new-password"
                               class="w-full rounded-xl border-gray-300 pl-11 dark:border-gray-600 dark:bg-gray-700">
                        <button type="button" data-password-toggle="instance_token"
                                class="absolute inset-y-0 left-0 flex w-11 items-center justify-center text-gray-400 hover:text-sheinPink"
                                aria-label="إظهار التوكن">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('instance_token')" class="mt-2" />
                </div>

                <div class="md:col-span-2 rounded-xl bg-emerald-50 p-4 text-xs leading-6 text-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300">
                    <p class="font-bold"><i class="fa-brands fa-whatsapp ml-1"></i> UltraMsg — الأسرع للتشغيل:</p>
                    <p>
                        أنشئ حساباً على <a href="https://ultramsg.com" target="_blank" rel="noopener noreferrer" class="font-bold underline">ultramsg.com</a>،
                        أنشئ Instance جديدة، امسح رمز QR من هاتف المتجر (واتساب ← الأجهزة المرتبطة)،
                        ثم انسخ <span class="font-mono">Instance ID</span> و<span class="font-mono">Token</span> هنا.
                        النصوص تُعدّلها من تبويب «قوالب الرسائل» بحرّية.
                    </p>
                </div>
            </div>

            {{-- Meta Cloud API --}}
            <div data-wa-group="cloud" class="mt-5 hidden grid grid-cols-1 gap-5 rounded-xl border border-gray-100 p-4 dark:border-gray-700 md:grid-cols-2">
                <div>
                    <label for="phone_number_id" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">Phone Number ID</label>
                    <input id="phone_number_id" name="phone_number_id" type="text" dir="ltr" value="{{ old('phone_number_id', $setting->phone_number_id) }}"
                           placeholder="123456789012345" autocomplete="off"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('phone_number_id')" class="mt-2" />
                </div>

                <div>
                    <label for="waba_id" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">WABA ID (اختياري)</label>
                    <input id="waba_id" name="waba_id" type="text" dir="ltr" value="{{ old('waba_id', $setting->waba_id) }}"
                           autocomplete="off"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('waba_id')" class="mt-2" />
                </div>

                <div>
                    <label for="access_token" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">Access Token (دائم)</label>
                    <div class="relative">
                        <input id="access_token" name="access_token" type="password" dir="ltr" value=""
                               placeholder="{{ $hasAccessToken ? '•••••••• (محفوظ — اتركه فارغاً للإبقاء)' : 'EAAG...' }}"
                               autocomplete="new-password"
                               class="w-full rounded-xl border-gray-300 pl-11 dark:border-gray-600 dark:bg-gray-700">
                        <button type="button" data-password-toggle="access_token"
                                class="absolute inset-y-0 left-0 flex w-11 items-center justify-center text-gray-400 hover:text-sheinPink"
                                aria-label="إظهار التوكن">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('access_token')" class="mt-2" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="api_version" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">إصدار API</label>
                        <input id="api_version" name="api_version" type="text" dir="ltr" value="{{ old('api_version', $setting->api_version ?: 'v23.0') }}"
                               placeholder="v23.0"
                               class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <x-input-error :messages="$errors->get('api_version')" class="mt-2" />
                    </div>
                    <div>
                        <label for="verify_token" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">Verify Token</label>
                        <input id="verify_token" name="verify_token" type="text" dir="ltr" value="{{ old('verify_token', $setting->verify_token) }}"
                               autocomplete="off"
                               class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <x-input-error :messages="$errors->get('verify_token')" class="mt-2" />
                    </div>
                </div>

                <div class="md:col-span-2 rounded-xl bg-blue-50 p-4 text-xs leading-6 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300">
                    <p class="font-bold"><i class="fa-brands fa-meta ml-1"></i> Meta Cloud API — الرسمي:</p>
                    <p>
                        يتطلب حساب Meta Business موثّقاً ورقم هاتف مخصصاً للمتجر، ثم إنشاء قوالب «Utility» واعتمادها.
                        التوكن الدائم من إعدادات تطبيق WhatsApp في Meta. نصوص القوالب تُنشأ في Meta،
                        وهذا الموقع يخزّن اسم القالب وترتيب المتغيّرات ويقوم بالإرسال.
                    </p>
                </div>
            </div>

            <hr class="my-6 border-gray-100 dark:border-gray-700">

            <h3 class="mb-4 font-bold text-gray-900 dark:text-white">إعدادات عامة وتنبيهات الإدارة</h3>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="country_code" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رمز الدولة</label>
                    <input id="country_code" name="country_code" type="text" dir="ltr" value="{{ old('country_code', $setting->country_code ?: '964') }}"
                           placeholder="964"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('country_code')" class="mt-2" />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">يُستخدم لتوحيد أرقام العملاء (مثال: 07701234567 ← 9647701234567).</p>
                </div>

                <div>
                    <label for="admin_phone" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رقم واتساب المدير</label>
                    <input id="admin_phone" name="admin_phone" type="text" dir="ltr"
                           value="{{ old('admin_phone', $setting->admin_phone) }}" placeholder="07701234567"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('admin_phone')" class="mt-2" />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        عليه تصلك تنبيهات «طلب جديد» و«نفاد المخزون».
                        @if ($adminPhoneFormatted)
                            <span class="font-mono">{{ $adminPhoneFormatted }}</span>
                        @endif
                    </p>
                </div>

                <div>
                    <label for="low_stock_threshold" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">حدّ تنبيه المخزون</label>
                    <input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0" max="100000"
                           value="{{ old('low_stock_threshold', $setting->low_stock_threshold ?? 5) }}"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('low_stock_threshold')" class="mt-2" />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">يُرسل تنبيه مرة واحدة عندما ينزل المخزون إلى هذا الحد أو أقل.</p>
                </div>

                <div>
                    <label for="store_name" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم المتجر في الرسائل</label>
                    <input id="store_name" name="store_name" type="text" required value="{{ old('store_name', $setting->store_name) }}"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <x-input-error :messages="$errors->get('store_name')" class="mt-2" />
                </div>
            </div>

            @if($canUpdateNotifications)
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-sheinPink px-6 py-3 font-bold text-white shadow-md transition hover:bg-red-600">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ الإعدادات
                </button>

                @if (\App\Models\WhatsAppSetting::current())
                    <button type="submit" form="whatsapp-settings-reset"
                            class="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-5 py-3 text-sm font-bold text-gray-600 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        <i class="fa-solid fa-rotate-left"></i> إعادة الضبط
                    </button>
                @endif
            </div>
            @endif
        </form>

        @if($canUpdateNotifications)
            <form id="whatsapp-settings-reset" action="{{ route('admin.settings.whatsapp.reset') }}" method="POST" class="hidden"
                  data-confirm="سيتم حذف إعدادات واتساب والعودة إلى وضع التسجيل فقط. متابعة؟">
                @csrf
                @method('DELETE')
            </form>
        @endif

        {{-- رسالة تجريبية --}}
        @if($canTestNotifications)
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h2 class="mb-1 text-lg font-bold text-gray-900 dark:text-white">إرسال رسالة تجريبية</h2>
            <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                تُرسل قالب الترحيب ببيانات وهمية. تصل فقط إذا كانت الإعدادات مفعّلة.
            </p>

            <form action="{{ route('admin.settings.whatsapp.test') }}" method="POST" class="flex flex-col gap-3 sm:flex-row">
                @csrf
                <input type="text" name="phone" dir="ltr" required value="{{ old('phone', $setting->admin_phone) }}"
                       placeholder="07701234567"
                       class="w-full flex-1 rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#25d366] px-5 py-3 font-bold text-white transition hover:bg-[#1ebe5b]">
                    <i class="fa-brands fa-whatsapp"></i> إرسال الآن
                </button>
            </form>
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>
        @endif

        {{-- القوالب --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="mb-5">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">قوالب الرسائل</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    عدّل النص الحر (UltraMsg) أو اسم القالب وترتيب متغيّراته (Meta)، وعاين قبل الحفظ.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-right">
                    <thead>
                        <tr class="bg-gray-50 text-sm text-gray-600 dark:bg-gray-900/50 dark:text-gray-400">
                            <th class="rounded-r-xl p-4 font-bold">الرسالة</th>
                            <th class="p-4 font-bold">الجمهور</th>
                            <th class="p-4 font-bold">قالب Meta</th>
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
                                <td class="p-4">
                                    <span class="rounded-full px-3 py-1 text-[11px] font-bold {{ $definition['audience'] === 'admin' ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300' : 'bg-sky-100 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300' }}">
                                        {{ $definition['audience'] === 'admin' ? 'المدير' : 'العميل' }}
                                    </span>
                                </td>
                                <td class="p-4 text-sm text-gray-600 dark:text-gray-300">
                                    <span class="font-mono text-xs">{{ $template->template_name }}</span>
                                    <span class="text-xs text-gray-400">({{ $template->language }})</span>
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
                                        <a href="{{ route('admin.settings.whatsapp.templates.edit', $key) }}"
                                           class="rounded-lg bg-green-50 p-2 text-green-600 transition hover:bg-green-100 dark:bg-green-900/30 dark:text-green-400" title="تعديل">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <a href="{{ route('admin.settings.whatsapp.templates.preview', $key) }}" target="_blank" rel="noopener noreferrer"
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

        {{-- دليل الإعداد --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h2 class="mb-1 text-lg font-bold text-gray-900 dark:text-white">دليل الإعداد ونصوص القوالب</h2>
            <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                النصوص التالية مقترحة لإنشاء القوالب في Meta (استبدل <span class="font-mono">&#123;&#123;1&#125;&#125;</span> و<span class="font-mono">&#123;&#123;2&#125;&#125;</span> بالمتغيّرات بالترتيب). في UltraMsg لا تحتاج اعتماداً — انسخها مباشرة إلى محرر القالب.
            </p>

            <div class="space-y-3">
                @foreach ($definitions as $key => $definition)
                    <details class="rounded-xl border border-gray-100 p-4 dark:border-gray-700">
                        <summary class="cursor-pointer text-sm font-bold text-gray-800 dark:text-white">
                            {{ $definition['label'] }}
                            <span class="mr-2 text-xs font-normal text-gray-500 dark:text-gray-400">({{ $definition['audience'] === 'admin' ? 'للمدير' : 'للعميل' }})</span>
                        </summary>

                        <div class="mt-3 space-y-3">
                            <div>
                                <p class="mb-1 text-xs font-bold text-gray-500 dark:text-gray-400">نص مقترح لـ Meta (Utility):</p>
                                <pre id="meta-body-{{ $key }}" class="overflow-x-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 font-sans text-xs leading-6 text-gray-700 dark:bg-gray-900/50 dark:text-gray-300">{{ \App\Models\WhatsAppTemplate::metaBody($key) }}</pre>
                                <button type="button" data-copy-target="meta-body-{{ $key }}"
                                        class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-gray-100 px-3 py-1.5 text-[11px] font-bold text-gray-600 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300">
                                    <i class="fa-regular fa-copy"></i> نسخ النص
                                </button>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                ترتيب المتغيّرات المطلوب في Meta:
                                <span class="font-mono">
                                    @php
                                        $paramGuide = collect($definition['params'])->map(fn ($p, $i) => ($i + 1) . ' = ' . $p)->join('، ');
                                    @endphp
                                    {{ $paramGuide }}
                                </span>
                            </p>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>

        {{-- سجل الإرسال --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">سجل الإرسال</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">آخر 50 محاولة — يساعدك على تشخيص أي فشل فوراً.</p>
                </div>
                <a href="{{ route('admin.settings.whatsapp') }}#log" class="text-sm font-bold text-sheinPink hover:underline">تحديث</a>
            </div>

            <div id="log" class="overflow-x-auto">
                @if ($messages->isEmpty())
                    <p class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-900/40 dark:text-gray-400">
                        لا توجد رسائل بعد. ستظهر هنا أول رسالة يُرسلها المتجر.
                    </p>
                @else
                    <table class="w-full border-collapse text-right">
                        <thead>
                            <tr class="bg-gray-50 text-sm text-gray-600 dark:bg-gray-900/50 dark:text-gray-400">
                                <th class="rounded-r-xl p-3 font-bold">التاريخ</th>
                                <th class="p-3 font-bold">المستلم</th>
                                <th class="p-3 font-bold">الرسالة</th>
                                <th class="p-3 font-bold">المزوّد</th>
                                <th class="p-3 font-bold">الحالة</th>
                                <th class="rounded-l-xl p-3 font-bold">إجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($messages as $message)
                                <tr class="border-b border-gray-100 text-sm dark:border-gray-700">
                                    <td class="p-3 text-xs text-gray-500 dark:text-gray-400">{{ $message->created_at?->format('Y/m/d — H:i') }}</td>
                                    <td class="p-3 font-mono text-xs" dir="ltr">+{{ $message->recipient }}</td>
                                    <td class="p-3">
                                        <p class="font-bold text-gray-800 dark:text-gray-200">
                                            {{ $definitions[$message->template_key]['label'] ?? ($message->template_key === 'test' ? 'رسالة تجريبية' : '—') }}
                                        </p>
                                        @if ($message->error)
                                            <p class="mt-1 max-w-xs text-[11px] leading-5 text-red-600 dark:text-red-400">{{ $message->error }}</p>
                                        @endif
                                    </td>
                                    <td class="p-3 text-xs text-gray-600 dark:text-gray-300">{{ $providerLabels[$message->provider] ?? $message->provider }}</td>
                                    <td class="p-3">
                                        <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $message->statusBadgeClasses() }}">
                                            {{ $message->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="p-3">
                                        @if ($message->status === 'failed' && isset($definitions[$message->template_key]) && $canTestNotifications)
                                            <form action="{{ route('admin.settings.whatsapp.messages.resend', $message) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 px-3 py-1.5 text-[11px] font-bold text-gray-600 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300">
                                                    <i class="fa-solid fa-rotate-right"></i> إعادة إرسال
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
@endsection
