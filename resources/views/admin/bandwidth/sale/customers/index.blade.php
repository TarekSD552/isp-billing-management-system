@extends('layouts.app')

@section('title', __('navigation.bandwidth_sale') . ' - ' . __('navigation.bandwidth_customer'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(5, 150, 105, 0.25)); border-color: rgba(16, 185, 129, 0.3); color: #10b981;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.bandwidth_sale') }} — {{ __('navigation.bandwidth_customer') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Wholesale bandwidth buyers, sub-ISPs, reseller operators, corporate leased-line clients and contract tariffs</p>
            </div>
        </div>
        <div class="fin-header-actions">
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('customers.create'))
            <button type="button" class="rd-btn rd-btn-primary" onclick="openAddCustomerModal()" id="add-customer-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Add Customer</span>
            </button>
            @endif
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid var(--primary); border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Total Customers</span>
                    <h3 class="mt-1 mb-0 font-mono text-primary fw-bold" style="font-size:1.5rem;">{{ number_format($stats['total_customers'] ?? $stats['total'] ?? 0) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Wholesale & Corporate Accounts</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(99,102,241,0.12);color:var(--primary);display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #10b981; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Active Customers</span>
                    <h3 class="mt-1 mb-0 font-mono text-success fw-bold" style="font-size:1.5rem;">{{ number_format($stats['active_customers'] ?? $stats['active'] ?? 0) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Active leased lines</div>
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
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Sold Capacity</span>
                    <h3 class="mt-1 mb-0 font-mono text-info fw-bold" style="font-size:1.5rem;">{{ number_format($stats['total_capacity_mbps'] ?? $stats['total_committed_mbps'] ?? $stats['total_capacity'] ?? 0) }} <span style="font-size:1rem;">Mbps</span></h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Committed bandwidth pipeline</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(6,182,212,0.12);color:#06b6d4;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #f59e0b; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Total Receivables</span>
                    <h3 class="mt-1 mb-0 font-mono text-warning fw-bold" style="font-size:1.5rem;">{{ currency_symbol() }}{{ number_format($stats['total_receivables'] ?? $stats['total_due'] ?? 0, 2) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Uncollected customer dues</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(245,158,11,0.12);color:#f59e0b;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form action="{{ route('admin.bandwidth-sale.customers.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-lg-7 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Search Customer</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search customer, code, phone, contact person..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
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
                        <a href="{{ route('admin.bandwidth-sale.customers.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Customers Table Card --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px; overflow:hidden;">
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="color:var(--text-main);">
                <thead style="background:var(--bg-surface-secondary); border-bottom:1px solid var(--border-subtle); font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px;">
                    <tr>
                        <th class="py-3 px-3">Customer / Organization</th>
                        <th class="py-3 px-3">Code</th>
                        <th class="py-3 px-3">Contact Person</th>
                        <th class="py-3 px-3">Phone / Email</th>
                        <th class="py-3 px-3 text-center">Allocated Capacity</th>
                        <th class="py-3 px-3 text-end">Rate / Mbps</th>
                        <th class="py-3 px-3 text-center">Invoices</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $c)
                    <tr style="border-bottom:1px solid var(--border-subtle);">
                        <td class="py-3 px-3">
                            <div class="fw-semibold text-main">{{ $c->company_name }}</div>
                            @if($c->address)
                                <div class="text-muted small" style="font-size: 0.72rem;">{{ Str::limit($c->address, 35) }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            <span class="badge bg-light text-dark border font-mono">{{ $c->customer_code }}</span>
                        </td>
                        <td class="py-3 px-3 small">{{ $c->contact_person ?? '—' }}</td>
                        <td class="py-3 px-3">
                            <div class="small font-mono">{{ $c->phone }}</div>
                            @if($c->email)
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $c->email }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center">
                            <span class="badge" style="background:rgba(99,102,241,0.12); color:var(--primary); font-size:0.85rem; font-weight:600;">
                                {{ number_format($c->allocated_bandwidth_mbps) }} Mbps
                            </span>
                        </td>
                        <td class="py-3 px-3 text-end font-mono">
                            {{ currency_symbol() }}{{ number_format($c->rate_per_mbps, 2) }}
                        </td>
                        <td class="py-3 px-3 text-center">
                            <a href="{{ route('admin.bandwidth-sale.invoices.index', ['customer_id' => $c->id]) }}" class="badge text-decoration-none" style="background:rgba(100,116,139,0.12); color:#64748b; border:1px solid rgba(100,116,139,0.25);">
                                {{ $c->invoices_count }} Invoices
                            </a>
                        </td>
                        <td class="py-3 px-3 text-center">
                            @if($c->status === 'active')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Active</span>
                            @elseif($c->status === 'suspended')
                                <span class="badge" style="background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3);">Suspended</span>
                            @else
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Inactive</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-end">
                            <div class="d-inline-flex gap-1">
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('customers.create'))
                                <button type="button" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2" 
                                    onclick='editCustomer(@json($c))' title="Edit Customer">
                                    Edit
                                </button>
                                <form action="{{ route('admin.bandwidth-sale.customers.destroy', $c) }}" method="POST" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to delete this bandwidth customer?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm py-1 px-2" title="Delete Customer">Delete</button>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                </svg>
                                <h6 class="fw-semibold text-main mb-1">No Bandwidth Customers Found</h6>
                                <p class="text-muted small mb-3">No wholesale buyers or corporate leased-line clients found. Click "Add Customer" to register corporate accounts.</p>
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('customers.create'))
                                <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="openAddCustomerModal()">
                                    <span>Add Customer</span>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $customers->links() }}
        </div>
        @endif
    </div>

</div>

{{-- Modal Create / Edit Customer --}}
<div id="custModal" class="rd-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 9999; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div class="card" style="width: 100%; max-width: 620px; max-height: 90vh; overflow-y: auto; background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: 14px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3);">
        <div class="card-header d-flex justify-content-between align-items-center p-3" style="border-bottom: 1px solid var(--border-subtle); background: transparent;">
            <h5 id="custModalTitle" class="mb-0 fw-bold text-main">Add Bandwidth Wholesale Customer</h5>
            <button type="button" class="btn-close" onclick="closeCustomerModal()" style="filter: var(--btn-close-filter);"></button>
        </div>
        
        <form id="custForm" method="POST" action="{{ route('admin.bandwidth-sale.customers.store') }}" class="p-3">
            @csrf
            <div id="custMethodSpoof"></div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Company / Client Name *</label>
                    <input type="text" name="company_name" id="c_name" class="form-control form-control-sm" required placeholder="e.g. Skyline Cyber Net">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Customer Code</label>
                    <input type="text" name="customer_code" id="c_code" class="form-control form-control-sm font-mono" placeholder="Auto if left blank">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Status *</label>
                    <select name="status" id="c_status" class="form-select form-select-sm" required>
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Contact Person</label>
                    <input type="text" name="contact_person" id="c_contact" class="form-control form-control-sm" placeholder="Manager Name">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Phone *</label>
                    <input type="text" name="phone" id="c_phone" class="form-control form-control-sm font-mono" required placeholder="e.g. 01700000000">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Email</label>
                    <input type="email" name="email" id="c_email" class="form-control form-control-sm" placeholder="billing@subisp.com">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Bandwidth Capacity (Mbps) *</label>
                    <input type="number" step="1" min="0" name="allocated_bandwidth_mbps" id="c_mbps" class="form-control form-control-sm font-mono" required placeholder="e.g. 100">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Rate / Mbps ({{ currency_symbol() }}) *</label>
                    <input type="number" step="0.01" min="0" name="rate_per_mbps" id="c_rate" class="form-control form-control-sm font-mono" required placeholder="e.g. 250.00">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Office Address</label>
                <textarea name="address" id="c_address" class="form-control form-control-sm" rows="2" placeholder="Point of delivery address"></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Contract / Technical Notes</label>
                <textarea name="notes" id="c_notes" class="form-control form-control-sm" rows="2" placeholder="VLAN ID, uplink port, SLA agreements..."></textarea>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-2" style="border-top:1px solid var(--border-subtle);">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeCustomerModal()">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Save Customer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddCustomerModal() {
    document.getElementById('custModalTitle').innerText = 'Add Bandwidth Wholesale Customer';
    document.getElementById('custForm').action = "{{ route('admin.bandwidth-sale.customers.store') }}";
    document.getElementById('custMethodSpoof').innerHTML = '';
    document.getElementById('c_name').value = '';
    document.getElementById('c_code').value = '';
    document.getElementById('c_status').value = 'active';
    document.getElementById('c_contact').value = '';
    document.getElementById('c_phone').value = '';
    document.getElementById('c_email').value = '';
    document.getElementById('c_mbps').value = '';
    document.getElementById('c_rate').value = '';
    document.getElementById('c_address').value = '';
    document.getElementById('c_notes').value = '';
    document.getElementById('custModal').style.display = 'flex';
}

function editCustomer(c) {
    document.getElementById('custModalTitle').innerText = 'Edit Bandwidth Customer';
    document.getElementById('custForm').action = "/admin/bandwidth-sale/customers/" + c.id;
    document.getElementById('custMethodSpoof').innerHTML = '@method("PUT")';
    document.getElementById('c_name').value = c.company_name || '';
    document.getElementById('c_code').value = c.customer_code || '';
    document.getElementById('c_status').value = c.status || 'active';
    document.getElementById('c_contact').value = c.contact_person || '';
    document.getElementById('c_phone').value = c.phone || '';
    document.getElementById('c_email').value = c.email || '';
    document.getElementById('c_mbps').value = c.allocated_bandwidth_mbps || '';
    document.getElementById('c_rate').value = c.rate_per_mbps || '';
    document.getElementById('c_address').value = c.address || '';
    document.getElementById('c_notes').value = c.notes || '';
    document.getElementById('custModal').style.display = 'flex';
}

function closeCustomerModal() {
    document.getElementById('custModal').style.display = 'none';
}
</script>
@endsection
