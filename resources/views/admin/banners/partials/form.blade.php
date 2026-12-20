{{-- نموذج موحّد لإنشاء وتعديل البانر: المتغيّر $banner مطلوب --}}

@if ($banner->exists && $banner->image)
    <div class="mb-4">
        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" class="h-40 w-full rounded-xl object-cover">
    </div>
@endif

<div class="mb-6">
    <label for="image" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">
        {{ $banner->exists ? 'تغيير صورة البانر' : 'صورة البانر' }}
    </label>
    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp"
           class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 file:ml-4 file:border-0 file:bg-sheinPink file:px-4 file:py-2 file:font-bold file:text-white"
           @required(! $banner->exists)>
    <x-input-error :messages="$errors->get('image')" class="mt-2" />
    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
        يُفضّل صورة عريضة (مثلاً 1920×800) — ستُقصّ تلقائياً لملء مساحة السلايدر. الحجم الأقصى 4MB.
        @if ($banner->exists)
            اترك الحقل فارغاً للإبقاء على الصورة الحالية.
        @endif
    </p>
</div>

<div class="mb-6">
    <label for="title" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">العنوان</label>
    <input id="title" type="text" name="title" value="{{ old('title', $banner->title) }}" required
           class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition"
           placeholder="مثال: تخفيضات تصل إلى 70%">
    <x-input-error :messages="$errors->get('title')" class="mt-2" />
</div>

<div class="mb-6 grid grid-cols-1 gap-5 md:grid-cols-2">
    <div>
        <label for="badge" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الشارة (اختياري)</label>
        <input id="badge" type="text" name="badge" value="{{ old('badge', $banner->badge) }}" maxlength="100"
               class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition"
               placeholder="مثال: تشكيلة الموسم">
        <x-input-error :messages="$errors->get('badge')" class="mt-2" />
    </div>

    <div>
        <label for="button_text" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">نص الزر (اختياري)</label>
        <input id="button_text" type="text" name="button_text" value="{{ old('button_text', $banner->button_text) }}" maxlength="50"
               class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition"
               placeholder="مثال: تسوق الآن">
        <x-input-error :messages="$errors->get('button_text')" class="mt-2" />
    </div>
</div>

<div class="mb-6 grid grid-cols-1 gap-5 md:grid-cols-2">
    <div>
        <label for="link_url" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رابط الزر (اختياري)</label>
        <input id="link_url" type="text" name="link_url" dir="ltr" value="{{ old('link_url', $banner->link_url) }}" maxlength="255"
               class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition text-left"
               placeholder="#products-grid">
        <x-input-error :messages="$errors->get('link_url')" class="mt-2" />
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">مثال: <span class="font-mono" dir="ltr">#products-grid</span> أو <span class="font-mono" dir="ltr">/products</span> أو رابط خارجي كامل.</p>
    </div>

    <div>
        <label for="sort_order" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الترتيب</label>
        <input id="sort_order" type="number" name="sort_order" min="0" max="100000" required
               value="{{ old('sort_order', $banner->sort_order ?? 0) }}"
               class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">
        <x-input-error :messages="$errors->get('sort_order')" class="mt-2" />
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">الأصغر يظهر أولاً.</p>
    </div>
</div>

<div class="mb-8">
    <label class="inline-flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 dark:border-gray-700">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active ?? true))
               class="rounded text-sheinPink focus:ring-sheinPink">
        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">مفعّل (يظهر في الصفحة الرئيسية)</span>
    </label>
</div>
