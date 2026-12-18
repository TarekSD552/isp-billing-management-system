@extends('layouts.platform')

@section('title', 'SaaS Rental Revenue Summary')
@section('page_title', 'Revenue Summary')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Revenue Header Banner -->
    <div class="rd-card" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.12), rgba(16, 185, 129, 0.1)); border-color: rgba(6, 182, 212, 0.3);">
        <div class="rd-card-body" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; padding: 1.5rem;">
            <div>
                <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.25rem 0;">
                    SaaS Platform Revenue Analytics
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    Platform Owner SaaS rental revenue only &bull; Derived strictly from verified tenant subscription payment records
                </p>
            </div>
            <a href="{{ route('platform.revenue.payments') }}" class="rd-btn rd-btn-primary rd-btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Record Rental Payment</span>
            </a>
        </div>
    </div>

    <!-- Revenue Summary Cards Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
        <!-- Card 1: Total Revenue -->
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 1.25rem;">
                <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 700;">Total SaaS Revenue</span>
                <div style="font-size: 1.7rem; font-weight: 800; color: #06b6d4; margin-top: 0.25rem;">
                    ৳{{ number_format($totalRevenue, 2) }}
                </div>
                <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem;">All-time recognized rental payments</div>
            </div>
        </div>

        <!-- Card 2: This Month -->
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 1.25rem;">
                <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 700;">This Month's Revenue</span>
                <div style="font-size: 1.7rem; font-weight: 800; color: #10b981; margin-top: 0.25rem;">
                    ৳{{ number_format($thisMonthRevenue, 2) }}
                </div>
                <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem;">{{ now('Asia/Dhaka')->format('F Y') }} collections</div>
            </div>
        </div>

        <!-- Card 3: This Year -->
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 1.25rem;">
                <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 700;">This Year's Revenue</span>
                <div style="font-size: 1.7rem; font-weight: 800; color: var(--primary-light); margin-top: 0.25rem;">
                    ৳{{ number_format($thisYearRevenue, 2) }}
                </div>
                <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem;">Year {{ now('Asia/Dhaka')->format('Y') }} total</div>
            </div>
        </div>

        <!-- Card 4: Filtered Range Revenue -->
        @if($dateFrom || $dateTo)
        <div class="rd-card" style="border-color: rgba(99, 102, 241, 0.35);">
            <div class="rd-card-body" style="padding: 1.25rem;">
                <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 700;">Selected Range Revenue</span>
                <div style="font-size: 1.7rem; font-weight: 800; color: #c084fc; margin-top: 0.25rem;">
                    ৳{{ number_format($filteredRevenue, 2) }}
                </div>
                <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem;">
                    {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d M') : 'Start' }} &rarr; {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('d M, Y') : 'Now' }}
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Date Range Filter Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <form action="{{ route('platform.revenue.index') }}" method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center; margin: 0;">
                <span style="font-size: 0.82rem; font-weight: 700; color: var(--text-main);">Filter Period:</span>
                <div>
                    <input type="date" name="date_from" class="rd-input" value="{{ $dateFrom }}" title="Date From">
                </div>
                <span style="color: var(--text-dim);">&rarr;</span>
                <div>
                    <input type="date" name="date_to" class="rd-input" value="{{ $dateTo }}" title="Date To">
                </div>
                <button type="submit" class="rd-btn rd-btn-secondary">Apply Filter</button>
                @if($dateFrom || $dateTo)
                    <a href="{{ route('platform.revenue.index') }}" class="rd-btn rd-btn-outline">Clear</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Breakdown Grid: By Payment Method & Monthly Distribution -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.25rem;">
        <!-- Breakdown by Payment Method -->
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #06b6d4;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    <span>Revenue by Payment Method</span>
                </div>
            </div>
            <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
                <table class="rd-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="padding: 0.75rem 1rem;">Method</th>
                            <th style="padding: 0.75rem 1rem;">Transactions</th>
                            <th style="padding: 0.75rem 1rem; text-align: right;">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($revenueByMethod as $m)
                        <tr>
                            <td style="padding: 0.75rem 1rem; font-weight: 700; color: var(--text-main); text-transform: uppercase;">
                                {{ $m->payment_method }}
                            </td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.85rem; color: var(--text-dim);">
                                {{ $m->count }}
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: right; font-weight: 700; color: #10b981;">
                                ৳{{ number_format($m->total, 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" style="padding: 2rem; text-align: center; color: var(--text-dim);">
                                No payment records collected yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Monthly Breakdown for Current Year -->
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>{{ now('Asia/Dhaka')->format('Y') }} Monthly Revenue Breakdown</span>
                </div>
            </div>
            <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
                <table class="rd-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="padding: 0.75rem 1rem;">Month</th>
                            <th style="padding: 0.75rem 1rem; text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($monthlyRevenue as $mr)
                        <tr style="{{ $mr['is_current'] ? 'background: rgba(99, 102, 241, 0.05); font-weight: 700;' : '' }}">
                            <td style="padding: 0.75rem 1rem; font-size: 0.85rem; color: var(--text-main);">
                                {{ $mr['full_name'] }}
                                @if($mr['is_current'])
                                    <span class="rd-badge badge-primary" style="font-size: 0.68rem; margin-left: 0.4rem;">Current</span>
                                @endif
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: right; font-size: 0.85rem; font-weight: 700; color: {{ $mr['amount'] > 0 ? '#10b981' : 'var(--text-dim)' }};">
                                ৳{{ number_format($mr['amount'], 2) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
