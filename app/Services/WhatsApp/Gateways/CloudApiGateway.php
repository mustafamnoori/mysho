<?php

namespace App\Services\WhatsApp\Gateways;

use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Meta WhatsApp Cloud API (رسمي، يتطلب قوالب معتمدة مسبقاً).
 */
class CloudApiGateway implements WhatsAppGateway
{
    public function __construct(
        private string $phoneNumberId,
        private string $accessToken,
        private string $apiVersion = 'v23.0',
    ) {
    }

    public function name(): string
    {
        return 'cloud';
    }

    public function send(
        string $to,
        ?string $templateName,
        array $params,
        string $body,
        string $language = 'ar',
    ): string {
        if (trim((string) $templateName) === '') {
            throw new RuntimeException('اسم قالب Meta غير محدد لهذه الرسالة.');
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $language ?: 'ar'],
            ],
        ];

        if ($params !== []) {
            $payload['template']['components'] = [[
                'type' => 'body',
                'parameters' => array_map(
                    fn ($value) => ['type' => 'text', 'text' => (string) $value],
                    array_values($params),
                ),
            ]];
        }

        $version = trim($this->apiVersion) !== '' ? trim($this->apiVersion) : 'v23.0';
        $url = 'https://graph.facebook.com/' . rawurlencode($version) . '/' . rawurlencode($this->phoneNumberId) . '/messages';

        try {
            $response = Http::withToken($this->accessToken)
                ->acceptJson()
                ->timeout(8)
                ->post($url, $payload);
        } catch (Throwable $e) {
            throw new RuntimeException('تعذّر الاتصال بخادم Meta: ' . $e->getMessage());
        }

        if ($response->failed()) {
            $message = (string) ($response->json('error.message') ?: $response->body());

            throw new RuntimeException('رفض Meta الرسالة: ' . mb_substr($message, 0, 300));
        }

        return (string) ($response->json('messages.0.id') ?? '');
    }
}
