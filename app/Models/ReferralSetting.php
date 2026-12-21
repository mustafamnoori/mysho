<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralSetting extends Model
{
    protected $table = 'referral_settings';

    protected $fillable = [
        'is_enabled',
        'referrer_points',
        'referred_points',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'referrer_points' => 'integer',
        'referred_points' => 'integer',
    ];

    /**
     * الإعدادات الافتراضية لبرنامج الإحالة.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'is_enabled' => true,
            'referrer_points' => 100,
            'referred_points' => 50,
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
        return $this->exists ? 'إعدادات الإحالة' : 'إعدادات الإحالة الافتراضية';
    }
}
