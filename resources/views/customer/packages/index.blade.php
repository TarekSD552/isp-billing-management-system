@extends('layouts.customer')

@section('title', __('portal.my_package'))

@section('content')
<div class="page-header" style="margin-bottom: 2rem;">
    <div>
        <h1 class="page-title">{{ __('portal.my_broadband_package') }}</h1>
        <p class="page-desc">{{ __('portal.package_desc') }}</p>
    </div>
</div>

<!-- Active Package Overview Card -->
<div class="rd-card" style="margin-bottom: 2rem; background: linear-gradient(135deg, rgba(14, 165, 233, 0.08), rgba(99, 102, 241, 0.04)); border: 1px solid rgba(56, 189, 248, 0.3);">
    <div class="rd-card-body" style="padding: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1.5rem;">
            <div>
                <span class="rd-badge badge-success" style="margin-bottom: 0.5rem;">{{ __('portal.currently_subscribed_plan') }}</span>
                <h2 style="font-size: 1.85rem; font-weight: 800; color: var(--text-main); margin: 0.35rem 0;">
                    {{ $customer->package->name ?? __('portal.standard_package') }}
                </h2>
                <p style="color: var(--text-muted); font-size: 0.95rem; margin: 0; max-width: 500px;">
                    {{ $customer->package->description ?? 'Unlimited high-speed optical fiber broadband with dedicated international peering.' }}
                </p>
            </div>

            <div style="text-align: right;">
                <span style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">{{ __('portal.monthly_subscription') }}</span>
                <div style="font-size: 2.25rem; font-weight: 800; color: var(--cyan-fiber); font-family: var(--font-mono);">
                    {{ setting('currency_symbol', '৳') }}{{ number_format($customer->effective_monthly_bill ?? ($customer->package->price ?? 0), 2) }}
                    <span style="font-size: 0.9rem; font-weight: 500; color: var(--text-muted);">/mo</span>
                </div>
                <span style="font-size: 0.8rem; color: var(--text-muted);">{{ __('portal.cycle_30_days') }}</span>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.25rem; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border-subtle);">
            <div>
                <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.05em;">{{ __('portal.download_speed') }}</span>
                <div style="font-size: 1.35rem; font-weight: 700; color: var(--text-main); font-family: var(--font-mono);">{{ $customer->package->speed_mbps ?? 'N/A' }} Mbps</div>
            </div>
            <div>
                <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.05em;">{{ __('portal.upload_speed') }}</span>
                <div style="font-size: 1.35rem; font-weight: 700; color: var(--text-main); font-family: var(--font-mono);">{{ $customer->package->speed_mbps ?? 'N/A' }} Mbps</div>
            </div>
            <div>
                <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.05em;">{{ __('portal.bandwidth_volume') }}</span>
                <div style="font-size: 1.35rem; font-weight: 700; color: var(--success);">{{ __('portal.unlimited') }}</div>
            </div>
            <div>
                <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.05em;">{{ __('portal.next_due_date') }}</span>
                <div style="font-size: 1.35rem; font-weight: 700; color: var(--text-main);">{{ __('portal.day_of_month', ['day' => $customer->billing_due_date ?? 10]) }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Pending Change Request Banner -->
@if($pendingRequest)
<div class="rd-card" style="margin-bottom: 2rem; border-left: 4px solid var(--warning); background: rgba(245, 158, 11, 0.06);">
    <div class="rd-card-body" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.75rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span class="rd-badge badge-warning">{{ __('portal.request_pending_approval') }}</span>
                <span style="font-weight: 700; color: var(--text-main);">{{ __('portal.upgrade_to', ['package' => $pendingRequest->requestedPackage->name]) }}</span>
            </div>
            <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: var(--text-muted);">
                {{ __('portal.request_submitted_on', ['date' => $pendingRequest->created_at->format('d M, Y h:i A')]) }}
            </p>
        </div>

        <form action="{{ route('customer.packages.cancel', $pendingRequest) }}" method="POST">
            @csrf
            <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm" onclick="return confirm('{{ __('portal.confirm_cancel_request') }}')">
                {{ __('portal.cancel_request') }}
            </button>
        </form>
    </div>
</div>
@endif

<!-- Available Packages Catalog -->
<div class="page-header" style="margin-bottom: 1.25rem;">
    <div>
        <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0;">{{ __('portal.available_plan_upgrades') }}</h2>
        <p class="page-desc">{{ __('portal.available_plan_desc') }}</p>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
    @foreach($availablePackages as $pkg)
    <div class="rd-card" style="display: flex; flex-direction: column; justify-content: space-between; transition: transform 0.2s, border-color 0.2s;">
        <div class="rd-card-body" style="padding: 1.75rem;">
            <div style="display: flex; justify-content: space-between; align-items: baseline;">
                <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--text-main); margin: 0;">{{ $pkg->name }}</h3>
                <span class="rd-badge badge-secondary">{{ $pkg->speed_mbps }} Mbps</span>
            </div>

            <div style="margin: 1.25rem 0;">
                <div style="font-size: 1.75rem; font-weight: 800; color: var(--cyan-fiber); font-family: var(--font-mono);">
                    {{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 2) }}
                    <span style="font-size: 0.85rem; font-weight: normal; color: var(--text-muted);">/mo</span>
                </div>
            </div>

            <ul style="list-style: none; padding: 0; margin: 0 0 1.5rem 0; display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">
                <li style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>{{ __('portal.package_feature_unlimited') }}</span>
                </li>
                <li style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>{{ __('portal.package_feature_bdix') }}</span>
                </li>
                <li style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>{{ __('portal.package_feature_sla') }}</span>
                </li>
            </ul>

            <form action="{{ route('customer.packages.request') }}" method="POST">
                @csrf
                <input type="hidden" name="requested_package_id" value="{{ $pkg->id }}">
                
                <div style="margin-bottom: 0.75rem;">
                    <input 
                        type="text" 
                        name="notes" 
                        class="reg-input" 
                        placeholder="{{ __('portal.upgrade_note_placeholder') }}" 
                        style="font-size: 0.8rem; padding: 0.4rem 0.65rem; height: auto;"
                        {{ $pendingRequest ? 'disabled' : '' }}
                    >
                </div>

                <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; justify-content: center;" {{ $pendingRequest ? 'disabled' : '' }}>
                    {{ __('portal.request_plan') }}
                </button>
            </form>
        </div>
    </div>
    @endforeach
</div>

<!-- Request History Table -->
<div class="rd-card">
    <div class="rd-card-header">
        <div class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ __('portal.package_request_history') }}</span>
        </div>
    </div>
    <div class="rd-card-body" style="padding: 0;">
        @if($requests->isEmpty())
            <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                <p style="margin: 0; font-size: 0.9rem;">{{ __('portal.no_package_requests') }}</p>
            </div>
        @else
            <div class="rd-table-responsive">
                <table class="rd-table">
                    <thead>
                        <tr>
                            <th>{{ __('portal.date') }}</th>
                            <th>{{ __('portal.previous_plan') }}</th>
                            <th>{{ __('portal.requested_plan') }}</th>
                            <th>{{ __('portal.your_note') }}</th>
                            <th>{{ __('portal.status') }}</th>
                            <th>{{ __('portal.admin_notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($requests as $req)
                        <tr>
                            <td style="font-size: 0.85rem;">{{ $req->created_at->format('d M, Y') }}</td>
                            <td>{{ $req->currentPackage->name ?? __('portal.standard_package') }}</td>
                            <td style="font-weight: 700; color: var(--cyan-fiber);">{{ $req->requestedPackage->name }}</td>
                            <td style="font-size: 0.82rem; color: var(--text-main); font-style: italic;">
                                {{ $req->notes ?: '—' }}
                            </td>
                            <td>
                                @if($req->status === 'approved')
                                    <span class="rd-badge badge-success">{{ __('portal.approved') }}</span>
                                @elseif($req->status === 'pending')
                                    <span class="rd-badge badge-warning">{{ __('portal.pending_review') }}</span>
                                @elseif($req->status === 'rejected')
                                    <span class="rd-badge badge-danger">{{ __('portal.rejected') }}</span>
                                @else
                                    <span class="rd-badge badge-secondary">{{ __('portal.cancelled') ?? 'Cancelled' }}</span>
                                @endif
                            </td>
                            <td style="font-size: 0.85rem; color: var(--text-muted);">
                                {{ $req->admin_notes ?: __('portal.no_notes_provided') }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding: 1rem;">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
