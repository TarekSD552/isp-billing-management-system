@extends('layouts.platform')

@section('title', 'Provision New ISP Tenant')
@section('page_title', 'Provision ISP Tenant')

@section('content')
<div style="max-width: 950px; margin: 0 auto; display: flex; flex-direction: column; gap: 1.5rem;">
    <div class="rd-card">
        <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Provision New ISP Company & Owner Account</span>
            </div>
            <a href="{{ route('platform.tenants.index') }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                &larr; Back to Directory
            </a>
        </div>

        <div class="rd-card-body">
            @if ($errors->any())
                <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 8px; padding: 1rem; margin-bottom: 1.5rem; color: #ef4444;">
                    <div style="font-weight: 600; margin-bottom: 0.5rem;">Please correct the errors below:</div>
                    <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.875rem;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('platform.tenants.store') }}" method="POST">
                @csrf

                <!-- SECTION 1: ISP COMPANY INFORMATION -->
                <div style="border-bottom: 1px solid var(--border-subtle); padding-bottom: 1.25rem; margin-bottom: 1.5rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 600; color: var(--text-main); margin-bottom: 0.25rem; display: flex; align-items: center; gap: 0.5rem;">
                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; background: rgba(59, 130, 246, 0.2); color: #3b82f6; border-radius: 50%; font-size: 0.8rem; font-weight: 700;">1</span>
                        ISP Organization Information
                    </h3>
                    <p style="font-size: 0.8rem; color: var(--text-dim); margin-bottom: 1rem;">Primary company profile, legal address, and operational regional settings.</p>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                        <!-- Company Name -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="name">ISP / Organization Name <span style="color: var(--danger);">*</span></label>
                            <input type="text" name="name" id="name" class="rd-input" value="{{ old('name') }}" required placeholder="e.g. Apex Broadband Network">
                        </div>

                        <!-- Domain Slug -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="slug">Workspace Identifier Slug</label>
                            <input type="text" name="slug" id="slug" class="rd-input" value="{{ old('slug') }}" placeholder="apex (auto-slugified if left blank)">
                            <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Unique identifier for tenant isolation and routing.</span>
                        </div>

                        <!-- Support Email -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="email">Official Company Email</label>
                            <input type="email" name="email" id="email" class="rd-input" value="{{ old('email') }}" placeholder="support@apexbroadband.net">
                        </div>

                        <!-- Support Phone -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="phone">Official Helpline Phone</label>
                            <input type="text" name="phone" id="phone" class="rd-input" value="{{ old('phone') }}" placeholder="+880 1700-112233">
                        </div>

                        <!-- Initial Status -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="status">Account Status <span style="color: var(--danger);">*</span></label>
                            <select name="status" id="status" class="rd-input" required>
                                <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active (Full Access)</option>
                                <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Pending Setup (Requires Onboarding)</option>
                                <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            </select>
                        </div>

                        <!-- Timezone -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="timezone">Operational Timezone <span style="color: var(--danger);">*</span></label>
                            <input type="text" name="timezone" id="timezone" class="rd-input" value="{{ old('timezone', 'Asia/Dhaka') }}" required>
                        </div>

                        <!-- Billing Currency -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="currency">Billing Currency <span style="color: var(--danger);">*</span></label>
                            <input type="text" name="currency" id="currency" class="rd-input" value="{{ old('currency', 'BDT') }}" required>
                        </div>

                        <!-- Physical Address -->
                        <div class="rd-form-group" style="grid-column: 1 / -1;">
                            <label class="rd-label" for="address">Headquarters / Physical Address</label>
                            <textarea name="address" id="address" class="rd-input" rows="2" placeholder="Street, Building, Police Station, District...">{{ old('address') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: ISP OWNER ACCOUNT CREDENTIALS -->
                <div style="border-bottom: 1px solid var(--border-subtle); padding-bottom: 1.25rem; margin-bottom: 1.5rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 600; color: var(--text-main); margin-bottom: 0.25rem; display: flex; align-items: center; gap: 0.5rem;">
                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; background: rgba(16, 185, 129, 0.2); color: #10b981; border-radius: 50%; font-size: 0.8rem; font-weight: 700;">2</span>
                        ISP Owner / Administrator Account
                    </h3>
                    <p style="font-size: 0.8rem; color: var(--text-dim); margin-bottom: 1rem;">Primary administrative credentials to sign in and initiate first-time onboarding.</p>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                        <!-- Owner Full Name -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="owner_name">Owner Full Name <span style="color: var(--danger);">*</span></label>
                            <input type="text" name="owner_name" id="owner_name" class="rd-input" value="{{ old('owner_name') }}" required placeholder="e.g. Mahfuzur Rahman">
                        </div>

                        <!-- Owner Login Username -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="owner_username">Owner Username <span style="color: var(--danger);">*</span></label>
                            <input type="text" name="owner_username" id="owner_username" class="rd-input" value="{{ old('owner_username') }}" required placeholder="e.g. apex_owner">
                            <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Primary authentication username.</span>
                        </div>

                        <!-- Owner Email -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="owner_email">Owner Email Address (Optional)</label>
                            <input type="email" name="owner_email" id="owner_email" class="rd-input" value="{{ old('owner_email') }}" placeholder="owner@apexbroadband.net">
                            <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Optional for notifications and contact.</span>
                        </div>

                        <!-- Owner Mobile Number -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="owner_phone">Owner Direct Mobile Number</label>
                            <input type="text" name="owner_phone" id="owner_phone" class="rd-input" value="{{ old('owner_phone') }}" placeholder="+880 1811-998877">
                        </div>

                        <!-- Initial Secure Password -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="owner_password">Initial Secure Password <span style="color: var(--danger);">*</span></label>
                            <div style="display: flex; gap: 0.5rem;">
                                <input type="text" name="owner_password" id="owner_password" class="rd-input font-mono" value="{{ old('owner_password') }}" minlength="8" required placeholder="Min 8 characters">
                                <button type="button" class="rd-btn rd-btn-secondary rd-btn-sm" onclick="generateRandomPass()">Generate</button>
                            </div>
                        </div>

                        <!-- Must Change Password on First Login -->
                        <div class="rd-form-group" style="grid-column: 1 / -1; display: flex; align-items: center; gap: 0.75rem; margin-top: 0.25rem;">
                            <input type="checkbox" name="must_change_password" id="must_change_password" value="1" {{ old('must_change_password', '1') ? 'checked' : '' }} style="width: 18px; height: 18px; accent-color: var(--primary);">
                            <label for="must_change_password" style="font-size: 0.85rem; color: var(--text-main); cursor: pointer;">
                                Force password change upon first login
                            </label>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: SAAS SUBSCRIPTION ASSIGNMENT (PHASE 3) -->
                <div style="border-bottom: 1px solid var(--border-subtle); padding-bottom: 1.25rem; margin-bottom: 1.5rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h3 style="font-size: 1.05rem; font-weight: 600; color: var(--text-main); margin-bottom: 0; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; background: rgba(139, 92, 246, 0.2); color: #8b5cf6; border-radius: 50%; font-size: 0.8rem; font-weight: 700;">3</span>
                            SaaS Platform Subscription (Phase 3)
                        </h3>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; cursor: pointer; color: var(--text-main);">
                            <input type="checkbox" name="assign_subscription" id="assign_subscription" value="1" {{ old('assign_subscription', '1') ? 'checked' : '' }} onchange="toggleSubscriptionSection(this.checked)" style="width: 16px; height: 16px; accent-color: var(--primary);">
                            <span>Assign Active Subscription</span>
                        </label>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--text-dim); margin-bottom: 1rem;">Attach a flexible subscription plan (months, years, or lifetime license) with optional payment recording.</p>

                    <div id="subscription_fields" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                        <!-- Subscription Plan -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="subscription_plan_id">Subscription Plan Template</label>
                            <select name="subscription_plan_id" id="subscription_plan_id" class="rd-input">
                                <option value="">-- Custom Rental / No Template --</option>
                                @foreach($plans ?? [] as $plan)
                                    <option value="{{ $plan->id }}" {{ old('subscription_plan_id') == $plan->id ? 'selected' : '' }}>
                                        {{ $plan->name }} ({{ number_format($plan->price, 2) }} {{ $plan->currency }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Duration Type -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="subscription_duration_type">Duration Type</label>
                            <select name="subscription_duration_type" id="subscription_duration_type" class="rd-input" onchange="toggleDurationValue(this.value)">
                                <option value="months" {{ old('subscription_duration_type', 'months') === 'months' ? 'selected' : '' }}>Monthly (Custom Months)</option>
                                <option value="years" {{ old('subscription_duration_type') === 'years' ? 'selected' : '' }}>Yearly (Custom Years)</option>
                                <option value="lifetime" {{ old('subscription_duration_type') === 'lifetime' ? 'selected' : '' }}>Lifetime License (Never Expires)</option>
                            </select>
                        </div>

                        <!-- Duration Value -->
                        <div class="rd-form-group" id="duration_value_group">
                            <label class="rd-label" for="subscription_duration_value">Duration Value (Count)</label>
                            <input type="number" name="subscription_duration_value" id="subscription_duration_value" class="rd-input" min="1" max="120" value="{{ old('subscription_duration_value', '1') }}">
                            <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">e.g., 1 for 1 month, 6 for 6 months, 2 for 2 years.</span>
                        </div>

                        <!-- Subscription Price -->
                        <div class="rd-form-group">
                            <label class="rd-label" for="subscription_amount">Subscription Price / Fee</label>
                            <input type="number" step="0.01" name="subscription_amount" id="subscription_amount" class="rd-input" value="{{ old('subscription_amount', '5000.00') }}" placeholder="0.00">
                        </div>

                        <!-- Record Initial Payment -->
                        <div class="rd-form-group" style="grid-column: 1 / -1; display: flex; align-items: center; gap: 0.75rem;">
                            <input type="checkbox" name="subscription_record_payment" id="subscription_record_payment" value="1" {{ old('subscription_record_payment', '1') ? 'checked' : '' }} style="width: 18px; height: 18px; accent-color: var(--primary);">
                            <label for="subscription_record_payment" style="font-size: 0.85rem; color: var(--text-main); cursor: pointer;">
                                Mark subscription fee as fully paid immediately upon provisioning
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Internal Notes -->
                <div class="rd-form-group" style="margin-bottom: 1.5rem;">
                    <label class="rd-label" for="notes">Platform Operator Internal Remarks</label>
                    <textarea name="notes" id="notes" class="rd-input" rows="2" placeholder="Private notes visible only to Platform Super Owners...">{{ old('notes') }}</textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 1rem; border-top: 1px solid var(--border-subtle); padding-top: 1.25rem;">
                    <a href="{{ route('platform.tenants.index') }}" class="rd-btn rd-btn-secondary">
                        Cancel
                    </a>
                    <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.75rem 2.25rem; font-weight: 600;">
                        Provision Tenant &amp; Owner Account &rarr;
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function generateRandomPass() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%^&*';
    let pass = '';
    for (let i = 0; i < 14; i++) {
        pass += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    const input = document.getElementById('owner_password');
    input.value = pass;
    input.type = 'text';
}

function toggleSubscriptionSection(enabled) {
    const section = document.getElementById('subscription_fields');
    section.style.display = enabled ? 'grid' : 'none';
}

function toggleDurationValue(type) {
    const group = document.getElementById('duration_value_group');
    if (type === 'lifetime') {
        group.style.display = 'none';
    } else {
        group.style.display = 'block';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    if (!document.getElementById('owner_password').value) {
        generateRandomPass();
    }
});
</script>
@endsection
