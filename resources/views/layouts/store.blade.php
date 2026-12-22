<!DOCTYPE html>
<html lang="ar" dir="rtl" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <x-seo-meta :seo="$seo ?? null" :fallback-title="trim((string) $__env->yieldContent('title'))" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $layoutUser = auth()->user();
    $cartCount = array_sum(array_column(session('cart', []), 'quantity'));
    $storeCategories = $categories ?? \App\Models\Category::with('children')
        ->whereNull('parent_id')
        ->orderBy('name')
        ->get();
    $headerContact = $storeContact ?? null;
    $headerPhone = trim((string) ($headerContact?->contact_phone ?? ''));
    $isProductsIndex = request()->routeIs('products.index');
    $isProductsHome = $isProductsIndex && ! request()->hasAny(['search', 'category', 'min_price', 'max_price', 'size', 'color', 'featured', 'best_sellers', 'on_sale', 'sort', 'browse']);
    $browseProductsUrl = route('products.index', ['browse' => 1]) . '#products-grid';
    $navLinkBase = 'inline-flex items-center gap-1.5 rounded-xl px-3 py-2 font-bold transition';
    $navLinkIdle = 'text-gray-600 hover:bg-gray-50 hover:text-sheinPink dark:text-gray-300 dark:hover:bg-gray-800';
    $navLinkActive = 'bg-pink-50 text-sheinPink dark:bg-pink-900/20';
@endphp
<body data-checkout-base-total="{{ isset($finalTotal) ? (float) $finalTotal : 0 }}" data-gift-card-balance="{{ isset($giftCard) && $giftCard ? (float) $giftCard->balance : 0 }}" data-coupon-free-shipping="{{ ! empty($couponFreeShipping) ? '1' : '0' }}" class="modern-store-main flex min-h-screen flex-col bg-white font-sans text-gray-800 transition-colors duration-300 dark:bg-sheinDark dark:text-gray-200">

    {{-- شريط الإعلانات العلوي --}}
    <div class="bg-gray-950 text-white">
        <div class="container mx-auto flex items-center justify-between gap-3 px-3 py-2 text-[11px] font-semibold sm:px-4 sm:text-xs">
            <div class="flex min-w-0 items-center gap-4">
                <span class="inline-flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-truck-fast text-sheinPink"></i> توصيل سريع لجميع المحافظات
                </span>
                <span class="hidden items-center gap-1.5 whitespace-nowrap sm:inline-flex">
                    <i class="fa-solid fa-shield-halved text-sheinPink"></i> دفع آمن عند الاستلام
                </span>
                <span class="hidden items-center gap-1.5 whitespace-nowrap lg:inline-flex">
                    <i class="fa-solid fa-tags text-sheinPink"></i> عروض وخصومات يومية
                </span>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                @if ($headerPhone !== '')
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $headerPhone) }}" dir="ltr" class="hidden items-center gap-1.5 transition hover:text-sheinPink sm:inline-flex">
                        <i class="fa-solid fa-headset"></i> {{ $headerPhone }}
                    </a>
                @endif
                <a href="{{ route('pages.show', 'contact') }}" class="whitespace-nowrap transition hover:text-sheinPink">تواصل معنا</a>
            </div>
        </div>
    </div>

    <nav class="modern-store-nav sticky top-0 z-50 border-b shadow-[0_2px_20px_rgba(15,23,42,0.04)]">
        <div class="container mx-auto px-3 sm:px-4">
            <div class="flex h-16 items-center justify-between gap-2 sm:h-[72px] sm:gap-4">
                <div class="flex items-center gap-1 sm:gap-2">
                    <button type="button" data-store-sidebar-open
                            class="flex h-10 w-10 items-center justify-center rounded-xl text-gray-700 transition hover:bg-gray-100 hover:text-sheinPink dark:text-gray-200 dark:hover:bg-gray-800 lg:hidden"
                            aria-label="فتح الأقسام" aria-expanded="false">
                        <i class="fa-solid fa-bars-staggered text-lg"></i>
                    </button>

                    <a href="{{ route('products.index') }}" class="group flex shrink-0 items-center gap-2">
                        <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-sheinPink text-white shadow-lg shadow-red-500/25 transition group-hover:scale-105">
                            <i class="fa-solid fa-bag-shopping"></i>
                        </span>
                        <span class="flex flex-col leading-none">
                            <span class="text-xl font-black tracking-tight text-gray-900 dark:text-white sm:text-2xl">متجري</span>
                            <span class="mt-1 hidden text-[10px] font-bold text-gray-400 sm:block">تسوّق بثقة</span>
                        </span>
                    </a>
                </div>

                <form action="{{ route('products.index') }}" method="GET" class="relative hidden max-w-2xl flex-1 md:flex">
                    @if (request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <div class="relative w-full">
                        <input type="search" name="search" value="{{ request('search') }}" placeholder="ابحث عن منتج..."
                               aria-label="بحث في المنتجات"
                               class="w-full rounded-2xl border border-gray-200 bg-gray-50 py-2.5 pl-24 pr-11 text-sm font-semibold text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-sheinPink focus:bg-white focus:ring-4 focus:ring-pink-100 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:focus:bg-gray-800 dark:focus:ring-pink-900/20">
                        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                        <button type="submit" class="absolute left-1.5 top-1/2 -translate-y-1/2 rounded-xl bg-sheinPink px-4 py-1.5 text-xs font-extrabold text-white transition hover:bg-red-600">
                            بحث
                        </button>
                    </div>
                </form>

                <div class="flex items-center gap-0.5 sm:gap-1">
                    <button type="button" data-theme-toggle
                            class="flex h-10 w-10 items-center justify-center rounded-xl transition hover:bg-gray-100 hover:text-sheinPink dark:hover:bg-gray-800"
                            aria-label="تغيير المظهر">
                        <i class="fa-solid fa-moon text-gray-600 dark:hidden"></i>
                        <i class="fa-solid fa-sun hidden text-yellow-400 dark:block"></i>
                    </button>

                    <a href="{{ route('wishlist.index') }}"
                       class="flex h-10 w-10 items-center justify-center rounded-xl transition hover:bg-gray-100 hover:text-sheinPink dark:hover:bg-gray-800"
                       title="المفضلة" aria-label="المفضلة">
                        <i class="fa-regular fa-heart text-xl"></i>
                    </a>

                    <a href="{{ route('cart.index') }}"
                       class="relative flex h-10 w-10 items-center justify-center rounded-xl transition hover:bg-gray-100 hover:text-sheinPink dark:hover:bg-gray-800"
                       title="سلة التسوق" aria-label="سلة التسوق">
                        <i class="fa-solid fa-bag-shopping text-xl"></i>
                        <span id="navbar-cart-count" class="absolute -left-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full border-2 border-white bg-sheinPink px-1 text-[10px] font-extrabold text-white dark:border-sheinDark">
                            {{ $cartCount }}
                        </span>
                    </a>

                    @auth
                        <div class="relative" data-user-menu>
                            <button type="button" data-user-menu-toggle aria-label="فتح قائمة حسابي" aria-haspopup="true" aria-expanded="false"
                                    class="ms-1 flex items-center rounded-full focus:outline-none">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full border-2 border-pink-100 bg-gradient-to-br from-pink-50 to-white text-sm font-extrabold text-sheinPink shadow-sm transition hover:border-sheinPink dark:border-gray-600 dark:from-gray-800 dark:to-gray-700">
                                    {{ strtoupper(substr($layoutUser->name, 0, 1)) }}
                                </span>
                            </button>
                            <div data-user-menu-panel hidden class="absolute left-0 z-50 mt-3 w-60 rounded-2xl border border-gray-100 bg-white py-2 shadow-xl dark:border-gray-700 dark:bg-gray-800">
                                <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-700">
                                    <p class="truncate text-sm font-extrabold">{{ $layoutUser->name }}</p>
                                    <p class="truncate text-xs text-gray-500">{{ $layoutUser->email }}</p>
                                    <p class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-extrabold text-amber-600 dark:bg-amber-900/20 dark:text-amber-400">
                                        <i class="fa-solid fa-coins"></i> {{ number_format((int) $layoutUser->loyalty_points) }} نقطة ولاء
                                    </p>
                                </div>
                                @if ($layoutUser->isStaff() && $layoutUser->is_active)
                                    <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm font-semibold transition hover:bg-gray-50 hover:text-sheinPink dark:hover:bg-gray-700"><i class="fa-solid fa-gauge ml-2 w-4 text-sheinPink"></i> لوحة التحكم</a>
                                @endif
                                <a href="{{ route('customer.orders.index') }}" class="block px-4 py-2 text-sm font-semibold transition hover:bg-gray-50 hover:text-sheinPink dark:hover:bg-gray-700"><i class="fa-solid fa-box ml-2 w-4 text-sheinPink"></i> طلباتي</a>
                                <a href="{{ route('wishlist.index') }}" class="block px-4 py-2 text-sm font-semibold transition hover:bg-gray-50 hover:text-sheinPink dark:hover:bg-gray-700"><i class="fa-regular fa-heart ml-2 w-4 text-sheinPink"></i> مفضلتي</a>
                                <a href="{{ route('loyalty.index') }}" class="block px-4 py-2 text-sm font-semibold transition hover:bg-gray-50 hover:text-sheinPink dark:hover:bg-gray-700"><i class="fa-solid fa-coins ml-2 w-4 text-amber-500"></i> نقاطي</a>
                                <a href="{{ route('referrals.index') }}" class="block px-4 py-2 text-sm font-semibold transition hover:bg-gray-50 hover:text-sheinPink dark:hover:bg-gray-700"><i class="fa-solid fa-user-plus ml-2 w-4 text-sheinPink"></i> دعوة الأصدقاء</a>
                                <a href="{{ route('gift-cards.index') }}" class="block px-4 py-2 text-sm font-semibold transition hover:bg-gray-50 hover:text-sheinPink dark:hover:bg-gray-700"><i class="fa-solid fa-gift ml-2 w-4 text-sheinPink"></i> بطاقات الهدايا</a>
                                <a href="{{ route('addresses.index') }}" class="block px-4 py-2 text-sm font-semibold transition hover:bg-gray-50 hover:text-sheinPink dark:hover:bg-gray-700"><i class="fa-solid fa-location-dot ml-2 w-4 text-sheinPink"></i> عناويني</a>
                                <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm font-semibold transition hover:bg-gray-50 hover:text-sheinPink dark:hover:bg-gray-700"><i class="fa-solid fa-user-gear ml-2 w-4 text-sheinPink"></i> إعدادات الحساب</a>
                                <div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="block w-full px-4 py-2 text-right text-sm font-semibold text-red-600 transition hover:bg-red-50 dark:hover:bg-gray-700"><i class="fa-solid fa-arrow-right-from-bracket ml-2 w-4"></i> تسجيل خروج</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <button type="button" data-auth-open="login"
                                class="ms-1 inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-sheinPink px-3 text-sm font-extrabold text-white shadow-md shadow-red-500/20 transition hover:bg-red-600 sm:px-4"
                                aria-label="تسجيل الدخول">
                            <i class="fa-regular fa-user"></i>
                            <span class="hidden sm:inline">دخول</span>
                        </button>
                    @endauth
                </div>
            </div>

            {{-- شريط التنقل لسطح المكتب --}}
            <div class="hidden items-center justify-between border-t border-gray-100/80 py-2 text-sm dark:border-gray-800 lg:flex">
                <div class="flex items-center gap-1">
                    <div class="relative" data-store-mega>
                        <button type="button" data-store-mega-toggle aria-expanded="false"
                                class="inline-flex items-center gap-2 rounded-xl bg-gray-900 px-4 py-2 font-extrabold text-white transition hover:bg-sheinPink dark:bg-gray-700 dark:hover:bg-sheinPink">
                            <i class="fa-solid fa-bars-staggered"></i>
                            جميع الأقسام
                            <i class="fa-solid fa-chevron-down text-[10px] transition" data-store-mega-chevron></i>
                        </button>
                        <div data-store-mega-panel hidden
                             class="absolute right-0 top-full z-50 mt-2 w-[min(62rem,80vw)] rounded-2xl border border-gray-100 bg-white p-5 shadow-2xl dark:border-gray-700 dark:bg-gray-800">
                            @if ($storeCategories->isNotEmpty())
                                <div class="grid grid-cols-3 gap-x-6 gap-y-5">
                                    @foreach ($storeCategories as $category)
                                        <div>
                                            <a href="{{ route('products.index', ['category' => $category->id]) }}#products-grid"
                                               class="flex items-center gap-2 font-extrabold text-gray-900 transition hover:text-sheinPink dark:text-white">
                                                @if ($category->image)
                                                    <img src="{{ asset('storage/' . $category->image) }}" alt="{{ $category->name }}" class="h-9 w-9 rounded-xl object-cover" loading="lazy">
                                                @else
                                                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-pink-50 text-sheinPink dark:bg-pink-900/20">
                                                        <i class="fa-solid fa-tag text-xs"></i>
                                                    </span>
                                                @endif
                                                {{ $category->name }}
                                            </a>
                                            @if ($category->children->isNotEmpty())
                                                <ul class="mt-2 space-y-1.5 border-r border-gray-100 pr-3 text-xs font-semibold text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                                    @foreach ($category->children as $child)
                                                        <li>
                                                            <a href="{{ route('products.index', ['category' => $child->id]) }}#products-grid" class="transition hover:text-sheinPink">
                                                                {{ $child->name }}
                                                            </a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-sm text-gray-500">لا توجد أقسام متاحة حالياً.</p>
                            @endif
                            <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3 text-xs font-bold dark:border-gray-700">
                                <a href="{{ $browseProductsUrl }}" class="text-sheinPink hover:underline">عرض جميع المنتجات <i class="fa-solid fa-arrow-left-long ml-1"></i></a>
                                <button type="button" data-store-sidebar-open class="text-gray-500 transition hover:text-sheinPink dark:text-gray-400">تصفح القائمة الجانبية</button>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('products.index') }}" class="{{ $navLinkBase }} {{ $isProductsHome ? $navLinkActive : $navLinkIdle }}">
                        <i class="fa-solid fa-house text-xs"></i> الرئيسية
                    </a>
                    <a href="{{ route('products.index', ['on_sale' => 1]) }}#products-grid"
                       class="{{ $navLinkBase }} {{ $isProductsIndex && request('on_sale') ? $navLinkActive : $navLinkIdle }}">
                        <i class="fa-solid fa-fire text-xs"></i> العروض
                        <span class="rounded-md bg-sheinPink px-1.5 py-0.5 text-[9px] font-black text-white">%</span>
                    </a>
                    <a href="{{ route('products.index', ['featured' => 1]) }}#products-grid"
                       class="{{ $navLinkBase }} {{ $isProductsIndex && request('featured') ? $navLinkActive : $navLinkIdle }}">
                        <i class="fa-solid fa-star text-xs"></i> المميزة
                    </a>
                    <a href="{{ route('products.index', ['best_sellers' => 1]) }}#products-grid"
                       class="{{ $navLinkBase }} {{ $isProductsIndex && request('best_sellers') ? $navLinkActive : $navLinkIdle }}">
                        <i class="fa-solid fa-trophy text-xs"></i> الأكثر مبيعاً
                    </a>
                    <a href="{{ route('products.index', ['browse' => 1]) }}#products-grid"
                       class="{{ $navLinkBase }} {{ $isProductsIndex && request('browse') && ! request('category') ? $navLinkActive : $navLinkIdle }}">
                        <i class="fa-solid fa-arrow-trend-up text-xs"></i> الرائجة
                    </a>
                    <a href="{{ route('products.index', ['sort' => 'latest']) }}#products-grid"
                       class="{{ $navLinkBase }} {{ $isProductsIndex && request('sort') === 'latest' ? $navLinkActive : $navLinkIdle }}">
                        <i class="fa-solid fa-bolt text-xs"></i> وصل حديثاً
                    </a>
                </div>

                <div class="flex items-center gap-4 text-xs font-bold text-gray-500 dark:text-gray-400">
                    <a href="{{ route('customer.orders.index') }}" class="inline-flex items-center gap-1.5 transition hover:text-sheinPink">
                        <i class="fa-solid fa-truck-fast text-sheinPink"></i> تتبع طلباتي
                    </a>
                    <a href="{{ route('gift-cards.index') }}" class="inline-flex items-center gap-1.5 transition hover:text-sheinPink">
                        <i class="fa-solid fa-gift text-sheinPink"></i> بطاقات الهدايا
                    </a>
                </div>
            </div>

            {{-- شريط البحث للجوال --}}
            <form action="{{ route('products.index') }}" method="GET" class="pb-3 md:hidden">
                @if (request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <div class="relative">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="ابحث عن منتج..."
                           aria-label="بحث في المنتجات"
                           class="w-full rounded-2xl border border-gray-200 bg-gray-50 py-2.5 pl-4 pr-10 text-sm font-semibold outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-pink-100 dark:border-gray-700 dark:bg-gray-800">
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                </div>
            </form>
        </div>
    </nav>

    {{-- القائمة الجانبية للأقسام --}}
    <div>
        <div data-store-sidebar-backdrop hidden class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm"></div>
        <div data-store-sidebar-panel hidden class="fixed inset-y-0 left-0 z-[70] w-[min(20rem,85vw)] overflow-y-auto bg-white shadow-2xl transition-transform duration-300 dark:bg-gray-800">

            <div class="p-6">
                <div class="mb-6 flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-700">
                    <div>
                        <h2 class="text-xl font-extrabold text-gray-900 dark:text-white">الأقسام</h2>
                        <p class="mt-0.5 text-[11px] font-semibold text-gray-400">تصفح منتجات المتجر</p>
                    </div>
                    <button type="button" data-store-sidebar-close class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-50 text-gray-500 transition hover:bg-pink-50 hover:text-sheinPink dark:bg-gray-700 dark:text-gray-300" aria-label="إغلاق">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
                <ul class="space-y-1.5">
                    <li>
                        <a href="{{ $browseProductsUrl }}"
                           class="flex items-center gap-2 rounded-xl px-4 py-2.5 font-bold transition {{ request('browse') && ! request('category') ? 'bg-pink-50 text-sheinPink dark:bg-pink-900/20' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700' }}">
                            <i class="fa-solid fa-border-all text-xs"></i> كل المنتجات
                        </a>
                    </li>
                    @foreach ($storeCategories as $category)
                        <li data-category-menu>
                            <div class="flex items-center gap-1">
                                <a href="{{ route('products.index', ['category' => $category->id]) }}#products-grid"
                                   class="flex-grow rounded-xl px-4 py-2.5 font-bold transition hover:bg-gray-50 dark:hover:bg-gray-700 {{ request('category') == $category->id ? 'bg-pink-50 text-sheinPink dark:bg-pink-900/20' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $category->name }}
                                </a>
                                @if ($category->children->isNotEmpty())
                                    <button type="button" data-category-toggle
                                            aria-expanded="{{ request('category') == $category->id || $category->children->contains('id', (int) request('category')) ? 'true' : 'false' }}"
                                            class="rounded-xl p-2.5 text-gray-500 transition hover:bg-gray-50 hover:text-sheinPink dark:hover:bg-gray-700" aria-label="عرض الأقسام الفرعية">
                                        <i class="fa-solid fa-chevron-down text-xs transition"></i>
                                    </button>
                                @endif
                            </div>
                            @if ($category->children->isNotEmpty())
                                <ul data-category-panel {{ request('category') == $category->id || $category->children->contains('id', (int) request('category')) ? '' : 'hidden' }}
                                    class="mr-5 mt-1 space-y-1 border-r border-gray-200 pr-3 dark:border-gray-700">
                                    @foreach ($category->children as $child)
                                        <li>
                                            <a href="{{ route('products.index', ['category' => $child->id]) }}#products-grid"
                                               class="block rounded-xl px-3 py-2 text-sm font-semibold transition hover:bg-gray-50 dark:hover:bg-gray-700 {{ request('category') == $child->id ? 'text-sheinPink' : 'text-gray-600 dark:text-gray-300' }}">
                                                {{ $child->name }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6 border-t border-gray-100 pt-5 dark:border-gray-700">
                    <p class="mb-3 text-[11px] font-extrabold uppercase tracking-wide text-gray-400">تسوّق بسرعة</p>
                    <div class="grid grid-cols-2 gap-2 text-xs font-bold">
                        <a href="{{ route('products.index', ['on_sale' => 1]) }}#products-grid" class="rounded-xl bg-pink-50 px-3 py-2.5 text-sheinPink transition hover:bg-pink-100 dark:bg-pink-900/20 dark:hover:bg-pink-900/30"><i class="fa-solid fa-fire ml-1"></i> العروض</a>
                        <a href="{{ route('products.index', ['best_sellers' => 1]) }}#products-grid" class="rounded-xl bg-amber-50 px-3 py-2.5 text-amber-700 transition hover:bg-amber-100 dark:bg-amber-900/20 dark:text-amber-400"><i class="fa-solid fa-trophy ml-1"></i> الأكثر مبيعاً</a>
                        <a href="{{ route('products.index', ['featured' => 1]) }}#products-grid" class="rounded-xl bg-gray-50 px-3 py-2.5 text-gray-700 transition hover:bg-gray-100 dark:bg-gray-700 dark:text-gray-200"><i class="fa-solid fa-star ml-1"></i> المميزة</a>
                        <a href="{{ route('wishlist.index') }}" class="rounded-xl bg-gray-50 px-3 py-2.5 text-gray-700 transition hover:bg-gray-100 dark:bg-gray-700 dark:text-gray-200"><i class="fa-regular fa-heart ml-1"></i> المفضلة</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- نافذة تسجيل الدخول / إنشاء حساب --}}
    <div>
        <div data-auth-backdrop hidden class="fixed inset-0 z-[80] bg-black/60 backdrop-blur-sm"></div>
        @php
            $isContactFormError = old('contact_form') === '1' && $errors->any();
        @endphp
        <div data-auth-modal
             data-auth-initial-tab="{{ ! $isContactFormError && ($errors->has('name') || $errors->has('password_confirmation') || old('name') !== null) ? 'register' : 'login' }}"
             {{ auth()->guest() && ! $isContactFormError && $errors->hasAny(['email', 'password', 'name', 'password_confirmation']) ? '' : 'hidden' }}
             class="pointer-events-none fixed inset-0 z-[90] flex items-center justify-center p-4">
            <div class="pointer-events-auto w-full max-w-md overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-2xl dark:border-gray-800 dark:bg-sheinDark">
                <div class="flex justify-end p-4 pb-0">
                    <button type="button" data-auth-close class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-50 text-gray-400 transition hover:text-sheinPink dark:bg-gray-800" aria-label="إغلاق">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="px-6 pb-1 text-center">
                    <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-sheinPink text-white shadow-lg shadow-red-500/25">
                        <i class="fa-solid fa-bag-shopping"></i>
                    </span>
                    <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">مرحباً بك في متجري</h2>
                    <p class="mt-1 text-xs text-gray-500">سجّل دخولك لمتابعة طلباتك ونقاطك ومفضلتك.</p>
                </div>

                <div class="mt-4 flex border-b border-gray-100 px-6 dark:border-gray-800">
                    <button type="button" data-auth-tab="login" class="flex-1 border-b-2 border-sheinPink py-3 text-base font-extrabold text-sheinPink transition">تسجيل الدخول</button>
                    <button type="button" data-auth-tab="register" class="flex-1 border-b-2 border-transparent py-3 text-base font-extrabold text-gray-500 transition">إنشاء حساب</button>
                </div>

                <div class="max-h-[70vh] overflow-y-auto p-6 md:p-8">
                    <div data-auth-panel="login">
                        <form method="POST" action="{{ route('login') }}">
                            @csrf
                            <div class="mb-4">
                                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">البريد الإلكتروني</label>
                                <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-xl border border-gray-200 bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-sheinPink dark:border-gray-700 dark:bg-gray-800" required>
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            </div>
                            <div class="mb-6">
                                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">كلمة المرور</label>
                                <input type="password" name="password" class="w-full rounded-xl border border-gray-200 bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-sheinPink dark:border-gray-700 dark:bg-gray-800" required>
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>
                            <div class="mb-6 flex items-center justify-between">
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input type="checkbox" name="remember" class="rounded border-gray-300 bg-sheinLight text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">تذكرني</span>
                                </label>
                                @if (Route::has('password.request'))
                                    <a href="{{ route('password.request') }}" class="text-sm text-sheinPink hover:underline">نسيت كلمة المرور؟</a>
                                @endif
                            </div>
                            <button type="submit" class="w-full rounded-xl bg-sheinPink py-3.5 font-extrabold text-white shadow-lg shadow-red-500/20 transition hover:bg-red-600">دخول</button>
                        </form>
                    </div>

                    <div data-auth-panel="register" hidden>
                        <form method="POST" action="{{ route('register') }}">
                            @csrf
                            <div class="mb-4">
                                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الاسم الكامل</label>
                                <input type="text" name="name" value="{{ old('name') }}" class="w-full rounded-xl border border-gray-200 bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-sheinPink dark:border-gray-700 dark:bg-gray-800" required>
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>
                            <div class="mb-4">
                                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">البريد الإلكتروني</label>
                                <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-xl border border-gray-200 bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-sheinPink dark:border-gray-700 dark:bg-gray-800" required>
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            </div>
                            <div class="mb-4">
                                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">كلمة المرور</label>
                                <input type="password" name="password" class="w-full rounded-xl border border-gray-200 bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-sheinPink dark:border-gray-700 dark:bg-gray-800" required>
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>
                            <div class="mb-6">
                                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">تأكيد كلمة المرور</label>
                                <input type="password" name="password_confirmation" class="w-full rounded-xl border border-gray-200 bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-sheinPink dark:border-gray-700 dark:bg-gray-800" required>
                                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                            </div>
                            <button type="submit" class="w-full rounded-xl bg-sheinPink py-3.5 font-extrabold text-white shadow-lg shadow-red-500/20 transition hover:bg-red-600">إنشاء حساب</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <main class="flex-grow">
        @yield('content')
    </main>

    <footer class="mt-auto border-t border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        @php
            $footerContact = $storeContact ?? null;
            $footerPhone = trim((string) ($footerContact?->contact_phone ?? ''));
            $footerEmail = trim((string) ($footerContact?->contact_email ?? ''));
            $footerSocials = array_filter([
                ['label' => 'فيسبوك', 'url' => trim((string) ($footerContact?->social_facebook ?? '')), 'icon' => 'fa-facebook-f'],
                ['label' => 'انستغرام', 'url' => trim((string) ($footerContact?->social_instagram ?? '')), 'icon' => 'fa-instagram'],
                ['label' => 'تيك توك', 'url' => trim((string) ($footerContact?->social_tiktok ?? '')), 'icon' => 'fa-tiktok'],
            ], fn ($item) => \Illuminate\Support\Str::startsWith($item['url'], ['http://', 'https://']));
            $footerPageItems = $footerPages ?? collect();
        @endphp

        <div class="container mx-auto px-4 py-10">
            <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2">
                        <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-sheinPink text-white shadow-lg shadow-red-500/25">
                            <i class="fa-solid fa-bag-shopping"></i>
                        </span>
                        <span class="text-2xl font-black tracking-tight text-gray-900 dark:text-white">متجري</span>
                    </a>
                    <p class="mt-3 max-w-sm text-sm leading-7 text-gray-500 dark:text-gray-400">
                        {{ $footerContact?->site_description ?: 'تسوق أحدث المنتجات بأسعار مناسبة مع توصيل سريع لجميع المحافظات.' }}
                    </p>
                    @if (! empty($footerSocials))
                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            @foreach ($footerSocials as $social)
                                <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}"
                                   class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-600 transition hover:bg-sheinPink hover:text-white dark:bg-gray-800 dark:text-gray-300">
                                    <i class="fa-brands {{ $social['icon'] }}"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">روابط مهمة</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-gray-500 dark:text-gray-400">
                        <li><a href="{{ $browseProductsUrl }}" class="transition hover:text-sheinPink">كل المنتجات</a></li>
                        <li><a href="{{ route('products.index', ['on_sale' => 1]) }}#products-grid" class="transition hover:text-sheinPink">العروض والتخفيضات</a></li>
                        <li><a href="{{ route('products.index', ['featured' => 1]) }}#products-grid" class="transition hover:text-sheinPink">منتجات مميزة</a></li>
                        <li><a href="{{ route('products.index', ['best_sellers' => 1]) }}#products-grid" class="transition hover:text-sheinPink">الأكثر مبيعاً</a></li>
                        <li><a href="{{ route('gift-cards.index') }}" class="transition hover:text-sheinPink">بطاقات الهدايا</a></li>
                        <li><a href="{{ route('loyalty.index') }}" class="transition hover:text-sheinPink">برنامج نقاط الولاء</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">خدمة العملاء</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-gray-500 dark:text-gray-400">
                        @forelse ($footerPageItems as $footerPage)
                            <li>
                                <a href="{{ route('pages.show', $footerPage->slug) }}" class="transition hover:text-sheinPink {{ request()->routeIs('pages.show') && request()->route('slug') === $footerPage->slug ? 'font-bold text-sheinPink' : '' }}">
                                    {{ $footerPage->title }}
                                </a>
                            </li>
                        @empty
                            <li class="text-xs text-gray-400">لا توجد صفحات منشورة حالياً.</li>
                        @endforelse
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">تواصل معنا</h3>
                    <ul class="mt-4 space-y-3 text-sm text-gray-500 dark:text-gray-400">
                        @if ($footerPhone !== '')
                            <li>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $footerPhone) }}" class="inline-flex items-center gap-2 font-semibold transition hover:text-sheinPink" dir="ltr">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-pink-50 text-sheinPink dark:bg-pink-900/20"><i class="fa-solid fa-phone text-xs"></i></span>
                                    {{ $footerPhone }}
                                </a>
                            </li>
                        @endif
                        @if ($footerEmail !== '')
                            <li>
                                <a href="mailto:{{ $footerEmail }}" class="inline-flex items-center gap-2 font-semibold transition hover:text-sheinPink" dir="ltr">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-pink-50 text-sheinPink dark:bg-pink-900/20"><i class="fa-solid fa-envelope text-xs"></i></span>
                                    {{ $footerEmail }}
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('pages.show', 'contact') }}" class="inline-flex items-center gap-2 font-semibold transition hover:text-sheinPink">
                                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-pink-50 text-sheinPink dark:bg-pink-900/20"><i class="fa-solid fa-headset text-xs"></i></span>
                                صفحة اتصل بنا
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-8 flex flex-col items-center justify-between gap-4 border-t border-gray-100 pt-6 text-center dark:border-gray-800 sm:flex-row sm:text-right">
                <p class="text-xs text-gray-500 dark:text-gray-400">&copy; {{ date('Y') }} متجري. جميع الحقوق محفوظة.</p>
                <div class="flex flex-wrap items-center justify-center gap-2 text-[11px] font-bold text-gray-500 dark:text-gray-400">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 px-3 py-1.5 dark:bg-gray-800"><i class="fa-solid fa-money-bill-wave text-emerald-500"></i> دفع عند الاستلام</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 px-3 py-1.5 dark:bg-gray-800"><i class="fa-solid fa-truck-fast text-sheinPink"></i> توصيل سريع</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 px-3 py-1.5 dark:bg-gray-800"><i class="fa-solid fa-lock text-sky-500"></i> تسوّق آمن</span>
                </div>
            </div>
        </div>
    </footer>

    {{-- شريط التنقل السفلي للجوال --}}
    <div class="h-16 md:hidden" aria-hidden="true"></div>
    <nav class="fixed inset-x-0 bottom-0 z-50 border-t border-gray-200 bg-white/95 backdrop-blur-xl dark:border-gray-700 dark:bg-gray-900/95 md:hidden" aria-label="تنقل سريع">
        <div class="grid grid-cols-5">
            <a href="{{ route('products.index') }}" class="flex flex-col items-center gap-1 py-2.5 text-[10px] font-bold {{ $isProductsHome ? 'text-sheinPink' : 'text-gray-500 dark:text-gray-400' }}">
                <i class="fa-solid fa-house text-base"></i> الرئيسية
            </a>
            <button type="button" data-store-sidebar-open class="flex flex-col items-center gap-1 py-2.5 text-[10px] font-bold text-gray-500 dark:text-gray-400">
                <i class="fa-solid fa-layer-group text-base"></i> الأقسام
            </button>
            <a href="{{ route('cart.index') }}" class="relative flex flex-col items-center gap-1 py-2.5 text-[10px] font-bold {{ request()->routeIs('cart.*') ? 'text-sheinPink' : 'text-gray-500 dark:text-gray-400' }}">
                <span class="relative">
                    <i class="fa-solid fa-bag-shopping text-base"></i>
                    @if ($cartCount > 0)
                        <span class="absolute -left-2.5 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-sheinPink px-1 text-[9px] font-extrabold text-white">{{ $cartCount }}</span>
                    @endif
                </span>
                السلة
            </a>
            <a href="{{ route('wishlist.index') }}" class="flex flex-col items-center gap-1 py-2.5 text-[10px] font-bold {{ request()->routeIs('wishlist.*') ? 'text-sheinPink' : 'text-gray-500 dark:text-gray-400' }}">
                <i class="fa-regular fa-heart text-base"></i> المفضلة
            </a>
            @auth
                <a href="{{ route('profile.edit') }}" class="flex flex-col items-center gap-1 py-2.5 text-[10px] font-bold {{ request()->routeIs('profile.*') ? 'text-sheinPink' : 'text-gray-500 dark:text-gray-400' }}">
                    <i class="fa-regular fa-user text-base"></i> حسابي
                </a>
            @else
                <button type="button" data-auth-open="login" class="flex flex-col items-center gap-1 py-2.5 text-[10px] font-bold text-gray-500 dark:text-gray-400">
                    <i class="fa-regular fa-user text-base"></i> حسابي
                </button>
            @endauth
        </div>
    </nav>

    <button type="button" data-back-to-top hidden
            class="fixed bottom-20 left-4 z-40 flex h-11 w-11 items-center justify-center rounded-full bg-gray-900 text-white shadow-xl transition hover:bg-sheinPink md:bottom-6 md:left-6 dark:bg-white dark:text-gray-900 dark:hover:bg-sheinPink dark:hover:text-white"
            aria-label="العودة إلى الأعلى">
        <i class="fa-solid fa-arrow-up"></i>
    </button>

    <x-flash-messages />

</body>
</html>
