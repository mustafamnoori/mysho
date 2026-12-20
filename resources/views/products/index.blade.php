@extends('layouts.store')

@section('title', 'المنتجات | متجري')

@section('content')
    <!-- إصلاح أداء المفضلة -->
    @php
        $userWishlist = auth()->check() ? auth()->user()->wishlist()->pluck('product_id')->all() : [];
    @endphp

    <!-- 1. اللافتات الإعلانية (سلايدر خفيف بدون مكتبات خارجية) — تُدار من لوحة التحكم -->
    @if($banners->isNotEmpty())
    <div class="relative w-full h-[42vh] md:h-[58vh] bg-gray-200 dark:bg-gray-800 overflow-hidden">
        <div data-hero-slider class="flex h-full snap-x snap-mandatory overflow-x-auto scroll-smooth scrollbar-hide">
            @foreach($banners as $banner)
            <div data-hero-slide class="relative h-full min-w-full snap-center">
                <img src="{{ $banner->image_url }}" class="w-full h-full object-cover" alt="{{ $banner->title }}"
                     @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent flex items-end md:items-center">
                    <div class="container mx-auto px-6 pb-10 md:p-4 text-white">
                        @if($banner->badge)
                            <span class="mb-3 inline-flex rounded-full border border-white/30 bg-white/10 px-4 py-1.5 text-xs font-bold backdrop-blur-md">{{ $banner->badge }}</span>
                        @endif
                        <h2 class="max-w-xl text-4xl md:text-6xl font-extrabold leading-tight mb-5">{{ $banner->title }}</h2>
                        @if($banner->button_text && $banner->link_url)
                            <a href="{{ $banner->link_url }}" class="inline-flex items-center gap-2 rounded-full bg-sheinPink px-7 py-3.5 font-bold shadow-lg shadow-red-500/20 transition hover:-translate-y-0.5 hover:bg-red-600">{{ $banner->button_text }} <i class="fa-solid fa-arrow-left-long"></i></a>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($banners->count() > 1)
        <button type="button" data-hero-prev aria-label="السلايد السابق"
                class="hidden md:flex absolute right-4 top-1/2 z-20 h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/25 text-white backdrop-blur-md border border-white/30 transition hover:bg-white hover:text-black">
            <i class="fa-solid fa-chevron-right"></i>
        </button>
        <button type="button" data-hero-next aria-label="السلايد التالي"
                class="hidden md:flex absolute left-4 top-1/2 z-20 h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/25 text-white backdrop-blur-md border border-white/30 transition hover:bg-white hover:text-black">
            <i class="fa-solid fa-chevron-left"></i>
        </button>
        <div class="absolute inset-x-0 bottom-4 z-20 flex justify-center gap-2">
            @foreach($banners as $banner)
                <button type="button" data-hero-dot aria-label="السلايد {{ $loop->iteration }}" class="h-2.5 w-2.5 rounded-full {{ $loop->first ? 'bg-white' : 'bg-white/50' }} transition"></button>
            @endforeach
        </div>
        @endif
    </div>
    @endif

    <!-- 2. شريط الأقسام -->
    <div class="bg-white/95 dark:bg-sheinDark/95 py-8 border-b border-gray-100/80 dark:border-gray-800">
        <div class="container mx-auto px-4">
            <h2 class="text-xl font-bold text-center mb-6 text-gray-800 dark:text-white">تسوق حسب الفئة</h2>
            <div class="flex justify-center gap-6 md:gap-10 overflow-x-auto pb-4 scrollbar-hide">
                @foreach($categories->take(6) as $cat)
                    <a href="{{ route('products.index', ['category' => $cat->id]) }}#products-grid" class="flex flex-col items-center gap-3 group min-w-[96px]">
                        <div class="w-20 h-20 md:w-24 md:h-24 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center overflow-hidden border border-gray-100 dark:border-white/10 shadow-sm transition-all duration-300 group-hover:-translate-y-1 group-hover:border-sheinPink group-hover:shadow-xl group-hover:shadow-red-500/10">
                            @if($cat->image)
                                <img src="{{ asset('storage/' . $cat->image) }}" alt="{{ $cat->name }}" class="w-full h-full object-cover">
                            @else
                                <i class="fa-solid fa-tshirt text-3xl text-gray-400 group-hover:text-sheinPink transition"></i>
                            @endif
                        </div>
                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-300 group-hover:text-sheinPink transition">{{ $cat->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    @if($isHome && ($flashSaleProducts->isNotEmpty() || $featuredProducts->isNotEmpty() || $bestSellers->isNotEmpty()))
        <div class="container mx-auto px-4 pt-10">
            @if($flashSaleProducts->isNotEmpty())
                <section class="mb-12" data-flash-section>
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-2xl font-extrabold text-gray-900 dark:text-white">
                                <i class="fa-solid fa-bolt text-sheinPink"></i> عروض محدودة
                            </h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">خصومات لفترة محدودة — لا تفوّت الفرصة قبل انتهاء العدّاد.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-5 md:gap-4">
                        @foreach($flashSaleProducts as $flashProduct)
                            <x-product-mini-card :product="$flashProduct" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if($featuredProducts->isNotEmpty())
                <section class="mb-12">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h2 class="text-2xl font-extrabold text-gray-900 dark:text-white">منتجات مميزة</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">اختيارات أعددناها لك بعناية.</p>
                        </div>
                        <a href="{{ route('products.index', ['featured' => 1]) }}#products-grid"
                           class="text-sm font-bold text-sheinPink hover:underline">عرض الكل</a>
                    </div>
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-5 md:gap-4">
                        @foreach($featuredProducts as $featured)
                            <x-product-mini-card :product="$featured" badge="مميز" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if($bestSellers->isNotEmpty())
                <section class="mb-12">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h2 class="text-2xl font-extrabold text-gray-900 dark:text-white">الأكثر مبيعاً</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">المنتجات التي اختارها عملاؤنا أكثر من غيرها.</p>
                        </div>
                        <a href="{{ route('products.index', ['best_sellers' => 1]) }}#products-grid"
                           class="text-sm font-bold text-sheinPink hover:underline">عرض الكل</a>
                    </div>
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-5 md:gap-4">
                        @foreach($bestSellers as $bestSeller)
                            <x-product-mini-card :product="$bestSeller" badge="الأكثر مبيعاً" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif

    <!-- 3. شبكة المنتجات -->
    <div id="products-grid" class="container mx-auto px-4 py-8">
        <h2 class="text-2xl font-bold mb-6 text-gray-800 dark:text-white">
            @if(request('search'))
                نتائج البحث عن «{{ request('search') }}»
            @elseif(isset($currentCategory) && $currentCategory)
                {{ $currentCategory->name }}
            @elseif(request('featured'))
                المنتجات المميزة
            @elseif(request('best_sellers'))
                الأكثر مبيعاً
            @else
                المنتجات الرائجة
            @endif
        </h2>

        <form method="GET" action="{{ route('products.index') }}#products-grid" data-filter-form
              class="mb-8 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
            @if(request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif

            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
                <div>
                    <label for="filter-category" class="mb-1 block text-xs font-bold text-gray-600 dark:text-gray-300">التصنيف</label>
                    <select id="filter-category" name="category" data-auto-submit
                            class="w-full rounded-xl border-none bg-sheinLight p-2.5 text-sm outline-none focus:ring-2 focus:ring-sheinPink dark:bg-gray-800">
                        <option value="">كل التصنيفات</option>
                        @include('products.partials.category-options', ['categories' => $categories, 'depth' => 0])
                    </select>
                </div>

                <div>
                    <label for="filter-size" class="mb-1 block text-xs font-bold text-gray-600 dark:text-gray-300">المقاس</label>
                    <select id="filter-size" name="size" data-auto-submit
                            class="w-full rounded-xl border-none bg-sheinLight p-2.5 text-sm outline-none focus:ring-2 focus:ring-sheinPink dark:bg-gray-800">
                        <option value="">كل المقاسات</option>
                        @foreach($sizes as $size)
                            <option value="{{ $size }}" {{ request('size') === $size ? 'selected' : '' }}>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-color" class="mb-1 block text-xs font-bold text-gray-600 dark:text-gray-300">اللون</label>
                    <select id="filter-color" name="color" data-auto-submit
                            class="w-full rounded-xl border-none bg-sheinLight p-2.5 text-sm outline-none focus:ring-2 focus:ring-sheinPink dark:bg-gray-800">
                        <option value="">كل الألوان</option>
                        @foreach($colors as $color)
                            <option value="{{ $color }}" {{ request('color') === $color ? 'selected' : '' }}>{{ $color }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-min-price" class="mb-1 block text-xs font-bold text-gray-600 dark:text-gray-300">أقل سعر</label>
                    <input id="filter-min-price" type="number" name="min_price" min="0" step="1"
                           value="{{ request('min_price') }}" placeholder="0"
                           class="w-full rounded-xl border-none bg-sheinLight p-2.5 text-sm outline-none focus:ring-2 focus:ring-sheinPink dark:bg-gray-800">
                </div>

                <div>
                    <label for="filter-max-price" class="mb-1 block text-xs font-bold text-gray-600 dark:text-gray-300">أعلى سعر</label>
                    <input id="filter-max-price" type="number" name="max_price" min="0" step="1"
                           value="{{ request('max_price') }}" placeholder="بلا حد"
                           class="w-full rounded-xl border-none bg-sheinLight p-2.5 text-sm outline-none focus:ring-2 focus:ring-sheinPink dark:bg-gray-800">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="w-full rounded-xl bg-sheinPink px-4 py-2.5 text-sm font-bold text-white transition hover:bg-red-600">
                        <i class="fa-solid fa-filter ml-1"></i> تصفية
                    </button>
                    @if(request()->hasAny(['category', 'min_price', 'max_price', 'size', 'color', 'featured', 'best_sellers']))
                        <a href="{{ route('products.index') }}#products-grid"
                           class="rounded-xl bg-gray-100 px-3 py-2.5 text-sm font-bold text-gray-600 transition hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300"
                           title="مسح الفلاتر">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if(isset($currentCategory) && $currentCategory)
            @php
                $subcategories = $currentCategory->parent_id
                    ? $currentCategory->parent?->children ?? collect()
                    : $currentCategory->children;
            @endphp

            @if($subcategories->isNotEmpty())
                <div class="mb-8">
                    <p class="mb-3 text-sm font-bold text-gray-600 dark:text-gray-300">
                        {{ $currentCategory->parent_id ? 'أقسام مشابهة' : 'الأقسام الفرعية' }}
                    </p>
                    <div class="flex gap-4 overflow-x-auto pb-3">
                        @foreach($subcategories as $subcategory)
                            <a href="{{ route('products.index', ['category' => $subcategory->id]) }}#products-grid"
                               class="min-w-[110px] text-center group">
                                <div class="mx-auto h-20 w-20 overflow-hidden rounded-full border-2 {{ (int) request('category') === $subcategory->id ? 'border-sheinPink' : 'border-transparent' }} bg-gray-100 transition group-hover:border-sheinPink dark:bg-gray-800">
                                    @if($subcategory->image)
                                        <img src="{{ asset('storage/' . $subcategory->image) }}"
                                             alt="{{ $subcategory->name }}"
                                             class="h-full w-full object-cover">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center">
                                            <i class="fa-solid fa-tag text-2xl text-gray-400"></i>
                                        </div>
                                    @endif
                                </div>
                                <span class="mt-2 block text-sm font-semibold text-gray-700 group-hover:text-sheinPink dark:text-gray-300">
                                    {{ $subcategory->name }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        @if($products->isEmpty())
            <p class="text-center text-gray-500 py-10">{{ request('search') || request('category') ? 'لا توجد منتجات مطابقة لبحثك.' : 'لا توجد منتجات حالياً.' }}</p>
        @else
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 md:gap-4">
                @foreach($products as $product)
                    <div class="modern-product-card group relative flex flex-col" data-product-gallery
                         @if($product->flash_sale_active)
                             data-flash-scope
                             data-flash-product-id="{{ $product->id }}"
                             data-flash-regular-price="{{ number_format($product->regular_price, 0) }} د.ع"
                             data-flash-regular-discount="{{ $product->has_regular_discount ? '1' : '0' }}"
                             data-flash-regular-percent="{{ $product->has_regular_discount && (float) $product->price > 0 ? (int) round((((float) $product->price - (float) $product->regular_price) / (float) $product->price) * 100) : 0 }}"
                         @endif>
                        
                        <a href="{{ route('products.show', $product->id) }}" class="block aspect-[3/4] bg-gray-100 dark:bg-gray-800 relative overflow-hidden rounded-t-2xl">
                            @if($product->images && count($product->images) > 0)
                                @foreach($product->images as $index => $img)
                                    <img src="{{ asset('storage/' . $img) }}" 
                                         alt="{{ $product->name }}"
                                         loading="lazy"
                                         class="absolute inset-0 w-full h-full object-cover transition-opacity duration-700 ease-in-out {{ $index === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0' }}"
                                         data-gallery-image>
                                @endforeach
                            @else
                                <div class="w-full h-full flex items-center justify-center"><i class="fa-solid fa-image text-4xl text-gray-300"></i></div>
                            @endif

                            @if($product->on_sale)
                                <span data-flash-badge class="absolute top-2 right-2 bg-sheinPink text-white text-[10px] font-bold px-2 py-1 rounded-sm z-20">
                                    -{{ $product->discount_percent }}%
                                </span>
                            @endif

                            @if($product->stock <= 0)
                                <span class="absolute bottom-2 right-2 bg-gray-900/80 text-white text-[10px] font-bold px-2 py-1 rounded-sm z-20">نفذت الكمية</span>
                            @endif

                            @if($product->images && count($product->images) > 1)
                                <div class="absolute inset-0 flex items-center justify-between px-3 opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-30 pointer-events-none">
                                    <button type="button" data-gallery-prev
                                            class="w-8 h-8 rounded-full bg-black/20 backdrop-blur-md border border-white/30 text-white flex items-center justify-center hover:bg-white hover:text-black transition-colors duration-300 pointer-events-auto shadow-lg">
                                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                    </button>
                                    <button type="button" data-gallery-next
                                            class="w-8 h-8 rounded-full bg-black/20 backdrop-blur-md border border-white/30 text-white flex items-center justify-center hover:bg-white hover:text-black transition-colors duration-300 pointer-events-auto shadow-lg">
                                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                    </button>
                                </div>
                            @endif
                        </a>

                        <form action="{{ route('wishlist.toggle', $product->id) }}" method="POST" class="absolute top-2 left-2 z-20">
                            @csrf
                            <button type="submit" class="w-8 h-8 bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-full flex items-center justify-center shadow-sm hover:scale-110 transition" title="أضف للمفضلة">
                                <i class="{{ in_array($product->id, $userWishlist) ? 'fa-solid fa-heart text-sheinPink' : 'fa-regular fa-heart text-gray-600 dark:text-gray-300' }}"></i>
                            </button>
                        </form>
                        
                        <div class="p-3 mt-auto">
                            <a href="{{ route('products.show', $product->id) }}">
                                <h3 class="text-sm text-gray-800 dark:text-gray-200 truncate group-hover:text-sheinPink transition">{{ $product->name }}</h3>
                            </a>
                            <x-star-rating :rating="$product->average_rating" :count="$product->rating_count" class="mt-1" />
                            @if($product->flash_sale_active)
                                <div data-flash-only class="mt-2 flex items-center justify-between gap-2 rounded-lg bg-sheinPink/10 px-2 py-1 text-[11px] font-bold text-sheinPink dark:bg-sheinPink/15">
                                    <span class="flex items-center gap-1"><i class="fa-solid fa-bolt"></i> عرض محدود</span>
                                    <span data-flash-countdown data-flash-product-id="{{ $product->id }}" data-flash-ends-at="{{ $product->flashSaleEndsAtIso() }}">
                                        <i class="fa-regular fa-clock"></i> <span data-flash-timer>—</span>
                                    </span>
                                </div>
                            @endif
                            <div class="flex items-center gap-2 mt-1">
                                @if($product->on_sale)
                                    <span data-flash-current-price class="text-sm font-bold text-sheinPink">{{ number_format($product->final_price, 0) }} د.ع</span>
                                    <span data-flash-old-price class="text-xs text-gray-400 line-through">{{ number_format($product->price, 0) }} د.ع</span>
                                @else
                                    <span data-flash-current-price class="text-sm font-bold text-gray-900 dark:text-white">{{ number_format($product->price, 0) }} د.ع</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            
            <div class="mt-10 flex justify-center">
                {{ $products->links('pagination::tailwind') }}
            </div>
        @endif
    </div>

@endsection