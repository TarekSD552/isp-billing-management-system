<?php

namespace App\Services\Sms\Providers;

use App\Services\Sms\Contracts\SmsProviderInterface;
use Exception;
use Illuminate\Support\Facades\Http;

class BulkSmsBdProvider implements SmsProviderInterface
{
    public function send(string $to, string $message, array $config = []): array
    {
        $apiKey = $config['api_key'] ?? '';
        $senderId = $config['sender_id'] ?? '';
        $url = $config['api_url'] ?: 'http://bulksmsbd.net/api/smsapi';

        if (empty($apiKey)) {
            return [
                'success' => false,
                'response_code' => '400',
                'response_body' => null,
                'error' => 'BulkSMS BD API key is not configured.',
            ];
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(10)
                ->asForm()
                ->post($url, [
                    'api_key' => $apiKey,
                    'sender_id' => $senderId,
                    'number' => $to,
                    'message' => $message,
                ]);

            $body = substr($response->body(), 0, 500);

            return [
                'success' => $response->successful(),
                'response_code' => (string) $response->status(),
                'response_body' => $body,
                'error' => $response->successful() ? null : 'BulkSMS BD dispatch failed',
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
