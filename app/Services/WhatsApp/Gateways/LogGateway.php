<?php

namespace App\Services\WhatsApp\Gateways;

use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use Illuminate\Support\Facades\Log;

/**
 * وضع التجربة: يسجّل الرسالة في اللوج دون إرسالها فعلياً.
 */
class LogGateway implements WhatsAppGateway
{
    public function name(): string
    {
        return 'log';
    }

    public function send(
        string $to,
        ?string $templateName,
        array $params,
        string $body,
        string $language = 'ar',
    ): string {
        Log::info('WhatsApp (log): ' . ($templateName ?: 'message') . ' → ' . $to, [
            'params' => $params,
            'language' => $language,
        ]);

        return 'log';
    }
}
