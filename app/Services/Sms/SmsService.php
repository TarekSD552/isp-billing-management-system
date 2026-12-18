<?php

namespace App\Services\Sms;

use App\Models\Customer;
use App\Models\SmsLog;
use App\Services\SettingService;
use App\Services\Sms\Contracts\SmsProviderInterface;
use App\Services\Sms\Providers\AlphaSmsProvider;
use App\Services\Sms\Providers\BulkSmsBdProvider;
use App\Services\Sms\Providers\GenericHttpSmsProvider;
use App\Services\Sms\Providers\GreenwebSmsProvider;
use Exception;
use Illuminate\Support\Facades\Log;

class SmsService
{
    public function __construct(
        protected SettingService $settingService
    ) {}

    /**
     * Resolve configured SMS gateway provider instance.
     */
    public function getProvider(): SmsProviderInterface
    {
        $providerKey = $this->settingService->get('sms_provider', 'generic_http');

        return match ($providerKey) {
            'alpha_sms' => new AlphaSmsProvider,
            'greenweb' => new GreenwebSmsProvider,
            'bulksms_bd' => new BulkSmsBdProvider,
            default => new GenericHttpSmsProvider,
        };
    }

    /**
     * Send an SMS for a specific ISP event, honoring event toggle switches and templates.
     */
    public function sendEvent(string $eventType, Customer $customer, array $params = []): ?SmsLog
    {
        $rawPhone = $customer->phone ?? $customer->mobile ?? '';
        $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);

        if (empty($cleanPhone)) {
            return $this->recordLog(
                $customer,
                'N/A',
                $eventType,
                'Subscriber has no phone number on record.',
                'failed',
                null,
                null,
                null,
                'Missing subscriber phone number.'
            );
        }

        // 1. Check if global SMS notifications are enabled
        if (! (bool) $this->settingService->get('sms_notifications_enabled', false)) {
            return $this->recordLog(
                $customer,
                $cleanPhone,
                $eventType,
                'SMS Notifications Globally Disabled',
                'disabled'
            );
        }

        // 2. Check if this particular event is enabled
        $eventSettingKey = "sms_event_{$eventType}";
        if (! (bool) $this->settingService->get($eventSettingKey, true)) {
            return $this->recordLog(
                $customer,
                $cleanPhone,
                $eventType,
                "SMS Event [{$eventType}] is disabled in settings",
                'disabled'
            );
        }

        // 3. Idempotency & Deduplication Guard: Avoid duplicate sends within a 3-minute window
        $recentDuplicate = SmsLog::where('recipient_phone', $cleanPhone)
            ->where('event_type', $eventType)
            ->where('created_at', '>=', now()->subMinutes(3))
            ->whereIn('status', ['sent', 'pending', 'not_configured'])
            ->latest('id')
            ->first();

        if ($recentDuplicate) {
            return $recentDuplicate;
        }

        // 4. Compile template
        $template = $this->getTemplateForEvent($eventType);
        $message = $this->compileTemplate($template, $customer, $params);

        return $this->send($cleanPhone, $message, $eventType, $customer);
    }

    /**
     * Outbound SMS delivery engine with complete fault isolation and audit logging.
     */
    public function send(string $phone, string $message, string $eventType = 'custom', ?Customer $customer = null): SmsLog
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        $providerName = $this->settingService->get('sms_provider', 'generic_http');
        $apiUrl = $this->settingService->get('sms_api_url');
        $apiKey = $this->settingService->get('sms_api_key');

        if (empty($cleanPhone)) {
            return $this->recordLog(
                $customer,
                'N/A',
                $eventType,
                $message,
                'failed',
                $providerName,
                null,
                null,
                'Missing or invalid recipient phone number.'
            );
        }

        // Check if provider credentials exist
        $isConfigured = match ($providerName) {
            'generic_http' => ! empty($apiUrl),
            'alpha_sms', 'greenweb', 'bulksms_bd' => ! empty($apiKey),
            default => ! empty($apiUrl) || ! empty($apiKey),
        };

        if (! $isConfigured) {
            return $this->recordLog(
                $customer,
                $cleanPhone,
                $eventType,
                $message,
                'not_configured',
                $providerName,
                null,
                null,
                'SMS Gateway API credentials are not configured.'
            );
        }

        $config = [
            'api_url' => $apiUrl,
            'api_key' => $apiKey,
            'sender_id' => $this->settingService->get('sms_sender_id', 'RONGDHONU'),
            'http_method' => $this->settingService->get('sms_http_method', 'POST'),
            'to_param' => $this->settingService->get('sms_to_param', 'to'),
            'message_param' => $this->settingService->get('sms_message_param', 'message'),
        ];

        $providerName = $this->settingService->get('sms_provider', 'generic_http');

        try {
            $provider = $this->getProvider();
            $result = $provider->send($cleanPhone, $message, $config);

            $status = $result['success'] ? 'sent' : 'failed';

            return $this->recordLog(
                $customer,
                $cleanPhone,
                $eventType,
                $message,
                $status,
                $providerName,
                $result['response_code'] ?? null,
                $result['response_body'] ?? null,
                $result['error'] ?? null,
                $result['success'] ? now() : null
            );
        } catch (Exception $e) {
            Log::error('SMS Dispatch Exception: '.$e->getMessage(), ['phone' => SmsLog::mask($cleanPhone), 'event' => $eventType]);

            return $this->recordLog(
                $customer,
                $cleanPhone,
                $eventType,
                $message,
                'failed',
                $providerName,
                'EXCEPTION',
                null,
                $e->getMessage()
            );
        }
    }

    /**
     * Compile message template placeholders into real subscriber data.
     */
    public function compileTemplate(string $template, Customer $customer, array $params = []): string
    {
        $currency = $this->settingService->get('currency_symbol', '৳');
        $ispName = $this->settingService->get('isp_name', 'Rongdhonu.net');
        $supportPhone = $this->settingService->get('support_phone', $this->settingService->get('company_phone', '01700-000000'));
        $packageName = $params['package_name'] ?? $customer->package->name ?? 'Internet Plan';

        $replacements = [
            '{customer_name}' => $customer->full_name,
            '{customer_id}' => $customer->customer_code,
            '{username}' => $params['username'] ?? $customer->pppoe_username ?? $customer->user?->email ?? $customer->customer_code,
            '{password}' => $params['password'] ?? '',
            '{package}' => $packageName,
            '{package_name}' => $packageName,
            '{isp_name}' => $ispName,
            '{support_phone}' => $supportPhone,
            '{currency}' => $currency,
            '{bill_amount}' => isset($params['bill_amount']) ? number_format((float) $params['bill_amount'], 2) : '0.00',
            '{due_amount}' => isset($params['due_amount']) ? number_format((float) $params['due_amount'], 2) : number_format((float) $customer->balance, 2),
            '{payment_amount}' => isset($params['payment_amount']) ? number_format((float) $params['payment_amount'], 2) : '0.00',
            '{billing_date}' => $params['billing_date'] ?? date('d M, Y'),
            '{due_date}' => $params['due_date'] ?? date('d M, Y'),
            '{expiry_date}' => $params['expiry_date'] ?? ($customer->expiry_date ? $customer->expiry_date->format('d M, Y') : date('d M, Y')),
            '{trx_id}' => $params['trx_id'] ?? $params['transaction_id'] ?? 'N/A',
            '{transaction_id}' => $params['trx_id'] ?? $params['transaction_id'] ?? 'N/A',
            '{ticket_number}' => $params['ticket_number'] ?? '',
            '{status}' => $params['status'] ?? '',
            '{installation_date}' => $params['installation_date'] ?? date('d M, Y'),
            '{duration}' => isset($params['duration']) ? $params['duration'] : '30',
            '{days}' => isset($params['duration']) ? $params['duration'] : '30',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Retrieve default template for an event.
     */
    public function getTemplateForEvent(string $eventType): string
    {
        $settingKey = "sms_template_{$eventType}";
        $custom = $this->settingService->get($settingKey);

        if (! empty($custom)) {
            return $custom;
        }

        return match ($eventType) {
            'customer_recharge', 'recharge_confirmed' => 'Dear {customer_name}, your account is recharged for {duration} days ({package_name}). Paid: {currency}{payment_amount}. New expiry: {expiry_date}. Current due: {currency}{due_amount}. - {isp_name}',
            'registration' => 'Welcome to {isp_name}, {customer_name}! Your subscriber ID is {customer_id}. Subscribed Plan: {package_name}. Helpline: {support_phone}',
            'account_credentials' => 'Dear {customer_name}, your {isp_name} account credentials: Username: {username}, Password: {password}. Portal: {isp_name}',
            'bill_generated' => 'Dear {customer_name}, your internet bill of {currency}{bill_amount} has been generated. Due date is {due_date}. - {isp_name}',
            'payment_received', 'payment_submitted' => 'Dear {customer_name}, we received your payment of {currency}{payment_amount} and submitted for verification. TrxID: {trx_id}. - {isp_name}',
            'payment_approved' => 'Dear {customer_name}, your payment of {currency}{payment_amount} is verified and approved. Remaining due: {currency}{due_amount}. Thank you, {isp_name}!',
            'payment_rejected' => 'Dear {customer_name}, your payment of {currency}{payment_amount} could not be verified. Please contact support or resubmit. - {isp_name}',
            'payment_receipt' => 'Payment Receipt: {isp_name} received {currency}{payment_amount} from {customer_name} ({customer_id}). TrxID: {trx_id}. Balance: {currency}{due_amount}.',
            'due_reminder' => 'Dear {customer_name}, reminder: your internet balance of {currency}{due_amount} is overdue. Please clear dues to avoid service interruption. - {isp_name}',
            'upcoming_expiry' => 'Dear {customer_name}, your internet plan will expire on {expiry_date}. Please clear bill of {currency}{bill_amount} to continue uninterrupted service. - {isp_name}',
            'service_suspended' => 'Dear {customer_name}, your internet service has been suspended due to overdue balance of {currency}{due_amount}. Please pay now to reactivate. - {isp_name}',
            'service_restored' => 'Dear {customer_name}, your internet connection has been successfully reactivated. Enjoy ultra fast fiber with {isp_name}!',
            'package_changed' => 'Dear {customer_name}, your internet plan is now changed to {package_name}. Thank you for choosing {isp_name}!',
            'ticket_created' => 'Dear {customer_name}, your support ticket #{ticket_number} has been registered. Our technician will attend to it shortly. - {isp_name}',
            'ticket_update' => 'Dear {customer_name}, your support ticket #{ticket_number} status is updated to {status}. - {isp_name}',
            'ticket_reply' => 'Dear {customer_name}, new response on your ticket #{ticket_number}. Please check your customer portal. - {isp_name}',
            'installation_update' => 'Dear {customer_name}, your fiber installation order is scheduled for {installation_date}. Our field team will contact you. - {isp_name}',
            'general_notice' => 'Notice from {isp_name}: Dear {customer_name}, thank you for choosing our optical broadband network.',
            default => 'Notice from {isp_name}: Dear {customer_name}, thank you for choosing our optical broadband network.',
        };
    }

    /**
     * Record SMS delivery audit log safely without exposing secrets.
     */
    protected function recordLog(
        ?Customer $customer,
        string $phone,
        string $eventType,
        string $message,
        string $status,
        ?string $provider = null,
        ?string $responseCode = null,
        ?string $responseBody = null,
        ?string $errorMessage = null,
        ?string $sentAt = null
    ): SmsLog {
        // Redact any credential pattern from the persisted message text
        $safeMessage = preg_replace('/(password|pass|pin)[\s:=]+([^\s,;]+)/i', '$1: ********', $message);

        return SmsLog::create([
            'customer_id' => $customer?->id,
            'recipient_phone' => $phone,
            'masked_phone' => SmsLog::mask($phone),
            'event_type' => $eventType,
            'message' => $safeMessage,
            'status' => $status,
            'provider' => $provider,
            'response_code' => $responseCode,
            'response_body' => $responseBody ? substr($responseBody, 0, 500) : null,
            'error_message' => $errorMessage,
            'sent_at' => $sentAt,
        ]);
    }
}
