<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    public const ACTIONS = ['created', 'updated', 'deleted'];

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'changes',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'changes' => 'array',
    ];

    /**
     * أنواع العناصر التي تُسجَّل في سجل النشاطات.
     *
     * @return array<string, array{class: class-string<Model>, label: string, icon: string}>
     */
    public static function subjectTypes(): array
    {
        return [
            'product' => ['class' => Product::class, 'label' => 'منتج', 'icon' => 'fa-box-open'],
            'category' => ['class' => Category::class, 'label' => 'تصنيف', 'icon' => 'fa-tags'],
            'banner' => ['class' => Banner::class, 'label' => 'بانر', 'icon' => 'fa-image'],
            'coupon' => ['class' => Coupon::class, 'label' => 'كوبون', 'icon' => 'fa-ticket'],
            'shipping_zone' => ['class' => ShippingZone::class, 'label' => 'محافظة توصيل', 'icon' => 'fa-truck-fast'],
            'order' => ['class' => Order::class, 'label' => 'طلب', 'icon' => 'fa-shopping-bag'],
            'mail_settings' => ['class' => MailSetting::class, 'label' => 'إعدادات البريد', 'icon' => 'fa-gear'],
            'whatsapp_settings' => ['class' => WhatsAppSetting::class, 'label' => 'إعدادات واتساب', 'icon' => 'fa-sliders'],
            'email_template' => ['class' => EmailTemplate::class, 'label' => 'قالب بريد', 'icon' => 'fa-file-lines'],
            'whatsapp_template' => ['class' => WhatsAppTemplate::class, 'label' => 'قالب واتساب', 'icon' => 'fa-message'],
            'loyalty_settings' => ['class' => LoyaltySetting::class, 'label' => 'إعدادات الولاء', 'icon' => 'fa-gift'],
            'referral_settings' => ['class' => ReferralSetting::class, 'label' => 'إعدادات الإحالة', 'icon' => 'fa-share-nodes'],
            'gift_card_settings' => ['class' => GiftCardSetting::class, 'label' => 'إعدادات بطاقات الهدايا', 'icon' => 'fa-gift'],
            'gift_card' => ['class' => GiftCard::class, 'label' => 'بطاقة هدايا', 'icon' => 'fa-credit-card'],
            'user' => ['class' => User::class, 'label' => 'عميل', 'icon' => 'fa-user'],
            'role' => ['class' => \App\Models\Role::class, 'label' => 'دور وصلاحيات', 'icon' => 'fa-user-shield'],
        ];
    }

    public static function actionLabels(): array
    {
        return [
            'created' => 'إضافة',
            'updated' => 'تعديل',
            'deleted' => 'حذف',
        ];
    }

    public static function fieldLabels(): array
    {
        return [
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'phone' => 'الهاتف',
            'role' => 'الدور',
            'permissions' => 'الصلاحيات',
            'slug' => 'الرابط',
            'description' => 'الوصف',
            'price' => 'السعر',
            'sale_price' => 'سعر الخصم',
            'flash_sale_price' => 'سعر العرض المحدود',
            'flash_sale_ends_at' => 'انتهاء العرض المحدود',
            'stock' => 'المخزون',
            'category_id' => 'التصنيف',
            'images' => 'الصور',
            'attributes' => 'المواصفات',
            'rating' => 'التقييم',
            'is_featured' => 'منتج مميز',
            'is_active' => 'الحالة',
            'parent_id' => 'التصنيف الأب',
            'title' => 'العنوان',
            'badge' => 'الشارة',
            'button_text' => 'نص الزر',
            'link_url' => 'الرابط',
            'sort_order' => 'الترتيب',
            'image' => 'الصورة',
            'code' => 'الكود',
            'discount_type' => 'نوع الخصم',
            'value' => 'القيمة',
            'min_order' => 'الحد الأدنى للطلب',
            'expires_at' => 'تاريخ الانتهاء',
            'usage_limit' => 'حد الاستخدام',
            'used_count' => 'عدد الاستخدامات',
            'city' => 'المحافظة',
            'cost' => 'سعر التوصيل',
            'status' => 'الحالة',
            'total' => 'الإجمالي',
            'shipping_cost' => 'سعر التوصيل',
            'coupon_code' => 'كوبون الخصم',
            'payment_method' => 'طريقة الدفع',
            'shipping_address' => 'عنوان الشحن',
            'whatsapp_opt_in' => 'موافقة واتساب',
            'provider' => 'المزوّد',
            'host' => 'الخادم',
            'port' => 'المنفذ',
            'scheme' => 'التشفير',
            'username' => 'اسم المستخدم',
            'from_address' => 'بريد المرسل',
            'from_name' => 'اسم المرسل',
            'store_name' => 'اسم المتجر',
            'brand_color' => 'اللون الأساسي',
            'support_email' => 'بريد الدعم',
            'footer_text' => 'نص التذييل',
            'country_code' => 'رمز الدولة',
            'admin_phone' => 'رقم واتساب المدير',
            'low_stock_threshold' => 'حدّ تنبيه المخزون',
            'phone_number_id' => 'Phone Number ID',
            'waba_id' => 'WABA ID',
            'api_version' => 'إصدار API',
            'instance_id' => 'Instance ID',
            'template_name' => 'اسم القالب',
            'language' => 'اللغة',
            'body' => 'النص',
            'params' => 'المتغيّرات',
            'subject' => 'موضوع الرسالة',
            'heading' => 'عنوان الرسالة',
            'intro' => 'المقدمة',
            'cta_label' => 'نص الزر',
            'footer_note' => 'ملاحظة التذييل',
            'subtotal_label' => 'تسمية المجموع الفرعي',
            'shipping_label' => 'تسمية الشحن',
            'total_label' => 'تسمية الإجمالي',
            'show_items' => 'عرض المنتجات',
            'show_address' => 'عرض العنوان',
            'key' => 'المفتاح',
            'is_enabled' => 'مفعّل',
            'loyalty_points' => 'رصيد نقاط الولاء',
            'points_earned' => 'النقاط المكتسبة',
            'points_redeemed' => 'النقاط المستبدلة',
            'points_discount' => 'خصم النقاط',
            'earn_rate' => 'النقاط لكل 1,000 د.ع',
            'point_value' => 'قيمة النقطة',
            'min_redeem_points' => 'الحد الأدنى لاستخدام النقاط',
            'max_redeem_percent' => 'أقصى نسبة خصم بالنقاط',
            'referrer_points' => 'مكافأة صاحب الدعوة',
            'referred_points' => 'مكافأة العميل المدعو',
            'initial_balance' => 'الرصيد الأصلي',
            'balance' => 'الرصيد المتبقي',
            'gift_card_code' => 'كود بطاقة الهدايا',
            'gift_card_discount' => 'خصم بطاقة الهدايا',
            'sender_name' => 'اسم المرسل',
            'recipient_name' => 'اسم المستلم',
            'recipient_email' => 'بريد المستلم',
            'message' => 'رسالة الهدية',
            'redeemed_at' => 'تاريخ الاستخدام الكامل',
            'min_amount' => 'الحد الأدنى للبطاقة',
            'max_amount' => 'الحد الأقصى للبطاقة',
            'expiry_days' => 'صلاحية البطاقة (أيام)',
        ];
    }

    public static function fieldLabel(string $field): string
    {
        return self::fieldLabels()[$field] ?? $field;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function getActionLabelAttribute(): string
    {
        return self::actionLabels()[$this->action] ?? (string) $this->action;
    }

    public function getActionBadgeClassesAttribute(): string
    {
        return match ($this->action) {
            'created' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
            'updated' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
            'deleted' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
        };
    }

    public function getTypeKeyAttribute(): string
    {
        foreach (self::subjectTypes() as $key => $type) {
            if ($this->subject_type === $type['class']) {
                return $key;
            }
        }

        return 'other';
    }

    public function getTypeLabelAttribute(): string
    {
        return self::subjectTypes()[$this->type_key]['label'] ?? 'عنصر';
    }

    public function getTypeIconAttribute(): string
    {
        return self::subjectTypes()[$this->type_key]['icon'] ?? 'fa-circle-info';
    }

    public function getTypeBadgeClassesAttribute(): string
    {
        return match ($this->type_key) {
            'product' => 'bg-sky-50 text-sky-600 dark:bg-sky-900/30 dark:text-sky-400',
            'category' => 'bg-violet-50 text-violet-600 dark:bg-violet-900/30 dark:text-violet-400',
            'banner' => 'bg-fuchsia-50 text-fuchsia-600 dark:bg-fuchsia-900/30 dark:text-fuchsia-400',
            'coupon' => 'bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400',
            'shipping_zone' => 'bg-teal-50 text-teal-600 dark:bg-teal-900/30 dark:text-teal-400',
            'order' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400',
            'mail_settings' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
            'whatsapp_settings' => 'bg-green-50 text-green-600 dark:bg-green-900/30 dark:text-green-400',
            'email_template' => 'bg-orange-50 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400',
            'whatsapp_template' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400',
            'loyalty_settings' => 'bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400',
            'referral_settings' => 'bg-rose-50 text-rose-600 dark:bg-rose-900/30 dark:text-rose-400',
            'gift_card_settings' => 'bg-pink-50 text-pink-600 dark:bg-pink-900/30 dark:text-pink-400',
            'gift_card' => 'bg-rose-50 text-rose-600 dark:bg-rose-900/30 dark:text-rose-400',
            'user' => 'bg-cyan-50 text-cyan-600 dark:bg-cyan-900/30 dark:text-cyan-400',
            default => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
        };
    }

    /**
     * تفاصيل التغييرات بشكل جاهز للعرض في الجدول.
     *
     * @return array<int, array{field: string, label: string, old: string|null, new: string|null}>
     */
    public function getChangesListAttribute(): array
    {
        // ملاحظة: $this->changes يتعارض مع خاصية Eloquent المحمية بنفس الاسم، لذا نستخدم getAttribute.
        return collect($this->getAttribute('changes') ?? [])
            ->map(function ($change, $field) {
                return [
                    'field' => $field,
                    'label' => self::fieldLabel($field),
                    'old' => $change['old'] ?? null,
                    'new' => $change['new'] ?? null,
                ];
            })
            ->values()
            ->all();
    }
}
