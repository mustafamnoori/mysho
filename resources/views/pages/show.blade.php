@extends('layouts.store')

@section('title', $page->title . ' | متجري')

@section('content')
    @php
        $isContact = $page->slug === 'contact';
        $isFaq = $page->slug === 'faq';
        $contactPhone = trim((string) ($settings->contact_phone ?? ''));
        $contactEmail = trim((string) ($settings->contact_email ?? ''));
        $socialLinks = array_filter([
            'فيسبوك' => [trim((string) ($settings->social_facebook ?? '')), 'fa-facebook-f'],
            'انستغرام' => [trim((string) ($settings->social_instagram ?? '')), 'fa-instagram'],
            'تيك توك' => [trim((string) ($settings->social_tiktok ?? '')), 'fa-tiktok'],
        ], fn ($item) => \Illuminate\Support\Str::startsWith($item[0], ['http://', 'https://']));
    @endphp

    <div class="container mx-auto max-w-6xl px-4 py-10 md:py-14">
        <nav aria-label="مسار التنقل" class="mb-6 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
            <a href="{{ route('products.index') }}" class="transition hover:text-sheinPink">الرئيسية</a>
            <i class="fa-solid fa-chevron-left text-[10px]"></i>
            <span class="font-bold text-gray-700 dark:text-gray-200">{{ $page->title }}</span>
        </nav>

        <header class="mb-8">
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white md:text-4xl">{{ $page->title }}</h1>
            <span class="mt-3 block h-1 w-16 rounded-full bg-sheinPink"></span>
        </header>

        <div class="grid grid-cols-1 gap-8 {{ $isContact ? 'lg:grid-cols-5' : '' }}">
            <article class="{{ $isContact ? 'lg:col-span-2' : '' }} rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8">
                <div class="content-markdown text-[15px] leading-8 text-gray-700 dark:text-gray-300">
                    {!! $page->renderedContent() !!}
                </div>

                @if ($isFaq && $faqs && $faqs->isNotEmpty())
                    <div class="mt-8 space-y-3">
                        @foreach ($faqs as $faq)
                            <details class="group rounded-xl border border-gray-100 bg-gray-50/70 p-4 transition open:border-pink-100 open:bg-white dark:border-gray-700 dark:bg-gray-900/30 dark:open:border-pink-900/40" @if ($loop->first) open @endif>
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-extrabold text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">
                                    <span>{{ $faq->question }}</span>
                                    <i class="fa-solid fa-plus shrink-0 text-xs text-sheinPink transition group-open:rotate-45"></i>
                                </summary>
                                <div class="mt-3 border-t border-gray-100 pt-3 text-sm leading-8 text-gray-600 dark:border-gray-700 dark:text-gray-300">
                                    {!! nl2br(e($faq->answer)) !!}
                                </div>
                            </details>
                        @endforeach
                    </div>

                    <div class="mt-8 flex flex-col items-start gap-3 rounded-xl bg-pink-50/60 p-5 dark:bg-pink-900/10 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-extrabold text-gray-900 dark:text-white">لم تجد إجابة سؤالك؟</p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">فريق خدمة العملاء يسعد بمساعدتك في أي وقت.</p>
                        </div>
                        <a href="{{ route('pages.show', 'contact') }}" class="inline-flex items-center gap-2 rounded-xl bg-sheinPink px-4 py-2.5 text-sm font-bold text-white shadow-md transition hover:bg-red-600">
                            <i class="fa-solid fa-headset"></i> تواصل معنا
                        </a>
                    </div>
                @endif
            </article>

            @if ($isContact)
                <div class="space-y-6 lg:col-span-3">
                    {{-- بطاقات التواصل --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @if ($contactPhone !== '')
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}"
                               class="flex items-center gap-4 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-pink-200 hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-pink-50 text-lg text-sheinPink dark:bg-pink-900/30">
                                    <i class="fa-solid fa-phone"></i>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-xs font-bold text-gray-500 dark:text-gray-400">اتصل بنا</span>
                                    <span class="block truncate font-extrabold text-gray-900 dark:text-white" dir="ltr">{{ $contactPhone }}</span>
                                </span>
                            </a>
                        @endif

                        @if ($contactEmail !== '')
                            <a href="mailto:{{ $contactEmail }}"
                               class="flex items-center gap-4 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-pink-200 hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-pink-50 text-lg text-sheinPink dark:bg-pink-900/30">
                                    <i class="fa-solid fa-envelope"></i>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-xs font-bold text-gray-500 dark:text-gray-400">راسلنا عبر البريد</span>
                                    <span class="block truncate font-extrabold text-gray-900 dark:text-white" dir="ltr">{{ $contactEmail }}</span>
                                </span>
                            </a>
                        @endif

                        @if (! empty($socialLinks))
                            <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:col-span-2">
                                <span class="text-sm font-extrabold text-gray-900 dark:text-white">تابعنا على:</span>
                                @foreach ($socialLinks as $name => [$url, $icon])
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $name }}"
                                       class="flex h-10 w-10 items-center justify-center rounded-full bg-sheinLight text-gray-600 transition hover:bg-sheinPink hover:text-white dark:bg-gray-900 dark:text-gray-300">
                                        <i class="fa-brands {{ $icon }}"></i>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- نموذج الاتصال --}}
                    <div id="contact-form" class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8">
                        <h2 class="flex items-center gap-2 text-xl font-extrabold text-gray-900 dark:text-white">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-pink-50 text-sheinPink dark:bg-pink-900/30">
                                <i class="fa-solid fa-paper-plane"></i>
                            </span>
                            أرسل لنا رسالة
                        </h2>
                        <p class="mb-6 mt-2 text-xs leading-6 text-gray-500 dark:text-gray-400">
                            املأ النموذج التالي وسنعود إليك في أقرب وقت ممكن. الحقول المعلّمة بـ * مطلوبة.
                        </p>

                        <form action="{{ route('contact.store') }}" method="POST" class="space-y-5">
                            @csrf
                            <input type="hidden" name="contact_form" value="1">

                            {{-- حقل فخّ ضد الروبوتات (مخفي عن المستخدم) --}}
                            <div class="hidden" aria-hidden="true">
                                <label for="website">الموقع الإلكتروني</label>
                                <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="contact_name" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الاسم الكامل <span class="text-sheinPink">*</span></label>
                                    <input id="contact_name" type="text" name="name" required maxlength="120"
                                           value="{{ old('name') }}" autocomplete="name" placeholder="مثال: أحمد محمد"
                                           class="w-full rounded-xl border-2 {{ $errors->has('name') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>
                                <div>
                                    <label for="contact_email" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">البريد الإلكتروني <span class="text-sheinPink">*</span></label>
                                    <input id="contact_email" type="email" name="email" required maxlength="150" dir="ltr"
                                           value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com"
                                           class="w-full rounded-xl border-2 {{ $errors->has('email') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="contact_phone" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رقم الهاتف (اختياري)</label>
                                    <input id="contact_phone" type="tel" name="phone" maxlength="40" dir="ltr"
                                           value="{{ old('phone') }}" autocomplete="tel" placeholder="07701234567"
                                           class="w-full rounded-xl border-2 {{ $errors->has('phone') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                                </div>
                                <div>
                                    <label for="contact_subject" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">موضوع الرسالة <span class="text-sheinPink">*</span></label>
                                    <input id="contact_subject" type="text" name="subject" required maxlength="180"
                                           value="{{ old('subject') }}" placeholder="مثال: استفسار عن طلب"
                                           class="w-full rounded-xl border-2 {{ $errors->has('subject') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                                    <x-input-error :messages="$errors->get('subject')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <label for="contact_message" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">نص الرسالة <span class="text-sheinPink">*</span></label>
                                <textarea id="contact_message" name="message" rows="6" required maxlength="5000"
                                          placeholder="اكتب تفاصيل استفسارك أو رسالتك هنا..."
                                          class="w-full rounded-xl border-2 {{ $errors->has('message') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm leading-7 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">{{ old('message') }}</textarea>
                                <x-input-error :messages="$errors->get('message')" class="mt-2" />
                            </div>

                            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-sheinPink py-3.5 font-bold text-white shadow-lg transition hover:bg-red-600">
                                <i class="fa-solid fa-paper-plane"></i> إرسال الرسالة
                            </button>

                            <p class="text-center text-[11px] leading-6 text-gray-400">
                                بإرسالك الرسالة فإنك توافق على سياسة الخصوصية الخاصة بنا، ولن تُستخدم بياناتك إلا للرد على استفسارك.
                            </p>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
