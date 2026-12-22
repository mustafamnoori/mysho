<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppTemplate extends Model
{
    protected $table = 'whatsapp_templates';

    protected $fillable = [
        'key',
        'template_name',
        'language',
        'body',
        'params',
        'is_enabled',
    ];

    protected $casts = [
        'params' => 'array',
        'is_enabled' => 'boolean',
    ];

    /**
     * تعريف كل رسالة واتساب: التسمية، الجمهور، المتغيّرات، والنص الافتراضي.
     *
     * @return array<string, array{label: string, group: string, audience: string, can_disable: bool, template_name: string, placeholders: array<int, string>, params: array<int, string>, defaults: array<string, mixed>}>
     */
    public static function definitions(): array
    {
        return [
            'welcome' => [
                'label' => 'رسالة الترحيب',
                'group' => 'حساب العميل',
                'audience' => 'customer',
                'can_disable' => true,
                'template_name' => 'welcome_message',
                'placeholders' => ['name', 'store_name'],
                'params' => ['name'],
                'defaults' => [
                    'template_name' => 'welcome_message',
                    'language' => 'ar',
                    'body' => "أهلاً {{name}} 👋\nسعداء بانضمامك إلى {{store_name}}.\nتصفّح المنتجات واطلب بسهولة، ونحن هنا لأي استفسار.",
                    'params' => ['name'],
                    'is_enabled' => true,
                ],
            ],

            'order_placed' => [
                'label' => 'تأكيد الطلب',
                'group' => 'الطلبات',
                'audience' => 'customer',
                'can_disable' => true,
                'template_name' => 'order_placed',
                'placeholders' => ['name', 'order_number', 'total', 'track_url', 'store_name'],
                'params' => ['name', 'order_number', 'total'],
                'defaults' => [
                    'template_name' => 'order_placed',
                    'language' => 'ar',
                    'body' => "شكراً {{name}} 🎉\nتم استلام طلبك {{order_number}} بمبلغ {{total}}.\nسنبدأ بتجهيزه وسنخبرك عند الشحن.\nتتبّع الطلب: {{track_url}}",
                    'params' => ['name', 'order_number', 'total'],
                    'is_enabled' => true,
                ],
            ],

            'order_status' => [
                'label' => 'تحديث حالة الطلب',
                'group' => 'الطلبات',
                'audience' => 'customer',
                'can_disable' => true,
                'template_name' => 'order_status_update',
                'placeholders' => ['name', 'order_number', 'status', 'note', 'track_url', 'store_name'],
                'params' => ['name', 'order_number', 'status'],
                'defaults' => [
                    'template_name' => 'order_status_update',
                    'language' => 'ar',
                    'body' => "مرحباً {{name}} 👋\nحالة طلب {{order_number}} الآن: {{status}}.\n{{note}}\nتتبّع الطلب: {{track_url}}",
                    'params' => ['name', 'order_number', 'status'],
                    'is_enabled' => true,
                ],
            ],

            'admin_new_order' => [
                'label' => 'تنبيه طلب جديد (للمدير)',
                'group' => 'تنبيهات الإدارة',
                'audience' => 'admin',
                'can_disable' => true,
                'template_name' => 'admin_new_order',
                'placeholders' => ['order_number', 'total', 'customer', 'store_name'],
                'params' => ['order_number', 'total', 'customer'],
                'defaults' => [
                    'template_name' => 'admin_new_order',
                    'language' => 'ar',
                    'body' => "🛒 طلب جديد {{order_number}}\nالعميل: {{customer}}\nالإجمالي: {{total}}\nافتح لوحة الإدارة لمتابعة الطلب.",
                    'params' => ['order_number', 'total', 'customer'],
                    'is_enabled' => true,
                ],
            ],

            'admin_low_stock' => [
                'label' => 'تنبيه نفاد المخزون (للمدير)',
                'group' => 'تنبيهات الإدارة',
                'audience' => 'admin',
                'can_disable' => true,
                'template_name' => 'admin_low_stock',
                'placeholders' => ['product', 'stock', 'threshold', 'store_name'],
                'params' => ['product', 'stock'],
                'defaults' => [
                    'template_name' => 'admin_low_stock',
                    'language' => 'ar',
                    'body' => "⚠️ مخزون منخفض\nالمنتج: {{product}}\nالمتبقي: {{stock}} قطعة\nأعد التعبئة لتجنّب نفاد المنتج.",
                    'params' => ['product', 'stock'],
                    'is_enabled' => true,
                ],
            ],

            'admin_contact_message' => [
                'label' => 'تنبيه رسالة تواصل جديدة (للمدير)',
                'group' => 'تنبيهات الإدارة',
                'audience' => 'admin',
                'can_disable' => true,
                'template_name' => 'admin_contact_message',
                'placeholders' => ['name', 'email', 'phone', 'subject', 'message', 'store_name'],
                'params' => ['name', 'subject'],
                'defaults' => [
                    'template_name' => 'admin_contact_message',
                    'language' => 'ar',
                    'body' => "📩 رسالة تواصل جديدة\nمن: {{name}}\nالموضوع: {{subject}}\nالبريد: {{email}}\nالهاتف: {{phone}}\nالرسالة:\n{{message}}",
                    'params' => ['name', 'subject'],
                    'is_enabled' => true,
                ],
            ],
        ];
    }

    public static function for(string $key): ?self
    {
        $definition = self::definitions()[$key] ?? null;

        if (! $definition) {
            return null;
        }

        $template = static::query()->where('key', $key)->first();

        if (! $template) {
            return new static(array_merge(['key' => $key], $definition['defaults']));
        }

        // النص الفارغ يعود إلى النص الافتراضي حتى لا تُرسل رسالة فارغة.
        if (blank($template->body)) {
            $template->body = $definition['defaults']['body'];
        }

        if (blank($template->params)) {
            $template->params = $definition['defaults']['params'];
        }

        if (blank($template->template_name)) {
            $template->template_name = $definition['defaults']['template_name'];
        }

        if (blank($template->language)) {
            $template->language = 'ar';
        }

        return $template;
    }

    /**
     * أزرار إدراج المتغيّرات الجاهزة في المحرر.
     *
     * @param  array<int, string>  $placeholders
     * @return array<string, string>
     */
    public static function placeholderTokens(array $placeholders): array
    {
        $tokens = [];

        foreach ($placeholders as $placeholder) {
            $tokens[$placeholder] = '{' . '{' . $placeholder . '}' . '}';
        }

        return $tokens;
    }

    public static function placeholdersText(array $placeholders): string
    {
        return implode('، ', array_values(self::placeholderTokens($placeholders)));
    }

    /**
     * نص مقترح لإنشاء القالب في Meta بحيث تتحوّل المتغيّرات إلى {{1}} و{{2}}…
     */
    public static function metaBody(string $key): string
    {
        $definition = self::definitions()[$key] ?? null;

        if (! $definition) {
            return '';
        }

        $body = (string) ($definition['defaults']['body'] ?? '');
        $params = $definition['defaults']['params'] ?? [];

        foreach (array_values($params) as $index => $param) {
            $body = str_replace('{{' . $param . '}}', '{{' . ($index + 1) . '}}', $body);
        }

        $body = preg_replace('/\{\{[a-z_]+\}\}/u', '', $body) ?? $body;

        return trim(preg_replace("/\n{3,}/", "\n\n", $body) ?? $body);
    }
}
