<?php

namespace App\Services\WhatsApp\Contracts;

interface WhatsAppGateway
{
    /**
     * إرسال رسالة واحدة. يعيد معرّف الرسالة لدى المزوّد.
     *
     * @param  array<int, string>  $params
     */
    public function send(
        string $to,
        ?string $templateName,
        array $params,
        string $body,
        string $language = 'ar',
    ): string;

    public function name(): string;
}
