<!DOCTYPE html>
<html lang="ar" dir="rtl" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'لوحة تحكم المتجر')</title>
    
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
<body x-data="{ sidebarOpen: false }" class="bg-sheinLight dark:bg-sheinDark font-sans text-gray-800 dark:text-gray-200 flex h-screen overflow-hidden transition-colors duration-300">

    <!-- القائمة الجانبية (Sidebar) -->
    <aside :class="sidebarOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'" 
           class="fixed inset-y-0 right-0 z-50 w-64 bg-white dark:bg-gray-800 border-l border-gray-200 dark:border-gray-700 transform transition-transform duration-300 ease-in-out lg:static lg:inset-auto flex flex-col shadow-xl lg:shadow-none">
        
        <!-- شعار اللوحة -->
        <div class="h-16 flex items-center justify-center border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
            <a href="{{ route('admin.dashboard') }}" class="text-2xl font-extrabold text-sheinPink tracking-widest">
                لوحة الإدارة
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden absolute left-4 text-gray-500 hover:text-sheinPink">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <!-- روابط القائمة -->
        <nav class="flex-grow p-4 space-y-1 overflow-y-auto scrollbar-hide">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-sheinPink text-white shadow-md' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                <i class="fa-solid fa-chart-pie w-5 text-center"></i> الإحصائيات
            </a>
            <a href="{{ route('admin.products.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.products.*') ? 'bg-sheinPink text-white shadow-md' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                <i class="fa-solid fa-box-open w-5 text-center"></i> المنتجات
            </a>
            <a href="{{ route('admin.orders.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.orders.*') ? 'bg-sheinPink text-white shadow-md' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                <i class="fa-solid fa-shopping-bag w-5 text-center"></i> الطلبات
            </a>
            <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.categories.*') ? 'bg-sheinPink text-white shadow-md' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                <i class="fa-solid fa-tags w-5 text-center"></i> التصنيفات
            </a>
            <a href="{{ route('admin.coupons.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.coupons.*') ? 'bg-sheinPink text-white shadow-md' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                <i class="fa-solid fa-ticket w-5 text-center"></i> الكوبونات
            </a>
            <a href="{{ route('admin.shipping.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.shipping.*') ? 'bg-sheinPink text-white shadow-md' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                <i class="fa-solid fa-truck-fast w-5 text-center"></i> أسعار التوصيل
            </a>
        </nav>

        <!-- زر العودة للمتجر -->
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
            <a href="{{ route('products.index') }}" class="flex items-center justify-center gap-2 w-full bg-gray-900 dark:bg-gray-700 text-white px-4 py-3 rounded-xl hover:bg-black transition">
                <i class="fa-solid fa-store"></i> زيارة المتجر
            </a>
        </div>
    </aside>

    <!-- خلفية سوداء عند فتح القائمة في الموبايل -->
    <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-black/50 z-40 lg:hidden" style="display: none;"></div>

    <!-- المحتوى الرئيسي -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <!-- الشريط العلوي (Topbar) -->
        <header class="bg-white dark:bg-gray-800 shadow-sm border-b border-gray-200 dark:border-gray-700 h-16 flex items-center justify-between px-4 lg:px-8">
            <button @click="sidebarOpen = true" class="lg:hidden text-gray-500 hover:text-sheinPink">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>

            <div class="hidden lg:block"></div>

            <!-- أدوات المستخدم -->
            <div class="flex items-center gap-4">
                <button onclick="toggleTheme()" class="w-10 h-10 rounded-full flex items-center justify-center hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <i class="fa-solid fa-moon text-gray-600 dark:hidden"></i>
                    <i class="fa-solid fa-sun text-yellow-400 hidden dark:block"></i>
                </button>

                <div class="flex items-center gap-3 border-r border-gray-200 dark:border-gray-700 pr-4">
                    <div class="text-left hidden md:block">
                        <p class="text-sm font-bold text-gray-800 dark:text-white">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">مدير النظام</p>
                    </div>
                    <div class="w-10 h-10 rounded-full bg-sheinPink text-white flex items-center justify-center font-bold text-lg shadow-sm">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                </div>
            </div>
        </header>

        <!-- محتوى الصفحة -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-sheinLight dark:bg-sheinDark p-4 lg:p-8">
            @if(session('success'))
                <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 p-4 mb-6 rounded-xl flex items-center shadow-sm">
                    <i class="fa-solid fa-circle-check ml-2 text-lg"></i> {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 p-4 mb-6 rounded-xl flex items-center shadow-sm">
                    <i class="fa-solid fa-circle-exclamation ml-2 text-lg"></i> {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>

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