@extends('layouts.admin')

@section('title', 'تعديل منتج | لوحة التحكم')

@section('content')
    <div class="max-w-3xl mx-auto bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">تعديل: {{ $product->name }}</h1>
            <a href="{{ route('admin.products.index') }}" class="text-gray-500 hover:text-sheinPink transition text-sm font-bold"><i class="fa-solid fa-arrow-right"></i> عودة</a>
        </div>

        <form action="{{ route('admin.products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">اسم المنتج</label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">التصنيف</label>
                    <select name="category_id" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">صور المنتج (حدد صورة لحذفها، أو أضف صوراً جديدة)</label>
                    @if($product->images)
                        <div class="flex gap-2 mb-2 flex-wrap">
                            @foreach($product->images as $img)
                                <label class="relative block cursor-pointer" title="حدد لحذف الصورة">
                                    <img src="{{ asset('storage/' . $img) }}" class="w-12 h-12 object-cover rounded-lg border border-gray-200 dark:border-gray-700">
                                    <input type="checkbox" name="remove_images[]" value="{{ $img }}"
                                           class="absolute top-1 right-1 h-4 w-4 rounded border-white text-sheinPink shadow focus:ring-sheinPink">
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <input type="file" name="images[]" multiple class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-2.5 focus:ring-2 focus:ring-sheinPink outline-none transition text-sm" accept="image/*">
                    <x-input-error :messages="$errors->get('images')" class="mt-2" />
                    <x-input-error :messages="$errors->get('images.0')" class="mt-2" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">الوصف</label>
                    <textarea name="description" rows="4" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">{{ old('description', $product->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">السعر الأساسي</label>
                    <input type="number" step="1" name="price" value="{{ old('price', $product->price) }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                    <x-input-error :messages="$errors->get('price')" class="mt-2" />
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">سعر الخصم (اختياري)</label>
                    <input type="number" step="1" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">
                    <x-input-error :messages="$errors->get('sale_price')" class="mt-2" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">الكمية (المخزون)</label>
                    <input type="number" name="stock" value="{{ old('stock', $product->stock) }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                    <x-input-error :messages="$errors->get('stock')" class="mt-2" />
                </div>

                <div class="md:col-span-2 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300">عرض محدود (Flash Sale)</h3>
                    <p class="mb-4 mt-1 text-xs text-gray-500 dark:text-gray-400">
                        حدّد سعراً مخفضاً وتاريخ انتهاء ليظهر المنتج في قسم «عروض محدودة» بالصفحة الرئيسية مع عدّاد تنازلي.
                        لإنهاء العرض الآن امسح الحقلين ثم احفظ المنتج.
                    </p>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label for="flash_sale_price" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">سعر العرض المحدود</label>
                            <input id="flash_sale_price" type="number" step="1" min="0" name="flash_sale_price" value="{{ old('flash_sale_price', $product->flash_sale_price) }}" placeholder="مثال: 12000" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">
                            <x-input-error :messages="$errors->get('flash_sale_price')" class="mt-2" />
                        </div>
                        <div>
                            <label for="flash_sale_ends_at" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">ينتهي في</label>
                            <input id="flash_sale_ends_at" type="datetime-local" name="flash_sale_ends_at" value="{{ old('flash_sale_ends_at', $product->flash_sale_ends_at?->format('Y-m-d\TH:i')) }}" class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">
                            <x-input-error :messages="$errors->get('flash_sale_ends_at')" class="mt-2" />
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-sheinLight px-4 py-3 dark:bg-gray-900">
                        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}
                               class="h-4 w-4 rounded border-gray-300 text-sheinPink focus:ring-sheinPink">
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">تمييز المنتج في قسم «منتجات مميزة» بالصفحة الرئيسية</span>
                    </label>
                </div>

                <div class="md:col-span-2 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300">المتغيرات (المقاسات والألوان)</h3>
                    <p class="mb-4 mt-1 text-xs text-gray-500 dark:text-gray-400">
                        عدّل المقاس/اللون/المخزون لكل متغير، أو علّم «حذف» لإزالته. يمكنك إضافة صفوف جديدة في الأسفل.
                    </p>

                    @if($product->variants->isNotEmpty())
                        <div class="mb-4 space-y-2">
                            @foreach($product->variants as $i => $variant)
                                <div class="grid grid-cols-1 items-center gap-2 sm:grid-cols-4">
                                    <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $variant->id }}">
                                    <input type="text" name="variants[{{ $i }}][size]"
                                           value="{{ old("variants.$i.size", $variant->size) }}" placeholder="المقاس"
                                           class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 text-sm focus:ring-2 focus:ring-sheinPink outline-none transition">
                                    <input type="text" name="variants[{{ $i }}][color]"
                                           value="{{ old("variants.$i.color", $variant->color) }}" placeholder="اللون"
                                           class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 text-sm focus:ring-2 focus:ring-sheinPink outline-none transition">
                                    <input type="number" name="variants[{{ $i }}][stock]"
                                           value="{{ old("variants.$i.stock", $variant->stock) }}" min="0" placeholder="الكمية"
                                           class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 text-sm focus:ring-2 focus:ring-sheinPink outline-none transition">
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-bold text-red-500">
                                        <input type="checkbox" name="remove_variants[]" value="{{ $variant->id }}"
                                               class="h-4 w-4 rounded border-gray-300 text-red-500 focus:ring-red-400">
                                        حذف
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <p class="mb-2 text-xs font-bold text-gray-500 dark:text-gray-400">إضافة متغيرات جديدة:</p>
                    <div class="space-y-2">
                        @for($i = 0; $i < 3; $i++)
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                <input type="text" name="new_variants[{{ $i }}][size]"
                                       value="{{ old("new_variants.$i.size") }}" placeholder="المقاس (M / 42)"
                                       class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 text-sm focus:ring-2 focus:ring-sheinPink outline-none transition">
                                <input type="text" name="new_variants[{{ $i }}][color]"
                                       value="{{ old("new_variants.$i.color") }}" placeholder="اللون (أحمر)"
                                       class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 text-sm focus:ring-2 focus:ring-sheinPink outline-none transition">
                                <input type="number" name="new_variants[{{ $i }}][stock]"
                                       value="{{ old("new_variants.$i.stock", 0) }}" min="0" placeholder="الكمية"
                                       class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 text-sm focus:ring-2 focus:ring-sheinPink outline-none transition">
                            </div>
                        @endfor
                    </div>
                    <x-input-error :messages="$errors->get('variants')" class="mt-2" />
                    <x-input-error :messages="$errors->get('new_variants')" class="mt-2" />
                </div>

                <div class="md:col-span-2 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300">تحسين محركات البحث (SEO)</h3>
                    <p class="mb-4 mt-1 text-xs text-gray-500 dark:text-gray-400">
                        حقول اختيارية لوسوم Meta وSchema.org. إذا تُركت فارغة يُشتق العنوان من اسم المنتج، والوصف من وصف المنتج، والكلمات المفتاحية من الاسم والتصنيف.
                    </p>
                    <div class="space-y-4">
                        <div>
                            <label for="meta_title" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">عنوان محرك البحث (Meta Title)</label>
                            <input id="meta_title" type="text" name="meta_title" maxlength="255" value="{{ old('meta_title', $product->meta_title) }}"
                                   placeholder="مثال: قميص قطني صيفي | متجري"
                                   class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">
                            <p class="mt-1 text-[11px] text-gray-400">يفضّل ألا يتجاوز 60 حرفاً.</p>
                            <x-input-error :messages="$errors->get('meta_title')" class="mt-2" />
                        </div>
                        <div>
                            <label for="meta_description" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">وصف محرك البحث (Meta Description)</label>
                            <textarea id="meta_description" name="meta_description" rows="3" maxlength="500"
                                      placeholder="وصف مختصر وجاذب يظهر في نتائج البحث..."
                                      class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 text-sm leading-6 focus:ring-2 focus:ring-sheinPink outline-none transition">{{ old('meta_description', $product->meta_description) }}</textarea>
                            <p class="mt-1 text-[11px] text-gray-400">يفضّل أن يكون بين 140 و160 حرفاً.</p>
                            <x-input-error :messages="$errors->get('meta_description')" class="mt-2" />
                        </div>
                        <div>
                            <label for="meta_keywords" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الكلمات المفتاحية (Meta Keywords)</label>
                            <input id="meta_keywords" type="text" name="meta_keywords" maxlength="500" value="{{ old('meta_keywords', $product->meta_keywords) }}"
                                   placeholder="قميص, ملابس صيفية, قطن"
                                   class="w-full bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition">
                            <x-input-error :messages="$errors->get('meta_keywords')" class="mt-2" />
                        </div>
                    </div>
                </div>
            </div>
            <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-3.5 rounded-xl transition shadow-lg text-lg">تحديث المنتج</button>
        </form>
    </div>
@endsection