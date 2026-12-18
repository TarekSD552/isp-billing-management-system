<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\SmsLog;
use App\Services\SettingService;
use App\Services\Sms\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsController extends Controller
{
    public function __construct(
        protected SettingService $settingService,
        protected SmsService $smsService
    ) {}

    protected function authorizeSms(): void
    {
        if (! auth()->user()->hasPermission('settings.manage') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. SMS Gateway configuration requires settings.manage permission.');
        }
    }

    /**
     * Show SMS gateway configuration, event toggles, and templates.
     */
    public function settings(): View
    {
        $this->authorizeSms();

        $settings = $this->settingService->all();

        $providers = [
            'generic_http' => 'Generic HTTP / REST API (Universal)',
            'alpha_sms' => 'Alpha Net SMS Gateway (Bangladesh)',
            'greenweb' => 'Greenweb SMS Gateway (Bangladesh)',
            'bulksms_bd' => 'BulkSMS BD Gateway (Bangladesh)',
        ];

        return view('admin.settings.sms', compact('settings', 'providers'));
    }

    /**
     * Update SMS settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorizeSms();

        $validated = $request->validate([
            'sms_notifications_enabled' => ['nullable', 'boolean'],
            'sms_provider' => ['required', 'string', 'in:generic_http,alpha_sms,greenweb,bulksms_bd'],
            'sms_api_url' => ['nullable', 'string', 'max:255'],
            'sms_api_key' => ['nullable', 'string', 'max:255'],
            'sms_sender_id' => ['nullable', 'string', 'max:50'],
            'sms_http_method' => ['required', 'in:POST,GET'],
            'sms_to_param' => ['nullable', 'string', 'max:50'],
            'sms_message_param' => ['nullable', 'string', 'max:50'],

            // Event toggles
            'sms_event_registration' => ['nullable', 'boolean'],
            'sms_event_account_credentials' => ['nullable', 'boolean'],
            'sms_event_bill_generated' => ['nullable', 'boolean'],
            'sms_event_payment_received' => ['nullable', 'boolean'],
            'sms_event_payment_approved' => ['nullable', 'boolean'],
            'sms_event_payment_rejected' => ['nullable', 'boolean'],
            'sms_event_payment_receipt' => ['nullable', 'boolean'],
            'sms_event_due_reminder' => ['nullable', 'boolean'],
            'sms_event_upcoming_expiry' => ['nullable', 'boolean'],
            'sms_event_service_suspended' => ['nullable', 'boolean'],
            'sms_event_service_restored' => ['nullable', 'boolean'],
            'sms_event_package_changed' => ['nullable', 'boolean'],
            'sms_event_ticket_created' => ['nullable', 'boolean'],
            'sms_event_ticket_update' => ['nullable', 'boolean'],
            'sms_event_ticket_reply' => ['nullable', 'boolean'],
            'sms_event_installation_update' => ['nullable', 'boolean'],
            'sms_event_general_notice' => ['nullable', 'boolean'],

            // Templates
            'sms_template_registration' => ['nullable', 'string', 'max:500'],
            'sms_template_account_credentials' => ['nullable', 'string', 'max:500'],
            'sms_template_bill_generated' => ['nullable', 'string', 'max:500'],
            'sms_template_payment_received' => ['nullable', 'string', 'max:500'],
            'sms_template_payment_approved' => ['nullable', 'string', 'max:500'],
            'sms_template_payment_rejected' => ['nullable', 'string', 'max:500'],
            'sms_template_payment_receipt' => ['nullable', 'string', 'max:500'],
            'sms_template_due_reminder' => ['nullable', 'string', 'max:500'],
            'sms_template_upcoming_expiry' => ['nullable', 'string', 'max:500'],
            'sms_template_service_suspended' => ['nullable', 'string', 'max:500'],
            'sms_template_service_restored' => ['nullable', 'string', 'max:500'],
            'sms_template_package_changed' => ['nullable', 'string', 'max:500'],
            'sms_template_ticket_created' => ['nullable', 'string', 'max:500'],
            'sms_template_ticket_update' => ['nullable', 'string', 'max:500'],
            'sms_template_ticket_reply' => ['nullable', 'string', 'max:500'],
            'sms_template_installation_update' => ['nullable', 'string', 'max:500'],
            'sms_template_general_notice' => ['nullable', 'string', 'max:500'],
        ]);

        // Retain existing API key if masked or blank
        if (empty($validated['sms_api_key']) || $validated['sms_api_key'] === '********') {
            unset($validated['sms_api_key']);
        }

        // Convert boolean flags
        $boolKeys = [
            'sms_notifications_enabled',
            'sms_event_registration',
            'sms_event_account_credentials',
            'sms_event_bill_generated',
            'sms_event_payment_received',
            'sms_event_payment_approved',
            'sms_event_payment_rejected',
            'sms_event_payment_receipt',
            'sms_event_due_reminder',
            'sms_event_upcoming_expiry',
            'sms_event_service_suspended',
            'sms_event_service_restored',
            'sms_event_package_changed',
            'sms_event_ticket_created',
            'sms_event_ticket_update',
            'sms_event_ticket_reply',
            'sms_event_installation_update',
            'sms_event_general_notice',
        ];

        foreach ($boolKeys as $key) {
            $validated[$key] = $request->has($key) ? '1' : '0';
        }

        $this->settingService->updateMany($validated, 'sms');

        AuditLog::record(
            'sms_settings_updated',
            'Updated SMS gateway configuration, event toggles, and notification templates',
            null,
            ['provider' => $validated['sms_provider'], 'enabled' => $validated['sms_notifications_enabled']]
        );

        return redirect()->route('admin.sms.settings')->with('success', 'SMS gateway settings and templates updated successfully.');
    }

    /**
     * Send test SMS to a designated number.
     */
    public function testSend(Request $request): RedirectResponse
    {
        $this->authorizeSms();

        $request->validate([
            'test_phone' => ['required', 'string', 'min:10', 'max:20'],
            'test_message' => ['required', 'string', 'max:200'],
        ]);

        $log = $this->smsService->send($request->test_phone, $request->test_message, 'test_dispatch');

        if ($log->status === 'sent') {
            return back()->with('success', "Test SMS successfully delivered to {$log->masked_phone}. Provider response: {$log->response_code}");
        }

        if ($log->status === 'not_configured') {
            return back()->with('warning', 'SMS Not Configured: Gateway API credentials are missing.');
        }

        return back()->with('error', "Test SMS dispatch failed: {$log->error_message} (Status: {$log->status})");
    }

    /**
     * View SMS dispatch audit logs with filtering and pagination.
     */
    public function logs(Request $request): View
    {
        $this->authorizeSms();

        $query = SmsLog::with('customer')->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->event_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('masked_phone', 'like', "%{$search}%")
                    ->orWhere('recipient_phone', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => SmsLog::count(),
            'sent' => SmsLog::where('status', 'sent')->count(),
            'failed' => SmsLog::where('status', 'failed')->count(),
            'disabled' => SmsLog::where('status', 'disabled')->count(),
        ];

        return view('admin.settings.sms-logs', compact('logs', 'stats'));
    }

    /**
     * Show SMS Balance and Gateway status.
     */
    public function balance(): View
    {
        $this->authorizeSms();

        $settings = $this->settingService->all();
        $provider = $settings['sms_provider'] ?? 'generic_http';
        $enabled = (bool) ($settings['sms_notifications_enabled'] ?? false);
        $senderId = $settings['sms_sender_id'] ?? 'N/A';

        $totalSent = SmsLog::where('status', 'sent')->count();
        $monthSent = SmsLog::where('status', 'sent')->whereMonth('created_at', now()->month)->count();
        $failedCount = SmsLog::where('status', 'failed')->count();

        // Configured remaining credit or estimation based on settings
        $gatewayBalance = $settings['sms_gateway_balance'] ?? 'Active / Connected';

        $recentLogs = SmsLog::orderByDesc('id')->take(8)->get();

        return view('admin.sms.balance', compact(
            'provider',
            'enabled',
            'senderId',
            'totalSent',
            'monthSent',
            'failedCount',
            'gatewayBalance',
            'recentLogs'
        ));
    }

    /**
     * Show Send SMS form.
     */
    public function sendForm(): View
    {
        $this->authorizeSms();

        $areas = Area::orderBy('name')->get();
        $packages = Package::orderBy('name')->get();
        $customers = Customer::where('status', 'active')->orderBy('name')->get(['id', 'name', 'phone', 'username']);

        return view('admin.sms.send', compact('areas', 'packages', 'customers'));
    }

    /**
     * Dispatch single or bulk custom SMS.
     */
    public function sendSubmit(Request $request): RedirectResponse
    {
        $this->authorizeSms();

        $validated = $request->validate([
            'recipient_type' => ['required', 'string', 'in:single,custom_number,all_active,by_area,by_package'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'custom_phone' => ['nullable', 'string', 'max:20'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'message' => ['required', 'string', 'max:450'],
        ]);

        $recipients = [];

        if ($validated['recipient_type'] === 'single' && ! empty($validated['customer_id'])) {
            $customer = Customer::find($validated['customer_id']);
            if ($customer && $customer->phone) {
                $recipients[] = ['phone' => $customer->phone, 'customer' => $customer];
            }
        } elseif ($validated['recipient_type'] === 'custom_number' && ! empty($validated['custom_phone'])) {
            $recipients[] = ['phone' => $validated['custom_phone'], 'customer' => null];
        } elseif ($validated['recipient_type'] === 'all_active') {
            $customers = Customer::where('status', 'active')->whereNotNull('phone')->get();
            foreach ($customers as $c) {
                $recipients[] = ['phone' => $c->phone, 'customer' => $c];
            }
        } elseif ($validated['recipient_type'] === 'by_area' && ! empty($validated['area_id'])) {
            $customers = Customer::where('area_id', $validated['area_id'])->whereNotNull('phone')->get();
            foreach ($customers as $c) {
                $recipients[] = ['phone' => $c->phone, 'customer' => $c];
            }
        } elseif ($validated['recipient_type'] === 'by_package' && ! empty($validated['package_id'])) {
            $customers = Customer::where('package_id', $validated['package_id'])->whereNotNull('phone')->get();
            foreach ($customers as $c) {
                $recipients[] = ['phone' => $c->phone, 'customer' => $c];
            }
        }

        if (empty($recipients)) {
            return back()->with('error', 'No valid recipients found for the selected criteria.');
        }

        $sentCount = 0;
        $failCount = 0;

        foreach ($recipients as $recipient) {
            $log = $this->smsService->send(
                $recipient['phone'],
                $validated['message'],
                'custom_broadcast',
                $recipient['customer']
            );

            if ($log->status === 'sent') {
                $sentCount++;
            } else {
                $failCount++;
            }
        }

        AuditLog::record(
            'sms_broadcast_sent',
            "Dispatched SMS broadcast to {$sentCount} recipients (Failed/Skipped: {$failCount})",
            null,
            ['type' => $validated['recipient_type'], 'sent' => $sentCount, 'failed' => $failCount]
        );

        return redirect()->route('admin.sms.logs')->with('success', "SMS dispatched: {$sentCount} delivered successfully, {$failCount} skipped/failed.");
    }

    /**
     * Show Alert SMS dispatch screen.
     */
    public function alertsForm(): View
    {
        $this->authorizeSms();

        $areas = Area::orderBy('name')->get();

        $dueCustomersCount = Customer::whereHas('bills', function ($q) {
            $q->whereIn('status', ['unpaid', 'partially_paid', 'overdue']);
        })->count();

        $expiringCustomersCount = Customer::where('status', 'active')
            ->whereNotNull('billing_cycle_end')
            ->whereBetween('billing_cycle_end', [now()->startOfDay(), now()->addDays(3)->endOfDay()])
            ->count();

        return view('admin.sms.alerts', compact('areas', 'dueCustomersCount', 'expiringCustomersCount'));
    }

    /**
     * Dispatch automated alert campaign.
     */
    public function dispatchAlerts(Request $request): RedirectResponse
    {
        $this->authorizeSms();

        $validated = $request->validate([
            'alert_type' => ['required', 'string', 'in:due_reminder,upcoming_expiry,service_notice'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'custom_message' => ['nullable', 'string', 'max:450'],
        ]);

        $customers = collect();

        if ($validated['alert_type'] === 'due_reminder') {
            $customers = Customer::whereHas('bills', function ($q) {
                $q->whereIn('status', ['unpaid', 'partially_paid', 'overdue']);
            })->whereNotNull('phone')->get();
        } elseif ($validated['alert_type'] === 'upcoming_expiry') {
            $customers = Customer::where('status', 'active')
                ->whereNotNull('phone')
                ->whereNotNull('billing_cycle_end')
                ->whereBetween('billing_cycle_end', [now()->startOfDay(), now()->addDays(3)->endOfDay()])
                ->get();
        } elseif ($validated['alert_type'] === 'service_notice') {
            $query = Customer::where('status', 'active')->whereNotNull('phone');
            if (! empty($validated['area_id'])) {
                $query->where('area_id', $validated['area_id']);
            }
            $customers = $query->get();
        }

        if ($customers->isEmpty()) {
            return back()->with('info', 'No matching customers found for this alert campaign.');
        }

        $sentCount = 0;
        foreach ($customers as $customer) {
            $message = ! empty($validated['custom_message'])
                ? $validated['custom_message']
                : "Dear {$customer->name}, this is an alert regarding your internet service from ".isp_name();

            $log = $this->smsService->send(
                $customer->phone,
                $message,
                $validated['alert_type'],
                $customer
            );

            if ($log->status === 'sent') {
                $sentCount++;
            }
        }

        AuditLog::record(
            'sms_alert_campaign_dispatched',
            "Executed SMS alert campaign '{$validated['alert_type']}' for {$sentCount} customers.",
            null,
            ['type' => $validated['alert_type'], 'sent' => $sentCount]
        );

        return redirect()->route('admin.sms.logs')->with('success', "Alert campaign sent to {$sentCount} customers successfully.");
    }
}
