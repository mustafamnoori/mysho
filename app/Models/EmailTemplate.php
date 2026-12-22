<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $fillable = [
        'key',
        'subject',
        'heading',
        'intro',
        'body',
        'cta_label',
        'footer_note',
        'show_items',
        'show_address',
        'subtotal_label',
        'shipping_label',
        'total_label',
        'is_enabled',
    ];

    protected $casts = [
        'show_items' => 'boolean',
        'show_address' => 'boolean',
        'is_enabled' => 'boolean',
    ];

    public const STATUS_KEYS = [
        'pending' => 'order_status_pending',
        'paid' => 'order_status_paid',
        'shipped' => 'order_status_shipped',
        'delivered' => 'order_status_delivered',
        'cancelled' => 'order_status_cancelled',
    ];

    /**
     * تعريف كل قالب: التسمية، المتغيّرات المتاحة، والنصوص الافتراضية.
     *
     * @return array<string, array{label: string, group: string, can_disable: bool, placeholders: array<int, string>, defaults: array<string, mixed>}>
     */
    public static function definitions(): array
    {
        $statusSubject = 'تحديث حالة طلبك {{order_number}} — {{status}} | {{store_name}}';
        $statusIntro = 'مرحباً {{name}}، نودّ إخبارك بأن حالة طلب {{order_number}} تغيّرت.';
        $statusCta = 'متابعة تفاصيل الطلب';

        $status = fn (string $body, ?string $footer = null) => [
            'subject' => $statusSubject,
            'heading' => 'تحديث على حالة طلبك',
            'intro' => $statusIntro,
            'body' => $body,
            'cta_label' => $statusCta,
            'footer_note' => $footer,
            'show_items' => false,
            'show_address' => false,
            'is_enabled' => true,
        ];

        return [
            'welcome' => [
                'label' => 'رسالة الترحيب',
                'group' => 'حساب العميل',
                'can_disable' => true,
                'placeholders' => ['name', 'store_name'],
                'defaults' => [
                    'subject' => 'أهلاً بك في {{store_name}} — حسابك جاهز الآن',
                    'heading' => 'أهلاً بك يا {{name}} 👋',
                    'intro' => 'سعداء بانضمامك إلى {{store_name}}. حسابك جاهز الآن لتجربة تسوّق سريعة وآمنة، وكل ما تحتاجه للعثور على ما يناسبك في مكان واحد.',
                    'body' => "✨ منتجات مختارة بعناية\n🚚 توصيل لجميع المحافظات\n💵 الدفع عند الاستلام\n📦 تتبّع طلبك خطوة بخطوة",
                    'cta_label' => 'ابدأ التسوق الآن',
                    'footer_note' => 'يمكنك متابعة طلباتك في أي وقت من صفحة «طلباتي» بعد تسجيل الدخول.',
                    'show_items' => false,
                    'show_address' => false,
                    'is_enabled' => true,
                ],
            ],

            'gift_card' => [
                'label' => 'بطاقة هدايا',
                'group' => 'بطاقات الهدايا',
                'can_disable' => true,
                'placeholders' => ['name', 'sender_name', 'code', 'amount', 'message', 'expires_at', 'store_name'],
                'defaults' => [
                    'subject' => '🎁 بطاقة هدايا لك من {{sender_name}} | {{store_name}}',
                    'heading' => 'وصلتك بطاقة هدايا من {{sender_name}} 🎁',
                    'intro' => 'مرحباً {{name}}، أرسل إليك {{sender_name}} بطاقة هدايا بقيمة {{amount}} من {{store_name}}.',
                    'body' => "استخدم الكود التالي عند إتمام الطلب في خانة بطاقة الهدايا:\n{{code}}\nصالحة حتى: {{expires_at}}\nالرسالة: {{message}}",
                    'cta_label' => 'ابدأ التسوق الآن',
                    'footer_note' => 'يمكن استخدام البطاقة أكثر من مرة حتى نفاد رصيدها، ولا يمكن استبدالها نقداً.',
                    'show_items' => false,
                    'show_address' => false,
                    'is_enabled' => true,
                ],
            ],

            'order_placed' => [
                'label' => 'تأكيد الطلب',
                'group' => 'الطلبات',
                'can_disable' => true,
                'placeholders' => ['name', 'order_number', 'total', 'track_url', 'store_name'],
                'defaults' => [
                    'subject' => 'تم استلام طلبك {{order_number}} | {{store_name}}',
                    'heading' => 'تم استلام طلبك بنجاح 🎉',
                    'intro' => 'شكراً لك {{name}}، وصلنا طلبك وسنبدأ بتجهيزه في أقرب وقت.',
                    'body' => null,
                    'cta_label' => 'تتبّع طلبك',
                    'footer_note' => 'ستحتاج إلى تسجيل الدخول بحسابك لعرض تفاصيل الطلب.',
                    'show_items' => true,
                    'show_address' => true,
                    'subtotal_label' => 'المجموع الفرعي',
                    'shipping_label' => 'الشحن',
                    'total_label' => 'الإجمالي',
                    'is_enabled' => true,
                ],
            ],

            'order_status_pending' => [
                'label' => 'حالة الطلب: قيد الانتظار',
                'group' => 'حالات الطلب',
                'can_disable' => true,
                'placeholders' => ['name', 'order_number', 'status', 'note', 'track_url', 'store_name'],
                'defaults' => $status('طلبك قيد المراجعة حالياً، وسنتواصل معك لتأكيد موعد التوصيل.'),
            ],

            'order_status_paid' => [
                'label' => 'حالة الطلب: تم الدفع',
                'group' => 'حالات الطلب',
                'can_disable' => true,
                'placeholders' => ['name', 'order_number', 'status', 'note', 'track_url', 'store_name'],
                'defaults' => $status('تم تأكيد دفع طلبك، وسنبدأ بتجهيزه للشحن في أقرب وقت.'),
            ],

            'order_status_shipped' => [
                'label' => 'حالة الطلب: تم الشحن',
                'group' => 'حالات الطلب',
                'can_disable' => true,
                'placeholders' => ['name', 'order_number', 'status', 'note', 'track_url', 'store_name'],
                'defaults' => $status('طلبك في الطريق إليك الآن. يرجى إبقاء هاتفك متاحاً ليتواصل معك المندوب.'),
            ],

            'order_status_delivered' => [
                'label' => 'حالة الطلب: تم التوصيل',
                'group' => 'حالات الطلب',
                'can_disable' => true,
                'placeholders' => ['name', 'order_number', 'status', 'note', 'track_url', 'store_name'],
                'defaults' => $status(
                    'تم توصيل طلبك بنجاح. نتمنى أن ينال إعجابك، ويسعدنا أن تشاركنا تقييمك.',
                    'رأيك يهمّنا — يمكنك تقييم المنتجات من صفحة المنتج بعد تسجيل الدخول.',
                ),
            ],

            'order_status_cancelled' => [
                'label' => 'حالة الطلب: ملغي',
                'group' => 'حالات الطلب',
                'can_disable' => true,
                'placeholders' => ['name', 'order_number', 'status', 'note', 'track_url', 'store_name'],
                'defaults' => $status(
                    'تم إلغاء طلبك. إذا لم يكن ذلك متوقعاً، يرجى التواصل معنا وسنساعدك فوراً.',
                    'إذا كنت بحاجة إلى مساعدة، يمكنك التواصل معنا وسنكون سعداء بخدمتك.',
                ),
            ],

            'password_reset' => [
                'label' => 'إعادة تعيين كلمة المرور',
                'group' => 'حساب العميل',
                'can_disable' => false,
                'placeholders' => ['name', 'reset_url', 'expires', 'store_name'],
                'defaults' => [
                    'subject' => 'إعادة تعيين كلمة المرور | {{store_name}}',
                    'heading' => 'إعادة تعيين كلمة المرور',
                    'intro' => 'مرحباً {{name}}، وصلنا طلب لإعادة تعيين كلمة المرور لحسابك في {{store_name}}.',
                    'body' => 'اضغط على الزر أدناه لتعيين كلمة مرور جديدة. الرابط صالح لمدة {{expires}} دقيقة.',
                    'cta_label' => 'تعيين كلمة مرور جديدة',
                    'footer_note' => 'إذا لم تطلب إعادة تعيين كلمة المرور، يمكنك تجاهل هذه الرسالة ولن يتغيّر شيء.',
                    'show_items' => false,
                    'show_address' => false,
                    'is_enabled' => true,
                ],
            ],

            'contact_message' => [
                'label' => 'رسالة تواصل جديدة (للإدارة)',
                'group' => 'تنبيهات الإدارة',
                'can_disable' => true,
                'placeholders' => ['name', 'email', 'phone', 'subject', 'message', 'store_name'],
                'defaults' => [
                    'subject' => 'رسالة تواصل جديدة: {{subject}} | {{store_name}}',
                    'heading' => 'وصلت رسالة تواصل جديدة 📩',
                    'intro' => 'أرسل {{name}} رسالة جديدة عبر صفحة «اتصل بنا»، وفيما يلي تفاصيلها:',
                    'body' => "الاسم: {{name}}\nالبريد الإلكتروني: {{email}}\nرقم الهاتف: {{phone}}\nالموضوع: {{subject}}\n\nنص الرسالة:\n{{message}}",
                    'cta_label' => 'عرض الرسالة في لوحة الإدارة',
                    'footer_note' => 'يمكنك الرد على العميل مباشرة بالضغط على «رد» في برنامج البريد.',
                    'show_items' => false,
                    'show_address' => false,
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

        return $template;
    }

    public static function forStatus(string $status): ?self
    {
        $key = self::STATUS_KEYS[$status] ?? null;

        return $key ? self::for($key) : null;
    }

    /**
     * أزرار إدراج المتغيّرات الجاهزة في المحرر.
     *
     * @param  array<int, string>  $placeholders
     * @return array<string, string> اسم المتغيّر => الشكل الكامل {{name}}
     */
    public static function placeholderTokens(array $placeholders): array
    {
        $tokens = [];

        foreach ($placeholders as $placeholder) {
            $tokens[$placeholder] = '{' . '{' . $placeholder . '}' . '}';
        }

        return $tokens;
    }

    /**
     * عرض أسماء المتغيّرات في سطر واحد.
     *
     * @param  array<int, string>  $placeholders
     */
    public static function placeholdersText(array $placeholders): string
    {
        return implode('، ', array_values(self::placeholderTokens($placeholders)));
    }

    public function isCustomized(): bool
    {
        return (bool) $this->exists;
    }
}
