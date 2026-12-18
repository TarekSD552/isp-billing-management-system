@extends('layouts.platform')

@section('title', 'Create SaaS Tenant Subscription')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('platform.subscriptions.index') }}" class="p-2 text-slate-400 hover:text-white bg-slate-800/80 hover:bg-slate-700/80 rounded-lg transition border border-slate-700/50">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Create Tenant Subscription</h1>
                <p class="text-xs text-slate-400 mt-1">Assign custom rental duration (any number of months, years, or lifetime) and rental pricing.</p>
            </div>
        </div>
    </div>

    <!-- Create Form Card -->
    <form action="{{ route('platform.subscriptions.store') }}" method="POST" class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 shadow-sm space-y-6">
        @csrf

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-sm">
                <strong class="font-semibold block mb-1">Please correct the following errors:</strong>
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Section 1: Tenant & Template Selection -->
        <div>
            <h2 class="text-base font-semibold text-white mb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-indigo-500/20 text-indigo-400 text-xs font-bold flex items-center justify-center border border-indigo-500/30">1</span>
                Tenant & Optional Template
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="tenant_id" class="block text-xs font-medium text-slate-300 mb-1">Target ISP Tenant <span class="text-rose-400">*</span></label>
                    <select name="tenant_id" id="tenant_id" required class="form-select w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm">
                        <option value="">-- Select ISP Tenant --</option>
                        @foreach($tenants as $tenant)
                            <option value="{{ $tenant->id }}" {{ (old('tenant_id', $selectedTenantId) == $tenant->id) ? 'selected' : '' }}>
                                {{ $tenant->name }} ({{ $tenant->slug }}) &mdash; {{ ucfirst($tenant->status) }}
                            </option>
                        @endforeach
                    </select>
                    <span class="text-xs text-slate-500 mt-1 block">The tenant whose commercial SaaS access is being configured.</span>
                </div>

                <div>
                    <label for="plan_id" class="block text-xs font-medium text-slate-300 mb-1">Optional Plan Template (Quick Fill)</label>
                    <select name="plan_id" id="plan_id" class="form-select w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm" onchange="applyPlanTemplate(this)">
                        <option value="">-- Fully Custom Subscription (No Template) --</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}"
                                data-duration-type="{{ $plan->duration_type }}"
                                data-duration-value="{{ $plan->duration_value }}"
                                data-price="{{ $plan->price }}"
                                data-currency="{{ $plan->currency }}"
                                {{ old('plan_id') == $plan->id ? 'selected' : '' }}>
                                {{ $plan->name }} ({{ $plan->formattedDuration() }} &bull; {{ $plan->currency }} {{ number_format($plan->price, 0) }})
                            </option>
                        @endforeach
                    </select>
                    <span class="text-xs text-slate-500 mt-1 block">Templates are for convenience only. Duration and price remain 100% overridable.</span>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-800"></div>

        <!-- Section 2: Flexible Rental Duration -->
        <div>
            <h2 class="text-base font-semibold text-white mb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-indigo-500/20 text-indigo-400 text-xs font-bold flex items-center justify-center border border-indigo-500/30">2</span>
                Flexible Rental Duration
            </h2>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-2">Duration Type <span class="text-rose-400">*</span></label>
                    <div class="grid grid-cols-3 gap-3">
                        <label class="flex items-center gap-2 p-3 bg-slate-800/60 border border-slate-700 rounded-xl cursor-pointer hover:bg-slate-800">
                            <input type="radio" name="duration_type" value="months" {{ old('duration_type', 'months') === 'months' ? 'checked' : '' }} onchange="toggleDurationInputs()" class="text-indigo-600 focus:ring-indigo-500">
                            <span class="text-sm font-medium text-white">Months</span>
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-slate-800/60 border border-slate-700 rounded-xl cursor-pointer hover:bg-slate-800">
                            <input type="radio" name="duration_type" value="years" {{ old('duration_type') === 'years' ? 'checked' : '' }} onchange="toggleDurationInputs()" class="text-indigo-600 focus:ring-indigo-500">
                            <span class="text-sm font-medium text-white">Years</span>
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-slate-800/60 border border-slate-700 rounded-xl cursor-pointer hover:bg-slate-800">
                            <input type="radio" name="duration_type" value="lifetime" {{ old('duration_type') === 'lifetime' ? 'checked' : '' }} onchange="toggleDurationInputs()" class="text-indigo-600 focus:ring-indigo-500">
                            <span class="text-sm font-medium text-purple-400 font-semibold">Lifetime Access</span>
                        </label>
                    </div>
                </div>

                <!-- Custom Months Input -->
                <div id="months_input_group">
                    <label for="duration_months" class="block text-xs font-medium text-slate-300 mb-1">
                        Number of Months <span class="text-rose-400">*</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <input type="number" name="duration_value" id="duration_months" min="1" max="120" value="{{ old('duration_type', 'months') === 'months' ? old('duration_value', 1) : 1 }}" class="form-input w-48 bg-slate-800 border-slate-700 rounded-xl text-white text-sm" placeholder="e.g. 1, 2, 3, 7, 11, 18, 36">
                        <span class="text-xs text-slate-400">Positive integer. Accepts ANY custom number of months (e.g. 1, 2, 3, 5, 7, 11, 13, 18, 24, 36).</span>
                    </div>
                </div>

                <!-- Custom Years Input -->
                <div id="years_input_group" style="display: none;">
                    <label for="duration_years" class="block text-xs font-medium text-slate-300 mb-1">
                        Number of Years <span class="text-rose-400">*</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <input type="number" id="duration_years" min="1" max="20" value="{{ old('duration_type') === 'years' ? old('duration_value', 1) : 1 }}" class="form-input w-48 bg-slate-800 border-slate-700 rounded-xl text-white text-sm" placeholder="e.g. 1, 2, 3, 5">
                        <span class="text-xs text-slate-400">Calendar year arithmetic (e.g. 1 Year, 2 Years, 3 Years, 5 Years).</span>
                    </div>
                </div>

                <!-- Lifetime Notice -->
                <div id="lifetime_notice" style="display: none;" class="p-3.5 bg-purple-500/10 border border-purple-500/20 rounded-xl text-xs text-purple-300">
                    <strong class="font-semibold block mb-0.5">Lifetime Subscription Selected:</strong>
                    This tenant will have permanent operational access with no expiry date (<span class="font-mono">expires_at = NULL</span>). The scheduler will never expire this tenant.
                </div>
            </div>
        </div>

        <div class="border-t border-slate-800"></div>

        <!-- Section 3: Start Date & Custom Pricing -->
        <div>
            <h2 class="text-base font-semibold text-white mb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-indigo-500/20 text-indigo-400 text-xs font-bold flex items-center justify-center border border-indigo-500/30">3</span>
                Start Date & Commercial Rental Price
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Start Mode -->
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Subscription Start Mode <span class="text-rose-400">*</span></label>
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 p-2.5 bg-slate-800/40 border border-slate-700/70 rounded-xl cursor-pointer">
                            <input type="radio" name="start_mode" value="now" {{ old('start_mode', 'now') === 'now' ? 'checked' : '' }} onchange="toggleStartMode()" class="text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs font-medium text-white">Start Immediately (Now)</span>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 bg-slate-800/40 border border-slate-700/70 rounded-xl cursor-pointer">
                            <input type="radio" name="start_mode" value="custom" {{ old('start_mode') === 'custom' ? 'checked' : '' }} onchange="toggleStartMode()" class="text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs font-medium text-white">Custom Start Date (Future / Backdated)</span>
                        </label>
                    </div>

                    <div id="custom_start_date_group" class="mt-2" style="{{ old('start_mode') === 'custom' ? '' : 'display: none;' }}">
                        <label for="custom_start_date" class="block text-xs font-medium text-slate-400 mb-1">Select Custom Start Date</label>
                        <input type="date" name="custom_start_date" id="custom_start_date" value="{{ old('custom_start_date', now()->format('Y-m-d')) }}" class="form-input w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm">
                        <span class="text-xs text-slate-500 mt-1 block">Future start dates will place subscription in <span class="font-mono text-cyan-400">Scheduled</span> status until reached.</span>
                    </div>
                </div>

                <!-- Custom Amount & Currency -->
                <div>
                    <label for="amount" class="block text-xs font-medium text-slate-300 mb-1">Rental Price (৳ / BDT) <span class="text-rose-400">*</span></label>
                    <div class="flex items-center gap-2">
                        <span class="px-3 py-2 bg-slate-800 border border-slate-700 rounded-xl text-slate-300 text-sm font-bold">৳</span>
                        <input type="number" step="0.01" min="0" name="amount" id="amount" value="{{ old('amount', '0.00') }}" required class="form-input flex-1 bg-slate-800 border-slate-700 rounded-xl text-white text-sm" placeholder="0.00">
                    </div>
                    <span class="text-xs text-slate-500 mt-1 block">Specify any custom rental price. Enter <span class="font-mono text-emerald-400">0.00</span> for free or complimentary access.</span>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-800"></div>

        <!-- Section 4: Initial SaaS Rental Payment (Optional) -->
        <div>
            <h2 class="text-base font-semibold text-white mb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-indigo-500/20 text-indigo-400 text-xs font-bold flex items-center justify-center border border-indigo-500/30">4</span>
                SaaS Rental Accounting (Platform Owner)
            </h2>

            <div class="p-4 bg-slate-800/30 border border-slate-800 rounded-xl space-y-3">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="record_payment" id="record_payment" value="1" {{ old('record_payment') ? 'checked' : '' }} onchange="togglePaymentInputs()" class="rounded border-slate-700 bg-slate-800 text-indigo-600 focus:ring-indigo-500">
                    <span class="text-sm font-medium text-white">Record rental payment received immediately</span>
                </label>

                <div id="payment_inputs_group" style="{{ old('record_payment') ? '' : 'display: none;' }}" class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2">
                    <div>
                        <label for="payment_method" class="block text-xs font-medium text-slate-300 mb-1">Payment Method</label>
                        <select name="payment_method" id="payment_method" class="form-select w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm">
                            <option value="cash" {{ old('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="bkash" {{ old('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                            <option value="nagad" {{ old('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                            <option value="rocket" {{ old('payment_method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                            <option value="bank" {{ old('payment_method') === 'bank' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="other" {{ old('payment_method') === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>

                    <div>
                        <label for="payment_reference" class="block text-xs font-medium text-slate-300 mb-1">Transaction Reference / Receipt #</label>
                        <input type="text" name="payment_reference" id="payment_reference" value="{{ old('payment_reference') }}" placeholder="e.g. TrxID: BK92849182" class="form-input w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm">
                    </div>
                </div>
            </div>

            <!-- Notes -->
            <div class="mt-4">
                <label for="notes" class="block text-xs font-medium text-slate-300 mb-1">Administrative Notes (Optional)</label>
                <textarea name="notes" id="notes" rows="2" class="form-textarea w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm" placeholder="e.g. Promotional deal, customized rental arrangement, or corporate agreement...">{{ old('notes') }}</textarea>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
            <a href="{{ route('platform.subscriptions.index') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold rounded-xl border border-slate-700 transition">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold rounded-xl transition shadow-lg shadow-indigo-600/20">
                Create & Activate Subscription
            </button>
        </div>
    </form>
</div>

<script>
function toggleDurationInputs() {
    const selectedType = document.querySelector('input[name="duration_type"]:checked').value;
    const monthsGroup = document.getElementById('months_input_group');
    const yearsGroup = document.getElementById('years_input_group');
    const lifetimeNotice = document.getElementById('lifetime_notice');

    const monthsInput = document.getElementById('duration_months');
    const yearsInput = document.getElementById('duration_years');

    if (selectedType === 'months') {
        monthsGroup.style.display = 'block';
        yearsGroup.style.display = 'none';
        lifetimeNotice.style.display = 'none';
        monthsInput.name = 'duration_value';
        yearsInput.name = '';
    } else if (selectedType === 'years') {
        monthsGroup.style.display = 'none';
        yearsGroup.style.display = 'block';
        lifetimeNotice.style.display = 'none';
        monthsInput.name = '';
        yearsInput.name = 'duration_value';
    } else if (selectedType === 'lifetime') {
        monthsGroup.style.display = 'none';
        yearsGroup.style.display = 'none';
        lifetimeNotice.style.display = 'block';
        monthsInput.name = '';
        yearsInput.name = '';
    }
}

function toggleStartMode() {
    const selectedMode = document.querySelector('input[name="start_mode"]:checked').value;
    const customGroup = document.getElementById('custom_start_date_group');
    customGroup.style.display = (selectedMode === 'custom') ? 'block' : 'none';
}

function togglePaymentInputs() {
    const isChecked = document.getElementById('record_payment').checked;
    document.getElementById('payment_inputs_group').style.display = isChecked ? 'grid' : 'none';
}

function applyPlanTemplate(select) {
    const option = select.options[select.selectedIndex];
    if (!option.value) return;

    const durationType = option.getAttribute('data-duration-type');
    const durationValue = option.getAttribute('data-duration-value');
    const price = option.getAttribute('data-price');

    // Update duration radio
    const radio = document.querySelector(`input[name="duration_type"][value="${durationType}"]`);
    if (radio) {
        radio.checked = true;
        toggleDurationInputs();
    }

    if (durationType === 'months' && durationValue) {
        document.getElementById('duration_months').value = durationValue;
    } else if (durationType === 'years' && durationValue) {
        document.getElementById('duration_years').value = durationValue;
    }

    if (price !== null) {
        document.getElementById('amount').value = price;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    toggleDurationInputs();
});
</script>
@endsection
