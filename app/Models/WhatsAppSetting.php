<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppSetting extends Model
{
    protected $table = 'whatsapp_settings';

    protected $fillable = [
        'provider',
        'phone_number_id',
        'waba_id',
        'access_token',
        'verify_token',
        'api_version',
        'instance_id',
        'instance_token',
        'country_code',
        'admin_phone',
        'low_stock_threshold',
        'store_name',
        'is_enabled',
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'instance_token' => 'encrypted',
        'is_enabled' => 'boolean',
        'low_stock_threshold' => 'integer',
    ];

    protected $hidden = [
        'access_token',
        'instance_token',
    ];

    public static function current(): ?self
    {
        return static::query()->orderBy('id')->first();
    }

    public function providerLabel(): string
    {
        return match ($this->provider) {
            'cloud' => 'Meta WhatsApp Cloud API',
            'ultramsg' => 'UltraMsg (QR)',
            default => 'تسجيل فقط (log)',
        };
    }

    public function isCloud(): bool
    {
        return $this->provider === 'cloud';
    }

    public function isUltraMsg(): bool
    {
        return $this->provider === 'ultramsg';
    }

    public function countryCode(): string
    {
        $code = preg_replace('/\D+/', '', (string) ($this->country_code ?: '964'));

        return $code !== '' ? $code : '964';
    }

    public function threshold(): int
    {
        return max(0, (int) ($this->low_stock_threshold ?? 5));
    }

    /**
     * @return array{store_name: string}
     */
    public static function branding(): array
    {
        $setting = static::current();
        $storeName = $setting?->store_name
            ?: MailSetting::branding()['store_name'];

        return ['store_name' => $storeName];
    }
}
