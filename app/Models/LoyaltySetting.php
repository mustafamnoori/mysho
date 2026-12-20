<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltySetting extends Model
{
    protected $table = 'loyalty_settings';

    protected $fillable = [
        'is_enabled',
        'earn_rate',
        'point_value',
        'min_redeem_points',
        'max_redeem_percent',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'earn_rate' => 'float',
        'point_value' => 'float',
        'min_redeem_points' => 'integer',
        'max_redeem_percent' => 'integer',
    ];

    /**
     * الإعدادات الافتراضية لنظام الولاء (تُستخدم إذا لم يحفظ المدير إعدادات مخصصة).
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'is_enabled' => true,
            'earn_rate' => 5.0,
            'point_value' => 1.0,
            'min_redeem_points' => 100,
            'max_redeem_percent' => 50,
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

    public function label(): string
    {
        return $this->exists ? 'إعدادات الولاء' : 'إعدادات الولاء الافتراضية';
    }
}
