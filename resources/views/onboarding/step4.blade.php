@extends('layouts.onboarding', ['currentStep' => 4])

@section('title', 'Step 4: Launch ISP Console')

@section('content')
<div class="rd-card" style="background: var(--onboard-card); border: 1px solid var(--onboard-border); border-radius: 1rem; overflow: hidden;">
    <div style="padding: 1.5rem; border-bottom: 1px solid var(--onboard-border); background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(16, 185, 129, 0.05));">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: #10b981; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.35rem; font-weight: 800;">
                &check;
            </div>
            <div>
                <h2 style="font-size: 1.35rem; font-weight: 700; color: #f8fafc; margin: 0 0 0.25rem 0;">
                    Your ISP Management Environment is Ready!
                </h2>
                <p style="font-size: 0.85rem; color: #94a3b8; margin: 0;">
                    Review your configuration below and launch your isolated tenant dashboard.
                </p>
            </div>
        </div>
    </div>

    <div style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Setup Summary Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
            <!-- ISP Profile -->
            <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.07); border-radius: 0.75rem; padding: 1.25rem;">
                <div style="font-size: 0.75rem; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 0.75rem; display: flex; align-items: center; justify-content: space-between;">
                    <span>ISP Identity</span>
                    <a href="{{ route('onboarding.step.1') }}" style="color: #60a5fa; text-decoration: none; font-size: 0.72rem;">Edit &rarr;</a>
                </div>
                <div style="font-size: 1.05rem; font-weight: 700; color: #f8fafc; margin-bottom: 0.25rem;">
                    {{ $settings['isp_name'] ?? $tenant->name }}
                </div>
                <div style="font-size: 0.8rem; color: #94a3b8; margin-bottom: 0.75rem;">
                    {{ $settings['tagline'] ?? 'Ultra Fast Fiber Internet' }}
                </div>
                <div style="font-size: 0.78rem; color: #cbd5e1; display: flex; flex-direction: column; gap: 0.25rem;">
                    <div>Helpline: <span class="font-mono text-white">{{ $settings['phone'] ?? $tenant->phone }}</span></div>
                    <div>Support: <span class="font-mono text-white">{{ $settings['email'] ?? $tenant->email }}</span></div>
                    @if(!empty($settings['address']))
                        <div style="color: #94a3b8;">Address: {{ $settings['address'] }}</div>
                    @endif
                </div>
            </div>

            <!-- Payment Channels -->
            <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.07); border-radius: 0.75rem; padding: 1.25rem;">
                <div style="font-size: 0.75rem; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 0.75rem; display: flex; align-items: center; justify-content: space-between;">
                    <span>Active Payment Channels</span>
                    <a href="{{ route('onboarding.step.2') }}" style="color: #60a5fa; text-decoration: none; font-size: 0.72rem;">Edit &rarr;</a>
                </div>
                <div style="display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.8rem;">
                    @if(!empty($settings['bkash_enabled']) && !empty($settings['bkash_merchant_number']))
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <span style="color: #f43f5e; font-weight: 600;">bKash:</span>
                            <span class="font-mono text-white">{{ $settings['bkash_merchant_number'] }} ({{ $settings['bkash_account_type'] ?? 'Personal' }})</span>
                        </div>
                    @endif
                    @if(!empty($settings['nagad_enabled']) && !empty($settings['nagad_merchant_number']))
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <span style="color: #f97316; font-weight: 600;">Nagad:</span>
                            <span class="font-mono text-white">{{ $settings['nagad_merchant_number'] }}</span>
                        </div>
                    @endif
                    @if(!empty($settings['rocket_enabled']) && !empty($settings['rocket_merchant_number']))
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <span style="color: #c084fc; font-weight: 600;">Rocket:</span>
                            <span class="font-mono text-white">{{ $settings['rocket_merchant_number'] }}</span>
                        </div>
                    @endif
                    @if(!empty($settings['bank_enabled']))
                        <div style="color: #38bdf8; font-weight: 600;">&check; Bank Wire Instructions Enabled</div>
                    @endif
                    @if(!empty($settings['cash_enabled']))
                        <div style="color: #4ade80; font-weight: 600;">&check; Cash Collection Enabled</div>
                    @endif
                </div>
            </div>

            <!-- Core Router & Subscription -->
            <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.07); border-radius: 0.75rem; padding: 1.25rem;">
                <div style="font-size: 0.75rem; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 0.75rem;">
                    Infrastructure &amp; License
                </div>
                <div style="font-size: 0.8rem; display: flex; flex-direction: column; gap: 0.65rem;">
                    <div>
                        <div style="color: #94a3b8; font-size: 0.72rem;">MikroTik Core Routers:</div>
                        <div style="font-weight: 600; color: #f8fafc;">
                            @if($routerCount > 0)
                                <span style="color: #34d399;">{{ $routerCount }} Router Configured ({{ $primaryRouter?->name }})</span>
                            @else
                                <span style="color: #94a3b8;">None configured yet (Can configure in Network menu)</span>
                            @endif
                        </div>
                    </div>

                    <div>
                        <div style="color: #94a3b8; font-size: 0.72rem;">SaaS Subscription Status:</div>
                        @if($subscription)
                            <div style="font-weight: 600; color: #a78bfa;">
                                {{ $subscription->plan_name }} &bull;
                                @if($subscription->isLifetime())
                                    <span style="color: #34d399;">Lifetime License</span>
                                @else
                                    <span>Expires: {{ $subscription->expires_at?->format('d M, Y') }}</span>
                                @endif
                            </div>
                        @else
                            <div style="font-weight: 600; color: #34d399;">Active Standard Platform License</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <form action="{{ route('onboarding.complete') }}" method="POST">
            @csrf

            <!-- First Login Password Update (If desired or flagged) -->
            @if(auth()->user()->must_change_password)
                <div style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 0.75rem; padding: 1.25rem; margin-bottom: 1.5rem;">
                    <div style="font-weight: 700; color: #fbbf24; margin-bottom: 0.5rem; font-size: 0.95rem;">
                        Security Requirement: Set Your Personal Password
                    </div>
                    <p style="font-size: 0.8rem; color: #cbd5e1; margin-bottom: 1rem;">
                        Your temporary account password was set during provisioning. Please create a new secure password before launching your console.
                    </p>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
                        <div class="rd-form-group">
                            <label class="rd-label" style="color: #e2e8f0;">New Personal Password (Min 8 characters)</label>
                            <div class="pw-toggle-wrap">
                                <input type="password" name="new_password" class="rd-input font-mono pw-toggle-input" minlength="8" required placeholder="New secure password">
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
                        <div class="rd-form-group">
                            <label class="rd-label" style="color: #e2e8f0;">Confirm New Password</label>
                            <div class="pw-toggle-wrap">
                                <input type="password" name="new_password_confirmation" class="rd-input font-mono pw-toggle-input" minlength="8" required placeholder="Repeat new password">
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
                    </div>
                </div>
            @endif

            <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 1.25rem; border-top: 1px solid var(--onboard-border);">
                <a href="{{ route('onboarding.step.3') }}" class="rd-btn rd-btn-secondary">
                    &larr; Back to Router Setup
                </a>

                <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.85rem 2.5rem; font-size: 1rem; font-weight: 700; background: linear-gradient(135deg, #2563eb, #059669); border: none; box-shadow: 0 4px 14px rgba(16, 185, 129, 0.3);">
                    Complete Onboarding &amp; Enter ISP Dashboard &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
