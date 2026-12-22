<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class GiftCard extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_USED = 'used';

    public const STATUS_DISABLED = 'disabled';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_USED,
        self::STATUS_DISABLED,
    ];

    protected $fillable = [
        'code',
        'initial_balance',
        'balance',
        'status',
        'purchaser_id',
        'recipient_user_id',
        'recipient_name',
        'recipient_email',
        'sender_name',
        'message',
        'expires_at',
        'redeemed_at',
    ];

    protected $casts = [
        'initial_balance' => 'float',
        'balance' => 'float',
        'purchaser_id' => 'integer',
        'recipient_user_id' => 'integer',
        'expires_at' => 'datetime',
        'redeemed_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
        'balance' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (GiftCard $card) {
            $initialBalance = round((float) $card->initial_balance, 2);
            $balance = round((float) $card->balance, 2);

            if ($initialBalance <= 0) {
                throw new InvalidArgumentException('لا يمكن إصدار بطاقة هدايا برصيد أصلي صفر أو سالب.');
            }

            if ($balance < 0) {
                throw new InvalidArgumentException('رصيد بطاقة الهدايا لا يمكن أن يكون سالباً.');
            }

            $card->initial_balance = $initialBalance;
            $card->balance = $balance;

            if ($balance <= 0.009) {
                $card->balance = 0;
                $card->status = self::STATUS_USED;
            }
        });

        static::updating(function (GiftCard $card) {
            $card->initial_balance = round((float) $card->initial_balance, 2);
            $card->balance = round((float) $card->balance, 2);

            if ($card->initial_balance <= 0) {
                throw new InvalidArgumentException('رصيد بطاقة الهدايا الأصلي لا يمكن أن يكون صفراً أو سالباً.');
            }

            if ($card->balance < 0) {
                throw new InvalidArgumentException('رصيد بطاقة الهدايا لا يمكن أن يكون سالباً.');
            }

            if ($card->balance <= 0.009) {
                $card->balance = 0;
                $card->status = self::STATUS_USED;
            }
        });
    }

    /**
     * توليد كود بطاقة هدايا فريد بصيغة GC-XXXX-XXXX-XXXX.
     */
    public static function generateCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $groups = [];

            for ($group = 0; $group < 3; $group++) {
                $part = '';

                for ($i = 0; $i < 4; $i++) {
                    $part .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }

                $groups[] = $part;
            }

            $code = 'GC-'.implode('-', $groups);
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    public static function normalizeCode(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && (float) $this->balance > 0.009
            && ! $this->isExpired();
    }

    public function getEffectiveStatusAttribute(): string
    {
        if ($this->status === self::STATUS_ACTIVE && $this->isExpired()) {
            return 'expired';
        }

        if ($this->status === self::STATUS_ACTIVE && (float) $this->balance <= 0.009) {
            return self::STATUS_USED;
        }

        return (string) $this->status;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->effective_status) {
            self::STATUS_ACTIVE => 'فعّالة',
            self::STATUS_USED => 'مستخدمة بالكامل',
            self::STATUS_DISABLED => 'معطّلة',
            'expired' => 'منتهية الصلاحية',
            default => (string) $this->status,
        };
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->effective_status) {
            self::STATUS_ACTIVE => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
            self::STATUS_USED => 'bg-sky-100 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400',
            self::STATUS_DISABLED => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            'expired' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
            default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
        };
    }

    public function purchaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'purchaser_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(GiftCardTransaction::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
