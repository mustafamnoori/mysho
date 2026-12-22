@php
    $isEdit = $coupon->exists;
    $discountType = old('discount_type', $coupon->discount_type ?? 'percent');
    $applyTo = old('apply_to', $coupon->apply_to ?? 'all');
    $selectedProductIds = array_map('intval', (array) old('product_ids', $selectedProducts));
    $selectedCategoryIds = array_map('intval', (array) old('category_ids', $selectedCategories));
    $activeValue = old('is_active', $coupon->is_active ?? true);
    $firstOrderValue = old('first_order_only', $coupon->first_order_only ?? false);
    $isFreeShipping = $discountType === 'free_shipping';
@endphp

<form action="{{ $isEdit ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" method="POST" class="space-y-6">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8">
        <h2 class="mb-5 border-b border-gray-100 pb-4 text-lg font-bold text-gray-900 dark:border-gray-700 dark:text-white">
            <i class="fa-solid fa-ticket ml-1 text-sheinPink"></i> المعلومات الأساسية
        </h2>
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">كود الخصم (بالإنجليزية)</label>
                <input type="text" name="code" value="{{ old('code', $coupon->code) }}" dir="ltr" maxlength="50" required
                       class="w-full rounded-xl border-2 {{ $errors->has('code') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold uppercase outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="مثال: WELCOME10">
                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">يُحفظ الكود بأحرف إنجليزية كبيرة تلقائياً.</p>
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الوصف (اختياري)</label>
                <input type="text" name="description" value="{{ old('description', $coupon->description) }}" maxlength="255"
                       class="w-full rounded-xl border-2 {{ $errors->has('description') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="وصف مختصر يظهر للمدير">
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>

            <div class="md:col-span-2">
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-gray-100 bg-sheinLight/60 p-4 dark:border-gray-700 dark:bg-gray-900/40">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked((bool) $activeValue)
                           class="h-5 w-5 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
                    <span>
                        <span class="block text-sm font-bold text-gray-800 dark:text-gray-200">الكوبون مفعّل</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">عند التعطيل لن يتمكن العملاء من تطبيق الكوبون.</span>
                    </span>
                </label>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8">
        <h2 class="mb-5 border-b border-gray-100 pb-4 text-lg font-bold text-gray-900 dark:border-gray-700 dark:text-white">
            <i class="fa-solid fa-percent ml-1 text-sheinPink"></i> نوع الخصم وقيمته
        </h2>
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">نوع الخصم</label>
                <select name="discount_type" data-coupon-type
                        class="w-full rounded-xl border-2 {{ $errors->has('discount_type') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900" required>
                    <option value="percent" @selected($discountType === 'percent')>نسبة مئوية (%)</option>
                    <option value="fixed" @selected($discountType === 'fixed')>مبلغ ثابت (د.ع)</option>
                    <option value="free_shipping" @selected($discountType === 'free_shipping')>شحن مجاني</option>
                </select>
                <x-input-error :messages="$errors->get('discount_type')" class="mt-2" />
            </div>

            <div data-coupon-value-field @if($isFreeShipping) hidden @endif>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">قيمة الخصم</label>
                <div class="relative">
                    <input type="number" name="value" step="0.01" min="0" value="{{ old('value', $coupon->value) }}" data-coupon-value-input
                           class="w-full rounded-xl border-2 {{ $errors->has('value') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 pl-16 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                           @if(! $isFreeShipping) required @endif>
                    <span data-coupon-value-unit class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-500 dark:text-gray-400">
                        {{ $discountType === 'percent' ? '%' : 'د.ع' }}
                    </span>
                </div>
                <x-input-error :messages="$errors->get('value')" class="mt-2" />
                <p data-coupon-free-shipping-hint class="mt-1 text-[11px] text-gray-500 dark:text-gray-400" @if(! $isFreeShipping) hidden @endif>
                    كوبون الشحن المجاني لا يحتاج إلى قيمة خصم، ويجعل تكلفة التوصيل صفراً.
                </p>
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الحد الأدنى للطلب (اختياري)</label>
                <input type="number" name="min_order" step="1" min="0" value="{{ old('min_order', $coupon->min_order) }}"
                       class="w-full rounded-xl border-2 {{ $errors->has('min_order') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="0">
                <x-input-error :messages="$errors->get('min_order')" class="mt-2" />
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">يُحسب على قيمة المنتجات المؤهلة حسب نطاق الكوبون.</p>
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الحد الأقصى للخصم (اختياري)</label>
                <input type="number" name="max_discount" step="1" min="1" value="{{ old('max_discount', $coupon->max_discount) }}"
                       class="w-full rounded-xl border-2 {{ $errors->has('max_discount') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="مثال: 10000">
                <x-input-error :messages="$errors->get('max_discount')" class="mt-2" />
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">يُطبّق فقط على الكوبونات ذات النسبة المئوية.</p>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8">
        <h2 class="mb-5 border-b border-gray-100 pb-4 text-lg font-bold text-gray-900 dark:border-gray-700 dark:text-white">
            <i class="fa-solid fa-calendar-days ml-1 text-sheinPink"></i> الصلاحية وحدود الاستخدام
        </h2>
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">تاريخ البداية (اختياري)</label>
                <input type="date" name="starts_at" value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d')) }}"
                       class="w-full rounded-xl border-2 {{ $errors->has('starts_at') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                <x-input-error :messages="$errors->get('starts_at')" class="mt-2" />
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">تاريخ الانتهاء (اختياري)</label>
                <input type="date" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d')) }}"
                       class="w-full rounded-xl border-2 {{ $errors->has('expires_at') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                <x-input-error :messages="$errors->get('expires_at')" class="mt-2" />
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">حد الاستخدام الإجمالي (اختياري)</label>
                <input type="number" name="usage_limit" step="1" min="1" value="{{ old('usage_limit', $coupon->usage_limit) }}"
                       class="w-full rounded-xl border-2 {{ $errors->has('usage_limit') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="بلا حد">
                <x-input-error :messages="$errors->get('usage_limit')" class="mt-2" />
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">حد الاستخدام لكل عميل (اختياري)</label>
                <input type="number" name="max_uses_per_user" step="1" min="1" value="{{ old('max_uses_per_user', $coupon->max_uses_per_user) }}"
                       class="w-full rounded-xl border-2 {{ $errors->has('max_uses_per_user') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="بلا حد">
                <x-input-error :messages="$errors->get('max_uses_per_user')" class="mt-2" />
            </div>

            <div class="md:col-span-2">
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-gray-100 bg-sheinLight/60 p-4 dark:border-gray-700 dark:bg-gray-900/40">
                    <input type="hidden" name="first_order_only" value="0">
                    <input type="checkbox" name="first_order_only" value="1" @checked((bool) $firstOrderValue)
                           class="h-5 w-5 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
                    <span>
                        <span class="block text-sm font-bold text-gray-800 dark:text-gray-200">مخصص للطلب الأول فقط</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">لا يمكن للعميل استخدامه إذا كان لديه طلب سابق غير ملغي.</span>
                    </span>
                </label>
                <x-input-error :messages="$errors->get('first_order_only')" class="mt-2" />
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8">
        <h2 class="mb-5 border-b border-gray-100 pb-4 text-lg font-bold text-gray-900 dark:border-gray-700 dark:text-white">
            <i class="fa-solid fa-filter ml-1 text-sheinPink"></i> نطاق تطبيق الكوبون
        </h2>

        <div class="mb-6 max-w-md">
            <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">يُطبّق على</label>
            <select name="apply_to" data-coupon-scope
                    class="w-full rounded-xl border-2 {{ $errors->has('apply_to') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900" required>
                <option value="all" @selected($applyTo === 'all')>جميع المنتجات</option>
                <option value="products" @selected($applyTo === 'products')>منتجات محددة</option>
                <option value="categories" @selected($applyTo === 'categories')>تصنيفات محددة</option>
            </select>
            <x-input-error :messages="$errors->get('apply_to')" class="mt-2" />
            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">لا يؤثر النطاق على كوبون الشحن المجاني؛ فهو يشمل الطلب كله.</p>
        </div>

        <div data-coupon-scope-panel="products" @if($applyTo !== 'products') hidden @endif>
            <p class="mb-3 text-sm font-bold text-gray-700 dark:text-gray-300">اختر المنتجات المؤهلة</p>
            <x-input-error :messages="$errors->get('product_ids')" class="mb-2" />
            @if($products->isEmpty())
                <p class="rounded-xl bg-sheinLight p-4 text-sm text-gray-500 dark:bg-gray-900 dark:text-gray-400">لا توجد منتجات بعد.</p>
            @else
                <div class="grid max-h-64 grid-cols-1 gap-2 overflow-y-auto rounded-xl border border-gray-100 bg-sheinLight/60 p-3 dark:border-gray-700 dark:bg-gray-900/40 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($products as $product)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg bg-white px-3 py-2 text-sm dark:bg-gray-800">
                            <input type="checkbox" name="product_ids[]" value="{{ $product->id }}" @checked(in_array($product->id, $selectedProductIds, true))
                                   class="h-4 w-4 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-700">
                            <span class="truncate text-gray-700 dark:text-gray-200">{{ $product->name }}</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        <div data-coupon-scope-panel="categories" @if($applyTo !== 'categories') hidden @endif>
            <p class="mb-3 text-sm font-bold text-gray-700 dark:text-gray-300">اختر التصنيفات المؤهلة (تشمل التصنيفات الفرعية)</p>
            <x-input-error :messages="$errors->get('category_ids')" class="mb-2" />
            @if($categories->isEmpty())
                <p class="rounded-xl bg-sheinLight p-4 text-sm text-gray-500 dark:bg-gray-900 dark:text-gray-400">لا توجد تصنيفات بعد.</p>
            @else
                <div class="grid max-h-64 grid-cols-1 gap-2 overflow-y-auto rounded-xl border border-gray-100 bg-sheinLight/60 p-3 dark:border-gray-700 dark:bg-gray-900/40 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($categories as $category)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg bg-white px-3 py-2 text-sm dark:bg-gray-800">
                            <input type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array($category->id, $selectedCategoryIds, true))
                                   class="h-4 w-4 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-700">
                            <span class="truncate text-gray-700 dark:text-gray-200">
                                @if($category->parent)
                                    <span class="text-xs text-gray-400">{{ $category->parent->name }} ← </span>
                                @endif
                                {{ $category->name }}
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row">
        <button type="submit" class="flex-1 rounded-xl bg-sheinPink py-3.5 text-lg font-bold text-white shadow-lg transition hover:bg-red-600">
            {{ $isEdit ? 'حفظ التعديلات' : 'حفظ الكوبون' }}
        </button>
        <a href="{{ route('admin.coupons.index') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-6 py-3.5 font-bold text-gray-600 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
            إلغاء
        </a>
    </div>
</form>
