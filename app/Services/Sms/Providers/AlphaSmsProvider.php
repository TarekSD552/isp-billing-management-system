<?php

namespace App\Services\Sms\Providers;

use App\Services\Sms\Contracts\SmsProviderInterface;
use Exception;
use Illuminate\Support\Facades\Http;

class AlphaSmsProvider implements SmsProviderInterface
{
    public function send(string $to, string $message, array $config = []): array
    {
        $apiKey = $config['api_key'] ?? '';
        $senderId = $config['sender_id'] ?? '';
        $url = $config['api_url'] ?: 'https://api.smsnet24.com/v1/sms/send';

        if (empty($apiKey)) {
            return [
                'success' => false,
                'response_code' => '400',
                'response_body' => null,
                'error' => 'Alpha SMS API key is not configured.',
            ];
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(10)
                ->asForm()
                ->post($url, [
                    'api_key' => $apiKey,
                    'sender_id' => $senderId,
                    'recipient' => $to,
                    'message' => $message,
                ]);

            return [
                'success' => $response->successful(),
                'response_code' => (string) $response->status(),
                'response_body' => substr($response->body(), 0, 500),
                'error' => $response->successful() ? null : 'Failed to send via Alpha SMS',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'response_code' => 'EXCEPTION',
                'response_body' => null,
                'error' => $e->getMessage(),
            ];
        }
    }
}
