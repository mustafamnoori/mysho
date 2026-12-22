<!DOCTYPE html>
<html lang="ar" dir="rtl" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <x-seo-meta :seo="$seo ?? null" :fallback-title="trim((string) $__env->yieldContent('title')) ?: 'لوحة تحكم المتجر'" />
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
</head>
<body class="bg-sheinLight dark:bg-sheinDark font-sans text-gray-800 dark:text-gray-200 flex h-[100dvh] min-h-screen overflow-hidden transition-colors duration-300">

    <!-- القائمة الجانبية (Sidebar) -->
    <aside data-admin-sidebar class="modern-admin-sidebar fixed inset-y-0 right-0 z-50 w-[min(18rem,85vw)] border-l translate-x-full lg:translate-x-0 transform transition-transform duration-300 ease-in-out lg:w-64 lg:static lg:inset-auto flex flex-col shadow-2xl shadow-gray-900/5 lg:shadow-none">
        
        <!-- شعار اللوحة -->
        <div class="relative h-16 shrink-0 flex items-center justify-center border-b border-gray-200/70 dark:border-white/10">
            <a href="{{ route('admin.dashboard') }}" class="text-2xl font-extrabold text-sheinPink tracking-widest">
                لوحة الإدارة
            </a>
            <button type="button" data-admin-sidebar-close class="lg:hidden absolute left-4 text-gray-500 hover:text-sheinPink" aria-label="إغلاق">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        @php
            $adminUser = auth()->user();
        @endphp

        <!-- روابط القائمة -->
        <nav data-admin-sidebar-nav aria-label="قائمة لوحة التحكم" class="admin-sidebar-scroll flex-1 min-h-0 overflow-y-auto overscroll-contain p-4 space-y-1">
            <a href="{{ route('admin.dashboard') }}" class="modern-admin-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-chart-pie w-5 text-center"></i> الإحصائيات
            </a>

            @if($adminUser->hasAnyPermission(['orders.view', 'reports.view', 'activity.view']))
                <p class="px-3 pb-1 pt-4 text-[11px] font-extrabold text-gray-400 dark:text-gray-500">الطلبات والتقارير</p>
                @if($adminUser->hasPermission('orders.view'))
                    <a href="{{ route('admin.orders.index') }}" class="modern-admin-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-shopping-bag w-5 text-center"></i> الطلبات
                        @if($adminUnreadOrdersCount > 0)
                            <span data-unread-orders-badge class="ms-auto inline-flex items-center gap-1 rounded-full bg-red-500 px-2 py-0.5 text-[11px] font-extrabold text-white shadow-sm ring-2 ring-white/80 dark:ring-gray-900" title="طلبات جديدة غير مقروءة">
                                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                {{ $adminUnreadOrdersCount }}
                            </span>
                        @endif
                    </a>
                @endif
                @if($adminUser->hasPermission('activity.view'))
                    <a href="{{ route('admin.activity.index') }}" class="modern-admin-link {{ request()->routeIs('admin.activity.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i> سجل النشاطات
                    </a>
                @endif
                @if($adminUser->hasPermission('reports.view'))
                    <a href="{{ route('admin.reports.index') }}" class="modern-admin-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-file-export w-5 text-center"></i> التقارير والتصدير
                    </a>
                @endif
            @endif

            @if($adminUser->hasAnyPermission(['products.view', 'categories.view', 'shipping.view']))
                <p class="px-3 pb-1 pt-4 text-[11px] font-extrabold text-gray-400 dark:text-gray-500">المنتجات والمخزون</p>
                @if($adminUser->hasPermission('products.view'))
                    <a href="{{ route('admin.products.index') }}" class="modern-admin-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-box-open w-5 text-center"></i> المنتجات
                        @if($adminLowStockCount > 0)
                            <span data-low-stock-badge class="ms-auto inline-flex items-center gap-1 rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-extrabold text-amber-950 shadow-sm" title="منتجات منخفضة المخزون">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-900"></span>
                                {{ $adminLowStockCount }}
                            </span>
                        @endif
                    </a>
                @endif
                @if($adminUser->hasPermission('categories.view'))
                    <a href="{{ route('admin.categories.index') }}" class="modern-admin-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-tags w-5 text-center"></i> التصنيفات
                    </a>
                @endif
                @if($adminUser->hasPermission('shipping.view'))
                    <a href="{{ route('admin.shipping.index') }}" class="modern-admin-link {{ request()->routeIs('admin.shipping.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-truck-fast w-5 text-center"></i> أسعار التوصيل
                    </a>
                @endif
            @endif

            @if($adminUser->hasAnyPermission(['coupons.view', 'loyalty.view', 'referrals.view', 'gift_cards.view']))
                <p class="px-3 pb-1 pt-4 text-[11px] font-extrabold text-gray-400 dark:text-gray-500">التسويق والعروض</p>
                @if($adminUser->hasPermission('coupons.view'))
                    <a href="{{ route('admin.coupons.index') }}" class="modern-admin-link {{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-ticket w-5 text-center"></i> الكوبونات
                    </a>
                @endif
                @if($adminUser->hasPermission('loyalty.view'))
                    <a href="{{ route('admin.loyalty.index') }}" class="modern-admin-link {{ request()->routeIs('admin.loyalty.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-coins w-5 text-center"></i> نقاط الولاء
                    </a>
                @endif
                @if($adminUser->hasPermission('referrals.view'))
                    <a href="{{ route('admin.referrals.index') }}" class="modern-admin-link {{ request()->routeIs('admin.referrals.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-user-plus w-5 text-center"></i> برنامج الإحالة
                    </a>
                @endif
                @if($adminUser->hasPermission('gift_cards.view'))
                    <a href="{{ route('admin.gift-cards.index') }}" class="modern-admin-link {{ request()->routeIs('admin.gift-cards.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-gift w-5 text-center"></i> بطاقات الهدايا
                    </a>
                @endif
            @endif

            @if($adminUser->hasAnyPermission(['banners.view', 'pages.view', 'faqs.view', 'messages.view', 'seo.view', 'notifications.view']))
                <p class="px-3 pb-1 pt-4 text-[11px] font-extrabold text-gray-400 dark:text-gray-500">المحتوى والإعدادات</p>
                @if($adminUser->hasPermission('banners.view'))
                    <a href="{{ route('admin.banners.index') }}" class="modern-admin-link {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-image w-5 text-center"></i> البانرات
                    </a>
                @endif
                @if($adminUser->hasPermission('pages.view'))
                    <a href="{{ route('admin.pages.index') }}" class="modern-admin-link {{ request()->routeIs('admin.pages.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-file-lines w-5 text-center"></i> صفحات المحتوى
                    </a>
                @endif
                @if($adminUser->hasPermission('faqs.view'))
                    <a href="{{ route('admin.faqs.index') }}" class="modern-admin-link {{ request()->routeIs('admin.faqs.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-circle-question w-5 text-center"></i> الأسئلة الشائعة
                    </a>
                @endif
                @if($adminUser->hasPermission('messages.view'))
                    <a href="{{ route('admin.messages.index') }}" class="modern-admin-link {{ request()->routeIs('admin.messages.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-envelope-open-text w-5 text-center"></i> رسائل التواصل
                        @if(($adminUnreadMessagesCount ?? 0) > 0)
                            <span class="ms-auto inline-flex items-center gap-1 rounded-full bg-sky-500 px-2 py-0.5 text-[11px] font-extrabold text-white shadow-sm" title="رسائل تواصل غير مقروءة">
                                {{ $adminUnreadMessagesCount }}
                            </span>
                        @endif
                    </a>
                @endif
                @if($adminUser->hasPermission('seo.view'))
                    <a href="{{ route('admin.settings.seo') }}" class="modern-admin-link {{ request()->routeIs('admin.settings.seo*') ? 'active' : '' }}">
                        <i class="fa-solid fa-magnifying-glass-chart w-5 text-center"></i> تحسين محركات البحث
                    </a>
                @endif
                @if($adminUser->hasPermission('notifications.view'))
                    <a href="{{ route('admin.settings.mail') }}" class="modern-admin-link {{ request()->routeIs('admin.settings.mail*') || request()->routeIs('admin.settings.whatsapp*') ? 'active' : '' }}">
                        <i class="fa-solid fa-bell w-5 text-center"></i> إعدادات الإشعارات
                    </a>
                @endif
            @endif

            @if($adminUser->hasAnyPermission(['staff.view', 'roles.view']))
                <p class="px-3 pb-1 pt-4 text-[11px] font-extrabold text-gray-400 dark:text-gray-500">إدارة اللوحة</p>
                @if($adminUser->hasPermission('staff.view'))
                    <a href="{{ route('admin.staff.index') }}" class="modern-admin-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-user-tie w-5 text-center"></i> الموظفون
                    </a>
                @endif
                @if($adminUser->hasPermission('roles.view'))
                    <a href="{{ route('admin.roles.index') }}" class="modern-admin-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-user-shield w-5 text-center"></i> الأدوار والصلاحيات
                    </a>
                @endif
            @endif
        </nav>

        <!-- زر العودة للمتجر -->
        <div class="shrink-0 p-4 border-t border-gray-200 dark:border-gray-700">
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
                @php
                    $adminNotificationsTotal = $adminUnreadOrdersCount + $adminLowStockCount + ($adminUnreadMessagesCount ?? 0);
                @endphp

                <!-- الإشعارات (طلبات غير مقروءة + مخزون منخفض) -->
                <details class="relative" data-admin-notifications>
                    <summary class="relative w-10 h-10 rounded-full flex items-center justify-center cursor-pointer list-none hover:bg-gray-100 dark:hover:bg-gray-700 transition [&::-webkit-details-marker]:hidden" aria-label="الإشعارات">
                        <i class="fa-regular fa-bell text-gray-600 dark:text-gray-300 text-lg"></i>
                        @if($adminNotificationsTotal > 0)
                            <span data-notifications-count class="absolute -top-0.5 -left-0.5 min-w-[1.15rem] h-[1.15rem] px-1 rounded-full bg-red-500 text-white text-[10px] font-extrabold flex items-center justify-center ring-2 ring-white dark:ring-[#1d1d1f]">
                                {{ $adminNotificationsTotal > 99 ? '99+' : $adminNotificationsTotal }}
                            </span>
                        @endif
                    </summary>

                    <div class="absolute left-0 top-full mt-2 w-80 max-w-[85vw] rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl z-50 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                            <p class="font-extrabold text-sm text-gray-900 dark:text-white">الإشعارات</p>
                            @if($adminNotificationsTotal > 0)
                                <span class="text-xs font-bold text-sheinPink">{{ $adminNotificationsTotal }} جديد</span>
                            @endif
                        </div>

                        @if($adminNotificationsTotal === 0)
                            <div class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                <i class="fa-regular fa-bell-slash text-2xl mb-2 block text-gray-300 dark:text-gray-600"></i>
                                لا توجد إشعارات جديدة حالياً.
                            </div>
                        @else
                            <div class="max-h-96 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700">
                                @if($adminUnreadOrdersCount > 0 && $adminUser->hasPermission('orders.view'))
                                    <a href="{{ route('admin.orders.index', ['unread' => 1]) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                                        <span class="w-9 h-9 rounded-xl bg-sheinPink/10 text-sheinPink flex items-center justify-center flex-shrink-0">
                                            <i class="fa-solid fa-bag-shopping"></i>
                                        </span>
                                        <span class="flex-1 min-w-0">
                                            <span class="block text-sm font-bold text-gray-900 dark:text-white">طلبات جديدة غير مقروءة</span>
                                            <span class="block text-xs text-gray-500 dark:text-gray-400">اضغط لعرض الطلبات التي لم تُقرأ بعد</span>
                                        </span>
                                        <span class="min-w-[1.5rem] h-6 px-1.5 rounded-full bg-sheinPink text-white text-xs font-extrabold flex items-center justify-center">{{ $adminUnreadOrdersCount }}</span>
                                    </a>
                                @endif

                                @if(($adminUnreadMessagesCount ?? 0) > 0 && $adminUser->hasPermission('messages.view'))
                                    <a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                                        <span class="w-9 h-9 rounded-xl bg-sky-100 text-sky-600 dark:bg-sky-900/30 dark:text-sky-400 flex items-center justify-center flex-shrink-0">
                                            <i class="fa-solid fa-envelope-open-text"></i>
                                        </span>
                                        <span class="flex-1 min-w-0">
                                            <span class="block text-sm font-bold text-gray-900 dark:text-white">رسائل تواصل غير مقروءة</span>
                                            <span class="block text-xs text-gray-500 dark:text-gray-400">اضغط لمراجعة رسائل صفحة اتصل بنا</span>
                                        </span>
                                        <span class="min-w-[1.5rem] h-6 px-1.5 rounded-full bg-sky-500 text-white text-xs font-extrabold flex items-center justify-center">{{ $adminUnreadMessagesCount }}</span>
                                    </a>
                                @endif

                                @if($adminLowStockCount > 0)
                                    <div class="px-4 py-3 bg-amber-50/70 dark:bg-amber-900/10">
                                        <a href="{{ route('admin.dashboard') }}#low-stock" class="flex items-center gap-3">
                                            <span class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center flex-shrink-0">
                                                <i class="fa-solid fa-triangle-exclamation"></i>
                                            </span>
                                            <span class="flex-1 min-w-0">
                                                <span class="block text-sm font-bold text-amber-800 dark:text-amber-300">منتجات منخفضة المخزون</span>
                                                <span class="block text-xs text-amber-700/80 dark:text-amber-400/80">الكمية {{ $adminLowStockThreshold }} أو أقل</span>
                                            </span>
                                            <span class="min-w-[1.5rem] h-6 px-1.5 rounded-full bg-amber-500 text-white text-xs font-extrabold flex items-center justify-center">{{ $adminLowStockCount }}</span>
                                        </a>
                                        <ul class="mt-2 space-y-1 pr-12">
                                            @foreach($adminLowStockPreview as $lowStockItem)
                                                <li>
                                                    <a href="{{ $adminUser->hasPermission('products.edit') ? route('admin.products.edit', $lowStockItem) : route('admin.products.index') }}" class="flex items-center justify-between gap-2 text-xs text-gray-700 dark:text-gray-300 hover:text-sheinPink transition">
                                                        <span class="truncate">{{ $lowStockItem->name }}</span>
                                                        <span class="flex-shrink-0 font-extrabold {{ (int) $lowStockItem->stock === 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }}">
                                                            {{ (int) $lowStockItem->stock === 0 ? 'نفدت الكمية' : 'متبقي ' . (int) $lowStockItem->stock }}
                                                        </span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </details>

                <button type="button" data-theme-toggle class="w-10 h-10 rounded-full flex items-center justify-center hover:bg-gray-100 dark:hover:bg-gray-700 transition" aria-label="تغيير المظهر">
                    <i class="fa-solid fa-moon text-gray-600 dark:hidden"></i>
                    <i class="fa-solid fa-sun text-yellow-400 hidden dark:block"></i>
                </button>

                <div class="flex items-center gap-3 border-r border-gray-200 dark:border-gray-700 pr-4">
                    <div class="text-left hidden md:block">
                        <p class="text-sm font-bold text-gray-800 dark:text-white">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->role_label }}</p>
                    </div>
                    <div class="w-10 h-10 rounded-full bg-sheinPink text-white flex items-center justify-center font-bold text-lg shadow-sm">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                </div>
            </div>
        </header>

        <!-- محتوى الصفحة -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-[#f4f5f7] dark:bg-sheinDark p-4 lg:p-8">
            @yield('content')
        </main>
    </div>

    <x-flash-messages />

</body>
</html>