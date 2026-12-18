<?php

namespace App\Services\Sms\Providers;

use App\Services\Sms\Contracts\SmsProviderInterface;
use Exception;
use Illuminate\Support\Facades\Http;

class GreenwebSmsProvider implements SmsProviderInterface
{
    public function send(string $to, string $message, array $config = []): array
    {
        $token = $config['api_key'] ?? '';
        $url = $config['api_url'] ?: 'http://api.greenweb.com.bd/api.php';

        if (empty($token)) {
            return [
                'success' => false,
                'response_code' => '400',
                'response_body' => null,
                'error' => 'Greenweb SMS token is not configured.',
            ];
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(10)
                ->asForm()
                ->post($url, [
                    'token' => $token,
                    'to' => $to,
                    'message' => $message,
                ]);

            $body = substr($response->body(), 0, 500);
            $success = $response->successful() && ! str_contains(strtolower($body), 'invalid');

            return [
                'success' => $success,
                'response_code' => (string) $response->status(),
                'response_body' => $body,
                'error' => $success ? null : ($body ?: 'Greenweb SMS dispatch error'),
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
