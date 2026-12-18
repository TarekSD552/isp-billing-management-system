@extends('layouts.platform')

@section('title', 'Subscription Details - ' . ($subscription->tenant?->name ?? 'ISP'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('platform.subscriptions.index') }}" class="p-2 text-slate-400 hover:text-white bg-slate-800/80 hover:bg-slate-700/80 rounded-lg transition border border-slate-700/50">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-bold text-white tracking-tight">{{ $subscription->tenant?->name ?? 'Unknown ISP' }}</h1>
                    @if($subscription->status === 'active')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Active Subscription
                        </span>
                    @elseif($subscription->status === 'expired')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span> Expired
                        </span>
                    @elseif($subscription->status === 'suspended')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span> Suspended
                        </span>
                    @elseif($subscription->status === 'scheduled')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-cyan-400"></span> Scheduled (Future)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-500/10 text-slate-400 border border-slate-500/20">
                            {{ ucfirst($subscription->status) }}
                        </span>
                    @endif

                    @if($subscription->isLifetime())
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-purple-500/20 text-purple-300 border border-purple-500/30">Lifetime Access</span>
                    @endif
                </div>
                <p class="text-xs text-slate-400 mt-1">Tenant Slug: <span class="font-mono text-indigo-400">{{ $subscription->tenant?->slug }}</span> &bull; Subscription ID: #{{ $subscription->id }}</p>
            </div>
        </div>

        <!-- Quick Top Action Buttons -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('platform.tenants.show', $subscription->tenant_id) }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold rounded-xl border border-slate-700 transition">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                View ISP Profile
            </a>

            @if(!$subscription->isLifetime())
                <button type="button" onclick="document.getElementById('renew_section').scrollIntoView({behavior: 'smooth'})" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold rounded-xl transition shadow-lg shadow-emerald-600/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Renew / Extend
                </button>
            @endif

            @if($subscription->status === 'suspended')
                <form action="{{ route('platform.subscriptions.resume', $subscription) }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-600/20 hover:bg-emerald-600/30 text-emerald-300 border border-emerald-500/30 text-xs font-semibold rounded-xl transition">
                        Resume Subscription
                    </button>
                </form>
            @elseif($subscription->status === 'active')
                <form action="{{ route('platform.subscriptions.suspend', $subscription) }}" method="POST" onsubmit="return confirm('Suspend subscription? Operational ISP access will be blocked.');">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 bg-rose-600/20 hover:bg-rose-600/30 text-rose-300 border border-rose-500/30 text-xs font-semibold rounded-xl transition">
                        Suspend
                    </button>
                </form>
            @endif

            @if(!$subscription->isLifetime())
                <form action="{{ route('platform.subscriptions.lifetime', $subscription) }}" method="POST" onsubmit="return confirm('Convert this subscription to Lifetime? Expiry date will be removed permanently.');">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 bg-purple-600/20 hover:bg-purple-600/30 text-purple-300 border border-purple-500/30 text-xs font-semibold rounded-xl transition">
                        Grant Lifetime
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Details Grid -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5">
            <span class="text-xs font-medium text-slate-400 uppercase tracking-wider block">Duration</span>
            <span class="text-xl font-bold text-white mt-1 block">{{ $subscription->formattedDuration() }}</span>
            <span class="text-xs text-slate-500">
                @if($subscription->plan)
                    Template: {{ $subscription->plan->name }}
                @else
                    Custom Terms
                @endif
            </span>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5">
            <span class="text-xs font-medium text-slate-400 uppercase tracking-wider block">Start Date</span>
            <span class="text-xl font-bold text-white mt-1 block">{{ $subscription->starts_at ? $subscription->starts_at->format('M d, Y') : 'N/A' }}</span>
            <span class="text-xs text-slate-500">{{ $subscription->starts_at ? $subscription->starts_at->diffForHumans() : '' }}</span>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5">
            <span class="text-xs font-medium text-slate-400 uppercase tracking-wider block">Expiry Date</span>
            <span class="text-xl font-bold {{ $subscription->isLifetime() ? 'text-purple-400' : 'text-white' }} mt-1 block">
                @if($subscription->isLifetime())
                    Lifetime (None)
                @elseif($subscription->expires_at)
                    {{ $subscription->expires_at->format('M d, Y') }}
                @else
                    Continuous
                @endif
            </span>
            <span class="text-xs text-slate-500">
                @if($subscription->isLifetime())
                    Scheduler ignores expiry
                @elseif($subscription->expires_at)
                    {{ $subscription->expires_at->diffForHumans() }}
                @endif
            </span>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5">
            <span class="text-xs font-medium text-slate-400 uppercase tracking-wider block">Remaining Days</span>
            <div class="mt-1">
                @if($subscription->isLifetime())
                    <span class="text-xl font-bold text-purple-400">Lifetime</span>
                @else
                    @php $rem = $subscription->remainingDays(); @endphp
                    @if($rem === null)
                        <span class="text-xl font-bold text-slate-500">&mdash;</span>
                    @elseif($rem < 0)
                        <span class="text-xl font-bold text-rose-400">Expired ({{ abs($rem) }}d ago)</span>
                    @elseif($rem <= 7)
                        <span class="text-xl font-bold text-rose-400">{{ $rem }} Days Left</span>
                    @elseif($rem <= 15)
                        <span class="text-xl font-bold text-amber-400">{{ $rem }} Days Left</span>
                    @else
                        <span class="text-xl font-bold text-emerald-400">{{ $rem }} Days Left</span>
                    @endif
                @endif
            </div>
            <span class="text-xs text-slate-500">Rental Price: {{ $subscription->currency }} {{ number_format($subscription->amount, 2) }}</span>
        </div>
    </div>

    <!-- Subscription Actions / Renewal Form -->
    @if(!$subscription->isLifetime())
    <div id="renew_section" class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-white mb-2 flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Extend or Renew Subscription
        </h2>
        <p class="text-xs text-slate-400 mb-6">
            @if($subscription->isActive())
                <span class="text-emerald-400 font-semibold">Active Extension Rule:</span> Since subscription is currently active, adding months/years will automatically extend seamlessly from the current expiry date (<span class="font-mono text-white">{{ $subscription->expires_at?->format('M d, Y') }}</span>). No remaining days are lost.
            @else
                <span class="text-amber-400 font-semibold">Expired Renewal Rule:</span> Since this subscription is expired, you can choose to restart from Now or from a Custom Date without consuming past time.
            @endif
        </p>

        <form action="{{ route('platform.subscriptions.renew', $subscription) }}" method="POST" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Duration Type <span class="text-rose-400">*</span></label>
                    <select name="duration_type" id="renew_duration_type" class="form-select w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm" onchange="toggleRenewDuration()">
                        <option value="months" selected>Months</option>
                        <option value="years">Years</option>
                    </select>
                </div>

                <div>
                    <label id="renew_duration_label" for="renew_duration_value" class="block text-xs font-medium text-slate-300 mb-1">
                        Number of Months <span class="text-rose-400">*</span>
                    </label>
                    <input type="number" name="duration_value" id="renew_duration_value" min="1" max="120" value="1" required class="form-input w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm" placeholder="e.g. 1, 2, 3, 5, 7, 11, 18">
                    <span class="text-xs text-slate-500 mt-1 block">Accepts ANY positive integer.</span>
                </div>

                <div>
                    <label for="renew_amount" class="block text-xs font-medium text-slate-300 mb-1">Rental Price (৳ / BDT) <span class="text-rose-400">*</span></label>
                    <input type="number" step="0.01" min="0" name="amount" id="renew_amount" value="{{ $subscription->amount }}" required class="form-input w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm">
                    <span class="text-xs text-slate-500 mt-1 block">Enter 0.00 for complimentary renewal.</span>
                </div>
            </div>

            <!-- Start Mode (For Expired renewals) -->
            @if(!$subscription->isActive())
                <div class="p-3.5 bg-slate-800/40 rounded-xl border border-slate-800 space-y-2">
                    <label class="block text-xs font-medium text-slate-300">Renewal Start Reference <span class="text-rose-400">*</span></label>
                    <div class="flex items-center gap-4">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-white">
                            <input type="radio" name="start_mode" value="now" checked onchange="toggleRenewStartMode()" class="text-indigo-600">
                            Start from Now
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-white">
                            <input type="radio" name="start_mode" value="custom" onchange="toggleRenewStartMode()" class="text-indigo-600">
                            Custom Start Date
                        </label>
                    </div>
                    <div id="renew_custom_date_box" style="display: none;" class="pt-2">
                        <input type="date" name="custom_start_date" id="renew_custom_start_date" value="{{ now()->format('Y-m-d') }}" class="form-input w-64 bg-slate-800 border-slate-700 rounded-xl text-white text-xs">
                    </div>
                </div>
            @else
                <input type="hidden" name="start_mode" value="auto">
            @endif

            <!-- Payment Recording -->
            <div class="p-3.5 bg-slate-800/40 rounded-xl border border-slate-800 space-y-3">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="record_payment" id="renew_record_payment" value="1" onchange="toggleRenewPaymentInputs()" class="rounded border-slate-700 bg-slate-800 text-indigo-600">
                    <span class="text-xs font-medium text-white">Record rental payment received for this renewal</span>
                </label>

                <div id="renew_payment_inputs" style="display: none;" class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Payment Method</label>
                        <select name="payment_method" class="form-select w-full bg-slate-800 border-slate-700 rounded-xl text-white text-xs">
                            <option value="cash">Cash</option>
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            <option value="rocket">Rocket</option>
                            <option value="bank">Bank</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Transaction Ref #</label>
                        <input type="text" name="payment_reference" placeholder="TrxID / Receipt #" class="form-input w-full bg-slate-800 border-slate-700 rounded-xl text-white text-xs">
                    </div>
                </div>
            </div>

            <!-- Notes -->
            <div>
                <input type="text" name="notes" placeholder="Optional notes for this renewal..." class="form-input w-full bg-slate-800 border-slate-700 rounded-xl text-white text-xs">
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold rounded-xl transition shadow-lg shadow-emerald-600/20">
                    Apply Renewal / Extension
                </button>
            </div>
        </form>
    </div>
    @endif

    <!-- SaaS Rental Payment Records -->
    <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-lg font-semibold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    SaaS Rental Payment Records (Platform Owner Accounting)
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">Isolated from ISP end-customer payments. Reflects platform rental revenue.</p>
            </div>
            <button type="button" onclick="document.getElementById('manual_payment_modal').classList.toggle('hidden')" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold rounded-lg border border-slate-700 transition">
                + Record Payment
            </button>
        </div>

        <!-- Manual Payment Modal Form -->
        <div id="manual_payment_modal" class="hidden mb-4 p-4 rounded-xl bg-slate-800/60 border border-slate-700">
            <form action="{{ route('platform.subscriptions.payments.store', $subscription) }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Amount (৳)</label>
                        <input type="number" step="0.01" min="0" name="amount" value="{{ $subscription->amount }}" required class="form-input w-full bg-slate-800 border-slate-700 rounded-lg text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Payment Date</label>
                        <input type="date" name="payment_date" value="{{ now()->format('Y-m-d') }}" required class="form-input w-full bg-slate-800 border-slate-700 rounded-lg text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Payment Method</label>
                        <select name="payment_method" class="form-select w-full bg-slate-800 border-slate-700 rounded-lg text-white text-xs">
                            <option value="cash">Cash</option>
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            <option value="rocket">Rocket</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Transaction Ref #</label>
                        <input type="text" name="transaction_reference" placeholder="TrxID / Receipt #" class="form-input w-full bg-slate-800 border-slate-700 rounded-lg text-white text-xs">
                    </div>
                </div>
                <div>
                    <input type="text" name="notes" placeholder="Payment notes..." class="form-input w-full bg-slate-800 border-slate-700 rounded-lg text-white text-xs">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('manual_payment_modal').classList.add('hidden')" class="px-3 py-1.5 bg-slate-800 text-slate-400 text-xs rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold rounded-lg">Save Payment</button>
                </div>
            </form>
        </div>

        @if($subscription->payments->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="uppercase text-slate-400 bg-slate-800/50 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-2.5">Date</th>
                            <th class="px-4 py-2.5">Amount</th>
                            <th class="px-4 py-2.5">Method</th>
                            <th class="px-4 py-2.5">Reference</th>
                            <th class="px-4 py-2.5">Recorded By</th>
                            <th class="px-4 py-2.5">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @foreach($subscription->payments as $payment)
                            <tr class="hover:bg-slate-800/20">
                                <td class="px-4 py-2.5 font-medium text-slate-200">{{ $payment->payment_date->format('M d, Y') }}</td>
                                <td class="px-4 py-2.5 font-semibold text-emerald-400">{{ $payment->currency }} {{ number_format($payment->amount, 2) }}</td>
                                <td class="px-4 py-2.5 uppercase font-mono text-slate-300">{{ $payment->payment_method }}</td>
                                <td class="px-4 py-2.5 font-mono text-slate-400">{{ $payment->transaction_reference ?? '&mdash;' }}</td>
                                <td class="px-4 py-2.5 text-slate-400">{{ $payment->recordedBy?->name ?? 'Platform System' }}</td>
                                <td class="px-4 py-2.5 text-slate-400">{{ $payment->notes ?? '&mdash;' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-xs text-slate-500 py-4 text-center">No SaaS rental payments recorded yet for this subscription.</p>
        @endif
    </div>

    <!-- Auditable Subscription History Trail -->
    <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-white mb-2 flex items-center gap-2">
            <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Auditable Subscription History Trail
        </h2>
        <p class="text-xs text-slate-400 mb-4">Immutable log of all lifecycle events (created, renewed, extended, expired, suspended, resumed).</p>

        @if($subscription->histories->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="uppercase text-slate-400 bg-slate-800/50 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-2.5">Timestamp</th>
                            <th class="px-4 py-2.5">Action</th>
                            <th class="px-4 py-2.5">Prev Expiry</th>
                            <th class="px-4 py-2.5">New Expiry</th>
                            <th class="px-4 py-2.5">Duration Added</th>
                            <th class="px-4 py-2.5">Amount</th>
                            <th class="px-4 py-2.5">Performed By</th>
                            <th class="px-4 py-2.5">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @foreach($subscription->histories as $history)
                            <tr class="hover:bg-slate-800/20">
                                <td class="px-4 py-2.5 font-mono text-slate-400">{{ $history->created_at->format('M d, Y H:i') }}</td>
                                <td class="px-4 py-2.5 font-semibold">
                                    @if(in_array($history->action, ['created', 'activated', 'renewed', 'extended', 'resumed', 'converted_to_lifetime']))
                                        <span class="text-emerald-400 uppercase tracking-wider">{{ $history->action }}</span>
                                    @elseif(in_array($history->action, ['expired', 'suspended', 'cancelled']))
                                        <span class="text-rose-400 uppercase tracking-wider">{{ $history->action }}</span>
                                    @else
                                        <span class="text-slate-300 uppercase tracking-wider">{{ $history->action }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-slate-400 font-mono">{{ $history->previous_expires_at ? $history->previous_expires_at->format('M d, Y') : '&mdash;' }}</td>
                                <td class="px-4 py-2.5 text-slate-300 font-mono">{{ $history->new_expires_at ? $history->new_expires_at->format('M d, Y') : 'Lifetime / None' }}</td>
                                <td class="px-4 py-2.5 text-slate-300">{{ $history->duration_added ?? '&mdash;' }}</td>
                                <td class="px-4 py-2.5 text-slate-300 font-medium">{{ $history->amount !== null ? '৳' . number_format($history->amount, 2) : '&mdash;' }}</td>
                                <td class="px-4 py-2.5 text-slate-400">{{ $history->performedBy?->name ?? 'Platform System' }}</td>
                                <td class="px-4 py-2.5 text-slate-400">{{ $history->notes ?? '&mdash;' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-xs text-slate-500 py-4 text-center">No history recorded yet.</p>
        @endif
    </div>
</div>

<script>
function toggleRenewDuration() {
    const type = document.getElementById('renew_duration_type').value;
    const label = document.getElementById('renew_duration_label');
    const input = document.getElementById('renew_duration_value');

    if (type === 'months') {
        label.innerHTML = 'Number of Months <span class="text-rose-400">*</span>';
        input.max = 120;
    } else {
        label.innerHTML = 'Number of Years <span class="text-rose-400">*</span>';
        input.max = 20;
    }
}

function toggleRenewStartMode() {
    const mode = document.querySelector('input[name="start_mode"]:checked')?.value;
    const box = document.getElementById('renew_custom_date_box');
    if (box) {
        box.style.display = (mode === 'custom') ? 'block' : 'none';
    }
}

function toggleRenewPaymentInputs() {
    const isChecked = document.getElementById('renew_record_payment').checked;
    document.getElementById('renew_payment_inputs').style.display = isChecked ? 'grid' : 'none';
}
</script>
@endsection
