@extends('layouts.app')

@section('title', __('navigation.bandwidth_buy') . ' - ' . __('navigation.service'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box" style="background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(37, 99, 235, 0.25)); border-color: rgba(59, 130, 246, 0.3); color: #3b82f6;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.bandwidth_buy') }} — {{ __('navigation.service') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Define purchased upstream bandwidth services, IP transit pipes, BDIX peering links, and NTTN transmission lines</p>
            </div>
        </div>
        <div class="fin-header-actions">
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('network.manage'))
            <button type="button" class="rd-btn rd-btn-primary" onclick="openAddServiceModal()" id="add-service-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Add Upstream Service</span>
            </button>
            @endif
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form action="{{ route('admin.bandwidth-buy.services.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-lg-5 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Search Service</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search service name, circuit ID..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Provider</label>
                    <select name="provider_id" class="form-select form-select-sm">
                        <option value="">All Providers</option>
                        @foreach($providers as $provider)
                            <option value="{{ $provider->id }}" {{ request('provider_id') == $provider->id ? 'selected' : '' }}>
                                {{ $provider->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" title="Filter">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                    @if(request()->anyFilled(['search', 'provider_id', 'status']))
                        <a href="{{ route('admin.bandwidth-buy.services.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">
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
                        <th style="min-width:180px;">Service / Pipe</th>
                        <th style="min-width:140px;">Provider</th>
                        <th style="min-width:130px;">Circuit ID</th>
                        <th style="min-width:110px;">Capacity</th>
                        <th style="min-width:120px;" class="text-end">Monthly Cost</th>
                        <th style="min-width:110px;">POP Node</th>
                        <th style="min-width:90px;">Cycle</th>
                        <th style="min-width:90px;">Status</th>
                        <th style="min-width:110px;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $srv)
                    <tr>
                        <td>
                            <div class="fw-semibold text-main">{{ $srv->service_name }}</div>
                            @if($srv->allocation_type)
                                <span class="badge bg-light text-muted border font-mono" style="font-size: 0.68rem;">{{ $srv->allocation_type }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="fw-semibold">{{ $srv->provider?->name ?? '—' }}</span>
                        </td>
                        <td>
                            <code class="font-mono small" style="background: var(--bg-surface-secondary); padding: 0.2rem 0.45rem; border-radius: 4px;">
                                {{ $srv->circuit_id ?? 'N/A' }}
                            </code>
                        </td>
                        <td>
                            <strong class="font-mono text-primary">{{ number_format($srv->capacity_mbps) }} Mbps</strong>
                        </td>
                        <td class="text-end font-mono fw-bold">
                            {{ currency_symbol() }}{{ number_format($srv->monthly_cost, 2) }}
                        </td>
                        <td>
                            <span class="small text-muted">{{ $srv->pop?->name ?? 'Core NOC Hub' }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ ucfirst($srv->billing_cycle) }}</span>
                        </td>
                        <td>
                            @if($srv->status === 'active')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Active</span>
                            @elseif($srv->status === 'suspended')
                                <span class="badge" style="background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3);">Suspended</span>
                            @else
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Inactive</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('network.manage'))
                                <button type="button" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2" 
                                    onclick='editService(@json($srv))' title="Edit Service">
                                    Edit
                                </button>
                                <form action="{{ route('admin.bandwidth-buy.services.destroy', $srv) }}" method="POST" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to delete this upstream service?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm py-1 px-2" title="Delete Service">Delete</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                <h6 class="fw-semibold text-main mb-1">No Upstream Services Configured</h6>
                                <p class="text-muted small mb-3">Add an upstream service to connect purchased bandwidth circuits, NTTN transmission lines, or IP transit pipes.</p>
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('network.manage'))
                                <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="openAddServiceModal()">
                                    <span>Add Upstream Service</span>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($services->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $services->links() }}
        </div>
        @endif
    </div>

</div>

{{-- Modal Create / Edit Service --}}
<div id="serviceModal" class="rd-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 9999; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div class="card" style="width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: 14px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3);">
        <div class="card-header d-flex justify-content-between align-items-center p-3" style="border-bottom: 1px solid var(--border-subtle); background: transparent;">
            <h5 id="srvModalTitle" class="mb-0 fw-bold text-main">Add Upstream Bandwidth Service</h5>
            <button type="button" class="btn-close" onclick="closeServiceModal()" style="filter: var(--btn-close-filter);"></button>
        </div>
        
        <form id="serviceForm" method="POST" action="{{ route('admin.bandwidth-buy.services.store') }}" class="p-3">
            @csrf
            <div id="srvMethodSpoof"></div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Provider *</label>
                    <select name="provider_id" id="srv_provider_id" class="form-select form-select-sm" required>
                        <option value="">Select Provider</option>
                        @foreach($providers as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->upstream_type }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Service / Pipe Name *</label>
                    <input type="text" name="service_name" id="srv_name" class="form-control form-control-sm" required placeholder="e.g. 10G IP Transit Link #1">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Circuit / VLAN ID</label>
                    <input type="text" name="circuit_id" id="srv_circuit" class="form-control form-control-sm font-mono" placeholder="e.g. CKT-8849-DAC">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Allocation / Feed Type *</label>
                    <select name="allocation_type" id="srv_allocation" class="form-select form-select-sm" required>
                        <option value="IP_TRANSIT">IP Transit (Global Internet)</option>
                        <option value="BDIX">BDIX / Peering</option>
                        <option value="IPLC">IPLC / Point-to-Point</option>
                        <option value="CACHE">Google / FB / Akamai Cache</option>
                        <option value="TRANSMISSION">NTTN Transmission (Dark/Lit Fiber)</option>
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Capacity (Mbps) *</label>
                    <input type="number" step="0.1" name="capacity_mbps" id="srv_capacity" class="form-control form-control-sm font-mono" required placeholder="e.g. 1000">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Monthly Cost ({{ currency_symbol() }}) *</label>
                    <input type="number" step="0.01" name="monthly_cost" id="srv_cost" class="form-control form-control-sm font-mono" required placeholder="e.g. 45000">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Billing Cycle *</label>
                    <select name="billing_cycle" id="srv_cycle" class="form-select form-select-sm" required>
                        <option value="monthly">Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">POP Hub / Delivery Node</label>
                    <select name="pop_id" id="srv_pop_id" class="form-select form-select-sm">
                        <option value="">Core NOC Hub</option>
                        @foreach($pops as $pop)
                            <option value="{{ $pop->id }}">{{ $pop->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Status *</label>
                <select name="status" id="srv_status" class="form-select form-select-sm" required>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Technical Notes</label>
                <textarea name="notes" id="srv_notes" class="form-control form-control-sm" rows="2" placeholder="Interface port, BGP ASN, peering IP details..."></textarea>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-2" style="border-top:1px solid var(--border-subtle);">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeServiceModal()">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Save Service</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddServiceModal() {
    document.getElementById('srvModalTitle').innerText = 'Add Upstream Bandwidth Service';
    document.getElementById('serviceForm').action = "{{ route('admin.bandwidth-buy.services.store') }}";
    document.getElementById('srvMethodSpoof').innerHTML = '';
    document.getElementById('srv_provider_id').value = '';
    document.getElementById('srv_name').value = '';
    document.getElementById('srv_circuit').value = '';
    document.getElementById('srv_allocation').value = 'IP_TRANSIT';
    document.getElementById('srv_capacity').value = '';
    document.getElementById('srv_cost').value = '';
    document.getElementById('srv_cycle').value = 'monthly';
    document.getElementById('srv_pop_id').value = '';
    document.getElementById('srv_status').value = 'active';
    document.getElementById('srv_notes').value = '';
    document.getElementById('serviceModal').style.display = 'flex';
}

function editService(s) {
    document.getElementById('srvModalTitle').innerText = 'Edit Upstream Bandwidth Service';
    document.getElementById('serviceForm').action = "/admin/bandwidth-buy/services/" + s.id;
    document.getElementById('srvMethodSpoof').innerHTML = '@method("PUT")';
    document.getElementById('srv_provider_id').value = s.bandwidth_provider_id || s.provider_id || '';
    document.getElementById('srv_name').value = s.service_name || '';
    document.getElementById('srv_circuit').value = s.circuit_id || '';
    document.getElementById('srv_allocation').value = s.allocation_type || 'IP_TRANSIT';
    document.getElementById('srv_capacity').value = s.capacity_mbps || '';
    document.getElementById('srv_cost').value = s.monthly_cost || '';
    document.getElementById('srv_cycle').value = s.billing_cycle || 'monthly';
    document.getElementById('srv_pop_id').value = s.delivery_pop_id || s.pop_id || '';
    document.getElementById('srv_status').value = s.status || 'active';
    document.getElementById('srv_notes').value = s.notes || '';
    document.getElementById('serviceModal').style.display = 'flex';
}

function closeServiceModal() {
    document.getElementById('serviceModal').style.display = 'none';
}
</script>
@endsection
