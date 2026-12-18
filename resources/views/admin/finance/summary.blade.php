@extends('layouts.app')

@section('title', __('billing.financial_summary'))

@section('content')
<div class="fin-page-container">

    {{-- ===== 1. PAGE HEADER ===== --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('billing.financial_summary') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">{{ __('billing.financial_summary_subtitle') }}</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.income.index') }}" class="rd-btn rd-btn-outline" id="income-ledger-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16" style="color:#34d399;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ __('billing.income_ledger') }}</span>
            </a>
            <a href="{{ route('admin.expense.index') }}" class="rd-btn rd-btn-outline" id="expense-ledger-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16" style="color:#f87171;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 12h-15m0 0l6.75 6.75M4.5 12l6.75-6.75" />
                </svg>
                <span>{{ __('billing.expense_ledger') }}</span>
            </a>
        </div>
    </div>

    {{-- ===== 2. PRIMARY FINANCIAL SUMMARY CARDS (4 COLUMNS ON DESKTOP) ===== --}}
    <div class="fin-primary-grid mb-4">
        {{-- Card 1: MONTHLY INCOME --}}
        <div class="rd-stat-card fin-card-income">
            <div class="stat-header">
                <span class="stat-title">{{ __('billing.total_income') }}</span>
                <div class="stat-icon-box accent-emerald">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-emerald">৳{{ number_format($monthIncome, 2) }}</div>
            <div class="stat-subtext">
                <span class="fin-pulse-dot accent-emerald-dot"></span>
                <span>Today: ৳{{ number_format($todayIncome, 2) }}</span>
            </div>
        </div>

        {{-- Card 2: MONTHLY EXPENSE --}}
        <div class="rd-stat-card fin-card-expense">
            <div class="stat-header">
                <span class="stat-title">{{ __('billing.total_expense') }}</span>
                <div class="stat-icon-box accent-coral">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 12h-15m0 0l6.75 6.75M4.5 12l6.75-6.75" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-coral">৳{{ number_format($monthExpense, 2) }}</div>
            <div class="stat-subtext">
                <span class="fin-pulse-dot accent-coral-dot"></span>
                <span>Today: ৳{{ number_format($todayExpense, 2) }}</span>
            </div>
        </div>

        {{-- Card 3: MONTHLY NET PROFIT --}}
        <div class="rd-stat-card fin-card-net">
            <div class="stat-header">
                <span class="stat-title">{{ __('billing.net_profit') }}</span>
                <div class="stat-icon-box accent-purple">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono {{ $monthNetProfit >= 0 ? 'text-indigo' : 'text-coral' }}">
                {{ $monthNetProfit >= 0 ? '+' : '' }}৳{{ number_format($monthNetProfit, 2) }}
            </div>
            <div class="stat-subtext">
                <span class="fin-pulse-dot {{ $monthNetProfit >= 0 ? 'accent-purple-dot' : 'accent-coral-dot' }}"></span>
                <span>Today Net: {{ $todayNetProfit >= 0 ? '+' : '' }}৳{{ number_format($todayNetProfit, 2) }}</span>
            </div>
        </div>

        {{-- Card 4: ANNUAL NET PROFIT --}}
        <div class="rd-stat-card fin-card-annual">
            <div class="stat-header">
                <span class="stat-title">Annual Net Profit ({{ date('Y') }})</span>
                <div class="stat-icon-box accent-cyan">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono {{ $yearNetProfit >= 0 ? 'text-cyan' : 'text-coral' }}">
                {{ $yearNetProfit >= 0 ? '+' : '' }}৳{{ number_format($yearNetProfit, 2) }}
            </div>
            <div class="stat-subtext">
                <span class="fin-pulse-dot accent-cyan-dot"></span>
                <span>In: ৳{{ number_format($yearIncome, 0) }} / Out: ৳{{ number_format($yearExpense, 0) }}</span>
            </div>
        </div>
    </div>

    {{-- ===== 3. SECONDARY FINANCIAL METRICS (3 EQUAL CARDS) ===== --}}
    <div class="fin-secondary-grid mb-4">
        {{-- Metric 1: TOTAL COLLECTED PAYMENTS --}}
        <div class="rd-stat-card fin-card-collected">
            <div class="stat-header">
                <span class="stat-title">Total Collected Payments</span>
                <div class="stat-icon-box accent-blue">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-blue">৳{{ number_format($totalCollectedPayments, 2) }}</div>
            <div class="stat-subtext">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13" style="opacity:0.7;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
                <span>Approved customer receipts</span>
            </div>
        </div>

        {{-- Metric 2: OUTSTANDING CUSTOMER DUE --}}
        <div class="rd-stat-card fin-card-due">
            <div class="stat-header">
                <span class="stat-title">Outstanding Customer Due</span>
                <div class="stat-icon-box accent-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-amber">৳{{ number_format($totalOutstandingDue, 2) }}</div>
            <div class="stat-subtext">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13" style="opacity:0.7;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Uncollected customer balances</span>
            </div>
        </div>

        {{-- Metric 3: OVERDUE INVOICES --}}
        <div class="rd-stat-card fin-card-overdue">
            <div class="stat-header">
                <span class="stat-title">Overdue Invoices</span>
                <div class="stat-icon-box accent-coral">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-coral">৳{{ number_format($totalOverdueAmount, 2) }}</div>
            <div class="stat-subtext">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13" style="opacity:0.7;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <span>Past billing grace cutoff</span>
            </div>
        </div>
    </div>

    {{-- ===== 4. 14-DAY DAILY FINANCIAL TREND ===== --}}
    <div class="rd-card mb-4">
        <div class="rd-card-header fin-trend-header">
            <div class="rd-card-title">
                <div class="fin-card-icon-wrap" style="color:#06b6d4;background:rgba(6,182,212,0.12);border:1px solid rgba(6,182,212,0.25);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                </div>
                <div>
                    <span>14-Day Daily Financial Trend</span>
                    <span class="fin-card-subtitle">Rolling daily revenue, expenditures, and net balance</span>
                </div>
            </div>
            <div class="fin-trend-legend">
                <div class="legend-item text-emerald">
                    <span class="legend-indicator bg-emerald"></span>
                    <span>Income</span>
                </div>
                <div class="legend-item text-coral">
                    <span class="legend-indicator bg-coral"></span>
                    <span>Expense</span>
                </div>
                <div class="legend-item text-indigo">
                    <span class="legend-indicator bg-indigo"></span>
                    <span>Net Profit</span>
                </div>
            </div>
        </div>

        <div class="rd-card-body">
            @if(!empty($hasDailyData))
                @php
                    $maxTrendVal = 1;
                    foreach ($dailyTrend as $d) {
                        if (($d['income'] ?? 0) > $maxTrendVal) $maxTrendVal = $d['income'];
                        if (($d['expense'] ?? 0) > $maxTrendVal) $maxTrendVal = $d['expense'];
                    }
                @endphp
                <div class="fin-trend-grid">
                    @foreach($dailyTrend as $day)
                        @php
                            $incHeight = $day['income'] > 0 ? max(8, round(($day['income'] / $maxTrendVal) * 100)) : 0;
                            $expHeight = $day['expense'] > 0 ? max(8, round(($day['expense'] / $maxTrendVal) * 100)) : 0;
                            $isToday = ($day['date'] === date('d M'));
                        @endphp
                        <div class="fin-day-card {{ $isToday ? 'is-today' : '' }}">
                            <div class="fin-day-header">
                                <span class="fin-day-date">{{ $day['date'] }}</span>
                                @if($isToday)
                                    <span class="fin-today-badge">TODAY</span>
                                @endif
                            </div>

                            {{-- Comparative Micro-Bar Visualizer --}}
                            <div class="fin-day-bars" title="Income: ৳{{ number_format($day['income'], 0) }} | Expense: ৳{{ number_format($day['expense'], 0) }}">
                                <div class="fin-bar-slot">
                                    <div class="fin-bar fin-bar-inc" style="height: {{ $incHeight }}%;"></div>
                                </div>
                                <div class="fin-bar-slot">
                                    <div class="fin-bar fin-bar-exp" style="height: {{ $expHeight }}%;"></div>
                                </div>
                            </div>

                            {{-- Amounts Breakdown --}}
                            <div class="fin-day-metrics">
                                <div class="fin-day-metric-row text-emerald font-mono">
                                    <span class="metric-sign">+</span>৳{{ number_format($day['income'], 0) }}
                                </div>
                                <div class="fin-day-metric-row text-coral font-mono">
                                    <span class="metric-sign">-</span>৳{{ number_format($day['expense'], 0) }}
                                </div>
                                <div class="fin-day-profit-row font-mono {{ $day['profit'] >= 0 ? 'text-indigo' : 'text-coral' }}">
                                    {{ $day['profit'] >= 0 ? '+' : '' }}৳{{ number_format($day['profit'], 0) }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="fin-empty-state">
                    <div class="empty-icon-wrap">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="38" height="38">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.4" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                    </div>
                    <h4 class="empty-title">No Financial Activity Recorded In The Last 14 Days</h4>
                    <p class="empty-desc">Approved collections and operating expenses will automatically visualize here in real time.</p>
                </div>
            @endif
        </div>
    </div>

    {{-- ===== 5. MONTHLY P&L TABLE ===== --}}
    <div class="rd-card mb-4">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <div class="fin-card-icon-wrap" style="color:#a855f7;background:rgba(168,85,247,0.12);border:1px solid rgba(168,85,247,0.25);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                    </svg>
                </div>
                <span>Monthly P&amp;L — {{ date('Y') }}</span>
            </div>
            <div class="fin-count-pill">
                <span>12 Calendar Months</span>
            </div>
        </div>

        <div class="rd-card-body p-0">
            <div class="table-responsive fin-table-responsive">
                <table class="fin-table fin-pl-table">
                    <thead>
                        <tr>
                            <th class="col-pl-month">Month</th>
                            <th class="col-pl-income">Gross Income</th>
                            <th class="col-pl-expense">Total Expense</th>
                            <th class="col-pl-net">Net Profit / Loss</th>
                            <th class="col-pl-margin">Margin %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(isset($monthlyData) && count($monthlyData))
                            @foreach($monthlyData as $row)
                                @php
                                    $net = ($row['income'] ?? 0) - ($row['expense'] ?? 0);
                                    $hasIncome = ($row['income'] ?? 0) > 0;
                                    $margin = $hasIncome ? round(($net / $row['income']) * 100, 1) : 0;
                                @endphp
                                <tr class="fin-table-row">
                                    <td class="col-pl-month">
                                        <span class="month-name text-white fw-bold">{{ $row['month'] ?? '—' }}</span>
                                    </td>
                                    <td class="col-pl-income font-mono text-emerald fw-semibold">
                                        ৳{{ number_format($row['income'] ?? 0, 2) }}
                                    </td>
                                    <td class="col-pl-expense font-mono text-coral fw-semibold">
                                        ৳{{ number_format($row['expense'] ?? 0, 2) }}
                                    </td>
                                    <td class="col-pl-net font-mono fw-bold {{ $net >= 0 ? 'text-indigo' : 'text-coral' }}">
                                        {{ $net >= 0 ? '+' : '' }}৳{{ number_format($net, 2) }}
                                    </td>
                                    <td class="col-pl-margin">
                                        @if(!$hasIncome && ($row['expense'] ?? 0) == 0)
                                            <span class="rd-badge fin-badge-neutral">0.0%</span>
                                        @elseif($margin >= 0)
                                            <span class="rd-badge badge-approved" style="font-size:0.75rem;">+{{ $margin }}%</span>
                                        @else
                                            <span class="rd-badge badge-rejected" style="font-size:0.75rem;">{{ $margin }}%</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="fin-empty-cell">
                                    <div class="fin-empty-state">
                                        <h4 class="empty-title">No Monthly Breakdown Data Available</h4>
                                        <p class="empty-desc">Monthly financial records will appear here as entries are posted.</p>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===== 6. CATEGORY BREAKDOWN (2-COLUMN GRID) ===== --}}
    <div class="fin-category-grid mb-4">
        {{-- LEFT CARD: INCOME BY CATEGORY --}}
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <div class="fin-card-icon-wrap" style="color:#34d399;background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.25);">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <span>Income by Category — {{ date('F Y') }}</span>
                </div>
            </div>

            <div class="rd-card-body p-0">
                <div class="table-responsive fin-table-responsive">
                    <table class="fin-table">
                        <thead>
                            <tr>
                                <th style="width:45%;">Category</th>
                                <th style="width:30%;text-align:right;">Total</th>
                                <th style="width:25%;text-align:right;">Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($incomeByCategory as $cat)
                                @php
                                    $pct = $monthIncome > 0 ? round(($cat->total / $monthIncome) * 100, 1) : 0;
                                @endphp
                                <tr class="fin-table-row">
                                    <td>
                                        <span class="text-white fw-medium">{{ $cat->category_name ?? 'Uncategorized' }}</span>
                                    </td>
                                    <td class="font-mono text-emerald fw-semibold" style="text-align:right;">
                                        ৳{{ number_format($cat->total ?? 0, 2) }}
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="fin-share-container">
                                            <span class="fin-share-badge share-emerald">{{ $pct }}%</span>
                                            <div class="fin-share-bar-track">
                                                <div class="fin-share-bar-fill fill-emerald" style="width: {{ min(100, $pct) }}%;"></div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="fin-empty-cell">
                                        <div class="fin-empty-mini">
                                            <p class="empty-desc" style="margin:0;">No income records for this month.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- RIGHT CARD: EXPENSE BY CATEGORY --}}
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <div class="fin-card-icon-wrap" style="color:#f87171;background:rgba(239,68,68,0.12);border:1px solid rgba(239,68,68,0.25);">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 12h-15m0 0l6.75 6.75M4.5 12l6.75-6.75" />
                        </svg>
                    </div>
                    <span>Expense by Category — {{ date('Y') }}</span>
                </div>
            </div>

            <div class="rd-card-body p-0">
                <div class="table-responsive fin-table-responsive">
                    <table class="fin-table">
                        <thead>
                            <tr>
                                <th style="width:45%;">Category</th>
                                <th style="width:30%;text-align:right;">Total</th>
                                <th style="width:25%;text-align:right;">Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenseByCategory as $expCat)
                                @php
                                    $expPct = $yearExpense > 0 ? round(($expCat->transactions_sum_amount / $yearExpense) * 100, 1) : 0;
                                @endphp
                                <tr class="fin-table-row">
                                    <td>
                                        <span class="text-white fw-medium">{{ $expCat->name }}</span>
                                    </td>
                                    <td class="font-mono text-coral fw-semibold" style="text-align:right;">
                                        ৳{{ number_format($expCat->transactions_sum_amount ?? 0, 2) }}
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="fin-share-container">
                                            <span class="fin-share-badge share-coral">{{ $expPct }}%</span>
                                            <div class="fin-share-bar-track">
                                                <div class="fin-share-bar-fill fill-coral" style="width: {{ min(100, $expPct) }}%;"></div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="fin-empty-cell">
                                        <div class="fin-empty-mini">
                                            <p class="empty-desc" style="margin:0;">No expense records available for this period.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== 7. RECENT FINANCIAL TRANSACTIONS ===== --}}
    <div class="rd-card mb-4">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <div class="fin-card-icon-wrap" style="color:#6366f1;background:rgba(99,102,241,0.12);border:1px solid rgba(99,102,241,0.25);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span>Recent Financial Transactions</span>
            </div>
            <div class="fin-count-pill">
                <span>Last 10 Records</span>
            </div>
        </div>

        <div class="rd-card-body p-0">
            <div class="table-responsive fin-table-responsive">
                <table class="fin-table fin-recent-table">
                    <thead>
                        <tr>
                            <th class="col-rt-txnid">Txn #</th>
                            <th class="col-rt-type">Type</th>
                            <th class="col-rt-cat">Category</th>
                            <th class="col-rt-amount">Amount</th>
                            <th class="col-rt-method">Method</th>
                            <th class="col-rt-date">Date</th>
                            <th class="col-rt-desc">Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransactions as $tx)
                            @php
                                $m = strtolower($tx->payment_method ?? '');
                                $mc = match($m) {
                                    'bkash' => 'pay-method-bkash',
                                    'nagad' => 'pay-method-nagad',
                                    'rocket' => 'pay-method-rocket',
                                    'bank' => 'pay-method-bank',
                                    default => 'pay-method-cash'
                                };
                            @endphp
                            <tr class="fin-table-row">
                                <td class="col-rt-txnid font-mono fin-cell-txnid" title="{{ $tx->transaction_number }}">
                                    <span>{{ $tx->transaction_number }}</span>
                                </td>
                                <td class="col-rt-type">
                                    <span class="rd-badge {{ $tx->type === 'income' ? 'badge-approved' : 'badge-rejected' }}">
                                        {{ strtoupper($tx->type) }}
                                    </span>
                                </td>
                                <td class="col-rt-cat" title="{{ $tx->category?->name ?? '—' }}">
                                    <span class="text-white">{{ $tx->category?->name ?? '—' }}</span>
                                </td>
                                <td class="col-rt-amount font-mono fw-bold {{ $tx->type === 'income' ? 'text-emerald' : 'text-coral' }}" title="৳{{ number_format($tx->amount, 2) }}">
                                    {{ $tx->type === 'income' ? '+' : '-' }}৳{{ number_format($tx->amount, 2) }}
                                </td>
                                <td class="col-rt-method">
                                    <span class="rd-badge {{ $mc }} fin-method-badge" title="Method: {{ $tx->payment_method }}">{{ ucfirst($tx->payment_method) }}</span>
                                </td>
                                <td class="col-rt-date" title="{{ $tx->transaction_date ? $tx->transaction_date->format('d M, Y') : '—' }}">
                                    {{ $tx->transaction_date ? $tx->transaction_date->format('d M, Y') : '—' }}
                                </td>
                                <td class="col-rt-desc" title="{{ $tx->description ?: ($tx->reference ? 'Ref: ' . $tx->reference : '—') }}">
                                    <span class="desc-truncate">{{ $tx->description ?: ($tx->reference ? 'Ref: ' . $tx->reference : '—') }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="fin-empty-cell">
                                    <div class="fin-empty-state">
                                        <div class="empty-icon-wrap">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="38" height="38">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.4" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </div>
                                        <h4 class="empty-title">No Financial Transactions Recorded Yet</h4>
                                        <p class="empty-desc">Recent customer payments and operating expenditures will be logged here.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- ===== SCOPED STYLES ===== --}}
<style>
/* Page Container */
.fin-page-container {
    max-width: 100%;
}

/* Page Header */
.fin-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.fin-header-left {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}

.fin-header-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(99, 102, 241, 0.25), rgba(79, 70, 229, 0.4));
    border: 1px solid rgba(99, 102, 241, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #818cf8;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(99, 102, 241, 0.2);
}

.fin-header-actions {
    display: flex;
    gap: 0.75rem;
    align-items: center;
    flex-wrap: wrap;
}

.fin-header-actions .rd-btn {
    height: 42px;
    padding: 0 1.15rem;
    font-size: 0.88rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

/* Grids */
.fin-primary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.25rem;
}

.fin-secondary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.25rem;
}

.fin-category-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.25rem;
}

/* Stat Cards */
.rd-stat-card {
    background: var(--bg-card);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid var(--border-subtle);
    border-radius: var(--radius-lg);
    padding: 1.35rem 1.5rem;
    position: relative;
    overflow: hidden;
    transition: var(--transition-base);
}

.rd-stat-card:hover {
    border-color: rgba(255, 255, 255, 0.18);
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.rd-stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.15), transparent);
}

/* Accent Card Borders */
.fin-card-income    { border-color: rgba(16, 185, 129, 0.25) !important; }
.fin-card-expense   { border-color: rgba(239, 68, 68, 0.25) !important; }
.fin-card-net       { border-color: rgba(99, 102, 241, 0.25) !important; }
.fin-card-annual    { border-color: rgba(6, 182, 212, 0.25) !important; }

.fin-card-collected { border-color: rgba(59, 130, 246, 0.25) !important; }
.fin-card-due       { border-color: rgba(245, 158, 11, 0.25) !important; }
.fin-card-overdue   { border-color: rgba(239, 68, 68, 0.25) !important; }

.fin-card-income:hover    { border-color: rgba(16, 185, 129, 0.45) !important; }
.fin-card-expense:hover   { border-color: rgba(239, 68, 68, 0.45) !important; }
.fin-card-net:hover       { border-color: rgba(99, 102, 241, 0.45) !important; }
.fin-card-annual:hover    { border-color: rgba(6, 182, 212, 0.45) !important; }
.fin-card-collected:hover { border-color: rgba(59, 130, 246, 0.45) !important; }
.fin-card-due:hover       { border-color: rgba(245, 158, 11, 0.45) !important; }
.fin-card-overdue:hover   { border-color: rgba(239, 68, 68, 0.45) !important; }

/* Stat Card Details */
.stat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.85rem;
}

.stat-title {
    font-size: 0.78rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-dim);
}

.stat-icon-box {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.accent-emerald {
    background: rgba(16, 185, 129, 0.12);
    color: #34d399;
    border: 1px solid rgba(16, 185, 129, 0.25);
}

.accent-coral {
    background: rgba(239, 68, 68, 0.12);
    color: #f87171;
    border: 1px solid rgba(239, 68, 68, 0.28);
}

.accent-purple {
    background: rgba(99, 102, 241, 0.12);
    color: #818cf8;
    border: 1px solid rgba(99, 102, 241, 0.25);
}

.accent-cyan {
    background: rgba(6, 182, 212, 0.12);
    color: #22d3ee;
    border: 1px solid rgba(6, 182, 212, 0.25);
}

.accent-blue {
    background: rgba(59, 130, 246, 0.12);
    color: #60a5fa;
    border: 1px solid rgba(59, 130, 246, 0.25);
}

.accent-amber {
    background: rgba(245, 158, 11, 0.12);
    color: #fbbf24;
    border: 1px solid rgba(245, 158, 11, 0.28);
}

.stat-value {
    font-size: 1.75rem;
    font-weight: 700;
    line-height: 1.15;
    margin-bottom: 0.6rem;
    letter-spacing: -0.02em;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.text-emerald { color: #34d399 !important; }
.text-coral   { color: #f87171 !important; }
.text-indigo  { color: #818cf8 !important; }
.text-cyan    { color: #22d3ee !important; }
.text-blue    { color: #60a5fa !important; }
.text-amber   { color: #fbbf24 !important; }

.bg-emerald { background: #10b981 !important; }
.bg-coral   { background: #ef4444 !important; }
.bg-indigo  { background: #818cf8 !important; }

.stat-subtext {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.78rem;
    color: var(--text-dim);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Pulsing Dots */
.fin-pulse-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}
.accent-emerald-dot { background: #34d399; box-shadow: 0 0 6px rgba(52, 211, 153, 0.6); }
.accent-coral-dot   { background: #f87171; box-shadow: 0 0 6px rgba(248, 113, 113, 0.6); }
.accent-purple-dot  { background: #818cf8; box-shadow: 0 0 6px rgba(129, 140, 248, 0.6); }
.accent-cyan-dot    { background: #22d3ee; box-shadow: 0 0 6px rgba(34, 211, 238, 0.6); }

/* Card Icon Box in Card Headers */
.fin-card-icon-wrap {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.fin-card-subtitle {
    display: block;
    font-size: 0.74rem;
    font-weight: 400;
    color: var(--text-dim);
    margin-top: 0.15rem;
}

/* Header Count Pill */
.fin-count-pill {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: var(--text-muted);
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.25rem 0.65rem;
    border-radius: 9999px;
}

/* 14-Day Trend Card */
.fin-trend-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
}

.fin-trend-legend {
    display: flex;
    align-items: center;
    gap: 1.15rem;
    font-size: 0.78rem;
    font-weight: 600;
}

.legend-item {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.legend-indicator {
    width: 8px;
    height: 8px;
    border-radius: 2px;
    display: inline-block;
    flex-shrink: 0;
}

.fin-trend-grid {
    display: grid;
    grid-template-columns: repeat(14, minmax(0, 1fr));
    gap: 0.5rem;
    padding: 0.25rem 0;
}

.fin-day-card {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.05);
    border-radius: 8px;
    padding: 0.65rem 0.4rem;
    text-align: center;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: var(--transition-base);
}

.fin-day-card:hover {
    background: rgba(255, 255, 255, 0.04);
    border-color: rgba(99, 102, 241, 0.3);
    transform: translateY(-1px);
}

.fin-day-card.is-today {
    background: rgba(99, 102, 241, 0.06);
    border-color: rgba(99, 102, 241, 0.35);
}

.fin-day-header {
    margin-bottom: 0.45rem;
}

.fin-day-date {
    display: block;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--text-main);
    letter-spacing: 0.02em;
}

.fin-today-badge {
    display: inline-block;
    font-size: 0.55rem;
    font-weight: 800;
    color: #818cf8;
    letter-spacing: 0.05em;
    line-height: 1;
    margin-top: 0.15rem;
}

/* Micro-Bars Visualizer */
.fin-day-bars {
    height: 48px;
    background: rgba(0, 0, 0, 0.2);
    border-radius: 4px;
    padding: 2px 4px;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    gap: 4px;
    margin-bottom: 0.55rem;
}

.fin-bar-slot {
    width: 6px;
    height: 100%;
    display: flex;
    align-items: flex-end;
}

.fin-bar {
    width: 100%;
    border-radius: 2px 2px 0 0;
    transition: height 0.3s ease;
}

.fin-bar-inc {
    background: linear-gradient(180deg, #34d399, #059669);
}

.fin-bar-exp {
    background: linear-gradient(180deg, #f87171, #dc2626);
}

.fin-day-metrics {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
}

.fin-day-metric-row {
    font-size: 0.72rem;
    font-weight: 600;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.metric-sign {
    opacity: 0.7;
    margin-right: 1px;
}

.fin-day-profit-row {
    font-size: 0.72rem;
    font-weight: 700;
    line-height: 1.2;
    margin-top: 0.25rem;
    padding-top: 0.25rem;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Tables Styling */
.table-responsive.fin-table-responsive {
    width: 100%;
    max-width: 100%;
}

.fin-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.82rem;
    box-sizing: border-box;
}

.fin-table thead th {
    background: rgba(15, 23, 42, 0.75);
    color: var(--text-dim);
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 0.7rem 0.65rem;
    border-bottom: 1px solid var(--border-subtle);
    white-space: nowrap;
    box-sizing: border-box;
}

.fin-table tbody td {
    padding: 0.65rem 0.65rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
    vertical-align: middle;
    box-sizing: border-box;
}

.fin-table thead th:first-child,
.fin-table tbody td:first-child {
    padding-left: 1.25rem;
}

.fin-table thead th:last-child,
.fin-table tbody td:last-child {
    padding-right: 1.25rem;
}

.fin-table-row:hover td {
    background: rgba(255, 255, 255, 0.025);
}

/* P&L Table Column Widths & Alignments */
.col-pl-month  { width: 22%; text-align: left; }
.col-pl-income { width: 22%; text-align: right; }
.col-pl-expense{ width: 22%; text-align: right; }
.col-pl-net    { width: 22%; text-align: right; }
.col-pl-margin { width: 12%; text-align: center; }

.fin-pl-table thead th.col-pl-income,
.fin-pl-table thead th.col-pl-expense,
.fin-pl-table thead th.col-pl-net {
    text-align: right;
}

.fin-pl-table thead th.col-pl-margin {
    text-align: center;
}

.fin-badge-neutral {
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    color: var(--text-muted);
    font-size: 0.75rem;
}

/* Category Share Mini Bar */
.fin-share-container {
    display: inline-flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.25rem;
    min-width: 75px;
}

.fin-share-badge {
    font-size: 0.74rem;
    font-weight: 600;
}

.share-emerald { color: #34d399; }
.share-coral   { color: #f87171; }

.fin-share-bar-track {
    width: 100%;
    height: 4px;
    border-radius: 2px;
    background: rgba(255, 255, 255, 0.06);
    overflow: hidden;
}

.fin-share-bar-fill {
    height: 100%;
    border-radius: 2px;
}

.fill-emerald { background: #10b981; }
.fill-coral   { background: #ef4444; }

/* Recent Transactions Table Columns (Desktop sum = 100%) */
.col-rt-txnid { width: 18.5%; text-align: left; }
.col-rt-type  { width: 9.0%; text-align: center; }
.col-rt-cat   { width: 14.0%; text-align: left; }
.col-rt-amount{ width: 13.5%; text-align: right; }
.col-rt-method{ width: 10.5%; text-align: center; }
.col-rt-date  { width: 11.5%; text-align: left; }
.col-rt-desc  { width: 23.0%; text-align: left; }

.fin-recent-table thead th.col-rt-amount {
    text-align: right;
}

.fin-recent-table thead th.col-rt-type,
.fin-recent-table thead th.col-rt-method {
    text-align: center;
}

.fin-cell-txnid {
    font-weight: 600;
    color: var(--primary-light);
    font-size: 0.78rem;
    white-space: nowrap;
}

.fin-cell-txnid span {
    display: inline-block;
    white-space: nowrap;
}

.desc-truncate {
    display: block;
    max-width: 100%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    color: var(--text-muted);
}

.fin-method-badge {
    padding: 0.2rem 0.55rem;
    font-size: 0.72rem;
    font-weight: 600;
    border-radius: 5px;
    white-space: nowrap;
    display: inline-block;
}

/* Method badge color maps */
.pay-method-bkash {
    background: rgba(226, 19, 110, 0.12);
    border: 1px solid rgba(226, 19, 110, 0.35);
    color: #f472b6;
}

.pay-method-nagad {
    background: rgba(249, 115, 22, 0.12);
    border: 1px solid rgba(249, 115, 22, 0.35);
    color: #fb923c;
}

.pay-method-rocket {
    background: rgba(147, 51, 234, 0.12);
    border: 1px solid rgba(147, 51, 234, 0.35);
    color: #c084fc;
}

.pay-method-bank {
    background: rgba(59, 130, 246, 0.12);
    border: 1px solid rgba(59, 130, 246, 0.35);
    color: #60a5fa;
}

.pay-method-cash {
    background: rgba(16, 185, 129, 0.12);
    border: 1px solid rgba(16, 185, 129, 0.35);
    color: #34d399;
}

/* Empty States */
.fin-empty-state {
    text-align: center;
    padding: 3rem 1.5rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.fin-empty-cell {
    padding: 2.5rem 1rem !important;
}

.fin-empty-mini {
    text-align: center;
    padding: 1.5rem 1rem;
    color: var(--text-dim);
}

.empty-icon-wrap {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid var(--border-subtle);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-dim);
    margin-bottom: 0.75rem;
}

.empty-title {
    font-size: 1rem;
    font-weight: 700;
    color: var(--text-main);
    margin: 0 0 0.35rem 0;
}

.empty-desc {
    font-size: 0.82rem;
    color: var(--text-dim);
    max-width: 420px;
    margin: 0;
}

/* =================================================
   RESPONSIVE DESIGN RULES
   ================================================= */
/* Desktop (min-width: 1025px): Tables fixed to 100% width with no overflow */
@media (min-width: 1025px) {
    .table-responsive.fin-table-responsive {
        overflow-x: hidden !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    .fin-table {
        table-layout: fixed !important;
        width: 100% !important;
        max-width: 100% !important;
    }
}

/* Tablet & Smaller Desktop (max-width: 1200px) */
@media (max-width: 1200px) {
    .fin-trend-grid {
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 0.65rem;
    }
}

/* Tablet (max-width: 1024px) */
@media (max-width: 1024px) {
    .fin-primary-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .table-responsive.fin-table-responsive {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }

    .fin-table {
        table-layout: auto !important;
        width: 100% !important;
        min-width: 720px !important;
    }

    .col-rt-txnid,
    .col-rt-type,
    .col-rt-cat,
    .col-rt-amount,
    .col-rt-method,
    .col-rt-date,
    .col-rt-desc,
    .col-pl-month,
    .col-pl-income,
    .col-pl-expense,
    .col-pl-net,
    .col-pl-margin {
        width: auto !important;
    }
}

/* Mobile & Small Tablet (max-width: 850px) */
@media (max-width: 850px) {
    .fin-secondary-grid {
        grid-template-columns: 1fr;
    }

    .fin-category-grid {
        grid-template-columns: 1fr;
    }

    .fin-trend-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}

/* Mobile (max-width: 600px) */
@media (max-width: 600px) {
    .fin-page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .fin-header-actions {
        width: 100%;
    }

    .fin-header-actions .rd-btn {
        flex: 1;
        justify-content: center;
    }

    .fin-primary-grid {
        grid-template-columns: 1fr;
    }

    .fin-trend-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .fin-trend-header {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
@endsection
