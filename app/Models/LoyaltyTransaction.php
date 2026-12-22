<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyTransaction extends Model
{
    public const TYPES = ['earn', 'redeem', 'refund', 'reverse', 'adjust', 'referral', 'gift_card'];

    protected $fillable = [
        'user_id',
        'order_id',
        'type',
        'points',
        'balance_after',
        'description',
        'created_by',
    ];

    protected $casts = [
        'points' => 'integer',
        'balance_after' => 'integer',
    ];

    public static function typeLabels(): array
    {
        return [
            'earn' => 'نقاط مكتسبة',
            'redeem' => 'استبدال نقاط',
            'refund' => 'استرداد نقاط',
            'reverse' => 'سحب نقاط',
            'adjust' => 'تعديل إداري',
            'referral' => 'مكافأة إحالة',
            'gift_card' => 'استبدال بطاقة هدايا',
        ];
    }

    public function getTypeLabelAttribute(): string
    {
        return self::typeLabels()[$this->type] ?? (string) $this->type;
    }

    public function getTypeBadgeClassesAttribute(): string
    {
        return match ($this->type) {
            'earn' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
            'redeem' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400',
            'refund' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
            'reverse' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            'adjust' => 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-400',
            'referral' => 'bg-fuchsia-100 text-fuchsia-700 dark:bg-fuchsia-900/30 dark:text-fuchsia-400',
            default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
