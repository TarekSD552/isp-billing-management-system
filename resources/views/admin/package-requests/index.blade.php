@extends('layouts.app')

@section('title', __('packages.change_requests'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title" style="margin-bottom: 0.15rem;">{{ __('packages.change_requests') }}</h1>
            <p class="rd-page-subtitle" style="margin-bottom: 0;">{{ __('packages.change_requests_subtitle') }}</p>
        </div>
    </div>

    <div class="rd-header-actions">
        <a href="{{ route('admin.packages.index') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
            </svg>
            <span>{{ __('packages.manage_packages') }}</span>
        </a>
    </div>
</div>

<!-- Status Filters -->
<div class="rd-card" style="margin-bottom: 1.5rem;">
    <div class="rd-card-body" style="padding: 1rem 1.5rem; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
        <span style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">{{ __('common.filter') }}:</span>
        <a href="{{ route('admin.package-requests.index') }}" class="rd-btn rd-btn-sm {{ empty($status) ? 'rd-btn-primary' : 'rd-btn-outline' }}">
            {{ __('packages.all_requests') }} ({{ $requests->total() }})
        </a>
        <a href="{{ route('admin.package-requests.index', ['status' => 'pending']) }}" class="rd-btn rd-btn-sm {{ $status === 'pending' ? 'rd-btn-primary' : 'rd-btn-outline' }}">
            {{ __('packages.pending_review') }} ({{ $pendingCount }})
        </a>
        <a href="{{ route('admin.package-requests.index', ['status' => 'approved']) }}" class="rd-btn rd-btn-sm {{ $status === 'approved' ? 'rd-btn-primary' : 'rd-btn-outline' }}">
            {{ __('common.approved') }}
        </a>
        <a href="{{ route('admin.package-requests.index', ['status' => 'rejected']) }}" class="rd-btn rd-btn-sm {{ $status === 'rejected' ? 'rd-btn-primary' : 'rd-btn-outline' }}">
            {{ __('common.rejected') }}
        </a>
        <a href="{{ route('admin.package-requests.index', ['status' => 'cancelled']) }}" class="rd-btn rd-btn-sm {{ $status === 'cancelled' ? 'rd-btn-primary' : 'rd-btn-outline' }}">
            {{ __('common.cancelled') }}
        </a>
    </div>
</div>

<!-- Requests Table Card -->
<div class="rd-card">
    <div class="rd-card-body" style="padding: 0;">
        @if($requests->isEmpty())
            <div style="text-align: center; padding: 3.5rem 1.5rem; color: var(--text-muted);">
                <p style="margin: 0; font-size: 1rem;">{{ __('packages.no_requests_found') }}</p>
            </div>
        @else
            <div class="rd-table-responsive">
                <table class="rd-table">
                    <thead>
                        <tr>
                            <th>{{ __('common.id') }}</th>
                            <th>{{ __('packages.subscriber') }}</th>
                            <th>{{ __('packages.current_plan') }}</th>
                            <th>{{ __('packages.requested_plan') }}</th>
                            <th>{{ __('packages.subscriber_note') }}</th>
                            <th>{{ __('packages.status') }}</th>
                            <th>{{ __('packages.submitted') }}</th>
                            <th style="text-align: right;">{{ __('packages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($requests as $req)
                        <tr>
                            <td style="font-family: var(--font-mono); font-size: 0.85rem;">#{{ $req->id }}</td>
                            <td>
                                <div style="font-weight: 700; color: var(--text-main);">
                                    <a href="{{ route('admin.customers.show', $req->customer) }}" style="color: inherit; text-decoration: none;">
                                        {{ $req->customer->full_name }}
                                    </a>
                                </div>
                                <div style="display: flex; gap: 0.5rem; align-items: center; margin-top: 0.15rem;">
                                    <span style="font-family: var(--font-mono); font-size: 0.75rem; color: var(--cyan-fiber);">{{ $req->customer->customer_code }}</span>
                                    <span class="rd-badge badge-neutral" style="font-size: 0.7rem; padding: 0.1rem 0.4rem;">{{ $req->customer->area->name ?? 'Standard' }}</span>
                                </div>
                            </td>
                            <td style="font-size: 0.85rem;">
                                <div>{{ $req->currentPackage->name ?? 'Standard' }}</div>
                                <span style="font-size: 0.75rem; color: var(--text-dim);">
                                    {{ setting('currency_symbol', '৳') }}{{ number_format($req->customer->effective_monthly_bill, 0) }}/mo &bull; {{ $req->currentPackage->speed_mbps ?? 0 }}M
                                </span>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: var(--cyan-fiber);">{{ $req->requestedPackage->name }}</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">
                                    {{ setting('currency_symbol', '৳') }}{{ number_format($req->requestedPackage->price, 2) }}/mo &bull; {{ $req->requestedPackage->speed_mbps }} Mbps
                                </div>
                            </td>
                            <td style="max-width: 220px;">
                                @if($req->notes)
                                    <div style="font-size: 0.8rem; color: var(--text-main); font-style: italic; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $req->notes }}">
                                        &ldquo;{{ $req->notes }}&rdquo;
                                    </div>
                                @else
                                    <span style="font-size: 0.75rem; color: var(--text-dim);">&mdash;</span>
                                @endif
                                @if($req->admin_notes)
                                    <div style="font-size: 0.74rem; color: var(--text-dim); margin-top: 0.2rem;" title="Admin note: {{ $req->admin_notes }}">
                                        <strong>Admin:</strong> {{ Str::limit($req->admin_notes, 40) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($req->status === 'approved')
                                    <span class="rd-badge badge-success">{{ __('common.approved') }}</span>
                                @elseif($req->status === 'pending')
                                    <span class="rd-badge badge-warning"><span class="pulse-dot"></span>{{ __('common.pending') }}</span>
                                @elseif($req->status === 'rejected')
                                    <span class="rd-badge badge-danger">{{ __('common.rejected') }}</span>
                                @else
                                    <span class="rd-badge badge-secondary">{{ __('common.cancelled') }}</span>
                                @endif
                            </td>
                            <td style="font-size: 0.85rem; color: var(--text-muted);">{{ $req->created_at->format('d M, Y h:i A') }}</td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 0.35rem; align-items: center;">
                                    <!-- Details Button -->
                                    <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" onclick="openDetailsModal({{ $req->id }})">
                                        {{ __('common.details') }}
                                    </button>

                                    @if($req->status === 'pending')
                                        <!-- Approve Trigger -->
                                        <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;" onclick="openApproveModal({{ $req->id }}, '{{ addslashes($req->requestedPackage->name) }}', '{{ addslashes($req->customer->full_name) }}')">
                                            {{ __('packages.approve') }}
                                        </button>

                                        <!-- Reject Trigger -->
                                        <button type="button" class="rd-btn rd-btn-danger rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;" onclick="openRejectModal({{ $req->id }}, '{{ addslashes($req->customer->full_name) }}')">
                                            {{ __('packages.reject') }}
                                        </button>
                                    @else
                                        <span style="font-size: 0.75rem; color: var(--text-dim);">
                                            {{ $req->reviewer->name ?? 'Admin' }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        <!-- Hidden Details JSON Payload for Modal -->
                        <script type="application/json" id="req-data-{{ $req->id }}">
                            {
                                "id": {{ $req->id }},
                                "customer_code": "{{ $req->customer->customer_code }}",
                                "customer_name": "{{ addslashes($req->customer->full_name) }}",
                                "customer_phone": "{{ $req->customer->phone }}",
                                "area_name": "{{ addslashes($req->customer->area->name ?? 'Default Area') }}",
                                "current_package": "{{ addslashes($req->currentPackage->name ?? 'Standard') }}",
                                "current_speed": "{{ $req->currentPackage->speed_mbps ?? 'N/A' }} Mbps",
                                "current_price": "{{ number_format($req->customer->effective_monthly_bill, 2) }}",
                                "requested_package": "{{ addslashes($req->requestedPackage->name) }}",
                                "requested_speed": "{{ $req->requestedPackage->speed_mbps }} Mbps",
                                "requested_price": "{{ number_format($req->requestedPackage->price, 2) }}",
                                "mikrotik_profile": "{{ $req->requestedPackage->mikrotik_profile ?: 'None' }}",
                                "customer_balance": "{{ number_format($req->customer->balance, 2) }}",
                                "customer_status": "{{ ucfirst($req->customer->status) }}",
                                "router_name": "{{ addslashes($req->customer->router->name ?? 'Unmapped') }}",
                                "router_online": {{ $req->customer->router && $req->customer->router->isOnline() ? 'true' : 'false' }},
                                "notes": "{{ addslashes($req->notes ?? '') }}",
                                "admin_notes": "{{ addslashes($req->admin_notes ?? '') }}",
                                "status": "{{ $req->status }}",
                                "created_at": "{{ $req->created_at->format('d M, Y h:i A') }}",
                                "reviewed_at": "{{ $req->reviewed_at ? $req->reviewed_at->format('d M, Y h:i A') : '' }}",
                                "reviewer": "{{ addslashes($req->reviewer->name ?? '') }}"
                            }
                        </script>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding: 1.25rem;">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
</div>

<!-- ========================================== -->
<!-- 1. DETAILS MODAL                           -->
<!-- ========================================== -->
<div id="detailsModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); border: 1px solid var(--border-subtle);">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span id="modalRequestTitle">Request Details</span>
            </div>
            <button type="button" onclick="closeModal('detailsModal')" style="background: none; border: none; color: var(--text-dim); font-size: 1.25rem; cursor: pointer;">&times;</button>
        </div>
        <div class="rd-card-body" style="padding: 1.5rem;">
            <!-- Subscriber Summary -->
            <div style="background: rgba(99, 102, 241, 0.05); border: 1px solid rgba(99, 102, 241, 0.2); border-radius: 8px; padding: 1rem; margin-bottom: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <div>
                        <div style="font-weight: 700; font-size: 1.05rem; color: var(--text-main);" id="modalCustomerName"></div>
                        <div style="font-family: var(--font-mono); font-size: 0.82rem; color: var(--cyan-fiber);" id="modalCustomerCode"></div>
                    </div>
                    <div style="text-align: right;">
                        <span class="rd-badge" id="modalCustomerStatus"></span>
                        <div style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.25rem;" id="modalCustomerBalance"></div>
                    </div>
                </div>
            </div>

            <!-- Comparison Table: Current vs Requested -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                <div style="border: 1px solid var(--border-subtle); border-radius: 8px; padding: 1rem;">
                    <span class="reg-meta-label">Current Active Plan</span>
                    <div style="font-weight: 700; font-size: 1.1rem; color: var(--text-main); margin-top: 0.35rem;" id="modalCurrentPlan"></div>
                    <div style="font-size: 0.85rem; color: var(--text-dim); margin-top: 0.2rem;" id="modalCurrentSpecs"></div>
                </div>

                <div style="border: 1px solid rgba(56, 189, 248, 0.3); background: rgba(56, 189, 248, 0.04); border-radius: 8px; padding: 1rem;">
                    <span class="reg-meta-label" style="color: var(--cyan-fiber);">Requested Upgrade</span>
                    <div style="font-weight: 700; font-size: 1.1rem; color: var(--cyan-fiber); margin-top: 0.35rem;" id="modalRequestedPlan"></div>
                    <div style="font-size: 0.85rem; color: var(--text-dim); margin-top: 0.2rem;" id="modalRequestedSpecs"></div>
                </div>
            </div>

            <!-- MikroTik Mapping -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                <div>
                    <span class="reg-meta-label">Target Router</span>
                    <div style="font-size: 0.9rem; font-weight: 600; margin-top: 0.25rem;" id="modalRouterName"></div>
                </div>
                <div>
                    <span class="reg-meta-label">Target MikroTik Profile</span>
                    <div style="font-family: var(--font-mono); font-size: 0.9rem; color: var(--primary-light); margin-top: 0.25rem;" id="modalMikrotikProfile"></div>
                </div>
            </div>

            <!-- Notes -->
            <div style="margin-bottom: 1rem;">
                <span class="reg-meta-label">Customer Notes</span>
                <div style="font-size: 0.9rem; color: var(--text-main); font-style: italic; background: rgba(255,255,255,0.02); border: 1px solid var(--border-subtle); border-radius: 6px; padding: 0.75rem; margin-top: 0.25rem;" id="modalNotes">
                </div>
            </div>

            <div id="modalAdminNotesBlock" style="margin-bottom: 1rem; display: none;">
                <span class="reg-meta-label">Administrative Resolution Note</span>
                <div style="font-size: 0.9rem; color: var(--text-main); background: rgba(255,255,255,0.02); border: 1px solid var(--border-subtle); border-radius: 6px; padding: 0.75rem; margin-top: 0.25rem;" id="modalAdminNotes">
                </div>
            </div>
        </div>
        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.5rem; padding: 1rem 1.5rem;">
            <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('detailsModal')">Close</button>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 2. APPROVE MODAL                           -->
<!-- ========================================== -->
<div id="approveModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="width: 100%; max-width: 500px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); border: 1px solid rgba(16, 185, 129, 0.3);">
        <form id="approveForm" method="POST">
            @csrf
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Approve Package Change</span>
                </div>
            </div>
            <div class="rd-card-body" style="padding: 1.5rem;">
                <p style="margin-top: 0; font-size: 0.95rem; color: var(--text-main);" id="approveModalPrompt"></p>
                <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                    The customer's active plan and monthly billing rate will be updated. Router queue profile will be synchronized if MikroTik is connected.
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="approve_admin_notes">Administrative Note (Optional)</label>
                    <textarea name="admin_notes" id="approve_admin_notes" class="rd-textarea" rows="2" placeholder="e.g. Approved with standard terms, queue profile synced."></textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('approveModal')">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Confirm Approval</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- 3. REJECT MODAL                            -->
<!-- ========================================== -->
<div id="rejectModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="width: 100%; max-width: 500px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); border: 1px solid rgba(239, 68, 68, 0.3);">
        <form id="rejectForm" method="POST">
            @csrf
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--danger);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Reject Package Change</span>
                </div>
            </div>
            <div class="rd-card-body" style="padding: 1.5rem;">
                <p style="margin-top: 0; font-size: 0.95rem; color: var(--text-main);" id="rejectModalPrompt"></p>

                <div class="rd-form-group">
                    <label class="rd-label" for="reject_admin_notes">Rejection Reason *</label>
                    <textarea name="admin_notes" id="reject_admin_notes" class="rd-textarea" rows="3" placeholder="Explain reason for rejection (e.g. Outstanding bill must be cleared first, or speed not available in zone)..." required></textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('rejectModal')">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-danger">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>

<script>
    function closeModal(modalId) {
        const el = document.getElementById(modalId);
        if (el) el.style.display = 'none';
    }

    function openDetailsModal(reqId) {
        const payloadEl = document.getElementById('req-data-' + reqId);
        if (!payloadEl) return;
        const data = JSON.parse(payloadEl.textContent);

        document.getElementById('modalRequestTitle').textContent = 'Change Request #' + data.id;
        document.getElementById('modalCustomerName').textContent = data.customer_name;
        document.getElementById('modalCustomerCode').textContent = data.customer_code + ' • ' + data.customer_phone + ' (' + data.area_name + ')';
        
        const statusBadge = document.getElementById('modalCustomerStatus');
        statusBadge.textContent = data.customer_status;
        statusBadge.className = 'rd-badge ' + (data.customer_status === 'Active' ? 'badge-success' : 'badge-danger');

        document.getElementById('modalCustomerBalance').textContent = 'Due Balance: ' + data.customer_balance + ' BDT';
        document.getElementById('modalCurrentPlan').textContent = data.current_package;
        document.getElementById('modalCurrentSpecs').textContent = data.current_speed + ' • ৳' + data.current_price + '/mo';

        document.getElementById('modalRequestedPlan').textContent = data.requested_package;
        document.getElementById('modalRequestedSpecs').textContent = data.requested_speed + ' • ৳' + data.requested_price + '/mo';

        document.getElementById('modalRouterName').textContent = data.router_name + (data.router_online ? ' (Online)' : ' (Offline/Unmapped)');
        document.getElementById('modalMikrotikProfile').textContent = data.mikrotik_profile;

        document.getElementById('modalNotes').textContent = data.notes ? ('"' + data.notes + '"') : 'No customer notes submitted.';

        const adminBlock = document.getElementById('modalAdminNotesBlock');
        if (data.admin_notes) {
            adminBlock.style.display = 'block';
            document.getElementById('modalAdminNotes').textContent = data.admin_notes + (data.reviewer ? (' — by ' + data.reviewer) : '');
        } else {
            adminBlock.style.display = 'none';
        }

        const modal = document.getElementById('detailsModal');
        modal.style.display = 'flex';
    }

    function openApproveModal(reqId, packageName, customerName) {
        const form = document.getElementById('approveForm');
        form.action = '/admin/package-requests/' + reqId + '/approve';
        document.getElementById('approveModalPrompt').innerHTML = 'Are you sure you want to approve plan upgrade to <strong>' + packageName + '</strong> for <strong>' + customerName + '</strong>?';
        document.getElementById('approve_admin_notes').value = '';
        document.getElementById('approveModal').style.display = 'flex';
    }

    function openRejectModal(reqId, customerName) {
        const form = document.getElementById('rejectForm');
        form.action = '/admin/package-requests/' + reqId + '/reject';
        document.getElementById('rejectModalPrompt').innerHTML = 'Reject package change request for <strong>' + customerName + '</strong>? Please state the reason below:';
        document.getElementById('reject_admin_notes').value = '';
        document.getElementById('rejectModal').style.display = 'flex';
    }
</script>
@endsection
