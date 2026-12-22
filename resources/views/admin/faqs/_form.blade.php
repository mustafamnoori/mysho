@php
    $isEdit = $faq->exists;
    $action = $isEdit ? route('admin.faqs.update', $faq) : route('admin.faqs.store');
@endphp

<form action="{{ $action }}" method="POST" class="mx-auto max-w-3xl space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="modern-admin-card space-y-5 p-6">
        <div>
            <label for="question" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">السؤال <span class="text-sheinPink">*</span></label>
            <input id="question" type="text" name="question" required maxlength="255"
                   value="{{ old('question', $faq->question) }}" placeholder="مثال: كم تستغرق مدة التوصيل؟"
                   class="w-full rounded-xl border-2 {{ $errors->has('question') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
            <x-input-error :messages="$errors->get('question')" class="mt-2" />
        </div>

        <div>
            <label for="answer" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الإجابة <span class="text-sheinPink">*</span></label>
            <textarea id="answer" name="answer" rows="7" required maxlength="5000"
                      placeholder="اكتب إجابة واضحة ومفيدة..."
                      class="w-full rounded-xl border-2 {{ $errors->has('answer') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm leading-7 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">{{ old('answer', $faq->answer) }}</textarea>
            <p class="mt-1 text-[11px] text-gray-400">نص عادي (يُعرض مع الحفاظ على الأسطر الجديدة)، ويُستخدم أيضاً في بيانات FAQPage لمحركات البحث.</p>
            <x-input-error :messages="$errors->get('answer')" class="mt-2" />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="sort_order" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">ترتيب العرض</label>
                <input id="sort_order" type="number" name="sort_order" min="0" max="100000"
                       value="{{ old('sort_order', $faq->sort_order) }}"
                       class="w-full rounded-xl border-2 {{ $errors->has('sort_order') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                <p class="mt-1 text-[11px] text-gray-400">الأرقام الأصغر تظهر أولاً.</p>
                <x-input-error :messages="$errors->get('sort_order')" class="mt-2" />
            </div>

            <div class="flex items-end">
                <div class="w-full">
                    <input type="hidden" name="is_published" value="0">
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-gray-100 bg-gray-50/70 p-3 dark:border-gray-700 dark:bg-gray-900/30">
                        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $faq->is_published))
                               class="h-5 w-5 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
                        <span class="text-sm font-bold text-gray-900 dark:text-white">نشر السؤال في الصفحة</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-sheinPink px-6 py-3 font-bold text-white shadow-lg transition hover:bg-red-600">
            <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'حفظ التغييرات' : 'إضافة السؤال' }}
        </button>
        <a href="{{ route('admin.faqs.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-5 py-3 text-sm font-bold text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
            إلغاء
        </a>
    </div>
</form>
