<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'discount_type', 'value', 'min_order', 'expires_at', 'usage_limit', 'used_count'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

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
}
