@extends('layouts.app')

@section('title', __('settings.settings_title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title">{!! __('settings.settings_management') !!}</h1>
            <p class="rd-page-subtitle">{{ __('settings.settings_subtitle') }}</p>
        </div>
    </div>
</div>

<form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <div class="rd-tabs" id="settingTabs">
        <button type="button" class="rd-tab-item active" onclick="showTab('branding')">{!! __('settings.tab_branding') !!}</button>
        <button type="button" class="rd-tab-item" onclick="showTab('contact')">{!! __('settings.tab_contact') !!}</button>
        <button type="button" class="rd-tab-item" onclick="showTab('billing')">{{ __('settings.tab_billing') }}</button>
        <button type="button" class="rd-tab-item" onclick="showTab('payments')">{{ __('settings.tab_payments') }}</button>
        <button type="button" class="rd-tab-item" onclick="showTab('localization')">{!! __('settings.tab_localization') !!}</button>
        <button type="button" class="rd-tab-item" onclick="showTab('subscription')">SaaS Subscription</button>
    </div>

    <!-- Tab 1: Branding & Identity -->
    <div class="rd-card" id="tabContentBranding">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>{!! __('settings.brand_identity_presence') !!}</span>
            </div>
            <span class="rd-badge badge-info">{{ __('settings.updates_instantly') }}</span>
        </div>

        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="rd-form-group">
                    <label class="rd-label" for="system_name">System Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="system_name" id="system_name" class="rd-input" value="{{ old('system_name', $settings['system_name'] ?? isp_name()) }}" required>
                    <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Used in browser tabs and command center headers</span>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="isp_name">Official ISP Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="isp_name" id="isp_name" class="rd-input" value="{{ old('isp_name', $settings['isp_name'] ?? isp_name()) }}" required>
                    <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Official trade name printed on customer invoices and receipts</span>
                </div>

                <div class="rd-form-group" style="grid-column: span 2;">
                    <label class="rd-label" for="tagline">ISP Brand Tagline</label>
                    <input type="text" name="tagline" id="tagline" class="rd-input" value="{{ old('tagline', $settings['tagline'] ?? '') }}" placeholder="High Speed Fiber Broadband & Internet Solutions">
                </div>

                <!-- Logo Upload & Preview -->
                <div class="rd-form-group settings-upload-container">
                    <label class="rd-label" for="logo">ISP Official Logo</label>
                    <div style="display: flex; align-items: center; gap: 1.25rem; margin-top: 0.5rem;">
                        <div class="settings-preview-box" id="logoPreviewContainer" style="width: 64px; height: 64px; display: flex; align-items: center; justify-content: center; overflow: hidden; padding: 4px;">
                            @if(isp_logo())
                                <img src="{{ isp_logo() }}" alt="Current Logo" style="max-height: 100%; max-width: 100%; object-fit: contain;" onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='inline-block';}">
                                <span style="display: none; font-weight: 800; font-size: 1.5rem; color: var(--primary-light);">{{ strtoupper(substr($settings['isp_name'] ?? 'R', 0, 1)) }}</span>
                            @else
                                <span style="font-weight: 800; font-size: 1.5rem; color: var(--primary-light);">{{ strtoupper(substr($settings['isp_name'] ?? 'R', 0, 1)) }}</span>
                            @endif
                        </div>
                        <div style="flex: 1;">
                            <input type="file" name="logo" id="logo" class="rd-input" accept="image/png,image/jpeg,image/webp,image/svg+xml" style="padding: 0.4rem;">
                            <span style="font-size: 0.75rem; color: var(--text-dim); display: block; margin-top: 0.35rem;">Formats: PNG, JPG, WEBP, SVG (Max 2MB). Replaces default brand mark everywhere.</span>
                        </div>
                    </div>
                    @if(isp_logo())
                        <div style="margin-top: 0.75rem;">
                            <label style="font-size: 0.82rem; color: var(--text-muted); display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer;">
                                <input type="checkbox" name="remove_logo" value="1">
                                <span>Reset / remove custom logo (revert to default badge)</span>
                            </label>
                        </div>
                    @endif
                </div>

                <!-- Favicon Upload & Preview -->
                <div class="rd-form-group settings-upload-container">
                    <label class="rd-label" for="favicon">Browser Favicon</label>
                    <div style="display: flex; align-items: center; gap: 1.25rem; margin-top: 0.5rem;">
                        <div class="settings-preview-box" id="faviconPreviewContainer" style="width: 48px; height: 48px; display: flex; align-items: center; justify-content: center; overflow: hidden; padding: 4px;">
                            @if(isp_favicon())
                                <img src="{{ isp_favicon() }}" alt="Current Favicon" style="max-height: 100%; max-width: 100%; object-fit: contain;" onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='inline-block';}">
                                <span style="display: none; font-size: 1.25rem;">🌐</span>
                            @else
                                <span style="font-size: 1.25rem;">🌐</span>
                            @endif
                        </div>
                        <div style="flex: 1;">
                            <input type="file" name="favicon" id="favicon" class="rd-input" accept="image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml,image/jpeg" style="padding: 0.4rem;">
                            <span style="font-size: 0.75rem; color: var(--text-dim); display: block; margin-top: 0.35rem;">Formats: ICO, PNG, SVG (Max 2MB, square 32x32 recommended).</span>
                        </div>
                    </div>
                    @if(isp_favicon())
                        <div style="margin-top: 0.75rem;">
                            <label style="font-size: 0.82rem; color: var(--text-muted); display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer;">
                                <input type="checkbox" name="remove_favicon" value="1">
                                <span>Reset / remove custom favicon</span>
                            </label>
                        </div>
                    @endif
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="developer_credit">Developer Credit (Fixed Copyright) <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="developer_credit" id="developer_credit" class="rd-input" value="{{ old('developer_credit', $settings['developer_credit'] ?? '© Tarek Rahaman') }}" required>
                    <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Default: &copy; Tarek Rahaman</span>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="footer_text">Global Footer Text <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="footer_text" id="footer_text" class="rd-input" value="{{ old('footer_text', $settings['footer_text'] ?? ('© ' . date('Y') . ' ' . isp_name() . '. All rights reserved. Developed by Tarek Rahaman')) }}" required>
                    <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Displayed in admin and customer portal bottom footers</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 2: Office & Contact -->
    <div class="rd-card" id="tabContentContact" style="display: none;">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                </svg>
                <span>Contact Channels & Physical Address</span>
            </div>
        </div>

        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="rd-form-group">
                    <label class="rd-label" for="phone">Official Office Phone <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="phone" id="phone" class="rd-input" value="{{ old('phone', $settings['phone'] ?? isp_phone()) }}" required>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="support_phone">24/7 Helpline / Support Phone</label>
                    <input type="text" name="support_phone" id="support_phone" class="rd-input" value="{{ old('support_phone', $settings['support_phone'] ?? isp_support_phone()) }}">
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="email">Support Email Address <span style="color: var(--danger);">*</span></label>
                    <input type="email" name="email" id="email" class="rd-input" value="{{ old('email', $settings['email'] ?? isp_email()) }}" required>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="billing_email">Billing Inquiries Email</label>
                    <input type="email" name="billing_email" id="billing_email" class="rd-input" value="{{ old('billing_email', $settings['billing_email'] ?? isp_email()) }}">
                </div>

                <div class="rd-form-group" style="grid-column: span 2;">
                    <label class="rd-label" for="website">Official Website URL</label>
                    <input type="url" name="website" id="website" class="rd-input" value="{{ old('website', $settings['website'] ?? isp_website()) }}">
                </div>

                <div class="rd-form-group" style="grid-column: span 2;">
                    <label class="rd-label" for="address">Headquarters Office Address (Printed on Invoices)</label>
                    <textarea name="address" id="address" class="rd-textarea" rows="2">{{ old('address', $settings['address'] ?? isp_address()) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 3: Billing & Invoicing Rules -->
    <div class="rd-card" id="tabContentBilling" style="display: none;">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--warning);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Automated Billing, Grace Period & Suspension Rules</span>
            </div>
            <span class="rd-badge badge-warning">Enforced across billing cycles</span>
        </div>

        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="rd-form-group">
                    <label class="rd-label" for="billing_cycle">Default Billing Cycle Model <span style="color: var(--danger);">*</span></label>
                    <select name="billing_cycle" id="billing_cycle" class="rd-select" required>
                        <option value="monthly" {{ old('billing_cycle', $settings['billing_cycle'] ?? 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly (Fixed Day Cycle)</option>
                        <option value="prepaid" {{ old('billing_cycle', $settings['billing_cycle'] ?? '') === 'prepaid' ? 'selected' : '' }}>Prepaid (Advance Billing)</option>
                        <option value="postpaid" {{ old('billing_cycle', $settings['billing_cycle'] ?? '') === 'postpaid' ? 'selected' : '' }}>Postpaid (Arrears Billing)</option>
                    </select>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="auto_invoice_day">Default Bill Generation Day of Month <span style="color: var(--danger);">*</span></label>
                    <input type="number" name="auto_invoice_day" id="auto_invoice_day" class="rd-input" value="{{ old('auto_invoice_day', $settings['auto_invoice_day'] ?? 1) }}" min="1" max="28" required>
                    <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Day of each month (1 to 28) when automated bill generation triggers</span>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="billing_due_days">Bill Due Interval (Days) <span style="color: var(--danger);">*</span></label>
                    <input type="number" name="billing_due_days" id="billing_due_days" class="rd-input" value="{{ old('billing_due_days', $settings['billing_due_days'] ?? 7) }}" min="1" max="30" required>
                    <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Days from bill generation date until the bill is considered due</span>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="billing_grace_days">Grace Period (Days before cutoff) <span style="color: var(--danger);">*</span></label>
                    <input type="number" name="billing_grace_days" id="billing_grace_days" class="rd-input" value="{{ old('billing_grace_days', $settings['billing_grace_days'] ?? 3) }}" min="0" max="30" required>
                    <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Extra days allowed past due date before suspension rules engage</span>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="reminder_days_before_due">SMS Reminder Advance (Days) <span style="color: var(--danger);">*</span></label>
                    <input type="number" name="reminder_days_before_due" id="reminder_days_before_due" class="rd-input" value="{{ old('reminder_days_before_due', $settings['reminder_days_before_due'] ?? 2) }}" min="1" max="10" required>
                    <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Number of days before bill due date to send automated reminder SMS</span>
                </div>

                <div class="rd-form-group" style="display: flex; flex-direction: column; justify-content: center; gap: 0.75rem;">
                    <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; color: var(--text-main);">
                        <input type="checkbox" name="auto_suspend_unpaid" value="1" {{ !empty($settings['auto_suspend_unpaid']) ? 'checked' : '' }}>
                        <span><strong>Auto-suspend delinquent customers</strong> past grace period</span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; color: var(--text-main);">
                        <input type="checkbox" name="auto_restore_on_payment" value="1" {{ !empty($settings['auto_restore_on_payment']) ? 'checked' : '' }}>
                        <span><strong>Auto-restore suspended line</strong> immediately upon payment approval</span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; color: var(--text-main);">
                        <input type="checkbox" name="sms_reminders_enabled" value="1" {{ !empty($settings['sms_reminders_enabled']) ? 'checked' : '' }}>
                        <span><strong>Enable scheduled SMS payment reminders</strong></span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 4: Manual Payment Channels -->
    <div class="rd-card" id="tabContentPayments" style="display: none;">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #ec4899;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                </svg>
                <span>Manual Bangladesh Payment Channels (bKash, Nagad, Rocket, Bank, Cash)</span>
            </div>
            <span class="rd-badge badge-neutral">No online gateway required</span>
        </div>

        <div class="rd-card-body">
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.5rem;">
                Configure the manual payment instructions and merchant/personal numbers displayed to customers on their invoices and inside the Customer Portal.
            </p>

            <!-- bKash Box -->
            <div style="background: rgba(236, 72, 153, 0.05); border: 1px solid rgba(236, 72, 153, 0.25); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 700; color: #f472b6; margin: 0;">bKash</h3>
                    <label style="display: flex; align-items: center; gap: 0.4rem; cursor: pointer; color: var(--text-main); font-size: 0.88rem;">
                        <input type="checkbox" name="bkash_enabled" value="1" {{ !empty($settings['bkash_enabled']) ? 'checked' : '' }}>
                        <span>Enable bKash Channel</span>
                    </label>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="rd-form-group">
                        <label class="rd-label" for="bkash_account_type">bKash Account Type</label>
                        <input type="text" name="bkash_account_type" id="bkash_account_type" class="rd-input" value="{{ old('bkash_account_type', $settings['bkash_account_type'] ?? 'Personal') }}" placeholder="e.g. Personal / Merchant">
                    </div>
                    <div class="rd-form-group">
                        <label class="rd-label" for="bkash_merchant_number">bKash Account Number</label>
                        <input type="text" name="bkash_merchant_number" id="bkash_merchant_number" class="rd-input font-mono" value="{{ old('bkash_merchant_number', $settings['bkash_merchant_number'] ?? '01700000000') }}">
                    </div>
                    <div class="rd-form-group" style="grid-column: span 2;">
                        <label class="rd-label" for="bkash_instructions">bKash Payment Instructions</label>
                        <textarea name="bkash_instructions" id="bkash_instructions" class="rd-textarea" rows="2" placeholder="Send money to our bKash personal number with your Customer ID as reference.">{{ old('bkash_instructions', $settings['bkash_instructions'] ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Nagad Box -->
            <div style="background: rgba(249, 115, 22, 0.05); border: 1px solid rgba(249, 115, 22, 0.25); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 700; color: #fb923c; margin: 0;">Nagad</h3>
                    <label style="display: flex; align-items: center; gap: 0.4rem; cursor: pointer; color: var(--text-main); font-size: 0.88rem;">
                        <input type="checkbox" name="nagad_enabled" value="1" {{ !empty($settings['nagad_enabled']) ? 'checked' : '' }}>
                        <span>Enable Nagad Channel</span>
                    </label>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="rd-form-group">
                        <label class="rd-label" for="nagad_account_type">Nagad Account Type</label>
                        <input type="text" name="nagad_account_type" id="nagad_account_type" class="rd-input" value="{{ old('nagad_account_type', $settings['nagad_account_type'] ?? 'Personal') }}" placeholder="e.g. Personal / Merchant">
                    </div>
                    <div class="rd-form-group">
                        <label class="rd-label" for="nagad_merchant_number">Nagad Account Number</label>
                        <input type="text" name="nagad_merchant_number" id="nagad_merchant_number" class="rd-input font-mono" value="{{ old('nagad_merchant_number', $settings['nagad_merchant_number'] ?? '01700000000') }}">
                    </div>
                    <div class="rd-form-group" style="grid-column: span 2;">
                        <label class="rd-label" for="nagad_instructions">Nagad Payment Instructions</label>
                        <textarea name="nagad_instructions" id="nagad_instructions" class="rd-textarea" rows="2" placeholder="Send money to our Nagad personal number with your Customer ID in reference.">{{ old('nagad_instructions', $settings['nagad_instructions'] ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Rocket Box -->
            <div style="background: rgba(168, 85, 247, 0.05); border: 1px solid rgba(168, 85, 247, 0.25); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 700; color: #c084fc; margin: 0;">Rocket</h3>
                    <label style="display: flex; align-items: center; gap: 0.4rem; cursor: pointer; color: var(--text-main); font-size: 0.88rem;">
                        <input type="checkbox" name="rocket_enabled" value="1" {{ !empty($settings['rocket_enabled']) ? 'checked' : '' }}>
                        <span>Enable Rocket Channel</span>
                    </label>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="rd-form-group">
                        <label class="rd-label" for="rocket_account_type">Rocket Account Type</label>
                        <input type="text" name="rocket_account_type" id="rocket_account_type" class="rd-input" value="{{ old('rocket_account_type', $settings['rocket_account_type'] ?? 'Personal') }}" placeholder="e.g. Personal / Merchant">
                    </div>
                    <div class="rd-form-group">
                        <label class="rd-label" for="rocket_merchant_number">Rocket Account Number (With Check Digit)</label>
                        <input type="text" name="rocket_merchant_number" id="rocket_merchant_number" class="rd-input font-mono" value="{{ old('rocket_merchant_number', $settings['rocket_merchant_number'] ?? '017000000008') }}">
                    </div>
                    <div class="rd-form-group" style="grid-column: span 2;">
                        <label class="rd-label" for="rocket_instructions">Rocket Payment Instructions</label>
                        <textarea name="rocket_instructions" id="rocket_instructions" class="rd-textarea" rows="2" placeholder="Send money to our Rocket personal number with your Customer ID as reference.">{{ old('rocket_instructions', $settings['rocket_instructions'] ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Bank & Cash Box -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div style="background: rgba(59, 130, 246, 0.05); border: 1px solid rgba(59, 130, 246, 0.25); border-radius: var(--radius-md); padding: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                        <h3 style="font-size: 1.05rem; font-weight: 700; color: #60a5fa; margin: 0;">Bank Transfer</h3>
                        <label style="display: flex; align-items: center; gap: 0.4rem; cursor: pointer; color: var(--text-main); font-size: 0.88rem;">
                            <input type="checkbox" name="bank_enabled" value="1" {{ !empty($settings['bank_enabled']) ? 'checked' : '' }}>
                            <span>Enable</span>
                        </label>
                    </div>
                    <div class="rd-form-group">
                        <label class="rd-label" for="bank_payment_instructions">Bank Deposit Instructions</label>
                        <textarea name="bank_payment_instructions" id="bank_payment_instructions" class="rd-textarea" rows="3">{{ old('bank_payment_instructions', $settings['bank_payment_instructions'] ?? ('Bank: Official Bank | Account Name: ' . isp_name() . ' | Account No: Contact Office')) }}</textarea>
                    </div>
                </div>

                <div style="background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.25); border-radius: var(--radius-md); padding: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                        <h3 style="font-size: 1.05rem; font-weight: 700; color: #34d399; margin: 0;">Cash Collection</h3>
                        <label style="display: flex; align-items: center; gap: 0.4rem; cursor: pointer; color: var(--text-main); font-size: 0.88rem;">
                            <input type="checkbox" name="cash_enabled" value="1" {{ !empty($settings['cash_enabled']) ? 'checked' : '' }}>
                            <span>Enable</span>
                        </label>
                    </div>
                    <div class="rd-form-group">
                        <label class="rd-label" for="cash_instructions">Cash Office / Agent Instructions</label>
                        <textarea name="cash_instructions" id="cash_instructions" class="rd-textarea" rows="3">{{ old('cash_instructions', $settings['cash_instructions'] ?? 'Pay in cash at our main customer care center or to authorized area collection agents. Always collect a printed receipt.') }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 5: Localization & Integrations Overview -->
    <div class="rd-card" id="tabContentLocalization" style="display: none;">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" />
                </svg>
                <span>Localization & Infrastructure Integration Truth Matrix</span>
            </div>
        </div>

        <div class="rd-card-body">
            <h3 style="font-size: 0.95rem; font-weight: 700; color: var(--text-main); margin-bottom: 1rem; text-transform: uppercase; letter-spacing: 0.05em;">
                Bangladesh Localization Defaults
            </h3>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 1.25rem; margin-bottom: 2rem;">
                <div class="rd-form-group">
                    <label class="rd-label" for="currency_symbol">Currency Symbol <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="currency_symbol" id="currency_symbol" class="rd-input" value="{{ old('currency_symbol', $settings['currency_symbol'] ?? '৳') }}" required>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="currency_code">Currency Code <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="currency_code" id="currency_code" class="rd-input" value="{{ old('currency_code', $settings['currency_code'] ?? 'BDT') }}" required>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="timezone">Timezone <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="timezone" id="timezone" class="rd-input font-mono" value="{{ old('timezone', $settings['timezone'] ?? 'Asia/Dhaka') }}" required>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="date_format">Date Format <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="date_format" id="date_format" class="rd-input font-mono" value="{{ old('date_format', $settings['date_format'] ?? 'd M, Y') }}" required>
                </div>
            </div>

            <h3 style="font-size: 0.95rem; font-weight: 700; color: var(--text-main); margin-bottom: 1rem; text-transform: uppercase; letter-spacing: 0.05em;">
                External Infrastructure Configuration Truth Status
            </h3>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                <!-- MikroTik Status -->
                <div style="background: rgba(0,0,0,0.25); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                        <div>
                            <strong style="color: var(--text-main); font-size: 0.95rem;">MikroTik RouterOS Integration</strong>
                            <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.2rem; margin-bottom: 0;">Router API, PPPoE Secrets, Queues &amp; Auto-Cutoff</p>
                        </div>
                        @php
                            $routerCount = \App\Models\Router::count();
                        @endphp
                        @if($routerCount > 0)
                            <span class="rd-badge badge-success">{{ $routerCount }} Router(s) Configured</span>
                        @else
                            <span class="rd-badge badge-warning">Not Configured</span>
                        @endif
                    </div>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">
                        Credentials remain strictly server-side and are never exposed in browser HTML/JS.
                    </p>
                    <a href="{{ route('admin.routers.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">
                        Manage MikroTik Routers &rarr;
                    </a>
                </div>

                <!-- OLT Status -->
                <div style="background: rgba(0,0,0,0.25); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                        <div>
                            <strong style="color: var(--text-main); font-size: 0.95rem;">EPON / GPON OLT Plant</strong>
                            <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.2rem; margin-bottom: 0;">Optical Line Terminals, PON Ports &amp; ONU Telemetry</p>
                        </div>
                        @php
                            $oltCount = \App\Models\Olt::count();
                        @endphp
                        @if($oltCount > 0)
                            <span class="rd-badge badge-success">{{ $oltCount }} OLT(s) Configured</span>
                        @else
                            <span class="rd-badge badge-warning">Not Configured</span>
                        @endif
                    </div>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">
                        Hardware monitoring via SNMP/Telnet without synthetic telemetry.
                    </p>
                    <a href="{{ route('admin.olt.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">
                        Manage Fiber OLTs &rarr;
                    </a>
                </div>

                <!-- SMS Gateway Status -->
                <div style="background: rgba(0,0,0,0.25); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                        <div>
                            <strong style="color: var(--text-main); font-size: 0.95rem;">SMS Gateway Engine</strong>
                            <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.2rem; margin-bottom: 0;">Automated Billing, Cutoff &amp; In-App Alerts</p>
                        </div>
                        @php
                            $smsEnabled = !empty($settings['sms_notifications_enabled']);
                            $smsConfigured = !empty($settings['sms_api_key']);
                        @endphp
                        @if($smsEnabled && $smsConfigured)
                            <span class="rd-badge badge-success">Gateway Active</span>
                        @elseif($smsConfigured)
                            <span class="rd-badge badge-info">Configured (Disabled)</span>
                        @else
                            <span class="rd-badge badge-neutral">Not Configured</span>
                        @endif
                    </div>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">
                        Current Provider: <strong style="color: var(--text-main);">{{ ucfirst(str_replace('_', ' ', $settings['sms_provider'] ?? 'Generic HTTP')) }}</strong>
                    </p>
                    <a href="{{ route('admin.sms.settings') }}" class="rd-btn rd-btn-outline rd-btn-sm">
                        Configure SMS Gateway &rarr;
                    </a>
                </div>

                <!-- Database Backup Status -->
                <div style="background: rgba(0,0,0,0.25); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                        <div>
                            <strong style="color: var(--text-main); font-size: 0.95rem;">Automated Database Backup</strong>
                            <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.2rem; margin-bottom: 0;">Automated Snapshots &amp; Local Recovery Store</p>
                        </div>
                        @php
                            $backupService = app(\App\Services\Backup\BackupService::class);
                            $backupCount = count($backupService->listBackups());
                        @endphp
                        <span class="rd-badge badge-success">{{ $backupCount }} Snapshot(s) Available</span>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">
                        Retention: <strong style="color: var(--text-main);">{{ $settings['backup_retention_days'] ?? 14 }} Days</strong> | Schedule: <strong style="color: var(--text-main);">{{ ucfirst($settings['backup_frequency'] ?? 'Daily') }}</strong>
                    </p>
                    <a href="{{ route('admin.settings.backup') }}" class="rd-btn rd-btn-outline rd-btn-sm">
                        View Database Backups &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 6: SaaS Subscription Status (Tenant-Scoped Overview) -->
    <div class="rd-card" id="tabContentSubscription" style="display: none;">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <span>SaaS Subscription & Software License</span>
            </div>
            @php
                $currentSub = tenant()?->currentSubscription();
            @endphp
            <span class="rd-badge {{ $currentSub?->isActive() ? 'badge-success' : ($currentSub?->isLifetime() ? 'badge-info' : 'badge-warning') }}">
                {{ $currentSub?->isLifetime() ? 'Lifetime Perpetual' : ucfirst($currentSub?->status ?? tenant('status') ?? 'Active') }}
            </span>
        </div>

        <div class="rd-card-body" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.25rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                <div style="background: var(--bg-surface-elevated); padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle);">
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Plan / Duration</span>
                    <div style="font-size: 1.15rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                        {{ $currentSub?->isLifetime() ? 'Lifetime Perpetual Access' : ($currentSub ? "{$currentSub->duration_value} " . ucfirst($currentSub->duration_type) : 'Standard Monthly') }}
                    </div>
                </div>

                <div style="background: var(--bg-surface-elevated); padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle);">
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Subscription Status</span>
                    <div style="font-size: 1.15rem; font-weight: 800; color: #10b981; margin-top: 0.25rem;">
                        {{ $currentSub?->isLifetime() ? 'Active (Perpetual)' : ucfirst($currentSub?->status ?? 'Active') }}
                    </div>
                </div>

                <div style="background: var(--bg-surface-elevated); padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle);">
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Start Date</span>
                    <div style="font-size: 1.15rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                        {{ $currentSub?->starts_at ? $currentSub->starts_at->format('d M, Y') : (tenant('created_at') ? tenant('created_at')->format('d M, Y') : 'Active') }}
                    </div>
                </div>

                <div style="background: var(--bg-surface-elevated); padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle);">
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">License Expiry</span>
                    <div style="font-size: 1.15rem; font-weight: 800; color: {{ $currentSub?->isLifetime() ? '#c084fc' : 'var(--text-main)' }}; margin-top: 0.25rem;">
                        {{ $currentSub?->isLifetime() ? 'Perpetual (No Expiry)' : ($currentSub?->expires_at ? $currentSub->expires_at->format('d M, Y') : 'Active') }}
                    </div>
                </div>
            </div>

            <div style="padding: 1rem; border-radius: var(--radius-md); background: rgba(99, 102, 241, 0.08); border: 1px solid rgba(99, 102, 241, 0.2); font-size: 0.82rem; color: var(--text-muted); line-height: 1.5;">
                <strong style="color: var(--primary-light);">SaaS License Managed Centrally:</strong>
                Your SaaS software tenancy license is managed by the Platform Owner. For subscription extensions, custom renewal durations, or plan upgrades, please contact the Platform Owner or your account executive.
            </div>
        </div>
    </div>

    <!-- Save Changes Bottom Bar -->
    <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 1rem;">
        <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.75rem 2.5rem; font-weight: 700; font-size: 0.95rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12.75l6 6 9-13.5" />
            </svg>
            <span>Save Global Settings</span>
        </button>
    </div>
</form>

<script>
    function showTab(tabName) {
        document.getElementById('tabContentBranding').style.display = tabName === 'branding' ? 'block' : 'none';
        document.getElementById('tabContentContact').style.display = tabName === 'contact' ? 'block' : 'none';
        document.getElementById('tabContentBilling').style.display = tabName === 'billing' ? 'block' : 'none';
        document.getElementById('tabContentPayments').style.display = tabName === 'payments' ? 'block' : 'none';
        document.getElementById('tabContentLocalization').style.display = tabName === 'localization' ? 'block' : 'none';
        document.getElementById('tabContentSubscription').style.display = tabName === 'subscription' ? 'block' : 'none';

        const tabs = document.querySelectorAll('#settingTabs .rd-tab-item');
        tabs.forEach(t => t.classList.remove('active'));

        if (tabName === 'branding') tabs[0].classList.add('active');
        if (tabName === 'contact') tabs[1].classList.add('active');
        if (tabName === 'billing') tabs[2].classList.add('active');
        if (tabName === 'payments') tabs[3].classList.add('active');
        if (tabName === 'localization') tabs[4].classList.add('active');
        if (tabName === 'subscription') tabs[5].classList.add('active');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const logoInput = document.getElementById('logo');
        if (logoInput) {
            logoInput.addEventListener('change', function (e) {
                const file = e.target.files && e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (evt) {
                        const container = document.getElementById('logoPreviewContainer');
                        if (container) {
                            container.innerHTML = '<img src="' + evt.target.result + '" alt="Selected Logo Preview" style="max-height: 100%; max-width: 100%; object-fit: contain;">';
                        }
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        const faviconInput = document.getElementById('favicon');
        if (faviconInput) {
            faviconInput.addEventListener('change', function (e) {
                const file = e.target.files && e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (evt) {
                        const container = document.getElementById('faviconPreviewContainer');
                        if (container) {
                            container.innerHTML = '<img src="' + evt.target.result + '" alt="Selected Favicon Preview" style="max-height: 100%; max-width: 100%; object-fit: contain;">';
                        }
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    });
</script>
@endsection

