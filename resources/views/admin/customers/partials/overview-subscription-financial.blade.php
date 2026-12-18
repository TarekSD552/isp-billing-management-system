{{-- Service & Subscription + Billing & Financial Status Cards --}}
<div class="overview-grid-row" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
    
    {{-- CARD 1: SERVICE & SUBSCRIPTION --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(99, 102, 241, 0.12); color: #818cf8; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                    </svg>
                </div>
                <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                    {{ __('customers.service_subscription') }}
                </h4>
            </div>
            <span class="rd-badge {{ $customer->service_status === 'active' || $customer->status === 'active' ? 'badge-success' : 'badge-danger' }}" style="font-size: 0.72rem;">
                {{ ucfirst($customer->service_status ?: $customer->status) }}
            </span>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; font-size: 0.85rem;">
            <div>
                <span class="saas-def-label">Active Plan</span>
                <div class="saas-def-val" style="font-weight: 700; color: var(--cyan-fiber);">
                    @if($customer->package)
                        {{ $customer->package->name }}
                        <span style="font-size: 0.78rem; color: var(--text-dim); font-weight: normal;">({{ $customer->package->speed_mbps }} Mbps)</span>
                    @else
                        <span style="color: var(--text-dim);">No Package Assigned</span>
                    @endif
                </div>
            </div>

            <div>
                <span class="saas-def-label">Monthly Rate</span>
                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main);">
                    {{ setting('currency_symbol', '৳') }}{{ number_format($customer->custom_monthly_bill ?? ($customer->package?->price ?? 0), 2) }}
                    <span style="font-size: 0.75rem; color: var(--text-dim); font-weight: normal;">/ month</span>
                </div>
            </div>

            <div>
                <span class="saas-def-label">Service Type</span>
                <div class="saas-def-val" style="font-weight: 600;">
                    {{ $customer->connection_type ? strtoupper($customer->connection_type) : 'PPPoE' }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">Billing Cycle</span>
                <div class="saas-def-val">
                    Day {{ $customer->billing_cycle_day ?: 1 }} of month
                </div>
            </div>

            <div>
                <span class="saas-def-label">Connection Date</span>
                <div class="saas-def-val">
                    {{ $customer->connection_date ? $customer->connection_date->format('d M, Y') : 'Not Set' }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">Expiry Date</span>
                <div class="saas-def-val">
                    @if(!$customer->expiry_date)
                        <span style="color: var(--text-muted);">Not Set</span>
                    @elseif($customer->connection_date && $customer->expiry_date->toDateString() < $customer->connection_date->toDateString())
                        <span style="color: var(--warning);" title="Date inconsistent with connection date">Pending Recalculation</span>
                    @else
                        <strong style="color: {{ $customer->expiry_date->isPast() ? 'var(--danger)' : 'var(--text-main)' }};">
                            {{ $customer->expiry_date->format('d M, Y') }}
                        </strong>
                        @if($customer->expiry_date->isPast())
                            <span class="rd-badge badge-danger" style="font-size: 0.68rem; margin-left: 0.25rem;">Expired</span>
                        @elseif($customer->expiry_date->diffInDays(now()) <= 3)
                            <span class="rd-badge badge-warning" style="font-size: 0.68rem; margin-left: 0.25rem;">Expiring Soon</span>
                        @endif
                    @endif
                </div>
            </div>

            <div>
                <span class="saas-def-label">Coverage Area</span>
                <div class="saas-def-val">
                    @if($customer->area)
                        <a href="{{ route('admin.areas.show', $customer->area) }}" style="color: var(--primary-light); text-decoration: none; font-weight: 600;">
                            {{ $customer->area->name }}
                        </a>
                        @if($customer->area->code)
                            <span style="font-family: var(--font-mono); font-size: 0.75rem; color: var(--text-dim);">({{ $customer->area->code }})</span>
                        @endif
                    @else
                        <span style="color: var(--text-dim);">Not Assigned</span>
                    @endif
                </div>
            </div>

            <div>
                <span class="saas-def-label">POP Location</span>
                <div class="saas-def-val" style="color: var(--text-main);">
                    {{ $fiberInfo['olt']['pop'] ?? ($customer->area?->name ? $customer->area->name . ' Node' : 'Main POP') }}
                </div>
            </div>
        </div>

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 0.78rem; color: var(--text-dim);">
                Account ID: <code style="font-family: var(--font-mono); color: var(--cyan-fiber);">{{ $customer->customer_code }}</code>
            </span>
            @if(auth()->user()?->hasPermission('customers.edit'))
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="openCustomerActionModal('packageModal')" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <span>{{ __('customers.change_package') }}</span> &rarr;
            </button>
            @endif
        </div>
    </div>

    {{-- CARD 2: BILLING & FINANCIAL STATUS --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(16, 185, 129, 0.12); color: #34d399; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                    {{ __('customers.billing_financial_status') }}
                </h4>
            </div>
            <span class="rd-badge {{ $customer->balance > 0 ? 'badge-danger' : 'badge-success' }}" style="font-size: 0.72rem;">
                {{ $customer->balance > 0 ? 'Due Outstanding' : 'All Dues Cleared' }}
            </span>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; font-size: 0.85rem;">
            <div>
                <span class="saas-def-label">{{ __('customers.outstanding_due') }}</span>
                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 800; font-size: 1.15rem; color: {{ $customer->balance > 0 ? '#ef4444' : '#10b981' }};">
                    {{ setting('currency_symbol', '৳') }}{{ number_format($customer->balance, 2) }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">{{ __('customers.advance_credit') }}</span>
                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 800; font-size: 1.15rem; color: {{ ($customer->credit_balance ?? 0) > 0 ? 'var(--cyan-fiber)' : 'var(--text-dim)' }};">
                    {{ setting('currency_symbol', '৳') }}{{ number_format($customer->credit_balance ?? 0, 2) }}
                </div>
            </div>

            @php
                $latestBill = $customer->bills->first();
                $latestPayment = $customer->payments->first();
                $unpaidBillsCount = $customer->bills->whereIn('status', ['unpaid', 'partial'])->count();
            @endphp

            <div>
                <span class="saas-def-label">{{ __('customers.last_invoice') }}</span>
                <div class="saas-def-val" style="font-size: 0.82rem;">
                    @if($latestBill)
                        <span style="font-weight: 600; color: var(--text-main);">{{ $latestBill->bill_number }}</span>
                        <span style="font-size: 0.75rem; color: var(--text-dim);">({{ $latestBill->billing_month }})</span>
                        <div style="font-family: var(--font-mono); color: var(--text-muted); font-size: 0.78rem;">
                            {{ setting('currency_symbol', '৳') }}{{ number_format($latestBill->payable_amount, 2) }}
                            <span class="rd-badge {{ $latestBill->status === 'paid' ? 'badge-success' : ($latestBill->status === 'partial' ? 'badge-warning' : 'badge-danger') }}" style="font-size: 0.65rem; padding: 0.1rem 0.35rem;">
                                {{ ucfirst($latestBill->status) }}
                            </span>
                        </div>
                    @else
                        <span style="color: var(--text-dim);">No Invoices Generated</span>
                    @endif
                </div>
            </div>

            <div>
                <span class="saas-def-label">{{ __('customers.last_payment') }}</span>
                <div class="saas-def-val" style="font-size: 0.82rem;">
                    @if($latestPayment)
                        <span style="font-family: var(--font-mono); font-weight: 700; color: #10b981;">
                            {{ setting('currency_symbol', '৳') }}{{ number_format($latestPayment->amount, 2) }}
                        </span>
                        <span style="font-size: 0.75rem; color: var(--text-dim);">via {{ ucfirst($latestPayment->method ?: 'Cash') }}</span>
                        <div style="font-size: 0.75rem; color: var(--text-muted);">
                            {{ $latestPayment->payment_date ? $latestPayment->payment_date->format('d M Y') : $latestPayment->created_at->format('d M Y') }}
                        </div>
                    @else
                        <span style="color: var(--text-dim);">No Payments Recorded</span>
                    @endif
                </div>
            </div>

            <div>
                <span class="saas-def-label">Unpaid Invoices</span>
                <div class="saas-def-val">
                    @if($unpaidBillsCount > 0)
                        <span class="rd-badge badge-danger" style="font-size: 0.75rem;">
                            {{ $unpaidBillsCount }} Unpaid {{ Str::plural('Invoice', $unpaidBillsCount) }}
                        </span>
                    @else
                        <span class="rd-badge badge-success" style="font-size: 0.75rem;">
                            0 Unpaid Invoices
                        </span>
                    @endif
                </div>
            </div>

            <div>
                <span class="saas-def-label">Billing Type</span>
                <div class="saas-def-val" style="font-weight: 600; text-transform: uppercase;">
                    {{ $customer->billing_type ?: 'Prepaid' }}
                </div>
            </div>
        </div>

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            @if(auth()->user()?->hasPermission('payments.create'))
            <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="openCustomerActionModal('collectPaymentModal')" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
                <span>{{ __('customers.collect_payment') }}</span>
            </button>
            @endif
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-billing');" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <span>{{ __('customers.view_billing_payments') }}</span> &rarr;
            </button>
        </div>
    </div>
</div>
