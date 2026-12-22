<?php

namespace App\Providers;

use App\Mail\PasswordResetMail;
use App\Models\ContactMessage;
use App\Models\ContentPage;
use App\Models\Order;
use App\Models\Product;
use App\Models\SeoSetting;
use App\Models\WhatsAppSetting;
use App\Services\SeoService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // استخدام قالب إعادة تعيين كلمة المرور القابل للتعديل من لوحة الإدارة
        // بدل رسالة Laravel الإنجليزية الافتراضية.
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new PasswordResetMail(
                $notifiable,
                $url,
                (int) config('auth.passwords.users.expire', 60),
            ))->to($notifiable->getEmailForPasswordReset());
        });

        // بيانات SEO الافتراضية للصفحات العامة (السلة، الحساب، المفضلة...) مع الحفاظ على عنوان الصفحة إن وُجد.
        View::composer('layouts.store', function ($view) {
            if (array_key_exists('seo', $view->getData()) && is_array($view->getData()['seo'])) {
                return;
            }

            $seo = app(SeoService::class)->forDefaults();
            $seo['title'] = null;

            $view->with('seo', $seo);
        });

        // روابط الصفحات الهامة في فوتر المتجر + بيانات التواصل المعروضة فيه.
        View::composer('layouts.store', function ($view) {
            $view->with([
                'footerPages' => ContentPage::query()
                    ->footer()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get(),
                'storeContact' => SeoSetting::current(),
            ]);
        });

        View::composer('layouts.admin', function ($view) {
            if (array_key_exists('seo', $view->getData()) && is_array($view->getData()['seo'])) {
                return;
            }

            $seo = app(SeoService::class)->forDefaults();
            $seo['title'] = null;

            $view->with('seo', $seo);
        });

        // إشعارات لوحة التحكم: الطلبات غير المقروءة + المنتجات منخفضة المخزون
        View::composer('layouts.admin', function ($view) {
            $threshold = WhatsAppSetting::current()?->threshold() ?? 5;
            $lowStockQuery = Product::query()->where('stock', '<=', $threshold);

            $view->with([
                'adminUnreadOrdersCount' => Order::query()->whereNull('admin_read_at')->count(),
                'adminUnreadMessagesCount' => ContactMessage::query()->where('is_read', false)->count(),
                'adminLowStockThreshold' => $threshold,
                'adminLowStockCount' => (clone $lowStockQuery)->count(),
                'adminLowStockPreview' => (clone $lowStockQuery)
                    ->orderBy('stock', 'asc')
                    ->orderBy('name')
                    ->take(5)
                    ->get(),
            ]);
        });
    }
}
