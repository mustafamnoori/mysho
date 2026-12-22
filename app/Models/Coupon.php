<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    public const TYPE_FREE_SHIPPING = 'free_shipping';

    public const SCOPE_ALL = 'all';

    public const SCOPE_PRODUCTS = 'products';

    public const SCOPE_CATEGORIES = 'categories';

    protected $fillable = [
        'code',
        'description',
        'discount_type',
        'value',
        'min_order',
        'starts_at',
        'expires_at',
        'max_discount',
        'usage_limit',
        'max_uses_per_user',
        'used_count',
        'first_order_only',
        'apply_to',
        'is_active',
    ];

    protected $attributes = [
        'used_count' => 0,
        'first_order_only' => false,
        'apply_to' => self::SCOPE_ALL,
        'is_active' => true,
    ];

    protected $casts = [
        'value' => 'float',
        'min_order' => 'float',
        'max_discount' => 'float',
        'usage_limit' => 'integer',
        'max_uses_per_user' => 'integer',
        'used_count' => 'integer',
        'starts_at' => 'date',
        'expires_at' => 'date',
        'first_order_only' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'coupon_product');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'coupon_category');
    }

    public function usages()
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // مفعّل إدارياً؟
    public function isActive(): bool
    {
        return $this->is_active !== false;
    }

    // هل بدأ سريان الكوبون؟ (تاريخ البداية شامل لليوم المحدد كاملاً)
    public function hasStarted(): bool
    {
        return ! $this->starts_at || ! $this->starts_at->copy()->startOfDay()->isFuture();
    }

    // منتهي الصلاحية؟ (تاريخ الانتهاء شامل لليوم المحدد كاملاً)
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->copy()->endOfDay()->isPast();
    }

    // هل وصل الكوبون إلى الحد الأقصى لعدد مرات الاستخدام؟
    public function isExhausted(): bool
    {
        return $this->usage_limit && ($this->used_count ?? 0) >= $this->usage_limit;
    }

    // هل الكوبون جاهز للاستخدام الآن (بدون فحص شروط العميل والسلة)؟
    public function isAvailable(): bool
    {
        return $this->isActive() && $this->hasStarted() && ! $this->isExpired() && ! $this->isExhausted();
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->discount_type) {
            self::TYPE_PERCENT => 'نسبة مئوية',
            self::TYPE_FIXED => 'مبلغ ثابت',
            self::TYPE_FREE_SHIPPING => 'شحن مجاني',
            default => (string) $this->discount_type,
        };
    }

    public function getDiscountLabelAttribute(): string
    {
        return match ($this->discount_type) {
            self::TYPE_PERCENT => rtrim(rtrim(number_format((float) $this->value, 2, '.', ''), '0'), '.') . '%',
            self::TYPE_FIXED => number_format((float) $this->value, 0) . ' د.ع',
            self::TYPE_FREE_SHIPPING => 'شحن مجاني',
            default => '—',
        };
    }

    public function getScopeLabelAttribute(): string
    {
        return match ($this->apply_to) {
            self::SCOPE_PRODUCTS => 'منتجات محددة',
            self::SCOPE_CATEGORIES => 'تصنيفات محددة',
            default => 'جميع المنتجات',
        };
    }

    public function getStatusAttribute(): string
    {
        if (! $this->isActive()) {
            return 'disabled';
        }

        if (! $this->hasStarted()) {
            return 'scheduled';
        }

        if ($this->isExpired()) {
            return 'expired';
        }

        if ($this->isExhausted()) {
            return 'exhausted';
        }

        return 'active';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'disabled' => 'معطّل',
            'scheduled' => 'مجدول',
            'expired' => 'منتهي الصلاحية',
            'exhausted' => 'مستنفد',
            default => 'نشط',
        };
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            'active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
            'scheduled' => 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400',
            'expired' => 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            'exhausted' => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
            default => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
        };
    }
}
