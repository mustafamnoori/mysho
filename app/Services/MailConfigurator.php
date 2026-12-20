<?php

namespace App\Services;

use App\Models\MailSetting;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * يطبّق إعدادات البريد المحفوظة من لوحة الإدارة على config وقت الطلب.
 * عند تعطيل الإعدادات أو عدم وجودها يعود المتجر إلى قيم .env.
 */
class MailConfigurator
{
    public function apply(): void
    {
        try {
            if (! Schema::hasTable('mail_settings')) {
                return;
            }

            $setting = MailSetting::current();
        } catch (Throwable) {
            // قاعدة البيانات قد لا تكون جاهزة (تثبيت/ترحيل)، نستخدم .env.
            return;
        }

        if (! $setting || ! $setting->is_enabled) {
            return;
        }

        $branding = MailSetting::branding();

        config([
            'mail.from.address' => $branding['from_address'] ?: config('mail.from.address'),
            'mail.from.name' => $branding['from_name'] ?: config('mail.from.name'),
        ]);

        match ($setting->provider) {
            'gmail', 'custom' => $this->applySmtp($setting),
            'resend' => $this->applyResend($setting),
            default => config(['mail.default' => 'log']),
        };
    }

    private function applySmtp(MailSetting $setting): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.url' => null,
            'mail.mailers.smtp.host' => $setting->host,
            'mail.mailers.smtp.port' => $setting->port,
            'mail.mailers.smtp.scheme' => $setting->scheme === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => $setting->username,
            'mail.mailers.smtp.password' => $setting->password,
        ]);
    }

    private function applyResend(MailSetting $setting): void
    {
        config([
            'mail.default' => 'resend',
            'services.resend.key' => $setting->api_key,
        ]);
    }
}
