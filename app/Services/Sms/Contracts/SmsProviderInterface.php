<?php

namespace App\Services\Sms\Contracts;

interface SmsProviderInterface
{
    /**
     * Send an outbound SMS message to a recipient.
     *
     * @param  string  $to  Normalized phone number (e.g. 01712345678 or 8801712345678)
     * @param  string  $message  SMS message text
     * @param  array  $config  Provider-specific configurations
     * @return array [
     *               'success' => bool,
     *               'response_code' => ?string,
     *               'response_body' => ?string,
     *               'error' => ?string,
     *               ]
     */
    public function send(string $to, string $message, array $config = []): array;
}
