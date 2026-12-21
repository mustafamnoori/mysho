<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiftCardSetting extends Model
{
    protected $table = 'gift_card_settings';

    protected $fillable = [
        'is_enabled',
        'min_amount',
        'max_amount',
        'expiry_days',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'min_amount' => 'float',
        'max_amount' => 'float',
        'expiry_days' => 'integer',
    ];

    /**
     * الإعدادات الافتراضية لبطاقات الهدايا.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'is_enabled' => true,
            'min_amount' => 5000,
            'max_amount' => 500000,
            'expiry_days' => 365,
        ];
    }

    /**
     * الإعدادات الحالية أو نسخة غير محفوظة بالقيم الافتراضية.
     */
    public static function current(): self
    {
        return static::query()->orderBy('id')->first() ?? new static(static::defaults());
    }

    public function enabled(): bool
    {
        return (bool) $this->is_enabled;
    }
}
