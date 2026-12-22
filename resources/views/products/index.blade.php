@extends('layouts.store')

@section('title', 'المنتجات | متجري')

@section('content')
    @php
        $userWishlist = auth()->check() ? auth()->user()->wishlist()->pluck('product_id')->all() : [];
        $filterParams = ['category', 'min_price', 'max_price', 'size', 'color', 'featured', 'best_sellers', 'on_sale'];
        $hasActiveFilters = request()->hasAny($filterParams);
        $activeFilterCount = collect($filterParams)->filter(fn ($key) => request()->filled($key))->count();
        $browseUrl = route('products.index', ['browse' => 1]) . '#products-grid';
        $withoutParams = function (array $keys) use ($browseUrl) {
            $params = array_filter(request()->except(array_merge($keys, ['page'])));

            if (count(array_diff_key($params, ['browse' => true])) === 0) {
                return $browseUrl;
            }

            return route('products.index', $params) . '#products-grid';
        };

        $activeChips = [];
        if (request('search')) {
            $activeChips[] = ['label' => 'بحث: ' . request('search'), 'url' => $withoutParams(['search'])];
        }
        if (request('category') && isset($currentCategory) && $currentCategory) {
            $activeChips[] = ['label' => $currentCategory->name, 'url' => $withoutParams(['category'])];
        }
        if (request('on_sale')) {
            $activeChips[] = ['label' => 'العروض فقط', 'url' => $withoutParams(['on_sale'])];
        }
        if (request('featured')) {
            $activeChips[] = ['label' => 'منتجات مميزة', 'url' => $withoutParams(['featured'])];
        }
        if (request('best_sellers')) {
            $activeChips[] = ['label' => 'الأكثر مبيعاً', 'url' => $withoutParams(['best_sellers'])];
        }
        if (request()->filled('min_price')) {
            $activeChips[] = ['label' => 'من ' . number_format((float) request('min_price'), 0) . ' د.ع', 'url' => $withoutParams(['min_price'])];
        }
        if (request()->filled('max_price')) {
            $activeChips[] = ['label' => 'حتى ' . number_format((float) request('max_price'), 0) . ' د.ع', 'url' => $withoutParams(['max_price'])];
        }
        if (request()->filled('size')) {
            $activeChips[] = ['label' => 'المقاس: ' . request('size'), 'url' => $withoutParams(['size'])];
        }
        if (request()->filled('color')) {
            $activeChips[] = ['label' => 'اللون: ' . request('color'), 'url' => $withoutParams(['color'])];
        }

        $currentSort = request('sort');
        if (! in_array($currentSort, ['latest', 'price_asc', 'price_desc', 'best_selling', 'discount', 'name'], true)) {
            $currentSort = request('best_sellers') ? 'best_selling' : 'latest';
        }

        $pageTitle = request('search')
            ? 'نتائج البحث عن «' . request('search') . '»'
            : ((isset($currentCategory) && $currentCategory)
                ? $currentCategory->name
                : (request('featured')
                    ? 'المنتجات المميزة'
                    : (request('best_sellers')
                        ? 'الأكثر مبيعاً'
                        : (request('on_sale')
                            ? 'العروض والتخفيضات'
                            : (request('sort') === 'latest' ? 'وصل حديثاً' : 'المنتجات الرائجة')))));

        $benefits = [
            ['icon' => 'fa-truck-fast', 'title' => 'توصيل سريع', 'desc' => 'لكافة المحافظات'],
            ['icon' => 'fa-shield-halved', 'title' => 'دفع آمن', 'desc' => 'عند الاستلام'],
            ['icon' => 'fa-rotate-left', 'title' => 'استبدال سهل', 'desc' => 'خلال أيام الشراء'],
            ['icon' => 'fa-headset', 'title' => 'دعم متواصل', 'desc' => 'جاهزون لمساعدتك'],
        ];
    @endphp

    {{-- 1. قسم الواجهة الرئيسية: السلايدر + الخدمات + الأقسام + العروض --}}
    @if ($isHome)
        @if ($banners->isNotEmpty())
            <div class="container mx-auto px-3 pt-4 sm:px-4 sm:pt-6">
                <div class="relative overflow-hidden rounded-3xl bg-gray-900 shadow-2xl">
                    <div data-hero-slider class="flex h-[340px] snap-x snap-mandatory overflow-x-auto scroll-smooth scrollbar-hide sm:h-[430px] lg:h-[520px]">
                        @foreach ($banners as $banner)
                            <div data-hero-slide class="relative h-full min-w-full snap-center">
                                <img src="{{ $banner->image_url }}" class="h-full w-full object-cover" alt="{{ $banner->title }}"
                                     @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                                <div class="store-hero-slide-overlay absolute inset-0 flex items-center">
                                    <div class="container mx-auto px-6 sm:px-10">
                                        <div class="max-w-xl text-white">
                                            @if ($banner->badge)
                                                <span class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-4 py-1.5 text-xs font-extrabold backdrop-blur-md">
                                                    <i class="fa-solid fa-sparkles text-sheinPink"></i> {{ $banner->badge }}
                                                </span>
                                            @endif
                                            <h2 class="text-3xl font-black leading-[1.2] drop-shadow-lg sm:text-5xl lg:text-6xl">{{ $banner->title }}</h2>
                                            <p class="mt-4 max-w-md text-sm font-semibold leading-7 text-white/85 sm:text-base">
                                                اكتشف أحدث التشكيلات والعروض المميزة بأسعار تناسبك، مع توصيل سريع إلى باب منزلك.
                                            </p>
                                            @if ($banner->button_text && $banner->link_url)
                                                <a href="{{ $banner->link_url === '#products-grid' ? $browseUrl : $banner->link_url }}"
                                                   class="mt-7 inline-flex items-center gap-2 rounded-2xl bg-sheinPink px-7 py-3.5 text-sm font-extrabold text-white shadow-xl shadow-red-500/30 transition hover:-translate-y-0.5 hover:bg-red-600 sm:text-base">
                                                    {{ $banner->button_text }} <i class="fa-solid fa-arrow-left-long"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($banners->count() > 1)
                        <button type="button" data-hero-prev aria-label="السلايد السابق"
                                class="absolute right-4 top-1/2 z-20 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/30 bg-black/25 text-white backdrop-blur-md transition hover:bg-white hover:text-black md:flex">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                        <button type="button" data-hero-next aria-label="السلايد التالي"
                                class="absolute left-4 top-1/2 z-20 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/30 bg-black/25 text-white backdrop-blur-md transition hover:bg-white hover:text-black md:flex">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>
                        <div class="absolute inset-x-0 bottom-5 z-20 flex justify-center gap-2">
                            @foreach ($banners as $banner)
                                <button type="button" data-hero-dot aria-label="السلايد {{ $loop->iteration }}"
                                        class="h-2 w-2 rounded-full {{ $loop->first ? 'bg-white' : 'bg-white/50' }} transition-all duration-300"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="container mx-auto px-3 pt-4 sm:px-4 sm:pt-6">
                <div class="relative overflow-hidden rounded-3xl bg-gradient-to-l from-gray-950 via-gray-900 to-rose-950 px-6 py-14 text-white shadow-2xl sm:px-12 lg:px-16 lg:py-20">
                    <div class="relative z-10 max-w-2xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-xs font-extrabold backdrop-blur-md">
                            <i class="fa-solid fa-sparkles text-sheinPink"></i> تشكيلة جديدة كل أسبوع
                        </span>
                        <h1 class="mt-4 text-3xl font-black leading-tight sm:text-5xl lg:text-6xl">كل ما تحتاجه في مكان واحد</h1>
                        <p class="mt-4 max-w-lg text-sm font-semibold leading-7 text-white/80 sm:text-base">
                            تصفّح أحدث المنتجات والعروض المميزة بأسعار مناسبة وتوصيل سريع لجميع المحافظات.
                        </p>
                        <div class="mt-7 flex flex-wrap gap-3">
                            <a href="{{ $browseUrl }}" class="inline-flex items-center gap-2 rounded-2xl bg-sheinPink px-7 py-3.5 text-sm font-extrabold text-white shadow-xl shadow-red-500/30 transition hover:-translate-y-0.5 hover:bg-red-600">
                                تسوّق الآن <i class="fa-solid fa-arrow-left-long"></i>
                            </a>
                            <a href="{{ route('products.index', ['on_sale' => 1]) }}#products-grid" class="inline-flex items-center gap-2 rounded-2xl border border-white/25 bg-white/10 px-7 py-3.5 text-sm font-extrabold text-white backdrop-blur transition hover:bg-white/20">
                                <i class="fa-solid fa-fire"></i> أحدث العروض
                            </a>
                        </div>
                    </div>
                    <div class="pointer-events-none absolute -left-24 -top-24 h-80 w-80 rounded-full bg-sheinPink/25 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-32 right-1/4 h-72 w-72 rounded-full bg-amber-400/10 blur-3xl"></div>
                </div>
            </div>
        @endif

        {{-- شريط الخدمات --}}
        <div class="container mx-auto px-4 pt-5">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($benefits as $benefit)
                    <div class="flex items-center gap-3 rounded-2xl border border-gray-100 bg-white p-3.5 shadow-[0_8px_30px_rgba(15,23,42,0.04)] transition hover:-translate-y-0.5 hover:shadow-lg dark:border-gray-800 dark:bg-[#262626]">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-pink-50 text-sheinPink dark:bg-pink-900/20">
                            <i class="fa-solid {{ $benefit['icon'] }} text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-gray-900 dark:text-white sm:text-sm">{{ $benefit['title'] }}</p>
                            <p class="mt-0.5 truncate text-[11px] font-semibold text-gray-500 dark:text-gray-400">{{ $benefit['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- أقسام التسوق --}}
        @if ($categories->isNotEmpty())
            <section class="container mx-auto px-4 pt-10">
                <div class="mb-5 flex items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-black text-gray-900 dark:text-white sm:text-2xl">تسوّق حسب القسم</h2>
                        <p class="mt-1 text-sm font-semibold text-gray-500 dark:text-gray-400">اختر القسم المفضل لديك وابدأ التسوق بسهولة.</p>
                    </div>
                    <a href="{{ $browseUrl }}" class="hidden items-center gap-1.5 text-sm font-extrabold text-sheinPink hover:underline sm:inline-flex">
                        كل المنتجات <i class="fa-solid fa-arrow-left-long text-xs"></i>
                    </a>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ($categories->take(12) as $cat)
                        <a href="{{ route('products.index', ['category' => $cat->id]) }}#products-grid"
                           class="group relative flex flex-col items-center gap-3 overflow-hidden rounded-2xl border border-gray-100 bg-gradient-to-b from-white to-gray-50/80 p-4 text-center shadow-sm transition duration-300 hover:-translate-y-1 hover:border-sheinPink/30 hover:shadow-xl dark:border-gray-800 dark:from-[#262626] dark:to-[#202020]">
                            <span class="flex h-20 w-20 items-center justify-center overflow-hidden rounded-2xl bg-white shadow-inner ring-1 ring-gray-100 transition group-hover:ring-2 group-hover:ring-sheinPink/30 dark:bg-gray-800 dark:ring-gray-700">
                                @if ($cat->image)
                                    <img src="{{ asset('storage/' . $cat->image) }}" alt="{{ $cat->name }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-110">
                                @else
                                    <i class="fa-solid fa-tshirt text-2xl text-gray-400 transition group-hover:text-sheinPink"></i>
                                @endif
                            </span>
                            <span class="flex flex-col items-center gap-0.5">
                                <span class="text-xs font-extrabold text-gray-800 transition group-hover:text-sheinPink dark:text-gray-100 sm:text-sm">{{ $cat->name }}</span>
                                @if ($cat->children->isNotEmpty())
                                    <span class="text-[10px] font-bold text-gray-400">{{ $cat->children->count() }} أقسام فرعية</span>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- العروض المحدودة --}}
        @if ($flashSaleProducts->isNotEmpty())
            <section class="container mx-auto px-4 pt-10" data-flash-section>
                <div class="overflow-hidden rounded-3xl border border-pink-100 bg-gradient-to-l from-pink-50 via-white to-white p-4 shadow-sm dark:border-pink-900/30 dark:from-pink-950/30 dark:via-[#262626] dark:to-[#262626] sm:p-6">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-sheinPink text-white shadow-lg shadow-red-500/25">
                                <i class="fa-solid fa-bolt text-xl"></i>
                            </span>
                            <div>
                                <h2 class="flex flex-wrap items-center gap-2 text-xl font-black text-gray-900 dark:text-white sm:text-2xl">
                                    عروض محدودة
                                    <span class="rounded-full bg-sheinPink/10 px-2.5 py-0.5 text-[10px] font-extrabold text-sheinPink">لفترة قصيرة</span>
                                </h2>
                                <p class="mt-0.5 text-sm font-semibold text-gray-500 dark:text-gray-400">خصومات لفترة محدودة — لا تفوّت الفرصة قبل انتهاء العدّاد.</p>
                            </div>
                        </div>
                        <a href="{{ route('products.index', ['on_sale' => 1]) }}#products-grid" class="inline-flex shrink-0 items-center gap-1.5 text-sm font-extrabold text-sheinPink hover:underline">
                            كل العروض <i class="fa-solid fa-arrow-left-long text-xs"></i>
                        </a>
                    </div>
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4 lg:grid-cols-5">
                        @foreach ($flashSaleProducts as $flashProduct)
                            <x-product-mini-card :product="$flashProduct" :wishlist-ids="$userWishlist" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- جميع المنتجات --}}
        @if ($products->isNotEmpty())
            <section id="home-products" data-home-products class="container mx-auto px-4 pt-10">
                <div class="mb-5 flex items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-black text-gray-900 dark:text-white sm:text-2xl">جميع المنتجات</h2>
                        <p class="mt-1 text-sm font-semibold text-gray-500 dark:text-gray-400">أحدث المنتجات المتوفرة في المتجر.</p>
                    </div>
                    <a href="{{ $browseUrl }}" class="inline-flex shrink-0 items-center gap-1.5 text-sm font-extrabold text-sheinPink hover:underline">
                        عرض الكل <i class="fa-solid fa-arrow-left-long text-xs"></i>
                    </a>
                </div>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4 lg:grid-cols-5">
                    @foreach ($products as $product)
                        <x-product-mini-card :product="$product" :wishlist-ids="$userWishlist" :badge="$product->is_featured ? 'مميز' : null" />
                    @endforeach
                </div>
                @if ($products->hasPages())
                    <div class="mt-10 flex justify-center">
                        {{ $products->links('pagination::tailwind') }}
                    </div>
                @endif
            </section>
        @endif

        {{-- خدمات ومزايا المتجر --}}
        <section class="container mx-auto px-4 pt-10">
            <div class="grid gap-4 md:grid-cols-3">
                <a href="{{ route('loyalty.index') }}" class="group relative overflow-hidden rounded-3xl bg-gradient-to-br from-amber-500 to-orange-600 p-6 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                    <i class="fa-solid fa-coins absolute -left-3 -top-3 text-7xl text-white/10 transition group-hover:scale-110"></i>
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/20 backdrop-blur"><i class="fa-solid fa-coins"></i></span>
                    <h3 class="mt-4 text-lg font-black">نقاط الولاء</h3>
                    <p class="mt-1 text-xs font-semibold leading-6 text-white/85">اجمع النقاط مع كل طلب واستبدلها بخصومات على مشترياتك القادمة.</p>
                    <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-extrabold">اكتشف المزيد <i class="fa-solid fa-arrow-left-long"></i></span>
                </a>
                <a href="{{ route('referrals.index') }}" class="group relative overflow-hidden rounded-3xl bg-gradient-to-br from-rose-500 to-pink-600 p-6 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                    <i class="fa-solid fa-user-plus absolute -left-3 -top-3 text-7xl text-white/10 transition group-hover:scale-110"></i>
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/20 backdrop-blur"><i class="fa-solid fa-user-plus"></i></span>
                    <h3 class="mt-4 text-lg font-black">ادعُ أصدقاءك</h3>
                    <p class="mt-1 text-xs font-semibold leading-6 text-white/85">شارك رابط دعوتك واحصل على مكافآت عند انضمام أصدقائك وتسوقهم معنا.</p>
                    <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-extrabold">ابدأ الدعوة <i class="fa-solid fa-arrow-left-long"></i></span>
                </a>
                <a href="{{ route('gift-cards.index') }}" class="group relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-500 to-teal-600 p-6 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                    <i class="fa-solid fa-gift absolute -left-3 -top-3 text-7xl text-white/10 transition group-hover:scale-110"></i>
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/20 backdrop-blur"><i class="fa-solid fa-gift"></i></span>
                    <h3 class="mt-4 text-lg font-black">بطاقات الهدايا</h3>
                    <p class="mt-1 text-xs font-semibold leading-6 text-white/85">أرسل هدية مميزة لمن تحب برصيد بطاقة هدايا إلكتروني يصل مباشرة إليه.</p>
                    <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-extrabold">أهدِ الآن <i class="fa-solid fa-arrow-left-long"></i></span>
                </a>
            </div>
        </section>

        {{-- دعوة لتصفح كامل التشكيلة --}}
        <section class="container mx-auto px-4 pb-4 pt-10">
            <div class="relative flex flex-col items-start justify-between gap-5 overflow-hidden rounded-3xl bg-gradient-to-l from-gray-950 via-gray-900 to-rose-950 px-6 py-8 text-white shadow-xl sm:flex-row sm:items-center sm:px-10">
                <div class="pointer-events-none absolute -left-16 -top-16 h-56 w-56 rounded-full bg-sheinPink/25 blur-3xl"></div>
                <div class="relative z-10">
                    <h2 class="text-xl font-black sm:text-2xl">اكتشف تشكيلة المتجر كاملة</h2>
                    <p class="mt-1.5 text-sm font-semibold text-white/75">تصفّح جميع المنتجات مع خيارات الفلترة والترتيب حسب ما يناسبك.</p>
                </div>
                <a href="{{ $browseUrl }}" class="relative z-10 inline-flex shrink-0 items-center gap-2 rounded-2xl bg-sheinPink px-6 py-3 text-sm font-extrabold text-white shadow-lg shadow-red-500/25 transition hover:-translate-y-0.5 hover:bg-red-600">
                    تصفّح كل المنتجات <i class="fa-solid fa-arrow-left-long"></i>
                </a>
            </div>
        </section>
    @else
        {{-- مسار التنقل لصفحات التصفية والبحث --}}
        <div class="border-b border-gray-100 bg-gray-50/60 dark:border-gray-800 dark:bg-gray-900/40">
            <div class="container mx-auto flex items-center gap-2 px-4 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400">
                <a href="{{ route('products.index') }}" class="transition hover:text-sheinPink">الرئيسية</a>
                <i class="fa-solid fa-chevron-left text-[9px]"></i>
                <span class="truncate text-gray-800 dark:text-gray-200">{{ $pageTitle }}</span>
            </div>
        </div>
    @endif

    {{-- 2. شبكة المنتجات مع الفلاتر (تظهر فقط عند التصفح أو التصفية) --}}
    @if (! $isHome)
    <section id="products-grid" class="container mx-auto px-4 py-8 lg:py-10">
        <form id="products-filter-form" method="GET" action="{{ route('products.index') }}#products-grid" data-filter-form class="hidden">
            @if (request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            @if (request('featured'))
                <input type="hidden" name="featured" value="1">
            @endif
            @if (request('best_sellers'))
                <input type="hidden" name="best_sellers" value="1">
            @endif
            @if (request('on_sale'))
                <input type="hidden" name="on_sale" value="1">
            @endif
        </form>

        <div class="mb-6 flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
            <div>
                @if ($isHome)
                    <span class="mb-1 inline-flex items-center gap-1.5 text-xs font-extrabold text-sheinPink">
                        <i class="fa-solid fa-bag-shopping"></i> تشكيلة المتجر
                    </span>
                @endif
                <h1 class="text-2xl font-black text-gray-900 dark:text-white sm:text-3xl">{{ $pageTitle }}</h1>
                <p class="mt-1 text-sm font-semibold text-gray-500 dark:text-gray-400">
                    @if (request('search') || $hasActiveFilters)
                        {{ $products->total() }} منتج مطابق لخياراتك
                    @else
                        اكتشف أحدث المنتجات وأكثرها طلباً
                    @endif
                </p>
            </div>
            <button type="button" data-filters-toggle
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-extrabold text-gray-700 shadow-sm transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 lg:hidden">
                <i class="fa-solid fa-sliders"></i> الفلاتر
                @if ($activeFilterCount > 0)
                    <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-sheinPink px-1.5 text-[10px] font-extrabold text-white">{{ $activeFilterCount }}</span>
                @endif
            </button>
        </div>

        @if (count($activeChips) > 0)
            <div class="mb-5 flex flex-wrap items-center gap-2">
                <span class="text-xs font-extrabold text-gray-500 dark:text-gray-400">الفلاتر المطبقة:</span>
                @foreach ($activeChips as $chip)
                    <a href="{{ $chip['url'] }}"
                       class="inline-flex items-center gap-1.5 rounded-full border border-pink-100 bg-pink-50 px-3 py-1.5 text-xs font-bold text-sheinPink transition hover:border-sheinPink dark:border-pink-900/40 dark:bg-pink-900/20">
                        {{ $chip['label'] }} <i class="fa-solid fa-xmark text-[10px]"></i>
                    </a>
                @endforeach
                <a href="{{ $browseUrl }}" class="text-xs font-extrabold text-gray-500 underline-offset-4 hover:text-sheinPink hover:underline dark:text-gray-400">
                    مسح الكل
                </a>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
            {{-- لوحة الفلاتر --}}
            <aside data-filters-panel class="lg:sticky lg:top-24 lg:self-start">
                <div class="rounded-3xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-[#262626]">
                    <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-700">
                        <h2 class="flex items-center gap-2 text-base font-black text-gray-900 dark:text-white">
                            <i class="fa-solid fa-sliders text-sheinPink"></i> تصفية النتائج
                            @if ($activeFilterCount > 0)
                                <span class="rounded-full bg-sheinPink px-2 py-0.5 text-[10px] font-extrabold text-white">{{ $activeFilterCount }}</span>
                            @endif
                        </h2>
                        <button type="button" data-filters-close class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-50 text-gray-500 transition hover:text-sheinPink dark:bg-gray-700 dark:text-gray-300 lg:hidden" aria-label="إغلاق الفلاتر">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="filter-category" class="mb-2 block text-xs font-extrabold text-gray-700 dark:text-gray-300">التصنيف</label>
                            <select id="filter-category" name="category" form="products-filter-form" data-auto-submit
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-semibold outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-pink-100 dark:border-gray-700 dark:bg-gray-800">
                                <option value="">كل التصنيفات</option>
                                @include('products.partials.category-options', ['categories' => $categories, 'depth' => 0])
                            </select>
                        </div>

                        <div>
                            <span class="mb-2 block text-xs font-extrabold text-gray-700 dark:text-gray-300">السعر (د.ع)</span>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <input id="filter-min-price" type="number" name="min_price" form="products-filter-form" min="0" step="1"
                                           value="{{ request('min_price') }}" placeholder="من" aria-label="أقل سعر"
                                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-semibold outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-pink-100 dark:border-gray-700 dark:bg-gray-800">
                                </div>
                                <div>
                                    <input id="filter-max-price" type="number" name="max_price" form="products-filter-form" min="0" step="1"
                                           value="{{ request('max_price') }}" placeholder="إلى" aria-label="أعلى سعر"
                                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-semibold outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-pink-100 dark:border-gray-700 dark:bg-gray-800">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="filter-size" class="mb-2 block text-xs font-extrabold text-gray-700 dark:text-gray-300">المقاس</label>
                            <select id="filter-size" name="size" form="products-filter-form" data-auto-submit
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-semibold outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-pink-100 dark:border-gray-700 dark:bg-gray-800">
                                <option value="">كل المقاسات</option>
                                @foreach ($sizes as $size)
                                    <option value="{{ $size }}" {{ request('size') === $size ? 'selected' : '' }}>{{ $size }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="filter-color" class="mb-2 block text-xs font-extrabold text-gray-700 dark:text-gray-300">اللون</label>
                            <select id="filter-color" name="color" form="products-filter-form" data-auto-submit
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-semibold outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-pink-100 dark:border-gray-700 dark:bg-gray-800">
                                <option value="">كل الألوان</option>
                                @foreach ($colors as $color)
                                    <option value="{{ $color }}" {{ request('color') === $color ? 'selected' : '' }}>{{ $color }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-2 border-t border-gray-100 pt-4 dark:border-gray-700">
                            <button type="submit" form="products-filter-form"
                                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-sheinPink px-4 py-3 text-sm font-extrabold text-white shadow-md shadow-red-500/20 transition hover:bg-red-600">
                                <i class="fa-solid fa-filter"></i> تطبيق الفلاتر
                            </button>
                            @if ($hasActiveFilters || request('search'))
                                <a href="{{ $browseUrl }}"
                                   class="flex w-full items-center justify-center gap-2 rounded-xl bg-gray-100 px-4 py-2.5 text-xs font-extrabold text-gray-600 transition hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300">
                                    <i class="fa-solid fa-rotate-left"></i> إعادة تعيين الفلاتر
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </aside>

            {{-- المنتجات --}}
            <div class="min-w-0">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-white px-4 py-3 shadow-sm dark:border-gray-800 dark:bg-[#262626]">
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">
                        عرض <span class="font-extrabold text-gray-900 dark:text-white">{{ $products->count() }}</span> من <span class="font-extrabold text-gray-900 dark:text-white">{{ $products->total() }}</span> منتج
                    </p>
                    <div class="flex items-center gap-2">
                        <label for="sort-select" class="hidden text-xs font-extrabold text-gray-500 dark:text-gray-400 sm:block">ترتيب حسب:</label>
                        <select id="sort-select" name="sort" form="products-filter-form" data-auto-submit
                                class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-bold text-gray-700 outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-pink-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                            <option value="latest" {{ $currentSort === 'latest' ? 'selected' : '' }}>الأحدث أولاً</option>
                            <option value="best_selling" {{ $currentSort === 'best_selling' ? 'selected' : '' }}>الأكثر مبيعاً</option>
                            <option value="price_asc" {{ $currentSort === 'price_asc' ? 'selected' : '' }}>السعر: من الأقل للأعلى</option>
                            <option value="price_desc" {{ $currentSort === 'price_desc' ? 'selected' : '' }}>السعر: من الأعلى للأقل</option>
                            <option value="discount" {{ $currentSort === 'discount' ? 'selected' : '' }}>أعلى خصم</option>
                            <option value="name" {{ $currentSort === 'name' ? 'selected' : '' }}>الاسم (أ - ي)</option>
                        </select>
                    </div>
                </div>

                @if (isset($currentCategory) && $currentCategory)
                    @php
                        $subcategories = $currentCategory->parent_id
                            ? $currentCategory->parent?->children ?? collect()
                            : $currentCategory->children;
                    @endphp

                    @if ($subcategories->isNotEmpty())
                        <div class="mb-6 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-[#262626]">
                            <p class="mb-3 text-xs font-extrabold text-gray-600 dark:text-gray-300">
                                {{ $currentCategory->parent_id ? 'أقسام مشابهة' : 'الأقسام الفرعية' }}
                            </p>
                            <div class="flex gap-4 overflow-x-auto pb-2 scrollbar-hide">
                                @foreach ($subcategories as $subcategory)
                                    <a href="{{ route('products.index', ['category' => $subcategory->id]) }}#products-grid"
                                       class="group min-w-[96px] text-center">
                                        <div class="mx-auto h-16 w-16 overflow-hidden rounded-2xl border-2 {{ (int) request('category') === $subcategory->id ? 'border-sheinPink' : 'border-transparent' }} bg-gray-100 transition group-hover:border-sheinPink dark:bg-gray-800">
                                            @if ($subcategory->image)
                                                <img src="{{ asset('storage/' . $subcategory->image) }}" alt="{{ $subcategory->name }}" loading="lazy" class="h-full w-full object-cover">
                                            @else
                                                <div class="flex h-full w-full items-center justify-center">
                                                    <i class="fa-solid fa-tag text-xl text-gray-400"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <span class="mt-2 block truncate text-xs font-bold text-gray-700 group-hover:text-sheinPink dark:text-gray-300">
                                            {{ $subcategory->name }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif

                @if ($products->isEmpty())
                    <div class="rounded-3xl border border-dashed border-gray-200 bg-white px-6 py-16 text-center dark:border-gray-700 dark:bg-[#262626]">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-pink-50 text-sheinPink dark:bg-pink-900/20">
                            <i class="fa-solid fa-magnifying-glass text-2xl"></i>
                        </span>
                        <h3 class="mt-4 text-lg font-black text-gray-900 dark:text-white">لا توجد منتجات مطابقة</h3>
                        <p class="mt-1 text-sm font-semibold text-gray-500 dark:text-gray-400">
                            {{ request('search') || $hasActiveFilters ? 'جرّب تغيير كلمات البحث أو إزالة بعض الفلاتر.' : 'لا توجد منتجات معروضة حالياً، عد لاحقاً.' }}
                        </p>
                        @if (request('search') || $hasActiveFilters)
                            <a href="{{ $browseUrl }}"
                               class="mt-5 inline-flex items-center gap-2 rounded-xl bg-sheinPink px-5 py-2.5 text-sm font-extrabold text-white transition hover:bg-red-600">
                                <i class="fa-solid fa-rotate-left"></i> عرض كل المنتجات
                            </a>
                        @endif
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4">
                        @foreach ($products as $product)
                            <x-product-mini-card :product="$product" :wishlist-ids="$userWishlist" gallery />
                        @endforeach
                    </div>

                    <div class="mt-10 flex justify-center">
                        {{ $products->links('pagination::tailwind') }}
                    </div>
                @endif
            </div>
        </div>
    </section>

    <div data-filters-backdrop hidden class="fixed inset-0 z-[70] bg-black/50 backdrop-blur-sm lg:hidden"></div>
    @endif
@endsection
