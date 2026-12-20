<?php

namespace App\Services\WhatsApp\Gateways;

use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * UltraMsg: بوابة QR غير رسمية، ترسل نصاً حراً قابلًا للتعديل من لوحة الإدارة.
 */
class UltraMsgGateway implements WhatsAppGateway
{
    public function __construct(
        private string $instanceId,
        private string $token,
    ) {
    }

    public function name(): string
    {
        return 'ultramsg';
    }

    public function send(
        string $to,
        ?string $templateName,
        array $params,
        string $body,
        string $language = 'ar',
    ): string {
        if (trim($body) === '') {
            throw new RuntimeException('نص رسالة واتساب فارغ.');
        }

        $url = 'https://api.ultramsg.com/' . rawurlencode($this->instanceId) . '/messages/chat';

        try {
            // التوكن يُرسل في جسم الطلب وليس في الرابط حتى لا يظهر في سجلات الخادم.
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(8)
                ->post($url, [
                    'token' => $this->token,
                    'to' => $to,
                    'body' => $body,
                ]);
        } catch (Throwable $e) {
            throw new RuntimeException('تعذّر الاتصال بـ UltraMsg: ' . $e->getMessage());
        }

        if ($response->failed()) {
            throw new RuntimeException('رفض UltraMsg الرسالة: ' . mb_substr((string) $response->body(), 0, 300));
        }

        $sent = $response->json('sent');

        if ($sent !== null && ! filter_var($sent, FILTER_VALIDATE_BOOLEAN)) {
            $message = $response->json('message') ?: 'لم يقبل UltraMsg الرسالة.';

            throw new RuntimeException(mb_substr((string) $message, 0, 300));
        }

        return (string) ($response->json('id') ?? '');
    }
}
