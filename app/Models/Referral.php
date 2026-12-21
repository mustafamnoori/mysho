<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_REWARDED = 'rewarded';

    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'referrer_id',
        'referred_id',
        'referral_code',
        'status',
        'order_id',
        'referrer_points',
        'referred_points',
        'rewarded_at',
        'reversed_at',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'referrer_points' => 0,
        'referred_points' => 0,
    ];

    protected $casts = [
        'referrer_points' => 'integer',
        'referred_points' => 'integer',
        'rewarded_at' => 'datetime',
        'reversed_at' => 'datetime',
    ];

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'بانتظار أول طلب',
            self::STATUS_REWARDED => 'تمت المكافأة',
            self::STATUS_REVERSED => 'أُلغيت المكافأة',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->status] ?? (string) $this->status;
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_REWARDED => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
            self::STATUS_REVERSED => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            default => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
        };
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referred(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
