<!DOCTYPE html>
<html lang="ar" dir="rtl" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'لوحة تحكم المتجر')</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
</head>
<body class="bg-sheinLight dark:bg-sheinDark font-sans text-gray-800 dark:text-gray-200 flex h-[100dvh] min-h-screen overflow-hidden transition-colors duration-300">

    <!-- القائمة الجانبية (Sidebar) -->
    <aside data-admin-sidebar class="modern-admin-sidebar fixed inset-y-0 right-0 z-50 w-[min(18rem,85vw)] border-l translate-x-full lg:translate-x-0 transform transition-transform duration-300 ease-in-out lg:w-64 lg:static lg:inset-auto flex flex-col shadow-2xl shadow-gray-900/5 lg:shadow-none">
        
        <!-- شعار اللوحة -->
        <div class="h-16 flex items-center justify-center border-b border-gray-200/70 dark:border-white/10">
            <a href="{{ route('admin.dashboard') }}" class="text-2xl font-extrabold text-sheinPink tracking-widest">
                لوحة الإدارة
            </a>
            <button type="button" data-admin-sidebar-close class="lg:hidden absolute left-4 text-gray-500 hover:text-sheinPink" aria-label="إغلاق">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <!-- روابط القائمة -->
        <nav class="flex-grow p-4 space-y-1 overflow-y-auto scrollbar-hide">
            <a href="{{ route('admin.dashboard') }}" class="modern-admin-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-chart-pie w-5 text-center"></i> الإحصائيات
            </a>
            <a href="{{ route('admin.products.index') }}" class="modern-admin-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                <i class="fa-solid fa-box-open w-5 text-center"></i> المنتجات
            </a>
            <a href="{{ route('admin.orders.index') }}" class="modern-admin-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                <i class="fa-solid fa-shopping-bag w-5 text-center"></i> الطلبات
            </a>
            <a href="{{ route('admin.categories.index') }}" class="modern-admin-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                <i class="fa-solid fa-tags w-5 text-center"></i> التصنيفات
            </a>
            <a href="{{ route('admin.coupons.index') }}" class="modern-admin-link {{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}">
                <i class="fa-solid fa-ticket w-5 text-center"></i> الكوبونات
            </a>
            <a href="{{ route('admin.shipping.index') }}" class="modern-admin-link {{ request()->routeIs('admin.shipping.*') ? 'active' : '' }}">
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
    <div data-admin-sidebar-backdrop hidden class="fixed inset-0 bg-black/50 z-40 lg:hidden"></div>

    <!-- المحتوى الرئيسي -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <!-- الشريط العلوي (Topbar) -->
        <header class="bg-white/95 dark:bg-[#1d1d1f]/95 backdrop-blur-xl shadow-sm border-b border-gray-200/70 dark:border-white/10 h-16 flex items-center justify-between px-4 lg:px-8">
            <button type="button" data-admin-sidebar-open class="lg:hidden w-10 h-10 flex items-center justify-center text-gray-500 hover:text-sheinPink" aria-label="فتح قائمة الإدارة">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>

            <div class="hidden lg:block"></div>

            <!-- أدوات المستخدم -->
            <div class="flex items-center gap-4">
                <button type="button" data-theme-toggle class="w-10 h-10 rounded-full flex items-center justify-center hover:bg-gray-100 dark:hover:bg-gray-700 transition" aria-label="تغيير المظهر">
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
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-[#f4f5f7] dark:bg-sheinDark p-4 lg:p-8">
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

</body>
</html>