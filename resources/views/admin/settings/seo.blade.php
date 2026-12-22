@extends('layouts.admin')

@section('title', 'تحسين محركات البحث | لوحة التحكم')

@section('content')
    @php
        $canUpdateSeo = auth()->user()->hasPermission('seo.update');
    @endphp
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">تحسين محركات البحث (SEO)</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">
                تحكم في بيانات الموقع الأساسية التي تظهر لمحركات البحث وفي بطاقات المشاركة على وسائل التواصل، مع بيانات Schema.org المنظّمة.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-bold {{ $setting->allowIndexing() ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400' }}">
                <i class="fa-solid {{ $setting->allowIndexing() ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                {{ $setting->allowIndexing() ? 'الفهرسة مسموحة' : 'الفهرسة موقوفة (noindex)' }}
            </span>
            @if($setting->exists && $canUpdateSeo)
                <form action="{{ route('admin.settings.seo.reset') }}" method="POST" data-confirm="سيتم حذف إعدادات SEO المخصصة وإعادة القيم الافتراضية. هل أنت متأكد؟">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-600 transition hover:border-red-300 hover:text-red-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <i class="fa-solid fa-rotate-right ml-1"></i> استعادة الافتراضي
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        <div class="xl:col-span-3">
            <div class="modern-admin-card p-6">
                <h2 class="mb-1 flex items-center gap-2 text-xl font-extrabold text-gray-900 dark:text-white">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-pink-50 text-sheinPink dark:bg-pink-900/30">
                        <i class="fa-solid fa-globe"></i>
                    </span>
                    إعدادات الموقع العامة
                </h2>
                <p class="mb-5 mt-2 text-xs leading-6 text-gray-500 dark:text-gray-400">
                    تُستخدم هذه القيم كافتراضية لصفحات المتجر، ولوسوم Open Graph وTwitter، وكذلك في بيانات المنظمة والمتجر المنظّمة (Schema.org).
                </p>

                @if(! $canUpdateSeo)
                    <div class="mb-4 rounded-xl border border-amber-100 bg-amber-50/70 p-4 text-xs font-bold leading-6 text-amber-800 dark:border-amber-900/30 dark:bg-amber-900/10 dark:text-amber-300">
                        <i class="fa-solid fa-lock ml-1"></i> لا تملك صلاحية تعديل إعدادات تحسين محركات البحث، يمكنك الاطلاع عليها فقط.
                    </div>
                @endif
                <form action="{{ route('admin.settings.seo.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5" @if(! $canUpdateSeo) inert @endif>
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="allow_indexing" value="0">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-gray-700 dark:bg-gray-900/30">
                        <input type="checkbox" name="allow_indexing" value="1" @checked(old('allow_indexing', $setting->allow_indexing))
                               class="mt-0.5 h-5 w-5 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
                        <span>
                            <span class="block text-sm font-bold text-gray-900 dark:text-white">السماح لمحركات البحث بفهرسة صفحات المتجر</span>
                            <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">عند الإيقاف تُضاف وسوم noindex, nofollow لكل الصفحات العامة، وتبقى صفحات السلة والحساب والدفع مستثناة دائماً.</span>
                        </span>
                    </label>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="site_name" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم المتجر</label>
                            <input id="site_name" type="text" name="site_name" maxlength="100" required
                                   value="{{ old('site_name', $setting->site_name) }}"
                                   class="w-full rounded-xl border-2 {{ $errors->has('site_name') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                            <x-input-error :messages="$errors->get('site_name')" class="mt-2" />
                        </div>
                        <div>
                            <label for="site_title" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">عنوان الموقع الرئيسي</label>
                            <input id="site_title" type="text" name="site_title" maxlength="180" required
                                   value="{{ old('site_title', $setting->site_title) }}"
                                   class="w-full rounded-xl border-2 {{ $errors->has('site_title') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                            <x-input-error :messages="$errors->get('site_title')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <label for="site_description" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">وصف الموقع (Meta Description)</label>
                        <textarea id="site_description" name="site_description" rows="3" maxlength="2000"
                                  class="w-full rounded-xl border-2 {{ $errors->has('site_description') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm leading-6 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">{{ old('site_description', $setting->site_description) }}</textarea>
                        <p class="mt-1 text-[11px] text-gray-400">يفضّل ألا يتجاوز 160 حرفاً ليظهر كاملاً في نتائج البحث.</p>
                        <x-input-error :messages="$errors->get('site_description')" class="mt-2" />
                    </div>

                    <div>
                        <label for="site_keywords" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الكلمات المفتاحية العامة</label>
                        <input id="site_keywords" type="text" name="site_keywords" maxlength="1000"
                               value="{{ old('site_keywords', $setting->site_keywords) }}"
                               placeholder="متجري, تسوق أونلاين, أزياء, إلكترونيات"
                               class="w-full rounded-xl border-2 {{ $errors->has('site_keywords') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                        <p class="mt-1 text-[11px] text-gray-400">افصل بين الكلمات بفاصلة (، أو ,).</p>
                        <x-input-error :messages="$errors->get('site_keywords')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="twitter_handle" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">معرّف تويتر / X (اختياري)</label>
                            <input id="twitter_handle" type="text" name="twitter_handle" maxlength="50"
                                   value="{{ old('twitter_handle', $setting->twitter_handle) }}" placeholder="@myshop"
                                   class="w-full rounded-xl border-2 {{ $errors->has('twitter_handle') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                            <x-input-error :messages="$errors->get('twitter_handle')" class="mt-2" />
                        </div>
                        <div>
                            <label for="google_site_verification" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رمز تحقق Google Search Console (اختياري)</label>
                            <input id="google_site_verification" type="text" name="google_site_verification" maxlength="255"
                                   value="{{ old('google_site_verification', $setting->google_site_verification) }}"
                                   class="w-full rounded-xl border-2 {{ $errors->has('google_site_verification') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                            <x-input-error :messages="$errors->get('google_site_verification')" class="mt-2" />
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-gray-700 dark:bg-gray-900/30">
                        <h3 class="mb-1 flex items-center gap-2 text-sm font-extrabold text-gray-900 dark:text-white">
                            <i class="fa-solid fa-address-book text-sheinPink"></i>
                            بيانات التواصل والروابط الاجتماعية
                        </h3>
                        <p class="mb-4 text-[11px] leading-6 text-gray-500 dark:text-gray-400">
                            تُستخدم في بطاقة المنظمة (Schema.org) وصفحة «اتصل بنا» وفي فوتر المتجر. جميع الحقول اختيارية.
                        </p>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="contact_phone" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رقم هاتف التواصل</label>
                                <input id="contact_phone" type="text" name="contact_phone" maxlength="40" dir="ltr"
                                       value="{{ old('contact_phone', $setting->contact_phone) }}" placeholder="07701234567"
                                       class="w-full rounded-xl border-2 {{ $errors->has('contact_phone') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                <x-input-error :messages="$errors->get('contact_phone')" class="mt-2" />
                            </div>
                            <div>
                                <label for="contact_email" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">بريد التواصل (إشعارات الرسائل)</label>
                                <input id="contact_email" type="email" name="contact_email" maxlength="150" dir="ltr"
                                       value="{{ old('contact_email', $setting->contact_email) }}" placeholder="support@example.com"
                                       class="w-full rounded-xl border-2 {{ $errors->has('contact_email') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                <x-input-error :messages="$errors->get('contact_email')" class="mt-2" />
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label for="social_facebook" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رابط فيسبوك</label>
                                <input id="social_facebook" type="url" name="social_facebook" maxlength="255" dir="ltr"
                                       value="{{ old('social_facebook', $setting->social_facebook) }}" placeholder="https://facebook.com/..."
                                       class="w-full rounded-xl border-2 {{ $errors->has('social_facebook') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                <x-input-error :messages="$errors->get('social_facebook')" class="mt-2" />
                            </div>
                            <div>
                                <label for="social_instagram" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رابط انستغرام</label>
                                <input id="social_instagram" type="url" name="social_instagram" maxlength="255" dir="ltr"
                                       value="{{ old('social_instagram', $setting->social_instagram) }}" placeholder="https://instagram.com/..."
                                       class="w-full rounded-xl border-2 {{ $errors->has('social_instagram') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                <x-input-error :messages="$errors->get('social_instagram')" class="mt-2" />
                            </div>
                            <div>
                                <label for="social_tiktok" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رابط تيك توك</label>
                                <input id="social_tiktok" type="url" name="social_tiktok" maxlength="255" dir="ltr"
                                       value="{{ old('social_tiktok', $setting->social_tiktok) }}" placeholder="https://tiktok.com/@..."
                                       class="w-full rounded-xl border-2 {{ $errors->has('social_tiktok') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                <x-input-error :messages="$errors->get('social_tiktok')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="og_image" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">صورة المشاركة الافتراضية (Open Graph)</label>
                        @if(filled($setting->og_image))
                            <div class="mb-3 flex flex-wrap items-center gap-4 rounded-xl border border-gray-100 bg-gray-50/70 p-3 dark:border-gray-700 dark:bg-gray-900/30">
                                <img src="{{ \Illuminate\Support\Str::startsWith($setting->og_image, ['http://', 'https://']) ? $setting->og_image : asset('storage/' . $setting->og_image) }}"
                                     alt="صورة المشاركة الحالية" class="h-20 w-32 rounded-lg object-cover">
                                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-bold text-red-500">
                                    <input type="checkbox" name="remove_og_image" value="1" class="h-4 w-4 rounded border-gray-300 text-red-500 focus:ring-red-400">
                                    حذف الصورة الحالية
                                </label>
                            </div>
                        @endif
                        <input id="og_image" type="file" name="og_image" accept="image/*"
                               class="w-full rounded-xl border border-gray-200 bg-sheinLight p-2.5 text-sm outline-none transition focus:border-sheinPink dark:border-gray-700 dark:bg-gray-900">
                        <p class="mt-1 text-[11px] text-gray-400">يفضّل مقاس 1200×630 بكسل، بحد أقصى 3 ميجابايت.</p>
                        <x-input-error :messages="$errors->get('og_image')" class="mt-2" />
                    </div>

                    @if($canUpdateSeo)
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-sheinPink py-3 font-bold text-white shadow-lg transition hover:bg-red-600">
                            <i class="fa-solid fa-floppy-disk"></i> حفظ الإعدادات
                        </button>
                    @endif
                </form>
            </div>
        </div>

        <div class="space-y-6 xl:col-span-2">
            <div class="modern-admin-card p-6">
                <h2 class="mb-4 flex items-center gap-2 text-lg font-extrabold text-gray-900 dark:text-white">
                    <i class="fa-solid fa-eye text-sheinPink"></i> معاينة نتيجة البحث
                </h2>
                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900/40">
                    <p class="truncate text-xs text-emerald-700 dark:text-emerald-400" dir="ltr">{{ url('/') }}</p>
                    <p class="mt-1 text-base font-bold text-blue-700 hover:underline dark:text-blue-400">
                        {{ old('site_title', $setting->site_title) ?: 'متجري | أحدث صيحات الموضة' }}
                    </p>
                    <p class="mt-1 text-xs leading-6 text-gray-600 dark:text-gray-400">
                        {{ \Illuminate\Support\Str::limit((string) (old('site_description', $setting->site_description) ?: 'تسوق أحدث المنتجات بأسعار مناسبة مع توصيل سريع.'), 160) }}
                    </p>
                </div>
                <p class="mt-3 text-[11px] leading-6 text-gray-500 dark:text-gray-400">
                    لكل منتج حقوله الخاصة (عنوان، وصف، كلمات مفتاحية) تُحرَّر من صفحة إضافة/تعديل المنتج. عند تركها فارغة تُشتق تلقائياً من اسم المنتج ووصفه وتصنيفه.
                </p>
            </div>

            <div class="modern-admin-card p-6">
                <h2 class="mb-3 flex items-center gap-2 text-lg font-extrabold text-gray-900 dark:text-white">
                    <i class="fa-solid fa-code text-sheinPink"></i> بيانات Schema.org المضافة
                </h2>
                <ul class="space-y-2 text-xs leading-6 text-gray-600 dark:text-gray-400">
                    <li><i class="fa-solid fa-check ml-1 text-emerald-500"></i> <strong class="text-gray-800 dark:text-gray-200">OnlineStore + WebSite</strong> لكل الصفحات العامة.</li>
                    <li><i class="fa-solid fa-check ml-1 text-emerald-500"></i> <strong class="text-gray-800 dark:text-gray-200">Product + Offer</strong> في صفحة كل منتج مع السعر والتوفر والصور.</li>
                    <li><i class="fa-solid fa-check ml-1 text-emerald-500"></i> <strong class="text-gray-800 dark:text-gray-200">AggregateRating + Review</strong> عند وجود تقييمات للمنتج.</li>
                    <li><i class="fa-solid fa-check ml-1 text-emerald-500"></i> <strong class="text-gray-800 dark:text-gray-200">BreadcrumbList + CollectionPage</strong> لصفحات المنتجات والتصنيفات.</li>
                    <li><i class="fa-solid fa-check ml-1 text-emerald-500"></i> <strong class="text-gray-800 dark:text-gray-200">AboutPage / ContactPage / FAQPage / WebPage</strong> لصفحات المحتوى، مع <strong class="text-gray-800 dark:text-gray-200">FAQPage</strong> كاملة لصفحة الأسئلة الشائعة.</li>
                    <li><i class="fa-solid fa-check ml-1 text-emerald-500"></i> <strong class="text-gray-800 dark:text-gray-200">ContactPoint + sameAs</strong> داخل بيانات المنظمة عند إدخال بيانات التواصل والروابط الاجتماعية.</li>
                </ul>

                <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-700">
                    <p class="mb-2 text-xs font-bold text-gray-700 dark:text-gray-300">ملفات محركات البحث الديناميكية</p>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('sitemap') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 font-mono text-[11px] font-bold text-gray-700 transition hover:bg-sheinPink hover:text-white dark:bg-gray-700 dark:text-gray-200">
                            <i class="fa-solid fa-sitemap"></i> /sitemap.xml
                        </a>
                        <a href="{{ route('robots') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 font-mono text-[11px] font-bold text-gray-700 transition hover:bg-sheinPink hover:text-white dark:bg-gray-700 dark:text-gray-200">
                            <i class="fa-solid fa-robot"></i> /robots.txt
                        </a>
                    </div>
                    <p class="mt-2 text-[11px] leading-6 text-gray-500 dark:text-gray-400">
                        تتحدث تلقائياً عند إضافة أو تعديل المنتجات والتصنيفات والصفحات، ويُعاد 404 لملف الخريطة عند إيقاف الفهرسة.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
