@extends('layouts.app')

@section('title', __('settings.sms_title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left" style="min-width: 0;">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
            </svg>
        </div>
        <div style="min-width: 0;">
            <h1 class="rd-page-title" style="white-space: normal; word-break: normal;">{{ __('settings.sms_management') }}</h1>
            <p class="rd-page-subtitle">{{ __('settings.sms_subtitle') }}</p>
        </div>
    </div>

    <div class="rd-header-actions">
        <a href="{{ route('admin.sms.logs') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ __('settings.view_sms_logs') }}</span>
        </a>
    </div>
</div>

{{-- Hidden or root Form for Settings Update --}}
<form action="{{ route('admin.sms.update') }}" method="POST" id="sms-settings-form">
    @csrf
</form>

{{-- ROW 1: [Gateway Provider Configuration] [Test Gateway Connection] --}}
<div class="rd-grid-responsive rd-grid-sms-row1" style="gap: 1.5rem; margin-bottom: 1.5rem; align-items: start;">
    <!-- Gateway Credentials Card -->
    <div class="rd-card">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                </svg>
                <span>Gateway Provider Configuration</span>
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <input type="checkbox" id="sms_enabled" name="sms_notifications_enabled" value="1" form="sms-settings-form" {{ ($settings['sms_notifications_enabled'] ?? '0') == '1' ? 'checked' : '' }}>
                <label for="sms_enabled" style="font-size: 0.85rem; font-weight: 700; color: var(--text-main); cursor: pointer;">Enable SMS Notifications</label>
            </div>
        </div>

        <div class="rd-card-body" style="padding: 1.5rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                <div class="form-group">
                    <label class="form-label">SMS Provider Gateway</label>
                    <select name="sms_provider" form="sms-settings-form" class="form-control">
                        @foreach($providers as $key => $label)
                        <option value="{{ $key }}" {{ ($settings['sms_provider'] ?? '') == $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Approved Sender ID / Masking</label>
                    <input type="text" name="sms_sender_id" form="sms-settings-form" class="form-control" value="{{ $settings['sms_sender_id'] ?? 'RONGDHONU' }}" placeholder="e.g. RONGDHONU">
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label class="form-label">Gateway API Endpoint URL</label>
                <input type="text" name="sms_api_url" form="sms-settings-form" class="form-control" value="{{ $settings['sms_api_url'] ?? '' }}" placeholder="https://api.sms-provider.com/v1/send">
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                <div class="form-group">
                    <label class="form-label">API Key / Token / Secret</label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="sms_api_key" id="sms_api_key" form="sms-settings-form" class="form-control pw-toggle-input" value="{{ !empty($settings['sms_api_key']) ? '********' : '' }}" placeholder="Enter Gateway API Key">
                        <button type="button" class="pw-toggle-btn" onclick="togglePw(this)" aria-label="Show password" title="Show password" tabindex="-1">
                            <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">HTTP Method</label>
                    <select name="sms_http_method" form="sms-settings-form" class="form-control">
                        <option value="POST" {{ ($settings['sms_http_method'] ?? 'POST') == 'POST' ? 'selected' : '' }}>POST (Form / JSON)</option>
                        <option value="GET" {{ ($settings['sms_http_method'] ?? '') == 'GET' ? 'selected' : '' }}>GET (URL Params)</option>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                <div class="form-group">
                    <label class="form-label">Mobile Param Name (for Generic HTTP)</label>
                    <input type="text" name="sms_to_param" form="sms-settings-form" class="form-control" value="{{ $settings['sms_to_param'] ?? 'to' }}" placeholder="to / number / recipient">
                </div>

                <div class="form-group">
                    <label class="form-label">Message Param Name (for Generic HTTP)</label>
                    <input type="text" name="sms_message_param" form="sms-settings-form" class="form-control" value="{{ $settings['sms_message_param'] ?? 'message' }}" placeholder="message / text / msg">
                </div>
            </div>

            <button type="submit" form="sms-settings-form" class="rd-btn rd-btn-primary" style="margin-top: 0.5rem;">
                Save Gateway Configuration
            </button>
        </div>
    </div>

    <!-- Test Gateway Connection Card -->
    <div class="rd-card">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                </svg>
                <span>Test Gateway Connection</span>
            </div>
        </div>
        <div class="rd-card-body" style="padding: 1.5rem;">
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0; margin-bottom: 1.25rem;">
                Dispatch an instant test SMS to verify provider connectivity, API tokens, and sender ID authorization.
            </p>

            <form action="{{ route('admin.sms.test') }}" method="POST" id="test-sms-form">
                @csrf
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label class="form-label">Recipient Mobile Number</label>
                    <input type="text" name="test_phone" class="form-control" required placeholder="e.g. 01700000000">
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label class="form-label">Test Message Content</label>
                    <textarea name="test_message" class="form-control" rows="2" required>Testing Rongdhonu.net SMS Gateway dispatch.</textarea>
                </div>

                <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; justify-content: center;">
                    Send Test SMS
                </button>
            </form>
        </div>
    </div>
</div>

{{-- ROW 2: [Automated Event Triggers & Templates] [Dynamic Placeholders] --}}
<div class="rd-grid-responsive rd-grid-sms-row2" style="gap: 1.5rem; align-items: start;">
    <!-- Event Triggers & Templates Card -->
    <div class="rd-card">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
                <span>Automated Event Triggers &amp; Templates</span>
            </div>
        </div>

        <div class="rd-card-body" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Template 1: Registration -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">1. New Customer Registration</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_registration" form="sms-settings-form" value="1" {{ ($settings['sms_event_registration'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_registration" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_registration'] ?? 'Welcome to {isp_name}, {customer_name}! Your customer ID is {customer_id}. Subscribed Plan: {package_name}. Helpline: {support_phone}' }}</textarea>
            </div>

            <!-- Template 2: Account Credentials -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">2. Account &amp; PPPoE Credentials</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_account_credentials" form="sms-settings-form" value="1" {{ ($settings['sms_event_account_credentials'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_account_credentials" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_account_credentials'] ?? 'Dear {customer_name}, your {isp_name} account credentials: Username: {username}, Password: {password}. Portal: {isp_name}' }}</textarea>
            </div>

            <!-- Template 3: Bill Generated -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">3. Monthly Bill Generated</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_bill_generated" form="sms-settings-form" value="1" {{ ($settings['sms_event_bill_generated'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_bill_generated" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_bill_generated'] ?? 'Dear {customer_name}, your internet bill of {currency}{bill_amount} has been generated. Due date is {due_date}. - {isp_name}' }}</textarea>
            </div>

            <!-- Template 4: Due Reminder -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">4. Overdue Balance Reminder</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_due_reminder" form="sms-settings-form" value="1" {{ ($settings['sms_event_due_reminder'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_due_reminder" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_due_reminder'] ?? 'Dear {customer_name}, reminder: your internet balance of {currency}{due_amount} is overdue. Please clear dues to avoid service interruption. - {isp_name}' }}</textarea>
            </div>

            <!-- Template 5: Upcoming Expiry -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">5. Upcoming Expiry Notice</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_upcoming_expiry" form="sms-settings-form" value="1" {{ ($settings['sms_event_upcoming_expiry'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_upcoming_expiry" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_upcoming_expiry'] ?? 'Dear {customer_name}, your internet plan will expire on {expiry_date}. Please clear bill of {currency}{bill_amount} to continue uninterrupted service. - {isp_name}' }}</textarea>
            </div>

            <!-- Template 6: Service Suspended -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">6. Service Suspension</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_service_suspended" form="sms-settings-form" value="1" {{ ($settings['sms_event_service_suspended'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_service_suspended" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_service_suspended'] ?? 'Dear {customer_name}, your internet service has been suspended due to overdue balance of {currency}{due_amount}. Please pay now to reactivate. - {isp_name}' }}</textarea>
            </div>

            <!-- Template 7: Service Restored -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">7. Service Reactivation / Restored</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_service_restored" form="sms-settings-form" value="1" {{ ($settings['sms_event_service_restored'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_service_restored" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_service_restored'] ?? 'Dear {customer_name}, your internet connection has been successfully reactivated. Enjoy ultra fast fiber with {isp_name}!' }}</textarea>
            </div>

            <!-- Template 8: Payment Received / Submitted -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">8. Payment Submitted</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_payment_received" form="sms-settings-form" value="1" {{ ($settings['sms_event_payment_received'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_payment_received" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_payment_received'] ?? 'Dear {customer_name}, we received your payment of {currency}{payment_amount} and submitted for verification. TrxID: {trx_id}. - {isp_name}' }}</textarea>
            </div>

            <!-- Template 9: Payment Approved -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">9. Payment Approved &amp; Verified</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_payment_approved" form="sms-settings-form" value="1" {{ ($settings['sms_event_payment_approved'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_payment_approved" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_payment_approved'] ?? 'Dear {customer_name}, your payment of {currency}{payment_amount} is verified and approved. Remaining due: {currency}{due_amount}. Thank you, {isp_name}!' }}</textarea>
            </div>

            <!-- Template 10: Payment Rejected -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">10. Payment Rejected</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_payment_rejected" form="sms-settings-form" value="1" {{ ($settings['sms_event_payment_rejected'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_payment_rejected" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_payment_rejected'] ?? 'Dear {customer_name}, your payment of {currency}{payment_amount} could not be verified. Please contact support or resubmit. - {isp_name}' }}</textarea>
            </div>

            <!-- Template 11: Payment Receipt -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">11. Payment Receipt</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_payment_receipt" form="sms-settings-form" value="1" {{ ($settings['sms_event_payment_receipt'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_payment_receipt" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_payment_receipt'] ?? 'Payment Receipt: {isp_name} received {currency}{payment_amount} from {customer_name} ({customer_id}). TrxID: {trx_id}. Balance: {currency}{due_amount}.' }}</textarea>
            </div>

            <!-- Template 12: Package Changed -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">12. Package Upgrade / Plan Changed</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_package_changed" form="sms-settings-form" value="1" {{ ($settings['sms_event_package_changed'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_package_changed" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_package_changed'] ?? 'Dear {customer_name}, your internet plan is now changed to {package_name}. Thank you for choosing {isp_name}!' }}</textarea>
            </div>

            <!-- Template 13: Ticket Created -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">13. Support Ticket Logged</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_ticket_created" form="sms-settings-form" value="1" {{ ($settings['sms_event_ticket_created'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_ticket_created" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_ticket_created'] ?? 'Dear {customer_name}, your support ticket #{ticket_number} has been registered. Our technician will attend to it shortly. - {isp_name}' }}</textarea>
            </div>

            <!-- Template 14: Trouble Ticket Update -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">14. Support Ticket Status Update</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_ticket_update" form="sms-settings-form" value="1" {{ ($settings['sms_event_ticket_update'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_ticket_update" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_ticket_update'] ?? 'Dear {customer_name}, your support ticket #{ticket_number} status is updated to {status}. - {isp_name}' }}</textarea>
            </div>

            <!-- Template 15: Trouble Ticket Reply -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">15. Support Ticket Response</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_ticket_reply" form="sms-settings-form" value="1" {{ ($settings['sms_event_ticket_reply'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_ticket_reply" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_ticket_reply'] ?? 'Dear {customer_name}, new response on your ticket #{ticket_number}. Please check your customer portal. - {isp_name}' }}</textarea>
            </div>

            <!-- Template 16: Installation Update -->
            <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">16. Fiber Installation Update</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_installation_update" form="sms-settings-form" value="1" {{ ($settings['sms_event_installation_update'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_installation_update" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_installation_update'] ?? 'Dear {customer_name}, your fiber installation order is scheduled for {installation_date}. Our field team will contact you. - {isp_name}' }}</textarea>
            </div>

            <!-- Template 17: General Notice -->
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                    <label style="font-weight: 700; color: var(--text-main);">17. General Broadcast Notice</label>
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer;">
                        <input type="checkbox" name="sms_event_general_notice" form="sms-settings-form" value="1" {{ ($settings['sms_event_general_notice'] ?? '1') == '1' ? 'checked' : '' }}>
                        Enable Event
                    </label>
                </div>
                <textarea name="sms_template_general_notice" form="sms-settings-form" class="form-control" rows="2">{{ $settings['sms_template_general_notice'] ?? 'Notice from {isp_name}: Dear {customer_name}, thank you for choosing our optical broadband network.' }}</textarea>
            </div>

            <button type="submit" form="sms-settings-form" class="rd-btn rd-btn-primary" style="align-self: flex-start; margin-top: 0.5rem;">
                Save SMS Settings &amp; Templates
            </button>
        </div>
    </div>

    <!-- Template Variables Helper -->
    <div class="rd-card" style="position: sticky; top: 85px;">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" />
                </svg>
                <span>Dynamic Placeholders</span>
            </div>
        </div>
        <div class="rd-card-body" style="padding: 1.25rem;">
            <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.65rem; font-size: 0.82rem;">
                <li><code style="color: var(--cyan-fiber);">{customer_name}</code> - Customer's Full Name</li>
                <li><code style="color: var(--cyan-fiber);">{customer_id}</code> - Customer ID / Code</li>
                <li><code style="color: var(--cyan-fiber);">{username}</code> - PPPoE / Portal Username</li>
                <li><code style="color: var(--cyan-fiber);">{password}</code> - Initial Account Password</li>
                <li><code style="color: var(--cyan-fiber);">{package_name}</code> - Internet Plan Name</li>
                <li><code style="color: var(--cyan-fiber);">{bill_amount}</code> - Generated Bill Amount</li>
                <li><code style="color: var(--cyan-fiber);">{due_amount}</code> - Current Balance Due</li>
                <li><code style="color: var(--cyan-fiber);">{payment_amount}</code> - Collected Payment Amount</li>
                <li><code style="color: var(--cyan-fiber);">{due_date}</code> - Bill Due Date</li>
                <li><code style="color: var(--cyan-fiber);">{expiry_date}</code> - Expiry / Validity Date</li>
                <li><code style="color: var(--cyan-fiber);">{trx_id}</code> - Payment Transaction ID</li>
                <li><code style="color: var(--cyan-fiber);">{ticket_number}</code> - Trouble Ticket Number</li>
                <li><code style="color: var(--cyan-fiber);">{status}</code> - Current Status (e.g. resolved)</li>
                <li><code style="color: var(--cyan-fiber);">{installation_date}</code> - Scheduled Installation Date</li>
                <li><code style="color: var(--cyan-fiber);">{isp_name}</code> - Centralized ISP Branding</li>
                <li><code style="color: var(--cyan-fiber);">{support_phone}</code> - Helpdesk Phone Number</li>
                <li><code style="color: var(--cyan-fiber);">{currency}</code> - Currency Symbol (৳)</li>
            </ul>
        </div>
    </div>
</div>
@endsection
