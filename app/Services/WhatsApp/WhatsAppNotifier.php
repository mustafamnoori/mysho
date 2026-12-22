<?php

namespace App\Services\WhatsApp;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppTemplate;
use App\Services\EmailTemplateRenderer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * نقطة إرسال واتساب الوحيدة. أي فشل يُسجَّل ولا يُفشل الطلب أو التسجيل.
 */
class WhatsAppNotifier
{
    public function __construct(private WhatsAppManager $manager)
    {
    }

    public function welcome(User $user): void
    {
        if (! $user->whatsapp_opt_in_at || blank($user->phone)) {
            return;
        }

        $this->send('welcome', $user->phone, [
            'name' => $user->name,
            'store_name' => $this->storeName(),
        ]);
    }

    public function orderPlaced(Order $order): void
    {
        if (! $order->whatsapp_opt_in) {
            return;
        }

        $this->send('order_placed', $this->orderPhone($order), [
            'name' => $this->customerName($order),
            'order_number' => $order->order_number,
            'total' => $this->money($order->total),
            'track_url' => route('customer.orders.track', $order->id),
            'store_name' => $this->storeName(),
        ], $order);
    }

    public function orderStatusChanged(Order $order, ?string $note = null): void
    {
        if (! $order->whatsapp_opt_in) {
            return;
        }

        $this->send('order_status', $this->orderPhone($order), [
            'name' => $this->customerName($order),
            'order_number' => $order->order_number,
            'status' => $order->status_label,
            'note' => filled($note) ? $note : 'لا توجد ملاحظة إضافية.',
            'track_url' => route('customer.orders.track', $order->id),
            'store_name' => $this->storeName(),
        ], $order);
    }

    public function adminNewOrder(Order $order): void
    {
        $setting = $this->manager->setting();

        if (! $setting || blank($setting->admin_phone)) {
            return;
        }

        $this->send('admin_new_order', $setting->admin_phone, [
            'order_number' => $order->order_number,
            'total' => $this->money($order->total),
            'customer' => $this->customerName($order),
            'store_name' => $this->storeName(),
        ], $order);
    }

    /**
     * ينبّه المدير مرة واحدة عند نزول المخزون إلى الحدّ أو أقل.
     */
    public function adminLowStock(Product $product): bool
    {
        $setting = $this->manager->setting();

        if (! $setting || ! $setting->is_enabled || blank($setting->admin_phone)) {
            return false;
        }

        $threshold = $setting->threshold();
        $stock = (int) $product->stock;

        if ($stock > $threshold) {
            if ($product->low_stock_notified_at !== null) {
                $product->forceFill(['low_stock_notified_at' => null])->save();
            }

            return false;
        }

        if ($product->low_stock_notified_at !== null) {
            return false;
        }

        $sent = $this->send('admin_low_stock', $setting->admin_phone, [
            'product' => $product->name,
            'stock' => (string) $stock,
            'threshold' => (string) $threshold,
            'store_name' => $this->storeName(),
        ]);

        if ($sent) {
            $product->forceFill(['low_stock_notified_at' => now()])->save();
        }

        return $sent;
    }

    /**
     * تنبيه المدير على واتساب عند وصول رسالة جديدة من صفحة «اتصل بنا».
     */
    public function adminContactMessage(ContactMessage $message): void
    {
        $setting = $this->manager->setting();

        if (! $setting || blank($setting->admin_phone)) {
            return;
        }

        $this->send('admin_contact_message', $setting->admin_phone, [
            'name' => $message->name,
            'email' => $message->email,
            'phone' => $message->phone ?: '—',
            'subject' => $message->subject,
            'message' => Str::limit((string) $message->message, 700),
            'store_name' => $this->storeName(),
        ]);
    }

    /**
     * فحص كل منتجات طلب جديد وإرسال تنبيهات المخزون المنخفض.
     */
    public function lowStockForOrder(Order $order): void
    {
        $ids = $order->items()->pluck('product_id')->unique()->filter()->all();

        foreach ($ids as $id) {
            $product = Product::withTrashed()->find($id);

            if ($product) {
                $this->adminLowStock($product);
            }
        }
    }

    /**
     * إرسال رسالة تجريبية من الإدارة. يرمي استثناءً بالخطأ ليُعرض للمشرف.
     */
    public function sendTest(string $rawPhone): string
    {
        return $this->sendDemo('welcome', $rawPhone);
    }

    /**
     * إرسال قالب ببيانات وهمية إلى رقم محدّد (زر «نسخة تجريبية» في محرر القالب).
     */
    public function sendDemo(string $key, string $rawPhone): string
    {
        $setting = $this->manager->setting();

        if (! $setting) {
            throw new RuntimeException('لم تُحفظ إعدادات واتساب بعد.');
        }

        if (! $setting->is_enabled) {
            throw new RuntimeException('فعّل إرسال واتساب أولاً ثم أعد المحاولة.');
        }

        $template = WhatsAppTemplate::for($key);

        if (! $template) {
            throw new RuntimeException('قالب غير معروف.');
        }

        $to = PhoneNormalizer::normalize($rawPhone, $setting->countryCode());

        if (! $to) {
            throw new RuntimeException('رقم الهاتف غير صالح. استخدم صيغة مثل 07701234567.');
        }

        $variables = WhatsAppDemoData::variables($key);
        $body = EmailTemplateRenderer::plain($template->body, $variables);
        $params = $this->paramsFor($template, $variables);

        if ($params === []) {
            $params = ['عميل تجريبي'];
        }

        $this->attempt(
            $setting,
            $to,
            'test',
            $template->template_name,
            $params,
            $body,
            $variables,
            null,
        );

        return $to;
    }

    public function resend(WhatsAppMessage $message): bool
    {
        $setting = $this->manager->setting();
        $key = (string) $message->template_key;

        if (! $setting || ! $setting->is_enabled || ! isset(WhatsAppTemplate::definitions()[$key])) {
            return false;
        }

        $template = WhatsAppTemplate::for($key);
        $variables = $message->variables ?: [];
        $body = EmailTemplateRenderer::plain($template?->body, $variables);
        $params = $template ? $this->paramsFor($template, $variables) : [];

        try {
            $this->attempt(
                $setting,
                $message->recipient,
                $key,
                $template?->template_name,
                $params,
                $body,
                $variables,
                $message->order_id ? Order::find($message->order_id) : null,
            );

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function send(string $key, ?string $phone, array $variables, ?Order $order = null): bool
    {
        $setting = $this->manager->setting();

        if (! $setting || ! $setting->is_enabled) {
            return false;
        }

        $template = WhatsAppTemplate::for($key);

        if (! $template || $template->is_enabled === false) {
            return false;
        }

        $to = PhoneNormalizer::normalize($phone, $setting->countryCode());

        if (! $to) {
            return false;
        }

        $body = EmailTemplateRenderer::plain($template->body, $variables);
        $params = $this->paramsFor($template, $variables);

        try {
            $this->attempt($setting, $to, $key, $template->template_name, $params, $body, $variables, $order);

            return true;
        } catch (Throwable $e) {
            Log::warning('تعذّر إرسال واتساب ' . $key . ': ' . $e->getMessage(), [
                'order_id' => $order?->id,
            ]);

            return false;
        }
    }

    /**
     * @param  array<int, string>  $params
     * @param  array<string, mixed>  $variables
     */
    private function attempt(
        WhatsAppSetting $setting,
        string $to,
        string $key,
        ?string $templateName,
        array $params,
        string $body,
        array $variables,
        ?Order $order,
    ): void {
        try {
            $this->manager->gatewayFor($setting)->send(
                $to,
                $templateName,
                $params,
                $body,
                'ar',
            );
        } catch (Throwable $e) {
            $this->record($setting, $key, $to, $body, $variables, $order, 'failed', $e->getMessage());

            throw $e;
        }

        $this->record($setting, $key, $to, $body, $variables, $order, 'sent', null);
    }

    /**
     * @param  array<string, mixed>  $variables
     */
    private function record(
        WhatsAppSetting $setting,
        string $key,
        string $to,
        string $body,
        array $variables,
        ?Order $order,
        string $status,
        ?string $error,
    ): void {
        try {
            WhatsAppMessage::create([
                'provider' => $setting->provider,
                'template_key' => $key,
                'recipient' => $to,
                'status' => $status,
                'body' => mb_substr($body, 0, 4000),
                'variables' => $variables,
                'error' => $error ? mb_substr($error, 0, 500) : null,
                'order_id' => $order?->id,
            ]);
        } catch (Throwable) {
            // سجل الرسائل ليس حرجاً؛ لا نُفشل الإرسال بسببه.
        }
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<int, string>
     */
    private function paramsFor(WhatsAppTemplate $template, array $variables): array
    {
        return array_map(
            fn ($name) => (string) ($variables[$name] ?? ''),
            array_values($template->params ?: []),
        );
    }

    private function storeName(): string
    {
        return WhatsAppSetting::branding()['store_name'];
    }

    private function orderPhone(Order $order): ?string
    {
        return $order->shipping_address['phone'] ?? null;
    }

    private function customerName(Order $order): string
    {
        return $order->shipping_address['name']
            ?? $order->user?->name
            ?? 'عزيزنا العميل';
    }

    private function money($value): string
    {
        return number_format((float) $value, 0) . ' د.ع';
    }
}
