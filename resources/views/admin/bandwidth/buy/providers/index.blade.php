@extends('layouts.app')

@section('title', __('navigation.bandwidth_buy') . ' - ' . __('navigation.provider'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.15), rgba(217, 119, 6, 0.25)); border-color: rgba(245, 158, 11, 0.3); color: #f59e0b;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.bandwidth_buy') }} — {{ __('navigation.provider') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Manage upstream IIG/ITC/NTTN bandwidth carriers, contracts, contact persons, and connection circuits</p>
            </div>
        </div>
        <div class="fin-header-actions">
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('network.manage'))
            <button type="button" class="rd-btn rd-btn-primary" onclick="openAddProviderModal()" id="add-provider-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Add Provider</span>
            </button>
            @endif
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid var(--primary); border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Total Providers</span>
                    <h3 class="mt-1 mb-0 font-mono text-primary fw-bold" style="font-size:1.5rem;">{{ $stats['total_providers'] }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Registered Upstream Vendors</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(99,102,241,0.12);color:var(--primary);display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #10b981; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Active Providers</span>
                    <h3 class="mt-1 mb-0 font-mono text-success fw-bold" style="font-size:1.5rem;">{{ $stats['active_providers'] }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Active contract carriers</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(16,185,129,0.12);color:#10b981;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #06b6d4; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Services / Circuits</span>
                    <h3 class="mt-1 mb-0 font-mono text-info fw-bold" style="font-size:1.5rem;">{{ $stats['total_services'] }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Provisioned upstream links</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(6,182,212,0.12);color:#06b6d4;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #f59e0b; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Pipe Capacity</span>
                    <h3 class="mt-1 mb-0 font-mono text-warning fw-bold" style="font-size:1.5rem;">{{ number_format($stats['total_capacity_mbps']) }} <span style="font-size:1rem;">Mbps</span></h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Sum of subscribed bandwidth</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(245,158,11,0.12);color:#f59e0b;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form action="{{ route('admin.bandwidth-buy.providers.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-lg-7 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Search Provider</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search provider name, code, phone, upstream type..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-lg-2 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" title="Search">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Search</span>
                    </button>
                    @if(request()->anyFilled(['search', 'status']))
                        <a href="{{ route('admin.bandwidth-buy.providers.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:180px;">Provider</th>
                        <th style="min-width:120px;">Code / Type</th>
                        <th style="min-width:130px;">Contact Person</th>
                        <th style="min-width:140px;">Phone / Email</th>
                        <th style="min-width:100px;">Circuits</th>
                        <th style="min-width:90px;">Bills</th>
                        <th style="min-width:90px;">Status</th>
                        <th style="min-width:110px;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($providers as $provider)
                    <tr>
                        <td>
                            <div class="fw-semibold text-main">{{ $provider->name }}</div>
                            @if($provider->address)
                                <div class="text-muted small" style="font-size: 0.72rem;">{{ Str::limit($provider->address, 35) }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border font-mono">{{ $provider->provider_code ?? 'N/A' }}</span>
                            <div class="text-muted" style="font-size: 0.72rem; margin-top: 0.2rem;">{{ $provider->upstream_type }}</div>
                        </td>
                        <td class="small">{{ $provider->contact_person ?? '—' }}</td>
                        <td>
                            <div class="small font-mono">{{ $provider->phone ?? '—' }}</div>
                            @if($provider->email)
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $provider->email }}</div>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.bandwidth-buy.services.index', ['provider_id' => $provider->id]) }}" class="badge text-decoration-none" style="background:rgba(99,102,241,0.12); color:var(--primary); border:1px solid rgba(99,102,241,0.25);">
                                {{ $provider->services_count }} Services
                            </a>
                        </td>
                        <td>
                            <a href="{{ route('admin.bandwidth-buy.bills.index', ['provider_id' => $provider->id]) }}" class="badge text-decoration-none" style="background:rgba(100,116,139,0.12); color:#64748b; border:1px solid rgba(100,116,139,0.25);">
                                {{ $provider->bills_count }} Bills
                            </a>
                        </td>
                        <td>
                            @if($provider->status === 'active')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Active</span>
                            @else
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Inactive</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('network.manage'))
                                <button type="button" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2" 
                                    onclick='editProvider(@json($provider))' title="Edit Provider">
                                    Edit
                                </button>
                                <form action="{{ route('admin.bandwidth-buy.providers.destroy', $provider) }}" method="POST" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to remove this provider?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm py-1 px-2" title="Delete Provider">Delete</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                <h6 class="fw-semibold text-main mb-1">No Bandwidth Providers Found</h6>
                                <p class="text-muted small mb-3">No upstream bandwidth carriers match your search criteria. Add carriers to manage circuits and procurement.</p>
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('network.manage'))
                                <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="openAddProviderModal()">
                                    <span>Add Provider</span>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($providers->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $providers->links() }}
        </div>
        @endif
    </div>

</div>

{{-- Modal Create / Edit Provider --}}
<div id="providerModal" class="rd-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 9999; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div class="card" style="width: 100%; max-width: 580px; max-height: 90vh; overflow-y: auto; background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: 14px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3);">
        <div class="card-header d-flex justify-content-between align-items-center p-3" style="border-bottom: 1px solid var(--border-subtle); background: transparent;">
            <h5 id="modalTitle" class="mb-0 fw-bold text-main">Add Upstream Bandwidth Provider</h5>
            <button type="button" class="btn-close" onclick="closeProviderModal()" style="filter: var(--btn-close-filter);"></button>
        </div>
        
        <form id="providerForm" method="POST" action="{{ route('admin.bandwidth-buy.providers.store') }}" class="p-3">
            @csrf
            <div id="methodSpoof"></div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Provider Name *</label>
                    <input type="text" name="name" id="prov_name" class="form-control form-control-sm" required placeholder="e.g. Summit Communications">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Provider Code</label>
                    <input type="text" name="provider_code" id="prov_code" class="form-control form-control-sm font-mono" placeholder="e.g. SUM-01">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Upstream Type *</label>
                    <select name="upstream_type" id="prov_type" class="form-select form-select-sm" required>
                        <option value="IIG">IIG (International Internet Gateway)</option>
                        <option value="ITC">ITC (International Terrestrial Cable)</option>
                        <option value="NTTN">NTTN (Transmission)</option>
                        <option value="ISP">ISP (Upstream Peer)</option>
                        <option value="BDIX">BDIX / Peering</option>
                    </select>
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Status *</label>
                    <select name="status" id="prov_status" class="form-select form-select-sm" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Contact Person</label>
                    <input type="text" name="contact_person" id="prov_contact" class="form-control form-control-sm" placeholder="Key Account Manager">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Phone</label>
                    <input type="text" name="phone" id="prov_phone" class="form-control form-control-sm font-mono" placeholder="e.g. 01700000000">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Email</label>
                <input type="email" name="email" id="prov_email" class="form-control form-control-sm" placeholder="noc@provider.com">
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Address</label>
                <textarea name="address" id="prov_address" class="form-control form-control-sm" rows="2" placeholder="Office / NOC address"></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Notes</label>
                <textarea name="notes" id="prov_notes" class="form-control form-control-sm" rows="2" placeholder="Circuit IDs, contract terms, billing cycle notes..."></textarea>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-2" style="border-top:1px solid var(--border-subtle);">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeProviderModal()">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Save Provider</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddProviderModal() {
    document.getElementById('modalTitle').innerText = 'Add Upstream Bandwidth Provider';
    document.getElementById('providerForm').action = "{{ route('admin.bandwidth-buy.providers.store') }}";
    document.getElementById('methodSpoof').innerHTML = '';
    document.getElementById('prov_name').value = '';
    document.getElementById('prov_code').value = '';
    document.getElementById('prov_type').value = 'IIG';
    document.getElementById('prov_status').value = 'active';
    document.getElementById('prov_contact').value = '';
    document.getElementById('prov_phone').value = '';
    document.getElementById('prov_email').value = '';
    document.getElementById('prov_address').value = '';
    document.getElementById('prov_notes').value = '';
    document.getElementById('providerModal').style.display = 'flex';
}

function editProvider(p) {
    document.getElementById('modalTitle').innerText = 'Edit Bandwidth Provider';
    document.getElementById('providerForm').action = "/admin/bandwidth-buy/providers/" + p.id;
    document.getElementById('methodSpoof').innerHTML = '@method("PUT")';
    document.getElementById('prov_name').value = p.name || '';
    document.getElementById('prov_code').value = p.provider_code || '';
    document.getElementById('prov_type').value = p.upstream_type || 'IIG';
    document.getElementById('prov_status').value = p.status || 'active';
    document.getElementById('prov_contact').value = p.contact_person || '';
    document.getElementById('prov_phone').value = p.phone || '';
    document.getElementById('prov_email').value = p.email || '';
    document.getElementById('prov_address').value = p.address || '';
    document.getElementById('prov_notes').value = p.notes || '';
    document.getElementById('providerModal').style.display = 'flex';
}

function closeProviderModal() {
    document.getElementById('providerModal').style.display = 'none';
}
</script>
@endsection
