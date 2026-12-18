@extends('layouts.app')

@section('title', __('navigation.send_sms'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div>
            <h1 class="page-title">{{ __('navigation.send_sms') }}</h1>
            <p class="page-desc">Compose and dispatch custom or bulk SMS notifications to customers or custom phone numbers.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.sms.alerts') }}" class="rd-btn rd-btn-outline">
            Alert Broadcasts
        </a>
        <a href="{{ route('admin.sms.logs') }}" class="rd-btn rd-btn-outline">
            SMS Logs
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 750px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">Compose SMS Message</h2>
    </div>
    <div class="rd-card-body">
        <form action="{{ route('admin.sms.send.submit') }}" method="POST">
            @csrf

            <div class="rd-form-group">
                <label class="rd-form-label">Recipient Target <span style="color: var(--danger);">*</span></label>
                <select name="recipient_type" id="recipient_type" class="rd-form-select" required onchange="handleRecipientChange(this.value)">
                    <option value="single">Single Customer</option>
                    <option value="custom_number">Custom Phone Number</option>
                    <option value="all_active">All Active Customers (Bulk)</option>
                    <option value="by_area">By Coverage Area</option>
                    <option value="by_package">By Internet Package</option>
                </select>
            </div>

            <!-- Single Customer -->
            <div class="rd-form-group target-field" id="field_single" style="margin-top: 1rem;">
                <label class="rd-form-label">Select Customer</label>
                <select name="customer_id" class="rd-form-select">
                    <option value="">Choose Customer</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->username }}) — {{ $c->phone }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Custom Phone -->
            <div class="rd-form-group target-field" id="field_custom_number" style="margin-top: 1rem; display: none;">
                <label class="rd-form-label">Phone Number (with Country Code if applicable)</label>
                <input type="text" name="custom_phone" class="rd-form-input" placeholder="e.g. 01700000000">
            </div>

            <!-- Area -->
            <div class="rd-form-group target-field" id="field_by_area" style="margin-top: 1rem; display: none;">
                <label class="rd-form-label">Select Area</label>
                <select name="area_id" class="rd-form-select">
                    <option value="">Choose Area</option>
                    @foreach($areas as $a)
                        <option value="{{ $a->id }}">{{ $a->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Package -->
            <div class="rd-form-group target-field" id="field_by_package" style="margin-top: 1rem; display: none;">
                <label class="rd-form-label">Select Package</label>
                <select name="package_id" class="rd-form-select">
                    <option value="">Choose Package</option>
                    @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->speed_limit }})</option>
                    @endforeach
                </select>
            </div>

            <!-- Message Body -->
            <div class="rd-form-group" style="margin-top: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                    <label class="rd-form-label" style="margin-bottom: 0;">Message Content <span style="color: var(--danger);">*</span></label>
                    <span id="char_counter" style="font-size: 0.78rem; color: var(--text-dim);">0 / 160 (1 SMS)</span>
                </div>
                <textarea name="message" id="message_content" rows="4" class="rd-form-input" placeholder="Write your SMS text here..." required oninput="updateCharCount(this.value)"></textarea>
            </div>

            <div style="margin-top: 1.5rem; display: flex; gap: 0.75rem; justify-content: flex-end;">
                <button type="submit" class="rd-btn rd-btn-primary" id="btn-dispatch">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                    <span>Dispatch SMS</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function handleRecipientChange(type) {
    document.querySelectorAll('.target-field').forEach(function(el) {
        el.style.display = 'none';
    });
    var target = document.getElementById('field_' + type);
    if (target) {
        target.style.display = 'block';
    }
}

function updateCharCount(text) {
    var length = text.length;
    var parts = Math.ceil(length / 160) || 1;
    document.getElementById('char_counter').textContent = length + ' characters (' + parts + ' SMS part' + (parts > 1 ? 's' : '') + ')';
}
</script>
@endsection
