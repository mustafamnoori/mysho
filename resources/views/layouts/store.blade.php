<!DOCTYPE html>
<html lang="ar" dir="rtl" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <x-seo-meta :seo="$seo ?? null" :fallback-title="trim((string) $__env->yieldContent('title'))" />
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
</head>
<body data-checkout-base-total="{{ isset($finalTotal) ? (float) $finalTotal : 0 }}" data-gift-card-balance="{{ isset($giftCard) && $giftCard ? (float) $giftCard->balance : 0 }}" data-coupon-free-shipping="{{ ! empty($couponFreeShipping) ? '1' : '0' }}" class="modern-store-main bg-white dark:bg-sheinDark font-sans text-gray-800 dark:text-gray-200 flex flex-col min-h-screen transition-colors duration-300">

    <nav class="modern-store-nav sticky top-0 z-50 border-b shadow-[0_2px_20px_rgba(15,23,42,0.04)]">
        <div class="container mx-auto px-3 py-2.5 sm:px-4 flex justify-between items-center gap-2 sm:gap-4">
            
            <button type="button" data-store-sidebar-open class="w-9 h-9 sm:w-10 sm:h-10 flex items-center justify-center hover:text-sheinPink transition" aria-label="فتح الأقسام" aria-expanded="false">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>

            <a href="{{ route('products.index') }}" class="text-xl sm:text-2xl font-extrabold tracking-widest text-black dark:text-white">
                متجري
            </a>

            <form action="{{ route('products.index') }}" method="GET" class="hidden md:flex flex-grow max-w-2xl relative">
                @if(request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث عن منتج..." 
                       class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-full py-2 px-10 text-sm focus:ring-2 focus:ring-sheinPink outline-none transition">
                <i class="fa-solid fa-magnifying-glass absolute right-4 top-2.5 text-gray-400"></i>
            </form>

            <div class="flex items-center gap-1.5 sm:gap-3 md:gap-4">
                <button type="button" data-theme-toggle class="w-9 h-9 sm:w-10 sm:h-10 rounded-full flex items-center justify-center hover:bg-gray-100 dark:hover:bg-gray-800 transition" aria-label="تغيير المظهر">
                    <i class="fa-solid fa-moon text-gray-600 dark:hidden"></i>
                    <i class="fa-solid fa-sun text-yellow-400 hidden dark:block"></i>
                </button>

                <a href="{{ route('wishlist.index') }}" class="w-9 h-9 sm:w-10 sm:h-10 flex items-center justify-center hover:text-sheinPink transition" title="المفضلة">
                    <i class="fa-solid fa-heart text-xl"></i>
                </a>

                <a href="{{ route('cart.index') }}" class="w-9 h-9 sm:w-10 sm:h-10 flex items-center justify-center hover:text-sheinPink transition relative" title="السلة">
                    <i class="fa-solid fa-bag-shopping text-xl"></i>
                    <span id="navbar-cart-count" class="absolute top-0 left-0 bg-sheinPink text-white text-[10px] font-bold w-5 h-5 flex items-center justify-center rounded-full border-2 border-white dark:border-sheinDark">
                        {{ array_sum(array_column(session('cart', []), 'quantity')) }}
                    </span>
                </a>

                @auth
                    <div class="relative" data-user-menu>
                        <button type="button" data-user-menu-toggle aria-label="فتح قائمة حسابي" aria-haspopup="true" aria-expanded="false" class="flex items-center focus:outline-none">
                            <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center font-bold text-sm border hover:border-sheinPink transition">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                        </button>
                        <div data-user-menu-panel hidden class="absolute left-0 mt-3 w-56 bg-white dark:bg-gray-800 rounded-xl shadow-xl py-2 z-50 border border-gray-100 dark:border-gray-700">
                            <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                                <p class="text-sm font-bold truncate">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ auth()->user()->email }}</p>
                                <p class="mt-1 text-xs font-extrabold text-amber-600 dark:text-amber-400">
                                    <i class="fa-solid fa-coins ml-1"></i> {{ number_format((int) auth()->user()->loyalty_points) }} نقطة ولاء
                                </p>
                            </div>
                            @if(auth()->user()->role === 'admin')
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-gauge ml-2 w-4 text-sheinPink"></i> لوحة التحكم</a>
                            @endif
                            <a href="{{ route('loyalty.index') }}" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-coins ml-2 w-4 text-amber-500"></i> نقاطي</a>
                            <a href="{{ route('referrals.index') }}" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-user-plus ml-2 w-4 text-sheinPink"></i> دعوة الأصدقاء</a>
                            <a href="{{ route('gift-cards.index') }}" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-gift ml-2 w-4 text-sheinPink"></i> بطاقات الهدايا</a>
                            <a href="{{ route('customer.orders.index') }}" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-box ml-2 w-4 text-sheinPink"></i> طلباتي</a>
                            <a href="{{ route('addresses.index') }}" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-location-dot ml-2 w-4 text-sheinPink"></i> عناويني</a>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-user-gear ml-2 w-4 text-sheinPink"></i> إعدادات الحساب</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full text-right px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-arrow-right-from-bracket ml-2 w-4"></i> تسجيل خروج</button>
                            </form>
                        </div>
                    </div>
                @else
                    <button type="button" data-auth-open="login" class="bg-sheinPink hover:bg-red-600 text-white px-3 md:px-4 py-2 rounded-full font-bold transition text-sm" aria-label="تسجيل الدخول">
                        <span class="md:hidden"><i class="fa-solid fa-user"></i></span>
                        <span class="hidden md:inline">تسجيل الدخول</span>
                    </button>
                @endauth
            </div>
        </div>
        <form action="{{ route('products.index') }}" method="GET" class="container mx-auto px-3 pb-2 md:hidden">
            @if(request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <div class="relative">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="ابحث عن منتج..."
                       class="w-full rounded-full border-0 bg-sheinLight py-2.5 pr-10 pl-4 text-sm outline-none focus:ring-2 focus:ring-sheinPink dark:bg-gray-800">
                <i class="fa-solid fa-magnifying-glass absolute right-4 top-3.5 text-xs text-gray-400"></i>
            </div>
        </form>
    </nav>

    <div>
        <div data-store-sidebar-backdrop hidden class="fixed inset-0 bg-black/50 z-[60]"></div>
        <div data-store-sidebar-panel hidden class="fixed inset-y-0 left-0 w-[min(20rem,85vw)] bg-white dark:bg-gray-800 shadow-2xl z-[70] overflow-y-auto transition-transform duration-300">
             
            <div class="p-6">
                <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">الأقسام</h2>
                    <button type="button" data-store-sidebar-close class="text-gray-500 hover:text-sheinPink transition" aria-label="إغلاق"><i class="fa-solid fa-xmark text-xl"></i></button>
                </div>
                <ul class="space-y-2">
                    <li>
                        <a href="{{ route('products.index') }}" class="block px-4 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 font-semibold {{ !request('category') ? 'text-sheinPink' : 'text-gray-700 dark:text-gray-300' }}">كل المنتجات</a>
                    </li>
                    @php
                        $storeCategories = $categories ?? \App\Models\Category::with('children')
                            ->whereNull('parent_id')
                            ->orderBy('name')
                            ->get();
                    @endphp
                    @foreach($storeCategories as $category)
                        <li data-category-menu>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('products.index', ['category' => $category->id]) }}#products-grid" class="flex-grow rounded-lg px-4 py-2 font-semibold hover:bg-gray-50 dark:hover:bg-gray-700 {{ request('category') == $category->id ? 'text-sheinPink' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $category->name }}
                                </a>
                                @if($category->children->isNotEmpty())
                                    <button type="button" data-category-toggle aria-expanded="{{ request('category') == $category->id || $category->children->contains('id', (int) request('category')) ? 'true' : 'false' }}" class="rounded-lg p-2 text-gray-500 hover:text-sheinPink" aria-label="عرض الأقسام الفرعية">
                                        <i class="fa-solid fa-chevron-down text-xs transition"></i>
                                    </button>
                                @endif
                            </div>
                            @if($category->children->isNotEmpty())
                                <ul data-category-panel {{ request('category') == $category->id || $category->children->contains('id', (int) request('category')) ? '' : 'hidden' }} class="mr-5 mt-1 space-y-1 border-r border-gray-200 pr-3 dark:border-gray-700">
                                    @foreach($category->children as $child)
                                        <li>
                                            <a href="{{ route('products.index', ['category' => $child->id]) }}#products-grid" class="block rounded-lg px-3 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 {{ request('category') == $child->id ? 'text-sheinPink' : 'text-gray-600 dark:text-gray-300' }}">
                                                {{ $child->name }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div>
        <div data-auth-backdrop hidden class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[80]"></div>
        @php
            $isContactFormError = old('contact_form') === '1' && $errors->any();
        @endphp
        <div data-auth-modal
             data-auth-initial-tab="{{ ! $isContactFormError && ($errors->has('name') || $errors->has('password_confirmation') || old('name') !== null) ? 'register' : 'login' }}"
             {{ auth()->guest() && ! $isContactFormError && $errors->hasAny(['email', 'password', 'name', 'password_confirmation']) ? '' : 'hidden' }}
             class="fixed inset-0 z-[90] flex items-center justify-center p-4 pointer-events-none">
            <div class="bg-white dark:bg-sheinDark w-full max-w-md rounded-2xl shadow-2xl pointer-events-auto overflow-hidden border border-gray-100 dark:border-gray-800">
                <div class="flex justify-end p-4 pb-0">
                    <button type="button" data-auth-close class="text-gray-400 hover:text-sheinPink transition w-8 h-8 rounded-full flex items-center justify-center bg-gray-50 dark:bg-gray-800" aria-label="إغلاق">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="flex border-b border-gray-100 dark:border-gray-800 px-6">
                    <button type="button" data-auth-tab="login" class="flex-1 py-3 font-bold text-lg border-b-2 border-sheinPink text-sheinPink transition">تسجيل الدخول</button>
                    <button type="button" data-auth-tab="register" class="flex-1 py-3 font-bold text-lg border-b-2 border-transparent text-gray-500 transition">إنشاء حساب</button>
                </div>

                <div class="p-6 md:p-8 max-h-[75vh] overflow-y-auto">
                    <div data-auth-panel="login">
                        <form method="POST" action="{{ route('login') }}">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">البريد الإلكتروني</label>
                                <input type="email" name="email" value="{{ old('email') }}" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            </div>
                            <div class="mb-6">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">كلمة المرور</label>
                                <input type="password" name="password" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>
                            <div class="flex items-center justify-between mb-6">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="remember" class="rounded text-sheinPink focus:ring-sheinPink bg-sheinLight dark:bg-gray-800 border-gray-300 dark:border-gray-600">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">تذكرني</span>
                                </label>
                                @if (Route::has('password.request'))
                                    <a href="{{ route('password.request') }}" class="text-sm text-sheinPink hover:underline">نسيت كلمة المرور؟</a>
                                @endif
                            </div>
                            <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-3.5 rounded-xl transition shadow-lg">دخول</button>
                        </form>
                    </div>

                    <div data-auth-panel="register" hidden>
                        <form method="POST" action="{{ route('register') }}">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">الاسم الكامل</label>
                                <input type="text" name="name" value="{{ old('name') }}" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">البريد الإلكتروني</label>
                                <input type="email" name="email" value="{{ old('email') }}" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">كلمة المرور</label>
                                <input type="password" name="password" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>
                            <div class="mb-6">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">تأكيد كلمة المرور</label>
                                <input type="password" name="password_confirmation" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                            </div>
                            <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-3.5 rounded-xl transition shadow-lg">إنشاء حساب</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <main class="flex-grow">
        @yield('content')
    </main>

    <footer class="mt-auto border-t border-gray-200 bg-sheinLight dark:border-gray-700 dark:bg-gray-800">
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
            <div class="grid grid-cols-1 gap-8 md:grid-cols-3">
                <div>
                    <a href="{{ route('products.index') }}" class="text-2xl font-extrabold tracking-widest text-black dark:text-white">متجري</a>
                    <p class="mt-3 max-w-sm text-sm leading-7 text-gray-500 dark:text-gray-400">
                        {{ $footerContact?->site_description ?: 'تسوق أحدث المنتجات بأسعار مناسبة مع توصيل سريع لجميع المحافظات.' }}
                    </p>
                    @if (! empty($footerSocials))
                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            @foreach ($footerSocials as $social)
                                <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}"
                                   class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-gray-600 shadow-sm transition hover:bg-sheinPink hover:text-white dark:bg-gray-700 dark:text-gray-300">
                                    <i class="fa-brands {{ $social['icon'] }}"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">روابط مهمة</h3>
                    <ul class="mt-4 grid grid-cols-1 gap-2 text-sm text-gray-500 dark:text-gray-400 sm:grid-cols-2">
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
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $footerPhone) }}" class="inline-flex items-center gap-2 transition hover:text-sheinPink" dir="ltr">
                                    <i class="fa-solid fa-phone text-sheinPink"></i> {{ $footerPhone }}
                                </a>
                            </li>
                        @endif
                        @if ($footerEmail !== '')
                            <li>
                                <a href="mailto:{{ $footerEmail }}" class="inline-flex items-center gap-2 transition hover:text-sheinPink" dir="ltr">
                                    <i class="fa-solid fa-envelope text-sheinPink"></i> {{ $footerEmail }}
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('pages.show', 'contact') }}" class="inline-flex items-center gap-2 transition hover:text-sheinPink">
                                <i class="fa-solid fa-headset text-sheinPink"></i> صفحة اتصل بنا
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-8 border-t border-gray-200 pt-6 text-center dark:border-gray-700">
                <p class="text-xs text-gray-500 dark:text-gray-400">&copy; {{ date('Y') }} متجري. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <x-flash-messages />

</body>
</html>