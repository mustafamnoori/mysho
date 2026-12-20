{{-- تبويبات موحّدة لصفحات إعدادات الإشعارات (بريد + واتساب) --}}
<nav class="mb-4 flex flex-wrap items-center gap-2 rounded-2xl border border-gray-100 bg-white p-1.5 shadow-sm dark:border-gray-700 dark:bg-gray-800" aria-label="قنوات الإشعارات">
    <a href="{{ route('admin.settings.mail') }}"
       class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition sm:flex-none {{ request()->routeIs('admin.settings.mail*') ? 'bg-sheinPink text-white shadow' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700' }}">
        <i class="fa-solid fa-envelope"></i> البريد الإلكتروني
    </a>
    <a href="{{ route('admin.settings.whatsapp') }}"
       class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition sm:flex-none {{ request()->routeIs('admin.settings.whatsapp*') ? 'bg-[#25d366] text-white shadow' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700' }}">
        <i class="fa-brands fa-whatsapp text-base"></i> واتساب
    </a>
</nav>
