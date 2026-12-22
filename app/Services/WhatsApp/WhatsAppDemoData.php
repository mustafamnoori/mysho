<?php

namespace App\Services\WhatsApp;

use App\Models\MailSetting;
use App\Models\WhatsAppTemplate;

/**
 * بيانات وهمية لمعاينة رسائل واتساب وإرسال نسخة تجريبية.
 */
class WhatsAppDemoData
{
    /**
     * @return array<string, string>
     */
    public static function variables(string $key): array
    {
        $store = MailSetting::branding()['store_name'];

        $variables = [
            'welcome' => [
                'name' => 'عميل تجريبي',
                'store_name' => $store,
            ],
            'order_placed' => [
                'name' => 'عميل تجريبي',
                'order_number' => 'ORD-DEMO-1001',
                'total' => '10,500 د.ع',
                'track_url' => url('/my-orders/1001/track'),
                'store_name' => $store,
            ],
            'order_status' => [
                'name' => 'عميل تجريبي',
                'order_number' => 'ORD-DEMO-1001',
                'status' => 'تم الشحن',
                'note' => 'سيصلك المندوب غداً بين 10 صباحاً و2 ظهراً.',
                'track_url' => url('/my-orders/1001/track'),
                'store_name' => $store,
            ],
            'admin_new_order' => [
                'order_number' => 'ORD-DEMO-1001',
                'total' => '10,500 د.ع',
                'customer' => 'عميل تجريبي',
                'store_name' => $store,
            ],
            'admin_low_stock' => [
                'product' => 'حقيبة جلدية أنيقة',
                'stock' => '2',
                'threshold' => '5',
                'store_name' => $store,
            ],
            'admin_contact_message' => [
                'name' => 'عميل تجريبي',
                'email' => 'demo@example.com',
                'phone' => '07701234567',
                'subject' => 'استفسار عن طلب',
                'message' => 'مرحباً، أريد الاستفسار عن حالة طلبي الأخير وموعد توصيله.',
                'store_name' => $store,
            ],
        ];

        return $variables[$key] ?? ['store_name' => $store];
    }

    /**
     * @return array{body: string, params: array<int, string>}|null
     */
    public static function preview(string $key): ?array
    {
        $template = WhatsAppTemplate::for($key);

        if (! $template) {
            return null;
        }

        $variables = self::variables($key);

        return [
            'body' => \App\Services\EmailTemplateRenderer::plain($template->body, $variables),
            'params' => array_values(array_map(
                fn ($name) => (string) ($variables[$name] ?? ''),
                $template->params ?: [],
            )),
        ];
    }
}
