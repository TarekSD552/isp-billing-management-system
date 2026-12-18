<?php

namespace App\Services\Sms\Providers;

use App\Services\Sms\Contracts\SmsProviderInterface;
use Exception;
use Illuminate\Support\Facades\Http;

class GenericHttpSmsProvider implements SmsProviderInterface
{
    public function send(string $to, string $message, array $config = []): array
    {
        $url = $config['api_url'] ?? null;
        if (empty($url)) {
            return [
                'success' => false,
                'response_code' => '400',
                'response_body' => null,
                'error' => 'API URL is not configured.',
            ];
        }

        $method = strtoupper($config['http_method'] ?? 'POST');
        $apiKey = $config['api_key'] ?? '';
        $senderId = $config['sender_id'] ?? '';
        $toParam = $config['to_param'] ?? 'to';
        $msgParam = $config['message_param'] ?? 'message';

        $payload = [
            $toParam => $to,
            $msgParam => $message,
        ];

        if (! empty($apiKey)) {
            $payload['api_key'] = $apiKey;
        }
        if (! empty($senderId)) {
            $payload['sender_id'] = $senderId;
        }

        try {
            $client = Http::withoutVerifying()->timeout(10);

            if ($method === 'GET') {
                $response = $client->get($url, $payload);
            } else {
                $response = $client->asForm()->post($url, $payload);
            }

            $status = $response->status();
            $body = substr($response->body(), 0, 500); // Truncate response to prevent bloating

            return [
                'success' => $response->successful(),
                'response_code' => (string) $status,
                'response_body' => $body,
                'error' => $response->successful() ? null : "HTTP Error: {$status}",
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
