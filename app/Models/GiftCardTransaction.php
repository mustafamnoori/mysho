<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftCardTransaction extends Model
{
    public const TYPES = ['purchase', 'redeem', 'refund', 'adjust'];

    protected $fillable = [
        'gift_card_id',
        'order_id',
        'user_id',
        'type',
        'amount',
        'balance_after',
        'description',
        'created_by',
    ];

    protected $casts = [
        'gift_card_id' => 'integer',
        'order_id' => 'integer',
        'user_id' => 'integer',
        'amount' => 'float',
        'balance_after' => 'float',
        'created_by' => 'integer',
    ];

    public static function typeLabels(): array
    {
        return [
            'purchase' => 'إصدار بطاقة',
            'redeem' => 'استبدال من الطلب',
            'refund' => 'استرجاع رصيد',
            'adjust' => 'تعديل إداري',
        ];
    }

    public function getTypeLabelAttribute(): string
    {
        return self::typeLabels()[$this->type] ?? (string) $this->type;
    }

    public function getTypeBadgeClassesAttribute(): string
    {
        return match ($this->type) {
            'purchase' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
            'redeem' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400',
            'refund' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
            'adjust' => 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-400',
            default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
        };
    }

    public function giftCard(): BelongsTo
    {
        return $this->belongsTo(GiftCard::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
