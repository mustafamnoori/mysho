<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\AdminActivityLogController;
use App\Http\Controllers\AdminContactMessageController;
use App\Http\Controllers\AdminFaqController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminPageController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminBannerController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminEmailTemplatesController;
use App\Http\Controllers\AdminGiftCardController;
use App\Http\Controllers\AdminLoyaltyController;
use App\Http\Controllers\AdminMailSettingsController;
use App\Http\Controllers\AdminReferralController;
use App\Http\Controllers\AdminSeoController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\GiftCardController;
use App\Http\Controllers\AdminCouponController;
use App\Http\Controllers\AdminShippingController;
use App\Http\Controllers\AdminWhatsAppController;
use App\Http\Controllers\AdminWhatsAppTemplatesController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\OrderInvoiceController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('products.index');
});

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

// برنامج الإحالة: رابط الدعوة القصير لكل عميل
Route::get('/r/{code}', [ReferralController::class, 'join'])->name('referrals.join');

Route::post('/products/{product}/reviews', [ReviewController::class, 'store'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('reviews.store');
Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])
    ->middleware('auth')
    ->name('reviews.destroy');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/apply-coupon', [CartController::class, 'applyCoupon'])->middleware('throttle:15,1')->name('cart.applyCoupon');
Route::post('/cart/remove-coupon', [CartController::class, 'removeCoupon'])->name('cart.removeCoupon');
Route::post('/cart/apply-gift-card', [CartController::class, 'applyGiftCard'])->middleware('throttle:15,1')->name('cart.applyGiftCard');
Route::post('/cart/remove-gift-card', [CartController::class, 'removeGiftCard'])->name('cart.removeGiftCard');

Route::middleware('auth')->group(function () {
    // مسارات المفضلة
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

    // لوحة الإحصائيات للمشرف فقط؛ العميل يُحوَّل للمتجر
    Route::get('/dashboard', function () {
        return auth()->user()->role === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('products.index');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/my-orders', [CustomerOrderController::class, 'index'])->name('customer.orders.index');
    Route::get('/my-orders/{id}', [CustomerOrderController::class, 'show'])->name('customer.orders.show');
    Route::get('/my-orders/{id}/track', [CustomerOrderController::class, 'track'])->name('customer.orders.track');

    // نقاط الولاء للعميل
    Route::get('/my-points', [LoyaltyController::class, 'index'])->name('loyalty.index');

    // برنامج الإحالة: رابط العميل الخاص ومتابعة الإحالات
    Route::get('/my-referrals', [ReferralController::class, 'index'])->name('referrals.index');

    // بطاقات الهدايا: شراء رصيد وإرساله كهدية ومتابعة البطاقات
    Route::get('/my-gift-cards', [GiftCardController::class, 'index'])->name('gift-cards.index');
    Route::post('/my-gift-cards', [GiftCardController::class, 'store'])->middleware('throttle:15,1')->name('gift-cards.store');

    // دفتر العناوين
    Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
    Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::put('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::patch('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.default');

    // الفاتورة القابلة للطباعة (PDF)
    Route::get('/orders/{order}/invoice', [OrderInvoiceController::class, 'show'])->name('orders.invoice');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');

    Route::middleware(['admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/products', [ProductController::class, 'adminIndex'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::post('/orders/mark-all-read', [AdminOrderController::class, 'markAllRead'])->name('orders.markAllRead');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');

        // سجل النشاطات: من عدّل أو حذف ماذا
        Route::get('/activity-log', [AdminActivityLogController::class, 'index'])->name('activity.index');

        // التقارير: تصدير الطلبات والمنتجات إلى Excel/PDF
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/orders/export/{format}', [AdminReportController::class, 'exportOrders'])
            ->whereIn('format', ['xlsx', 'pdf'])
            ->name('reports.orders.export');
        Route::get('/reports/products/export/{format}', [AdminReportController::class, 'exportProducts'])
            ->whereIn('format', ['xlsx', 'pdf'])
            ->name('reports.products.export');
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.updateStatus');
        Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');

        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [AdminCategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [AdminCategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        // بانرات الصفحة الرئيسية (السلايدر)
        Route::get('/banners', [AdminBannerController::class, 'index'])->name('banners.index');
        Route::get('/banners/create', [AdminBannerController::class, 'create'])->name('banners.create');
        Route::post('/banners', [AdminBannerController::class, 'store'])->name('banners.store');
        Route::get('/banners/{banner}/edit', [AdminBannerController::class, 'edit'])->name('banners.edit');
        Route::put('/banners/{banner}', [AdminBannerController::class, 'update'])->name('banners.update');
        Route::patch('/banners/{banner}/toggle', [AdminBannerController::class, 'toggle'])->name('banners.toggle');
        Route::delete('/banners/{banner}', [AdminBannerController::class, 'destroy'])->name('banners.destroy');

        // مسارات الكوبونات
        Route::get('/coupons', [AdminCouponController::class, 'index'])->name('coupons.index');
        Route::get('/coupons/create', [AdminCouponController::class, 'create'])->name('coupons.create');
        Route::post('/coupons', [AdminCouponController::class, 'store'])->name('coupons.store');
        Route::get('/coupons/{coupon}', [AdminCouponController::class, 'show'])->name('coupons.show');
        Route::get('/coupons/{coupon}/edit', [AdminCouponController::class, 'edit'])->name('coupons.edit');
        Route::put('/coupons/{coupon}', [AdminCouponController::class, 'update'])->name('coupons.update');
        Route::patch('/coupons/{coupon}/toggle', [AdminCouponController::class, 'toggle'])->name('coupons.toggle');
        Route::delete('/coupons/{coupon}', [AdminCouponController::class, 'destroy'])->name('coupons.destroy');

        // نظام النقاط والولاء: الإعدادات وأرصدة العملاء
        Route::get('/loyalty', [AdminLoyaltyController::class, 'index'])->name('loyalty.index');
        Route::put('/loyalty/settings', [AdminLoyaltyController::class, 'updateSettings'])->name('loyalty.settings.update');
        Route::patch('/loyalty/toggle', [AdminLoyaltyController::class, 'toggleSettings'])->name('loyalty.toggle');
        Route::delete('/loyalty/settings', [AdminLoyaltyController::class, 'resetSettings'])->name('loyalty.settings.reset');
        Route::post('/loyalty/customers/{user}/points', [AdminLoyaltyController::class, 'adjustPoints'])->name('loyalty.points.adjust');

        // برنامج الإحالة: الإعدادات ومتابعة الإحالات والمكافآت
        Route::get('/referrals', [AdminReferralController::class, 'index'])->name('referrals.index');
        Route::put('/referrals/settings', [AdminReferralController::class, 'updateSettings'])->name('referrals.settings.update');
        Route::delete('/referrals/settings', [AdminReferralController::class, 'resetSettings'])->name('referrals.settings.reset');

        // بطاقات الهدايا: الإعدادات ومتابعة البطاقات والأرصدة
        Route::get('/gift-cards', [AdminGiftCardController::class, 'index'])->name('gift-cards.index');
        Route::put('/gift-cards/settings', [AdminGiftCardController::class, 'updateSettings'])->name('gift-cards.settings.update');
        Route::patch('/gift-cards/settings/toggle', [AdminGiftCardController::class, 'toggleSettings'])->name('gift-cards.settings.toggle');
        Route::delete('/gift-cards/settings', [AdminGiftCardController::class, 'resetSettings'])->name('gift-cards.settings.reset');
        Route::patch('/gift-cards/{giftCard}/toggle', [AdminGiftCardController::class, 'toggleStatus'])->name('gift-cards.toggle');
        Route::post('/gift-cards/{giftCard}/adjust', [AdminGiftCardController::class, 'adjustBalance'])->name('gift-cards.adjust');

        // مسارات أسعار التوصيل حسب المحافظة
        Route::get('/shipping', [AdminShippingController::class, 'index'])->name('shipping.index');

        // تحسين محركات البحث (SEO): الإعدادات العامة والوصف وصورة المشاركة
        Route::get('/settings/seo', [AdminSeoController::class, 'index'])->name('settings.seo');
        Route::put('/settings/seo', [AdminSeoController::class, 'update'])->name('settings.seo.update');
        Route::delete('/settings/seo', [AdminSeoController::class, 'reset'])->name('settings.seo.reset');

        // البريد الإلكتروني: إعدادات الإرسال والقوالب
        Route::get('/settings/mail', [AdminMailSettingsController::class, 'index'])->name('settings.mail');
        Route::put('/settings/mail', [AdminMailSettingsController::class, 'update'])->name('settings.mail.update');
        Route::delete('/settings/mail', [AdminMailSettingsController::class, 'reset'])->name('settings.mail.reset');
        Route::post('/settings/mail/test', [AdminMailSettingsController::class, 'sendTest'])->name('settings.mail.test');

        Route::get('/settings/mail/templates/{key}', [AdminEmailTemplatesController::class, 'edit'])->name('settings.mail.templates.edit');
        Route::put('/settings/mail/templates/{key}', [AdminEmailTemplatesController::class, 'update'])->name('settings.mail.templates.update');
        Route::delete('/settings/mail/templates/{key}', [AdminEmailTemplatesController::class, 'reset'])->name('settings.mail.templates.reset');
        Route::get('/settings/mail/templates/{key}/preview', [AdminEmailTemplatesController::class, 'preview'])->name('settings.mail.templates.preview');
        Route::post('/settings/mail/templates/{key}/test', [AdminEmailTemplatesController::class, 'sendTest'])->name('settings.mail.templates.test');

        // واتساب: نفس بنية إعدادات البريد (إعدادات، قوالب، سجل إرسال)
        Route::get('/settings/whatsapp', [AdminWhatsAppController::class, 'index'])->name('settings.whatsapp');
        Route::put('/settings/whatsapp', [AdminWhatsAppController::class, 'update'])->name('settings.whatsapp.update');
        Route::delete('/settings/whatsapp', [AdminWhatsAppController::class, 'reset'])->name('settings.whatsapp.reset');
        Route::post('/settings/whatsapp/test', [AdminWhatsAppController::class, 'sendTest'])->name('settings.whatsapp.test');
        Route::post('/settings/whatsapp/messages/{message}/resend', [AdminWhatsAppController::class, 'resend'])->name('settings.whatsapp.messages.resend');

        Route::get('/settings/whatsapp/templates/{key}', [AdminWhatsAppTemplatesController::class, 'edit'])->name('settings.whatsapp.templates.edit');
        Route::put('/settings/whatsapp/templates/{key}', [AdminWhatsAppTemplatesController::class, 'update'])->name('settings.whatsapp.templates.update');
        Route::delete('/settings/whatsapp/templates/{key}', [AdminWhatsAppTemplatesController::class, 'reset'])->name('settings.whatsapp.templates.reset');
        Route::get('/settings/whatsapp/templates/{key}/preview', [AdminWhatsAppTemplatesController::class, 'preview'])->name('settings.whatsapp.templates.preview');
        Route::post('/settings/whatsapp/templates/{key}/test', [AdminWhatsAppTemplatesController::class, 'sendTest'])->name('settings.whatsapp.templates.test');

        Route::post('/shipping', [AdminShippingController::class, 'store'])->name('shipping.store');
        Route::patch('/shipping/{shippingZone}', [AdminShippingController::class, 'update'])->name('shipping.update');
        Route::delete('/shipping/{shippingZone}', [AdminShippingController::class, 'destroy'])->name('shipping.destroy');

        // صفحات المحتوى (من نحن، السياسات، دليل المقاسات...)
        Route::get('/pages', [AdminPageController::class, 'index'])->name('pages.index');
        Route::get('/pages/create', [AdminPageController::class, 'create'])->name('pages.create');
        Route::post('/pages', [AdminPageController::class, 'store'])->name('pages.store');
        Route::get('/pages/{page}/edit', [AdminPageController::class, 'edit'])->name('pages.edit');
        Route::put('/pages/{page}', [AdminPageController::class, 'update'])->name('pages.update');
        Route::delete('/pages/{page}', [AdminPageController::class, 'destroy'])->name('pages.destroy');

        // الأسئلة الشائعة
        Route::get('/faqs', [AdminFaqController::class, 'index'])->name('faqs.index');
        Route::get('/faqs/create', [AdminFaqController::class, 'create'])->name('faqs.create');
        Route::post('/faqs', [AdminFaqController::class, 'store'])->name('faqs.store');
        Route::get('/faqs/{faq}/edit', [AdminFaqController::class, 'edit'])->name('faqs.edit');
        Route::put('/faqs/{faq}', [AdminFaqController::class, 'update'])->name('faqs.update');
        Route::delete('/faqs/{faq}', [AdminFaqController::class, 'destroy'])->name('faqs.destroy');

        // صندوق رسائل التواصل
        Route::get('/messages', [AdminContactMessageController::class, 'index'])->name('messages.index');
        Route::post('/messages/mark-all-read', [AdminContactMessageController::class, 'markAllRead'])->name('messages.markAllRead');
        Route::get('/messages/{message}', [AdminContactMessageController::class, 'show'])->name('messages.show');
        Route::patch('/messages/{message}/read', [AdminContactMessageController::class, 'markRead'])->name('messages.read');
        Route::delete('/messages/{message}', [AdminContactMessageController::class, 'destroy'])->name('messages.destroy');
    });
});

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [RobotsController::class, 'index'])->name('robots');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

require __DIR__.'/auth.php';

// صفحات المحتوى بروابط نظيفة على الجذر (/about، /faq، /contact...) — بعد مسارات المصادقة لتجنب التعارض.
Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('pages.show');
