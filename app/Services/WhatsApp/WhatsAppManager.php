<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppSetting;
use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use App\Services\WhatsApp\Gateways\CloudApiGateway;
use App\Services\WhatsApp\Gateways\LogGateway;
use App\Services\WhatsApp\Gateways\UltraMsgGateway;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * يبني بوابة الإرسال المناسبة من الإعدادات المحفوظة في لوحة الإدارة.
 */
class WhatsAppManager
{
    public function setting(): ?WhatsAppSetting
    {
        try {
            if (! Schema::hasTable('whatsapp_settings')) {
                return null;
            }

            return WhatsAppSetting::current();
        } catch (Throwable) {
            return null;
        }
    }

    public function isEnabled(): bool
    {
        $setting = $this->setting();

        return (bool) $setting?->is_enabled;
    }

    public function gateway(): WhatsAppGateway
    {
        $setting = $this->setting();

        if (! $setting || ! $setting->is_enabled) {
            return new LogGateway();
        }

        return $this->gatewayFor($setting);
    }

    public function gatewayFor(WhatsAppSetting $setting): WhatsAppGateway
    {
        if ($setting->isCloud()) {
            return new CloudApiGateway(
                (string) $setting->phone_number_id,
                (string) $setting->access_token,
                (string) ($setting->api_version ?: 'v23.0'),
            );
        }

        if ($setting->isUltraMsg()) {
            return new UltraMsgGateway(
                (string) $setting->instance_id,
                (string) $setting->instance_token,
            );
        }

        return new LogGateway();
    }
}
