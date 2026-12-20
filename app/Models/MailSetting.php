<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailSetting extends Model
{
    protected $fillable = [
        'provider',
        'host',
        'port',
        'scheme',
        'username',
        'password',
        'api_key',
        'from_address',
        'from_name',
        'store_name',
        'brand_color',
        'support_email',
        'footer_text',
        'is_enabled',
    ];

    protected $casts = [
        'password' => 'encrypted',
        'api_key' => 'encrypted',
        'is_enabled' => 'boolean',
        'port' => 'integer',
    ];

    protected $hidden = [
        'password',
        'api_key',
    ];

    public static function current(): ?self
    {
        return static::query()->orderBy('id')->first();
    }

    /**
     * بيانات الهوية المستخدمة في قوالب البريد.
     *
     * @return array{store_name: string, brand_color: string, support_email: ?string, footer_text: string, from_name: string, from_address: ?string}
     */
    public static function branding(): array
    {
        $setting = static::current();

        $storeName = $setting?->store_name
            ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'متجري');

        return [
            'store_name' => $storeName,
            'brand_color' => $setting?->brand_color ?: '#ff3351',
            'support_email' => $setting?->support_email,
            'footer_text' => $setting?->footer_text ?: 'هذا بريد آلي من ' . $storeName . ' — يرجى عدم الرد عليه.',
            'from_name' => $setting?->from_name ?: $storeName,
            'from_address' => $setting?->from_address ?: config('mail.from.address'),
        ];
    }

    public function providerLabel(): string
    {
        return match ($this->provider) {
            'gmail' => 'Gmail',
            'custom' => 'خادم SMTP مخصص',
            'resend' => 'Resend',
            default => 'تسجيل فقط (log)',
        };
    }
}
