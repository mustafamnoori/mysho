@php
    $isEdit = $page->exists;
    $action = $isEdit ? route('admin.pages.update', $page) : route('admin.pages.store');
@endphp

<form action="{{ $action }}" method="POST" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="space-y-6 lg:col-span-2">
        <div class="modern-admin-card space-y-5 p-6">
            <div>
                <label for="title" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">عنوان الصفحة <span class="text-sheinPink">*</span></label>
                <input id="title" type="text" name="title" required maxlength="180"
                       value="{{ old('title', $page->title) }}" placeholder="مثال: من نحن"
                       class="w-full rounded-xl border-2 {{ $errors->has('title') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>

            <div>
                <label for="slug" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رابط الصفحة (Slug)</label>
                <div class="flex items-center gap-2">
                    <span class="rounded-lg bg-gray-100 px-2.5 py-2 font-mono text-xs text-gray-500 dark:bg-gray-700 dark:text-gray-400" dir="ltr">/</span>
                    <input id="slug" type="text" name="slug" maxlength="120" dir="ltr"
                           value="{{ old('slug', $page->slug) }}" placeholder="about-us"
                           class="w-full rounded-xl border-2 {{ $errors->has('slug') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-mono text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                </div>
                <p class="mt-1 text-[11px] leading-6 text-gray-400">
                    استخدم أحرفاً إنجليزية صغيرة وأرقاماً وشرطات فقط. اتركه فارغاً لتوليد الرابط تلقائياً (ويمكنك اختياره بنفسك مثل shipping-policy).
                </p>
                <x-input-error :messages="$errors->get('slug')" class="mt-2" />
            </div>

            <div>
                <label for="content" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">محتوى الصفحة (Markdown)</label>
                <textarea id="content" name="content" rows="18" dir="auto"
                          placeholder="اكتب هنا نص الصفحة..."
                          class="w-full rounded-xl border-2 {{ $errors->has('content') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-4 text-sm leading-8 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">{{ old('content', $page->content) }}</textarea>
                <x-input-error :messages="$errors->get('content')" class="mt-2" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="meta_title" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">عنوان SEO (اختياري)</label>
                    <input id="meta_title" type="text" name="meta_title" maxlength="255"
                           value="{{ old('meta_title', $page->meta_title) }}" placeholder="من نحن | متجري"
                           class="w-full rounded-xl border-2 {{ $errors->has('meta_title') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                    <p class="mt-1 text-[11px] text-gray-400">عند تركه فارغاً يُستخدم عنوان الصفحة + اسم المتجر.</p>
                    <x-input-error :messages="$errors->get('meta_title')" class="mt-2" />
                </div>
                <div>
                    <label for="meta_description" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">وصف SEO (اختياري)</label>
                    <textarea id="meta_description" name="meta_description" rows="4" maxlength="1000"
                              placeholder="وصف مختصر يظهر في نتائج البحث..."
                              class="w-full rounded-xl border-2 {{ $errors->has('meta_description') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm leading-6 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">{{ old('meta_description', $page->meta_description) }}</textarea>
                    <p class="mt-1 text-[11px] text-gray-400">يفضّل ألا يتجاوز 160 حرفاً. عند تركه فارغاً يُشتق من بداية المحتوى.</p>
                    <x-input-error :messages="$errors->get('meta_description')" class="mt-2" />
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="modern-admin-card space-y-4 p-6">
            <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">خيارات النشر</h2>

            <input type="hidden" name="is_published" value="0">
            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-gray-700 dark:bg-gray-900/30">
                <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published))
                       class="mt-0.5 h-5 w-5 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
                <span>
                    <span class="block text-sm font-bold text-gray-900 dark:text-white">نشر الصفحة</span>
                    <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">عند إلغاء التفعيل تُخفى الصفحة من المتجر ويعيد رابطها 404 للزوار، وتبقى قابلة للتعديل من لوحة التحكم.</span>
                </span>
            </label>

            <input type="hidden" name="show_in_footer" value="0">
            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-gray-700 dark:bg-gray-900/30">
                <input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $page->show_in_footer))
                       class="mt-0.5 h-5 w-5 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
                <span>
                    <span class="block text-sm font-bold text-gray-900 dark:text-white">إظهار الرابط في الفوتر</span>
                    <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">يظهر ضمن قسم «روابط مهمة» أسفل جميع صفحات المتجر.</span>
                </span>
            </label>

            <div>
                <label for="sort_order" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">ترتيب العرض</label>
                <input id="sort_order" type="number" name="sort_order" min="0" max="100000"
                       value="{{ old('sort_order', $page->sort_order) }}"
                       class="w-full rounded-xl border-2 {{ $errors->has('sort_order') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                <p class="mt-1 text-[11px] text-gray-400">الأرقام الأصغر تظهر أولاً.</p>
                <x-input-error :messages="$errors->get('sort_order')" class="mt-2" />
            </div>

            <div class="flex flex-col gap-2 pt-2">
                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-sheinPink py-3 font-bold text-white shadow-lg transition hover:bg-red-600">
                    <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'حفظ التغييرات' : 'إضافة الصفحة' }}
                </button>
                @if ($isEdit && $page->is_published)
                    <a href="{{ route('pages.show', $page->slug) }}" target="_blank" rel="noopener noreferrer" class="flex w-full items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white py-2.5 text-sm font-bold text-gray-700 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                        <i class="fa-solid fa-eye"></i> معاينة الصفحة
                    </a>
                @endif
                <a href="{{ route('admin.pages.index') }}" class="flex w-full items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white py-2.5 text-sm font-bold text-gray-500 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                    إلغاء
                </a>
            </div>
        </div>

        <div class="modern-admin-card p-6">
            <h2 class="mb-3 flex items-center gap-2 text-sm font-extrabold text-gray-900 dark:text-white">
                <i class="fa-solid fa-lightbulb text-amber-400"></i> تنسيق Markdown المدعوم
            </h2>
            <ul class="space-y-2 text-[11px] leading-6 text-gray-500 dark:text-gray-400">
                <li><code class="rounded bg-gray-100 px-1.5 py-0.5 text-gray-700 dark:bg-gray-900 dark:text-gray-300">## عنوان فرعي</code> لعنوان قسم</li>
                <li><code class="rounded bg-gray-100 px-1.5 py-0.5 text-gray-700 dark:bg-gray-900 dark:text-gray-300">**نص عريض**</code> لإبراز كلمة</li>
                <li><code class="rounded bg-gray-100 px-1.5 py-0.5 text-gray-700 dark:bg-gray-900 dark:text-gray-300">- عنصر</code> لقائمة نقطية</li>
                <li><code class="rounded bg-gray-100 px-1.5 py-0.5 text-gray-700 dark:bg-gray-900 dark:text-gray-300">1. خطوة</code> لقائمة مرقّمة</li>
                <li><code class="rounded bg-gray-100 px-1.5 py-0.5 text-gray-700 dark:bg-gray-900 dark:text-gray-300">&gt; ملاحظة</code> لاقتباس مميّز</li>
                <li><code class="rounded bg-gray-100 px-1.5 py-0.5 text-gray-700 dark:bg-gray-900 dark:text-gray-300">| عمود | عمود |</code> لجدول</li>
            </ul>
            <p class="mt-3 text-[11px] leading-6 text-gray-400">
                وسوم HTML الخام تُزال تلقائياً حمايةً للمتجر.
            </p>
        </div>
    </div>
</form>
