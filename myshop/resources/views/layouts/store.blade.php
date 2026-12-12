<!DOCTYPE html>
<html lang="ar" dir="rtl" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'متجري | أحدث صيحات الموضة')</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Cairo', 'sans-serif'] },
                    colors: {
                        sheinPink: '#ff3351',
                        sheinDark: '#222222',
                        sheinLight: '#f6f6f6',
                    }
                }
            }
        }
    </script>
    
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark')
        } else {
            document.documentElement.classList.remove('dark')
        }
    </script>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body x-data="{ 
        sidebarOpen: false, 
        authModalOpen: {{ $errors->any() ? 'true' : 'false' }}, 
        activeAuthTab: '{{ old('name') ? 'register' : 'login' }}'
      }" 
      class="bg-white dark:bg-sheinDark font-sans text-gray-800 dark:text-gray-200 flex flex-col min-h-screen transition-colors duration-300">

    <nav class="bg-white dark:bg-sheinDark shadow-sm sticky top-0 z-50 border-b border-gray-100 dark:border-gray-800">
        <div class="container mx-auto px-4 py-3 flex justify-between items-center gap-4">
            
            <button @click="sidebarOpen = true" class="w-10 h-10 flex items-center justify-center hover:text-sheinPink transition">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>

            <a href="{{ route('products.index') }}" class="text-2xl font-extrabold tracking-widest text-black dark:text-white">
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

            <div class="flex items-center gap-3 md:gap-4">
                <button onclick="toggleTheme()" class="w-10 h-10 rounded-full flex items-center justify-center hover:bg-gray-100 dark:hover:bg-gray-800 transition">
                    <i class="fa-solid fa-moon text-gray-600 dark:hidden"></i>
                    <i class="fa-solid fa-sun text-yellow-400 hidden dark:block"></i>
                </button>

                <a href="{{ route('wishlist.index') }}" class="w-10 h-10 flex items-center justify-center hover:text-sheinPink transition" title="المفضلة">
                    <i class="fa-solid fa-heart text-xl"></i>
                </a>

                <a href="{{ route('cart.index') }}" class="w-10 h-10 flex items-center justify-center hover:text-sheinPink transition relative">
                    <i class="fa-solid fa-bag-shopping text-xl"></i>
                    <span id="navbar-cart-count" class="absolute top-0 left-0 bg-sheinPink text-white text-[10px] font-bold w-5 h-5 flex items-center justify-center rounded-full border-2 border-white dark:border-sheinDark">
                        {{ count(session('cart', [])) }}
                    </span>
                </a>

                @auth
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" @click.away="open = false" class="flex items-center focus:outline-none">
                            <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center font-bold text-sm border hover:border-sheinPink transition">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                        </button>
                        <div x-show="open" x-transition.opacity class="absolute left-0 mt-3 w-56 bg-white dark:bg-gray-800 rounded-xl shadow-xl py-2 z-50 border border-gray-100 dark:border-gray-700" style="display: none;">
                            <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                                <p class="text-sm font-bold truncate">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ auth()->user()->email }}</p>
                            </div>
                            @if(auth()->user()->role === 'admin')
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-gauge ml-2 w-4 text-sheinPink"></i> لوحة التحكم</a>
                            @endif
                            <a href="{{ route('customer.orders.index') }}" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-box ml-2 w-4 text-sheinPink"></i> طلباتي</a>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-user-gear ml-2 w-4 text-sheinPink"></i> إعدادات الحساب</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full text-right px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-gray-700 transition"><i class="fa-solid fa-arrow-right-from-bracket ml-2 w-4"></i> تسجيل خروج</button>
                            </form>
                        </div>
                    </div>
                @else
                    <button @click="authModalOpen = true; activeAuthTab = 'login'" class="bg-sheinPink hover:bg-red-600 text-white px-4 py-2 rounded-full font-bold transition text-sm hidden md:block">تسجيل الدخول</button>
                @endauth
            </div>
        </div>
    </nav>

    <div>
        <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 bg-black/50 z-[60]" @click="sidebarOpen = false" style="display: none;"></div>
        <div x-show="sidebarOpen" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="-translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full"
             class="fixed inset-y-0 left-0 w-80 bg-white dark:bg-gray-800 shadow-2xl z-[70] overflow-y-auto"
             style="display: none;">
             
            <div class="p-6">
                <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">الأقسام</h2>
                    <button @click="sidebarOpen = false" class="text-gray-500 hover:text-sheinPink transition"><i class="fa-solid fa-xmark text-xl"></i></button>
                </div>
                <ul class="space-y-2">
                    <li>
                        <a href="{{ route('products.index') }}" class="block px-4 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 font-semibold {{ !request('category') ? 'text-sheinPink' : 'text-gray-700 dark:text-gray-300' }}">كل المنتجات</a>
                    </li>
                    <!-- إزالة الكاش لتفادي الأخطاء -->
                    @foreach(\App\Models\Category::all() as $cat)
                    <li>
                        <a href="{{ route('products.index', ['category' => $cat->id]) }}" class="block px-4 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 font-semibold {{ request('category') == $cat->id ? 'text-sheinPink' : 'text-gray-700 dark:text-gray-300' }}">{{ $cat->name }}</a>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div>
        <div x-show="authModalOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[80]" @click="authModalOpen = false" style="display: none;"></div>
        <div x-show="authModalOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" class="fixed inset-0 z-[90] flex items-center justify-center p-4 pointer-events-none" style="display: none;">
            <div class="bg-white dark:bg-sheinDark w-full max-w-md rounded-2xl shadow-2xl pointer-events-auto overflow-hidden border border-gray-100 dark:border-gray-800">
                <div class="flex justify-end p-4 pb-0">
                    <button @click="authModalOpen = false" class="text-gray-400 hover:text-sheinPink transition w-8 h-8 rounded-full flex items-center justify-center bg-gray-50 dark:bg-gray-800">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="flex border-b border-gray-100 dark:border-gray-800 px-6">
                    <button @click="activeAuthTab = 'login'" :class="activeAuthTab === 'login' ? 'border-sheinPink text-sheinPink' : 'border-transparent text-gray-500'" class="flex-1 py-3 font-bold text-lg border-b-2 transition">تسجيل الدخول</button>
                    <button @click="activeAuthTab = 'register'" :class="activeAuthTab === 'register' ? 'border-sheinPink text-sheinPink' : 'border-transparent text-gray-500'" class="flex-1 py-3 font-bold text-lg border-b-2 transition">إنشاء حساب</button>
                </div>

                <div class="p-6 md:p-8 max-h-[75vh] overflow-y-auto">
                    @if ($errors->any())
                        <div class="bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 p-3 rounded-lg mb-4 text-sm border border-red-100 dark:border-red-800">
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                            </ul>
                        </div>
                    @endif

                    <div x-show="activeAuthTab === 'login'" x-transition.opacity>
                        <form method="POST" action="{{ route('login') }}">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">البريد الإلكتروني</label>
                                <input type="email" name="email" value="{{ old('email') }}" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                            </div>
                            <div class="mb-6">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">كلمة المرور</label>
                                <input type="password" name="password" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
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

                    <div x-show="activeAuthTab === 'register'" style="display: none;" x-transition.opacity>
                        <form method="POST" action="{{ route('register') }}">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">الاسم الكامل</label>
                                <input type="text" name="name" value="{{ old('name') }}" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">البريد الإلكتروني</label>
                                <input type="email" name="email" value="{{ old('email') }}" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">كلمة المرور</label>
                                <input type="password" name="password" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                            </div>
                            <div class="mb-6">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">تأكيد كلمة المرور</label>
                                <input type="password" name="password_confirmation" class="w-full bg-sheinLight dark:bg-gray-800 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition" required>
                            </div>
                            <button type="submit" class="w-full bg-sheinPink hover:bg-red-600 text-white font-bold py-3.5 rounded-xl transition shadow-lg">إنشاء حساب</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <main class="flex-grow">
        @if(session('success'))
            <div class="container mx-auto px-4 mt-4">
                <div class="bg-green-50 border border-green-200 text-green-700 p-3 rounded-lg text-sm text-center">{{ session('success') }}</div>
            </div>
        @endif
        @if(session('error'))
            <div class="container mx-auto px-4 mt-4">
                <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded-lg text-sm text-center">{{ session('error') }}</div>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="bg-sheinLight dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 text-center p-6 mt-auto">
        <p class="text-gray-500 text-sm">&copy; {{ date('Y') }} متجري. جميع الحقوق محفوظة.</p>
    </footer>

    <script>
        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            }
        }
    </script>
</body>
</html>