@extends('layouts.onboarding', ['currentStep' => 2])

@section('title', 'Step 2: Payment Channels')

@section('content')
<div class="rd-card" style="background: var(--onboard-card); border: 1px solid var(--onboard-border); border-radius: 1rem; overflow: hidden;">
    <div style="padding: 1.5rem; border-bottom: 1px solid var(--onboard-border);">
        <h2 style="font-size: 1.25rem; font-weight: 700; color: #f8fafc; margin: 0 0 0.25rem 0;">
            Configure ISP Payment Channels
        </h2>
        <p style="font-size: 0.85rem; color: #94a3b8; margin: 0;">
            Set up the mobile financial numbers (bKash, Nagad, Rocket), bank details, and cash instructions displayed to your customers on bills, customer portal, and recharge screens.
        </p>
    </div>

    <div style="padding: 1.5rem;">
        <form action="{{ route('onboarding.step.2.save') }}" method="POST">
            @csrf

            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <!-- bKash Channel -->
                <div style="background: rgba(226, 19, 110, 0.05); border: 1px solid rgba(226, 19, 110, 0.25); border-radius: 0.75rem; padding: 1.25rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <span style="font-weight: 700; color: #f43f5e; font-size: 1rem;">bKash Channel</span>
                        </div>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; cursor: pointer; color: #f8fafc;">
                            <input type="checkbox" name="bkash_enabled" value="1" {{ old('bkash_enabled', $settings['bkash_enabled'] ?? true) ? 'checked' : '' }} style="width: 16px; height: 16px; accent-color: #f43f5e;">
                            Enable bKash
                        </label>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                        <div class="rd-form-group">
                            <label class="rd-label" style="color: #e2e8f0;">bKash Account Number</label>
                            <input type="text" name="bkash_merchant_number" class="rd-input font-mono" value="{{ old('bkash_merchant_number', $settings['bkash_merchant_number'] ?? '') }}" placeholder="017xxxxxxxx">
                        </div>
                        <div class="rd-form-group">
                            <label class="rd-label" style="color: #e2e8f0;">Account Type</label>
                            <select name="bkash_account_type" class="rd-input">
                                <option value="Merchant" {{ old('bkash_account_type', $settings['bkash_account_type'] ?? '') === 'Merchant' ? 'selected' : '' }}>Merchant (Payment)</option>
                                <option value="Personal" {{ old('bkash_account_type', $settings['bkash_account_type'] ?? 'Personal') === 'Personal' ? 'selected' : '' }}>Personal (Send Money)</option>
                                <option value="Agent" {{ old('bkash_account_type', $settings['bkash_account_type'] ?? '') === 'Agent' ? 'selected' : '' }}>Agent (Cash Out)</option>
                            </select>
                        </div>
                        <div class="rd-form-group" style="grid-column: 1 / -1;">
                            <label class="rd-label" style="color: #e2e8f0;">Payment Instructions for Customers</label>
                            <input type="text" name="bkash_instructions" class="rd-input" value="{{ old('bkash_instructions', $settings['bkash_instructions'] ?? '') }}" placeholder="e.g. Please use your PPPoE User ID / Customer ID as payment reference.">
                        </div>
                    </div>
                </div>

                <!-- Nagad Channel -->
                <div style="background: rgba(249, 115, 22, 0.05); border: 1px solid rgba(249, 115, 22, 0.25); border-radius: 0.75rem; padding: 1.25rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <span style="font-weight: 700; color: #f97316; font-size: 1rem;">Nagad Channel</span>
                        </div>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; cursor: pointer; color: #f8fafc;">
                            <input type="checkbox" name="nagad_enabled" value="1" {{ old('nagad_enabled', $settings['nagad_enabled'] ?? true) ? 'checked' : '' }} style="width: 16px; height: 16px; accent-color: #f97316;">
                            Enable Nagad
                        </label>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                        <div class="rd-form-group">
                            <label class="rd-label" style="color: #e2e8f0;">Nagad Account Number</label>
                            <input type="text" name="nagad_merchant_number" class="rd-input font-mono" value="{{ old('nagad_merchant_number', $settings['nagad_merchant_number'] ?? '') }}" placeholder="018xxxxxxxx">
                        </div>
                        <div class="rd-form-group">
                            <label class="rd-label" style="color: #e2e8f0;">Account Type</label>
                            <select name="nagad_account_type" class="rd-input">
                                <option value="Merchant" {{ old('nagad_account_type', $settings['nagad_account_type'] ?? '') === 'Merchant' ? 'selected' : '' }}>Merchant</option>
                                <option value="Personal" {{ old('nagad_account_type', $settings['nagad_account_type'] ?? 'Personal') === 'Personal' ? 'selected' : '' }}>Personal</option>
                            </select>
                        </div>
                        <div class="rd-form-group" style="grid-column: 1 / -1;">
                            <label class="rd-label" style="color: #e2e8f0;">Nagad Instructions</label>
                            <input type="text" name="nagad_instructions" class="rd-input" value="{{ old('nagad_instructions', $settings['nagad_instructions'] ?? '') }}" placeholder="e.g. Enter Customer ID in the Reference field.">
                        </div>
                    </div>
                </div>

                <!-- Rocket Channel -->
                <div style="background: rgba(168, 85, 247, 0.05); border: 1px solid rgba(168, 85, 247, 0.25); border-radius: 0.75rem; padding: 1.25rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <span style="font-weight: 700; color: #c084fc; font-size: 1rem;">Rocket (DBBL) Channel</span>
                        </div>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; cursor: pointer; color: #f8fafc;">
                            <input type="checkbox" name="rocket_enabled" value="1" {{ old('rocket_enabled', $settings['rocket_enabled'] ?? true) ? 'checked' : '' }} style="width: 16px; height: 16px; accent-color: #c084fc;">
                            Enable Rocket
                        </label>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                        <div class="rd-form-group">
                            <label class="rd-label" style="color: #e2e8f0;">Rocket 12-Digit Number</label>
                            <input type="text" name="rocket_merchant_number" class="rd-input font-mono" value="{{ old('rocket_merchant_number', $settings['rocket_merchant_number'] ?? '') }}" placeholder="017xxxxxxxxX">
                        </div>
                        <div class="rd-form-group">
                            <label class="rd-label" style="color: #e2e8f0;">Account Type</label>
                            <select name="rocket_account_type" class="rd-input">
                                <option value="Merchant" {{ old('rocket_account_type', $settings['rocket_account_type'] ?? '') === 'Merchant' ? 'selected' : '' }}>Merchant Biller</option>
                                <option value="Personal" {{ old('rocket_account_type', $settings['rocket_account_type'] ?? 'Personal') === 'Personal' ? 'selected' : '' }}>Personal</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Bank Transfer -->
                <div style="background: rgba(14, 165, 233, 0.05); border: 1px solid rgba(14, 165, 233, 0.25); border-radius: 0.75rem; padding: 1.25rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                        <span style="font-weight: 700; color: #38bdf8; font-size: 1rem;">Bank Deposit / Electronic Transfer</span>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; cursor: pointer; color: #f8fafc;">
                            <input type="checkbox" name="bank_enabled" value="1" {{ old('bank_enabled', $settings['bank_enabled'] ?? true) ? 'checked' : '' }} style="width: 16px; height: 16px; accent-color: #38bdf8;">
                            Enable Bank Channel
                        </label>
                    </div>
                    <div class="rd-form-group">
                        <label class="rd-label" style="color: #e2e8f0;">Bank Details &amp; Wire Instructions</label>
                        <textarea name="bank_payment_instructions" class="rd-input" rows="2" placeholder="Bank Name | Account Title | Account Number | Branch Name | Routing Number">{{ old('bank_payment_instructions', $settings['bank_payment_instructions'] ?? '') }}</textarea>
                    </div>
                </div>

                <!-- Cash Collection -->
                <div style="background: rgba(34, 197, 94, 0.05); border: 1px solid rgba(34, 197, 94, 0.25); border-radius: 0.75rem; padding: 1.25rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                        <span style="font-weight: 700; color: #4ade80; font-size: 1rem;">Cash Office / Area Agent Collection</span>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; cursor: pointer; color: #f8fafc;">
                            <input type="checkbox" name="cash_enabled" value="1" {{ old('cash_enabled', $settings['cash_enabled'] ?? true) ? 'checked' : '' }} style="width: 16px; height: 16px; accent-color: #4ade80;">
                            Enable Cash Payment
                        </label>
                    </div>
                    <div class="rd-form-group">
                        <label class="rd-label" style="color: #e2e8f0;">Cash Instructions</label>
                        <input type="text" name="cash_instructions" class="rd-input" value="{{ old('cash_instructions', $settings['cash_instructions'] ?? 'Pay in cash at our customer care office or to authorized area collection agents with official money receipt.') }}">
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--onboard-border);">
                <a href="{{ route('onboarding.step.1') }}" class="rd-btn rd-btn-secondary">
                    &larr; Back to Profile
                </a>
                <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.75rem 2rem; font-weight: 600;">
                    Save Payment Channels &amp; Continue &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
