{{-- Recent Invoices & Payments + Recharge & Renewal Summary Cards --}}
<div class="overview-grid-row" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
    
    {{-- CARD 9: RECENT INVOICES & PAYMENTS --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(59, 130, 246, 0.12); color: #60a5fa; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                    </svg>
                </div>
                <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                    {{ __('customers.recent_billing_payments') }}
                </h4>
            </div>
            <span class="saas-tab-badge" style="font-size: 0.72rem;">
                {{ $customer->bills->count() }} Invoices &bull; {{ $customer->payments->count() }} Payments
            </span>
        </div>

        <div style="display: flex; flex-direction: column; gap: 1rem;">
            {{-- Latest Bills Mini Table --}}
            <div>
                <div style="font-size: 0.75rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.4rem;">
                    Recent Invoices (Latest 3)
                </div>
                @if($customer->bills->isNotEmpty())
                    <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                        @foreach($customer->bills->take(3) as $bill)
                            <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); border-radius: 6px; padding: 0.45rem 0.65rem; display: flex; align-items: center; justify-content: space-between; font-size: 0.8rem;">
                                <div>
                                    <strong style="color: var(--text-main);">{{ $bill->bill_number }}</strong>
                                    <span style="color: var(--text-muted); font-size: 0.75rem;">({{ $bill->billing_month }})</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main);">
                                        {{ setting('currency_symbol', '৳') }}{{ number_format($bill->payable_amount, 2) }}
                                    </span>
                                    <span class="rd-badge {{ $bill->status === 'paid' ? 'badge-success' : ($bill->status === 'partial' ? 'badge-warning' : 'badge-danger') }}" style="font-size: 0.65rem; padding: 0.1rem 0.35rem;">
                                        {{ ucfirst($bill->status) }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size: 0.8rem; color: var(--text-dim); padding: 0.5rem 0;">No bills generated yet.</div>
                @endif
            </div>

            {{-- Latest Payments Mini Table --}}
            <div>
                <div style="font-size: 0.75rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.4rem;">
                    Recent Payments (Latest 3)
                </div>
                @if($customer->payments->isNotEmpty())
                    <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                        @foreach($customer->payments->take(3) as $payment)
                            <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); border-radius: 6px; padding: 0.45rem 0.65rem; display: flex; align-items: center; justify-content: space-between; font-size: 0.8rem;">
                                <div>
                                    <strong style="color: var(--text-main);">{{ $payment->payment_number }}</strong>
                                    <span style="color: var(--text-muted); font-size: 0.72rem;">({{ $payment->payment_date ? $payment->payment_date->format('d M Y') : $payment->created_at->format('d M Y') }})</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.4rem;">
                                    <span style="font-family: var(--font-mono); font-weight: 700; color: #10b981;">
                                        {{ setting('currency_symbol', '৳') }}{{ number_format($payment->amount, 2) }}
                                    </span>
                                    <span class="rd-badge badge-neutral" style="font-size: 0.65rem; padding: 0.1rem 0.35rem;">
                                        {{ ucfirst($payment->method ?: 'Cash') }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size: 0.8rem; color: var(--text-dim); padding: 0.5rem 0;">No payments recorded yet.</div>
                @endif
            </div>
        </div>

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 0.75rem; color: var(--text-dim);">
                Audited financial ledger
            </span>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-billing');" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <span>{{ __('customers.view_billing_payments') }}</span> &rarr;
            </button>
        </div>
    </div>

    {{-- CARD 10: RECHARGE & RENEWAL SUMMARY --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(16, 185, 129, 0.12); color: #34d399; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                </div>
                <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                    {{ __('customers.recharge_renewal_summary') }}
                </h4>
            </div>
            @php
                $latestRecharge = $customer->latestRecharge;
            @endphp
            @if($latestRecharge)
                <span class="rd-badge badge-success" style="font-size: 0.72rem;">
                    Last: {{ $latestRecharge->recharge_number }}
                </span>
            @else
                <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">
                    No Recharge On File
                </span>
            @endif
        </div>

        @if($latestRecharge)
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; font-size: 0.85rem;">
                <div>
                    <span class="saas-def-label">Recharge Date</span>
                    <div class="saas-def-val">
                        {{ $latestRecharge->created_at->format('d M, Y') }}
                        <span style="font-size: 0.72rem; color: var(--text-dim);">({{ $latestRecharge->created_at->format('h:i A') }})</span>
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Plan &amp; Duration</span>
                    <div class="saas-def-val" style="font-weight: 600; color: var(--cyan-fiber);">
                        {{ $latestRecharge->package?->name ?? 'Standard' }}
                        <span style="font-size: 0.75rem; color: var(--text-dim); font-weight: normal;">({{ $latestRecharge->duration_days }} Days)</span>
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Charge Amount</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700;">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($latestRecharge->actual_charge, 2) }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Amount Received</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: #10b981;">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($latestRecharge->amount_received, 2) }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Validity Extension</span>
                    <div class="saas-def-val" style="font-size: 0.8rem;">
                        <span style="color: var(--text-muted);">{{ $latestRecharge->previous_expiry ? $latestRecharge->previous_expiry->format('d M') : '—' }}</span>
                        &rarr;
                        <strong style="color: var(--text-main);">{{ $latestRecharge->new_expiry ? $latestRecharge->new_expiry->format('d M Y') : '—' }}</strong>
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Remaining Due</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: {{ $latestRecharge->remaining_due > 0 ? '#ef4444' : '#10b981' }};">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($latestRecharge->remaining_due, 2) }}
                    </div>
                </div>
            </div>
        @else
            <div style="padding: 1.5rem 1rem; text-align: center; color: var(--text-dim);">
                <div style="font-size: 1.5rem; margin-bottom: 0.35rem; opacity: 0.6;">🔄</div>
                <div style="font-weight: 600; font-size: 0.88rem; color: var(--text-main);">No Recharge History</div>
                <p style="font-size: 0.78rem; margin: 0.25rem 0 0 0; line-height: 1.4;">
                    No prepaid renewal or online recharge has been performed for this subscriber yet.
                </p>
            </div>
        @endif

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 0.75rem; color: var(--text-dim);">
                Automated RouterOS expiry sync
            </span>
            @if(auth()->user()?->hasPermission('recharge.create'))
            <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="openCustomerActionModal('rechargeModal')" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>{{ __('customers.recharge_renew') }}</span>
            </button>
            @endif
        </div>
    </div>
</div>
