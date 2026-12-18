@extends('layouts.customer')

@section('title', __('portal.payment'))

@section('content')
{{-- =========================================================================
     1. PAGE HEADER
     ========================================================================= --}}
<div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
        <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.25rem 0; letter-spacing: -0.02em;">
            {{ __('portal.payment') }}
        </h1>
        <p style="margin: 0; font-size: 0.85rem; color: var(--text-muted); line-height: 1.4;">
            {{ __('portal.submit_payment_desc') }}
        </p>
    </div>
    <a href="{{ route('customer.payments.index') }}" class="rd-btn rd-btn-outline" style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.85rem;">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>{{ __('portal.payment_history') }}</span>
    </a>
</div>

{{-- =========================================================================
     2. OUTSTANDING PAYMENT / CURRENT DUE ALERT
     ========================================================================= --}}
@if($totalDue > 0)
<div style="background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); border-radius: var(--radius-md); padding: 1rem 1.25rem; margin-bottom: 1.75rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <div style="display: flex; align-items: center; gap: 0.85rem;">
        <div style="width: 38px; height: 38px; border-radius: 9px; background: rgba(239, 68, 68, 0.15); display: flex; align-items: center; justify-content: center; color: var(--danger); flex-shrink: 0;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
        <div>
            <span style="font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--danger); font-weight: 800; display: block;">
                {{ __('portal.outstanding_payment_required') }}
            </span>
            <div style="font-size: 0.92rem; color: var(--text-main); font-weight: 600; margin-top: 0.15rem;">
                {{ __('portal.settle_due_notice') }}
            </div>
        </div>
    </div>
    <div style="text-align: right;">
        <span style="font-size: 0.74rem; color: var(--text-dim); display: block; text-transform: uppercase; letter-spacing: 0.04em;">
            {{ __('portal.current_due_balance') }}
        </span>
        <span style="font-family: var(--font-mono); font-size: 1.4rem; font-weight: 800; color: var(--danger);">
            {{ setting('currency_symbol', '৳') }}{{ number_format($totalDue, 2) }}
        </span>
    </div>
</div>
@else
<div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25); border-radius: var(--radius-md); padding: 0.9rem 1.25rem; margin-bottom: 1.75rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.85rem;">
    <div style="display: flex; align-items: center; gap: 0.75rem;">
        <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(16, 185, 129, 0.15); display: flex; align-items: center; justify-content: center; color: var(--success); flex-shrink: 0;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        </div>
        <div>
            <span style="font-size: 0.88rem; font-weight: 700; color: var(--success); display: block;">{{ __('portal.all_dues_cleared') }}</span>
            <span style="font-size: 0.8rem; color: var(--text-muted);">{{ __('portal.all_dues_cleared_msg') }}</span>
        </div>
    </div>
    @if(($customer->account_credit ?? 0) > 0)
    <div style="text-align: right;">
        <span style="font-size: 0.72rem; color: var(--text-dim); display: block;">{{ __('portal.account_credit') }}</span>
        <span style="font-family: var(--font-mono); font-size: 1.2rem; font-weight: 800; color: var(--cyan-fiber);">
            {{ setting('currency_symbol', '৳') }}{{ number_format($customer->account_credit, 2) }}
        </span>
    </div>
    @endif
</div>
@endif

<div style="display: flex; flex-direction: column; gap: 2rem;">

    {{-- =========================================================================
         3. OFFICIAL PAYMENT CHANNELS (PLACED FIRST, ABOVE THE FORM)
         ========================================================================= --}}
    <div class="rd-card" id="official-payment-channels-section" style="box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);">
        <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                </svg>
                <span>{{ __('portal.official_payment_channels') }}</span>
            </div>
            <span class="rd-badge badge-neutral" style="font-size: 0.72rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <span>{{ __('portal.verified_channels') }}</span>
            </span>
        </div>

        <div class="rd-card-body" style="padding: 1.5rem;">
            <p style="margin: 0 0 1.35rem 0; font-size: 0.85rem; color: var(--text-muted); line-height: 1.5;">
                {{ __('portal.reference_subscriber_hint', ['code' => $customer->customer_code]) }}
            </p>

            {{-- 3-Column Mobile Financial Services (MFS) Cards Grid: bKash, Nagad, Rocket (ALL PERSONAL) --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap: 1.15rem; margin-bottom: 1.35rem;">
                
                {{-- 1. bKash Personal Card --}}
                @if(setting('bkash_enabled', true) && setting('bkash_merchant_number'))
                @php
                    $bkashType = (string) setting('bkash_account_type', 'Personal');
                    $bkashBadge = in_array(strtolower(trim($bkashType)), ['merchant', 'personal', '']) ? __('portal.personal') : $bkashType;
                    $bkashRawInstr = (string) setting('bkash_instructions');
                    $bkashHasMerchant = str_contains(strtolower($bkashRawInstr), 'merchant') || str_contains(strtolower($bkashRawInstr), 'make payment');
                    $bkashInstr = (!$bkashRawInstr || $bkashHasMerchant) ? __('portal.bkash_personal_instruction') : $bkashRawInstr;
                @endphp
                <div class="payment-channel-card" style="background: rgba(226, 19, 110, 0.05); border: 1px solid rgba(226, 19, 110, 0.25); border-radius: var(--radius-md); padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between; gap: 0.85rem;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
                            <span style="font-weight: 800; font-size: 1.05rem; color: #E2136E; letter-spacing: -0.01em;">bKash</span>
                            <span class="rd-badge" style="background: rgba(226, 19, 110, 0.12); color: #E2136E; border: 1px solid rgba(226, 19, 110, 0.3); font-size: 0.72rem; padding: 0.15rem 0.55rem; font-weight: 700;">
                                {{ $bkashBadge }}
                            </span>
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">
                            {{ __('portal.account_number') }}
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-top: 0.25rem; flex-wrap: wrap;">
                            <span style="font-family: var(--font-mono); font-size: 1.25rem; font-weight: 800; color: var(--text-main); word-break: break-all;">
                                {{ setting('bkash_merchant_number') }}
                            </span>
                            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm js-copy-btn" onclick="copyTextToClipboard('{{ setting('bkash_merchant_number') }}', this)" style="font-size: 0.75rem; padding: 0.25rem 0.65rem; border-color: rgba(226, 19, 110, 0.35); color: var(--text-main);">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <span>{{ __('portal.copy') }}</span>
                            </button>
                        </div>
                    </div>
                    <div style="font-size: 0.76rem; color: var(--text-muted); line-height: 1.4; border-top: 1px dashed rgba(226, 19, 110, 0.2); padding-top: 0.6rem;">
                        {{ $bkashInstr }}
                    </div>
                </div>
                @endif

                {{-- 2. Nagad Personal Card --}}
                @if(setting('nagad_enabled', true) && setting('nagad_merchant_number'))
                @php
                    $nagadType = (string) setting('nagad_account_type', 'Personal');
                    $nagadBadge = in_array(strtolower(trim($nagadType)), ['merchant', 'personal', '']) ? __('portal.personal') : $nagadType;
                    $nagadRawInstr = (string) setting('nagad_instructions');
                    $nagadHasMerchant = str_contains(strtolower($nagadRawInstr), 'merchant') || str_contains(strtolower($nagadRawInstr), 'make payment');
                    $nagadInstr = (!$nagadRawInstr || $nagadHasMerchant) ? __('portal.nagad_personal_instruction') : $nagadRawInstr;
                @endphp
                <div class="payment-channel-card" style="background: rgba(247, 148, 29, 0.05); border: 1px solid rgba(247, 148, 29, 0.25); border-radius: var(--radius-md); padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between; gap: 0.85rem;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
                            <span style="font-weight: 800; font-size: 1.05rem; color: #FB8C00; letter-spacing: -0.01em;">Nagad</span>
                            <span class="rd-badge" style="background: rgba(247, 148, 29, 0.12); color: #FB8C00; border: 1px solid rgba(247, 148, 29, 0.3); font-size: 0.72rem; padding: 0.15rem 0.55rem; font-weight: 700;">
                                {{ $nagadBadge }}
                            </span>
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">
                            {{ __('portal.account_number') }}
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-top: 0.25rem; flex-wrap: wrap;">
                            <span style="font-family: var(--font-mono); font-size: 1.25rem; font-weight: 800; color: var(--text-main); word-break: break-all;">
                                {{ setting('nagad_merchant_number') }}
                            </span>
                            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm js-copy-btn" onclick="copyTextToClipboard('{{ setting('nagad_merchant_number') }}', this)" style="font-size: 0.75rem; padding: 0.25rem 0.65rem; border-color: rgba(247, 148, 29, 0.35); color: var(--text-main);">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <span>{{ __('portal.copy') }}</span>
                            </button>
                        </div>
                    </div>
                    <div style="font-size: 0.76rem; color: var(--text-muted); line-height: 1.4; border-top: 1px dashed rgba(247, 148, 29, 0.2); padding-top: 0.6rem;">
                        {{ $nagadInstr }}
                    </div>
                </div>
                @endif

                {{-- 3. Rocket Personal Card --}}
                @if(setting('rocket_enabled', true) && setting('rocket_merchant_number'))
                @php
                    $rocketType = (string) setting('rocket_account_type', 'Personal');
                    $rocketBadge = in_array(strtolower(trim($rocketType)), ['merchant', 'personal', '']) ? __('portal.personal') : $rocketType;
                    $rocketRawInstr = (string) setting('rocket_instructions');
                    $rocketHasMerchant = str_contains(strtolower($rocketRawInstr), 'merchant') || str_contains(strtolower($rocketRawInstr), 'make payment');
                    $rocketInstr = (!$rocketRawInstr || $rocketHasMerchant) ? __('portal.rocket_personal_instruction') : $rocketRawInstr;
                @endphp
                <div class="payment-channel-card" style="background: rgba(140, 43, 140, 0.05); border: 1px solid rgba(140, 43, 140, 0.25); border-radius: var(--radius-md); padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between; gap: 0.85rem;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
                            <span style="font-weight: 800; font-size: 1.05rem; color: #BA68C8; letter-spacing: -0.01em;">Rocket</span>
                            <span class="rd-badge" style="background: rgba(140, 43, 140, 0.12); color: #BA68C8; border: 1px solid rgba(140, 43, 140, 0.3); font-size: 0.72rem; padding: 0.15rem 0.55rem; font-weight: 700;">
                                {{ $rocketBadge }}
                            </span>
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">
                            {{ __('portal.account_number') }}
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-top: 0.25rem; flex-wrap: wrap;">
                            <span style="font-family: var(--font-mono); font-size: 1.25rem; font-weight: 800; color: var(--text-main); word-break: break-all;">
                                {{ setting('rocket_merchant_number') }}
                            </span>
                            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm js-copy-btn" onclick="copyTextToClipboard('{{ setting('rocket_merchant_number') }}', this)" style="font-size: 0.75rem; padding: 0.25rem 0.65rem; border-color: rgba(140, 43, 140, 0.35); color: var(--text-main);">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <span>{{ __('portal.copy') }}</span>
                            </button>
                        </div>
                    </div>
                    <div style="font-size: 0.76rem; color: var(--text-muted); line-height: 1.4; border-top: 1px dashed rgba(140, 43, 140, 0.2); padding-top: 0.6rem;">
                        {{ $rocketInstr }}
                    </div>
                </div>
                @endif
            </div>

            {{-- 2-Column Offline Channels Grid: Bank Transfer & Cash Payment --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.15rem;">
                
                {{-- Bank Transfer Card with Account Number Copy Button --}}
                @if(setting('bank_enabled', true))
                @php
                    $bankInstructions = setting('bank_payment_instructions') ?: ('Bank: Official Bank | Account Name: ' . isp_name() . ' | Account No: Contact Office');
                    $bankName = null;
                    $accountName = null;
                    $accountNumber = null;
                    $branch = null;

                    if (preg_match('/Bank:\s*([^|]+)/i', $bankInstructions, $m)) {
                        $bankName = trim($m[1]);
                    }
                    if (preg_match('/Account(?:\s*Name)?:\s*([^|]+)/i', $bankInstructions, $m)) {
                        $accountName = trim($m[1]);
                    }
                    if (preg_match('/(?:Acc(?:ount)?\s*No|Acc(?:ount)?\s*Number):\s*([^|]+)/i', $bankInstructions, $m)) {
                        $accountNumber = trim($m[1]);
                    } elseif (preg_match('/\b\d{8,20}\b/', $bankInstructions, $m)) {
                        $accountNumber = trim($m[0]);
                    }
                    if (preg_match('/Branch:\s*([^|]+)/i', $bankInstructions, $m)) {
                        $branch = trim($m[1]);
                    }
                @endphp
                <div style="background: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem; border-left: 3px solid #3b82f6;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(59, 130, 246, 0.12); display: flex; align-items: center; justify-content: center; color: #3b82f6;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" />
                            </svg>
                        </div>
                        <strong style="color: var(--text-main); font-size: 0.95rem;">{{ __('portal.bank_transfer') }}</strong>
                    </div>

                    @if($bankName || $accountNumber)
                        <div style="display: flex; flex-direction: column; gap: 0.45rem; font-size: 0.84rem;">
                            @if($bankName)
                                <div>
                                    <span style="color: var(--text-dim); font-size: 0.74rem; text-transform: uppercase;">{{ __('portal.bank_name') }}:</span>
                                    <strong style="color: var(--text-main); margin-left: 0.35rem;">{{ $bankName }}</strong>
                                </div>
                            @endif
                            @if($accountName)
                                <div>
                                    <span style="color: var(--text-dim); font-size: 0.74rem; text-transform: uppercase;">{{ __('portal.account_name') }}:</span>
                                    <strong style="color: var(--text-main); margin-left: 0.35rem;">{{ $accountName }}</strong>
                                </div>
                            @endif
                            @if($accountNumber)
                                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; background: var(--bg-surface); padding: 0.5rem 0.75rem; border-radius: 6px; border: 1px solid var(--border-subtle); margin: 0.25rem 0;">
                                    <div>
                                        <span style="color: var(--text-dim); font-size: 0.7rem; text-transform: uppercase; display: block; font-weight: 600;">{{ __('portal.account_number') }}</span>
                                        <span style="font-family: var(--font-mono); font-size: 1.05rem; font-weight: 800; color: var(--text-main);">{{ $accountNumber }}</span>
                                    </div>
                                    <button type="button" class="rd-btn rd-btn-outline rd-btn-sm js-copy-btn" onclick="copyTextToClipboard('{{ $accountNumber }}', this)" style="font-size: 0.72rem; padding: 0.2rem 0.55rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                        </svg>
                                        <span>{{ __('portal.copy') }}</span>
                                    </button>
                                </div>
                            @endif
                            @if($branch)
                                <div>
                                    <span style="color: var(--text-dim); font-size: 0.74rem; text-transform: uppercase;">{{ __('portal.branch') }}:</span>
                                    <strong style="color: var(--text-main); margin-left: 0.35rem;">{{ $branch }}</strong>
                                </div>
                            @endif
                        </div>
                    @else
                        <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0; line-height: 1.5;">
                            {{ $bankInstructions }}
                        </p>
                    @endif
                </div>
                @endif

                {{-- Cash Payment Card --}}
                @if(setting('cash_enabled', true))
                <div style="background: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem; border-left: 3px solid #10b981; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                            <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(16, 185, 129, 0.12); display: flex; align-items: center; justify-content: center; color: #10b981;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </div>
                            <strong style="color: var(--text-main); font-size: 0.95rem;">{{ __('portal.cash_payment') }}</strong>
                        </div>
                        <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0; line-height: 1.55;">
                            {{ setting('cash_instructions', __('portal.cash_instructions_default')) }}
                        </p>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- =========================================================================
         4. SUBMIT PAYMENT FOR VERIFICATION FORM (POSITIONED AFTER CHANNELS)
         ========================================================================= --}}
    <div class="rd-card" id="submit-payment-form-card" style="box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);">
        <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ __('portal.submit_verification') }}</span>
            </div>
            <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">{{ __('portal.payment_information') }}</span>
        </div>

        <div class="rd-card-body" style="padding: 1.5rem;">
            @if ($errors->any())
                <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: var(--radius-md); padding: 0.85rem 1.15rem; margin-bottom: 1.5rem; color: var(--danger); font-size: 0.85rem;">
                    <strong style="display: block; margin-bottom: 0.35rem;">{{ __('portal.telemetry_warning') }}</strong>
                    <ul style="margin: 0; padding-left: 1.25rem;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('customer.payments.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                {{-- 1. Optional Bill Selection --}}
                @if($unpaidBills->isNotEmpty())
                    <div style="margin-bottom: 1.25rem;">
                        <label class="form-label" for="bill_id" style="display: block; font-weight: 600; font-size: 0.85rem; color: var(--text-main); margin-bottom: 0.35rem;">
                            {{ __('portal.select_invoice_optional') }}
                        </label>
                        <select id="bill_id" name="bill_id" class="form-control" onchange="handleBillSelect(this)" style="width: 100%; padding: 0.65rem 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface-elevated); color: var(--text-main); font-size: 0.88rem;">
                            <option value="">{{ __('portal.general_account_balance') }}</option>
                            @foreach($unpaidBills as $b)
                                <option value="{{ $b->id }}" data-due="{{ $b->due_amount }}" {{ (old('bill_id', request('bill_id')) == $b->id) ? 'selected' : '' }}>
                                    {{ $b->bill_number }} &bull; {{ date('F Y', strtotime($b->billing_month . '-01')) }} [Due: {{ setting('currency_symbol', '৳') }}{{ number_format($b->due_amount, 2) }}]
                                </option>
                            @endforeach
                        </select>
                        <span style="font-size: 0.74rem; color: var(--text-dim); display: block; margin-top: 0.3rem;">
                            {{ __('portal.auto_settle_oldest') }}
                        </span>
                    </div>
                @endif

                {{-- 2. Amount & Payment Method --}}
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                    <div>
                        <label class="form-label" for="amount" style="display: block; font-weight: 600; font-size: 0.85rem; color: var(--text-main); margin-bottom: 0.35rem;">
                            {{ __('portal.amount_sent') }} <span style="color: var(--danger);">*</span>
                        </label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: var(--text-dim); font-family: var(--font-mono); font-weight: 700;">
                                {{ setting('currency_symbol', '৳') }}
                            </span>
                            <input type="number" step="0.01" id="amount" name="amount" value="{{ old('amount', $suggestedAmount) }}" class="form-control font-mono" placeholder="0.00" required style="width: 100%; padding: 0.65rem 0.85rem 0.65rem 2rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface-elevated); color: var(--text-main); font-size: 1rem; font-weight: 700;">
                        </div>
                    </div>

                    <div>
                        <label class="form-label" for="payment_method" style="display: block; font-weight: 600; font-size: 0.85rem; color: var(--text-main); margin-bottom: 0.35rem;">
                            {{ __('portal.payment_channel') }} <span style="color: var(--danger);">*</span>
                        </label>
                        <select id="payment_method" name="payment_method" class="form-control" required style="width: 100%; padding: 0.65rem 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface-elevated); color: var(--text-main); font-size: 0.88rem; font-weight: 600;">
                            @if(setting('bkash_enabled', true))
                                <option value="bkash" {{ old('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                            @endif
                            @if(setting('nagad_enabled', true))
                                <option value="nagad" {{ old('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                            @endif
                            @if(setting('rocket_enabled', true))
                                <option value="rocket" {{ old('payment_method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                            @endif
                            @if(setting('bank_enabled', true))
                                <option value="bank" {{ old('payment_method') === 'bank' ? 'selected' : '' }}>{{ __('portal.bank_transfer') }}</option>
                            @endif
                            @if(setting('cash_enabled', true))
                                <option value="cash" {{ old('payment_method') === 'cash' ? 'selected' : '' }}>{{ __('portal.cash_payment') }}</option>
                            @endif
                        </select>
                    </div>
                </div>

                {{-- 3. Transaction ID & Sender Phone --}}
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                    <div>
                        <label class="form-label" for="transaction_id" style="display: block; font-weight: 600; font-size: 0.85rem; color: var(--text-main); margin-bottom: 0.35rem;">
                            {{ __('portal.transaction_id_label') }} <span id="trx-required-indicator" style="color: var(--danger);">*</span>
                        </label>
                        <input type="text" id="transaction_id" name="transaction_id" value="{{ old('transaction_id') }}" class="form-control font-mono" placeholder="{{ __('portal.trxid_placeholder') }}" style="width: 100%; padding: 0.65rem 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface-elevated); color: var(--text-main); font-size: 0.88rem; text-transform: uppercase;">
                    </div>

                    <div>
                        <label class="form-label" for="sender_number" style="display: block; font-weight: 600; font-size: 0.85rem; color: var(--text-main); margin-bottom: 0.35rem;">
                            {{ __('portal.sender_phone_label') }}
                        </label>
                        <input type="text" id="sender_number" name="sender_number" value="{{ old('sender_number', $customer->phone) }}" class="form-control font-mono" placeholder="{{ __('portal.sender_phone_placeholder') }}" style="width: 100%; padding: 0.65rem 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface-elevated); color: var(--text-main); font-size: 0.88rem;">
                    </div>
                </div>

                {{-- 4. Payment Date & Attachment Slip --}}
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                    <div>
                        <label class="form-label" for="payment_date" style="display: block; font-weight: 600; font-size: 0.85rem; color: var(--text-main); margin-bottom: 0.35rem;">
                            {{ __('portal.payment_date') }} <span style="color: var(--danger);">*</span>
                        </label>
                        <input type="date" id="payment_date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" class="form-control" required style="width: 100%; padding: 0.65rem 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface-elevated); color: var(--text-main); font-size: 0.88rem;">
                    </div>

                    <div>
                        <label class="form-label" for="screenshot" style="display: block; font-weight: 600; font-size: 0.85rem; color: var(--text-main); margin-bottom: 0.35rem;">
                            {{ __('portal.payment_screenshot') }}
                        </label>
                        <input type="file" id="screenshot" name="screenshot" accept="image/*,.pdf" class="form-control" style="width: 100%; padding: 0.5rem 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface-elevated); color: var(--text-main); font-size: 0.82rem;">
                        <span style="font-size: 0.74rem; color: var(--text-dim); display: block; margin-top: 0.3rem;">
                            {{ __('portal.upload_slip_hint') }}
                        </span>
                    </div>
                </div>

                {{-- 5. Additional Notes --}}
                <div style="margin-bottom: 1.5rem;">
                    <label class="form-label" for="notes" style="display: block; font-weight: 600; font-size: 0.85rem; color: var(--text-main); margin-bottom: 0.35rem;">
                        {{ __('portal.client_notes') }}
                    </label>
                    <textarea id="notes" name="notes" rows="2" class="form-control" placeholder="{{ __('portal.client_notes_placeholder') }}" style="width: 100%; padding: 0.65rem 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface-elevated); color: var(--text-main); font-size: 0.88rem; resize: vertical;">{{ old('notes') }}</textarea>
                </div>

                {{-- 6. Form Submission Buttons --}}
                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; align-items: center; border-top: 1px solid var(--border-subtle); padding-top: 1.25rem;">
                    <a href="{{ route('customer.payments.index') }}" class="rd-btn rd-btn-outline" style="min-width: 100px; justify-content: center;">
                        {{ __('portal.cancel') }}
                    </a>
                    <button type="submit" class="rd-btn rd-btn-primary" style="min-width: 180px; justify-content: center; font-weight: 700; box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>{{ __('portal.submit_verification') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@push('scripts')
<script>
// Dynamic invoice due amount auto-fill
function handleBillSelect(select) {
    if (!select) return;
    const selected = select.options[select.selectedIndex];
    if (selected && selected.value) {
        const due = parseFloat(selected.getAttribute('data-due')) || 0;
        if (due > 0) {
            const amountInput = document.getElementById('amount');
            if (amountInput) amountInput.value = due.toFixed(2);
        }
    }
}

// Copy account number helper with localized feedback (Copy -> Copied! -> Copy)
function copyTextToClipboard(text, btn) {
    if (!text || !btn) return;
    text = String(text).trim();

    const copySuccess = function() {
        const originalHTML = btn.innerHTML;
        btn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg> ` + @json(__('portal.copied'));
        btn.style.color = '#10B981';
        btn.style.borderColor = '#10B981';
        setTimeout(function() {
            btn.innerHTML = originalHTML;
            btn.style.color = '';
            btn.style.borderColor = '';
        }, 1800);
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(copySuccess).catch(function() {
            fallbackCopy(text, copySuccess);
        });
    } else {
        fallbackCopy(text, copySuccess);
    }
}

function fallbackCopy(text, onSuccess) {
    const textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.position = "fixed";
    textArea.style.left = "-999999px";
    textArea.style.top = "-999999px";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
        const successful = document.execCommand('copy');
        if (successful && onSuccess) {
            onSuccess();
        }
    } catch (err) {}
    textArea.remove();
}

// Dynamic payment method state: Cash does not require TrxID
document.addEventListener('DOMContentLoaded', function () {
    const methodSelect = document.getElementById('payment_method');
    const trxReqIndicator = document.getElementById('trx-required-indicator');
    const trxInput = document.getElementById('transaction_id');

    function updatePaymentMethodState() {
        if (!methodSelect) return;
        const isCash = methodSelect.value === 'cash';
        if (trxReqIndicator) {
            trxReqIndicator.style.display = isCash ? 'none' : 'inline';
        }
        if (trxInput) {
            trxInput.placeholder = isCash ? @json(__('portal.trxid_optional_cash')) : @json(__('portal.trxid_placeholder'));
            trxInput.required = !isCash;
        }
    }

    if (methodSelect) {
        methodSelect.addEventListener('change', updatePaymentMethodState);
        updatePaymentMethodState();
    }
});
</script>
@endpush
@endsection
