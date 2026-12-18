@extends('layouts.app')

@section('title', __('navigation.admin') . ' - ' . __('navigation.file_export'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(37, 99, 235, 0.35)); border-color: rgba(59, 130, 246, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #3b82f6;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.admin') }} — {{ __('navigation.file_export') }}</h1>
            <p class="page-desc">Central data extraction station. Export operational, customer, bandwidth and financial datasets to CSV / Excel spreadsheets.</p>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem; margin-top: 1rem;">
    <!-- Customers Export -->
    <div class="rd-card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-heading);">Subscriber Directory</h3>
                <span class="rd-badge badge-primary">{{ number_format($stats['total_customers']) }} Records</span>
            </div>
            <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 1.25rem;">
                Export complete customer registry including active, expired, suspended accounts, PPPoE/Static credentials, contact phones, packages and wallet balances.
            </p>
        </div>
        <a href="{{ route('admin.exports.download', ['type' => 'customers']) }}" class="rd-btn rd-btn-secondary" style="justify-content: center; width: 100%;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Download Customers CSV</span>
        </a>
    </div>

    <!-- Subscriber Invoices Export -->
    <div class="rd-card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-heading);">Billing & Invoices</h3>
                <span class="rd-badge badge-secondary">{{ number_format($stats['total_bills']) }} Records</span>
            </div>
            <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 1.25rem;">
                Export customer monthly invoices, dues, discounts, billing cycles, payment statuses, and generated invoice dates.
            </p>
        </div>
        <a href="{{ route('admin.exports.download', ['type' => 'bills']) }}" class="rd-btn rd-btn-secondary" style="justify-content: center; width: 100%;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Download Invoices CSV</span>
        </a>
    </div>

    <!-- Payment Collections Export -->
    <div class="rd-card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-heading);">Payment Collections</h3>
                <span class="rd-badge badge-success">{{ number_format($stats['total_payments']) }} Records</span>
            </div>
            <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 1.25rem;">
                Export verified and approved cash, bKash, Nagad, and bank payments collected across the network.
            </p>
        </div>
        <a href="{{ route('admin.exports.download', ['type' => 'payments']) }}" class="rd-btn rd-btn-secondary" style="justify-content: center; width: 100%;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Download Payments CSV</span>
        </a>
    </div>

    <!-- Bandwidth Purchases Export -->
    <div class="rd-card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-heading);">Bandwidth Purchases (Buy)</h3>
                <span class="rd-badge badge-warning">{{ number_format($stats['total_bandwidth_bills']) }} Bills</span>
            </div>
            <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 1.25rem;">
                Export upstream carrier procurement bills, IIG/ITC payments, payable dues, and monthly infrastructure expenses.
            </p>
        </div>
        <a href="{{ route('admin.exports.download', ['type' => 'bandwidth_purchases']) }}" class="rd-btn rd-btn-secondary" style="justify-content: center; width: 100%;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Download Bandwidth Purchases CSV</span>
        </a>
    </div>

    <!-- Bandwidth Sales Export -->
    <div class="rd-card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-heading);">Bandwidth Sales</h3>
                <span class="rd-badge badge-info">{{ number_format($stats['total_bandwidth_invoices']) }} Invoices</span>
            </div>
            <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 1.25rem;">
                Export wholesale and corporate customer bandwidth billing, committed Mbps capacity, rates, and collected revenues.
            </p>
        </div>
        <a href="{{ route('admin.exports.download', ['type' => 'bandwidth_sales']) }}" class="rd-btn rd-btn-secondary" style="justify-content: center; width: 100%;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Download Bandwidth Sales CSV</span>
        </a>
    </div>

    <!-- General Ledger Export -->
    <div class="rd-card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-heading);">General Financial Ledger</h3>
                <span class="rd-badge badge-primary">Ledger Book</span>
            </div>
            <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 1.25rem;">
                Export comprehensive Income & Expense ledger audit trail with categories, vouchers, timestamps, and recorded users.
            </p>
        </div>
        <a href="{{ route('admin.exports.download', ['type' => 'general_ledger']) }}" class="rd-btn rd-btn-secondary" style="justify-content: center; width: 100%;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Download Ledger CSV</span>
        </a>
    </div>
</div>
@endsection
