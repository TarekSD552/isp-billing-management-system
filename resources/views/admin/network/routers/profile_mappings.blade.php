@extends('layouts.app')

@section('title', 'Profile Mappings — ' . $router->name)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.35)); border-color: rgba(16, 185, 129, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #34d399;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                <h1 class="rd-page-title">MikroTik Profile ↔ Local Package Mappings</h1>
                <span class="rd-badge badge-neutral" style="font-family: var(--font-mono);">{{ $router->name }}</span>
            </div>
            <p class="rd-page-subtitle">Router-specific mapping between RouterOS PPP profiles and local ISP billing packages. All RouterOS queries are strictly read-only.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.routers.show', $router) }}" class="rd-btn rd-btn-outline">
            &larr; Back to Router Details
        </a>
    </div>
</div>

<!-- Safety Notice Banner -->
<div class="p-3 mb-4" style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25); border-radius: var(--radius-sm); display: flex; align-items: center; gap: 0.75rem;">
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #10b981; flex-shrink: 0;">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
    </svg>
    <div style="font-size: 0.85rem; color: var(--text-main);">
        <strong>Router-Safe Architecture:</strong> Mappings are stored entirely within the local billing database. Creating, updating, or deleting mappings executes <strong>zero write commands</strong> against RouterOS.
    </div>
</div>

<!-- Profiles Table Card -->
<div class="card mb-4" id="profile-mappings-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h3 class="card-title">Discovered RouterOS PPP Profiles</h3>
            <p class="text-xs text-muted">Read via read-only <code>/ppp/profile/print</code> query on {{ $router->name }}</p>
        </div>
        <span class="text-xs text-muted">{{ count($profilesWithMappings) }} Profiles Found</span>
    </div>

    @if(empty($profilesWithMappings))
        <div class="p-4 text-center text-muted">
            <p>No PPP profiles discovered on this router. Verify that the router is online.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>RouterOS Profile</th>
                        <th>Rate Limit</th>
                        <th>Mapped Local Package</th>
                        <th>Speed</th>
                        <th>Monthly Rate</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($profilesWithMappings as $item)
                        @php
                            $m = $item['mapping'];
                            $pkg = $item['package'];
                        @endphp
                        <tr>
                            <td>
                                <span class="font-mono font-bold" style="color: var(--cyan-fiber); font-size: 0.88rem;">
                                    {{ $item['profile_name'] }}
                                </span>
                            </td>
                            <td>
                                <span class="font-mono text-xs text-muted">
                                    {{ $item['rate_limit'] ?: 'None (unrestricted)' }}
                                </span>
                            </td>
                            <td>
                                @if($pkg)
                                    <a href="{{ route('admin.packages.show', $pkg) }}" class="font-semibold text-primary" style="text-decoration: none;">
                                        {{ $pkg->name }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($pkg)
                                    <span style="font-size: 0.85rem; color: var(--text-main); font-family: var(--font-mono);">
                                        {{ $pkg->speed_mbps }} Mbps
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($pkg)
                                    <span style="font-size: 0.85rem; font-weight: 700; color: var(--text-main); font-family: var(--font-mono);">
                                        {{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 2) }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="rd-badge {{ $item['badge_class'] }}" style="font-size: 0.74rem;">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2 align-items-center">
                                    @if($m)
                                        <button 
                                            type="button" 
                                            class="rd-btn rd-btn-outline" 
                                            style="padding: 0.28rem 0.65rem; font-size: 0.75rem;"
                                            onclick="openMappingModal('{{ e($item['profile_name']) }}', '{{ $m->package_id }}', '{{ e($m->notes ?? '') }}')"
                                        >
                                            Change Mapping
                                        </button>
                                        <form 
                                            action="{{ route('admin.routers.profile-mappings.destroy', [$router, $m]) }}" 
                                            method="POST" 
                                            onsubmit="return confirm('Remove local mapping for profile \'{{ $item['profile_name'] }}\'? This removes the local link only; RouterOS profile will not be deleted.')"
                                            style="margin: 0;"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button 
                                                type="submit" 
                                                class="rd-btn" 
                                                style="padding: 0.28rem 0.65rem; font-size: 0.75rem; background: rgba(239,68,68,0.12); color: #f87171; border: 1px solid rgba(239,68,68,0.3);"
                                            >
                                                Remove
                                            </button>
                                        </form>
                                    @else
                                        <button 
                                            type="button" 
                                            class="rd-btn rd-btn-primary" 
                                            style="padding: 0.28rem 0.75rem; font-size: 0.75rem;"
                                            onclick="openMappingModal('{{ e($item['profile_name']) }}', '', '')"
                                        >
                                            Map Package
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- ==================================================== -->
<!-- MODAL: Map RouterOS Profile to Local Billing Package -->
<!-- ==================================================== -->
<div id="mappingModalBackdrop" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); backdrop-filter: blur(4px); z-index: 1050; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: var(--bg-surface, #1e293b); border: 1px solid rgba(255,255,255,0.12); border-radius: var(--radius-md, 12px); max-width: 520px; width: 100%; box-shadow: 0 20px 40px rgba(0,0,0,0.6); overflow: hidden;">
        
        <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.08); display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(6, 182, 212, 0.15); border: 1px solid rgba(6, 182, 212, 0.3); display: flex; align-items: center; justify-content: center; color: var(--cyan-fiber);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--text-main);">Map RouterOS Profile</h3>
                    <p style="margin: 0; font-size: 0.75rem; color: var(--text-muted);">Router: {{ $router->name }}</p>
                </div>
            </div>
            <button type="button" onclick="closeMappingModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 1.25rem; line-height: 1;">&times;</button>
        </div>

        <form action="{{ route('admin.routers.profile-mappings.store', $router) }}" method="POST" id="mappingForm">
            @csrf
            <div style="padding: 1.35rem 1.5rem; display: flex; flex-direction: column; gap: 1.15rem;">
                
                <!-- RouterOS Profile Display -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.35rem;">
                        RouterOS Profile Name
                    </label>
                    <input 
                        type="text" 
                        name="routeros_profile" 
                        id="modal_profile_name" 
                        class="reg-input font-mono" 
                        readonly 
                        required
                        style="background: rgba(0, 0, 0, 0.35); color: var(--cyan-fiber); font-weight: 700; cursor: not-allowed;"
                    >
                    <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                        The exact profile name defined on {{ $router->name }}
                    </span>
                </div>

                <!-- Select Local Package -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.35rem;">
                        Select Local ISP Package <span style="color: #f87171;">*</span>
                    </label>
                    <select name="package_id" id="modal_package_select" class="reg-select" required onchange="onModalPackageChange(this)">
                        <option value="">-- Choose Local Billing Package --</option>
                        @foreach($packages as $pkg)
                            <option 
                                value="{{ $pkg->id }}" 
                                data-speed="{{ $pkg->speed_mbps }}" 
                                data-upload="{{ $pkg->upload_speed_mbps ?? $pkg->speed_mbps }}"
                                data-price="{{ $pkg->price }}"
                                data-name="{{ $pkg->name }}"
                            >
                                {{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps) — {{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 2) }}/mo
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Selected Package Live Preview Box -->
                <div id="modal_pkg_preview" style="display: none; padding: 0.85rem 1rem; background: rgba(0, 0, 0, 0.25); border: 1px solid rgba(255,255,255,0.08); border-radius: var(--radius-sm); font-size: 0.82rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                        <span style="color: var(--text-dim); font-weight: 600;">Package Summary</span>
                        <span id="preview_pkg_name" style="font-weight: 700; color: var(--cyan-fiber);"></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: var(--text-muted);">Bandwidth: <strong id="preview_pkg_speed" style="color: var(--text-main);"></strong></span>
                        <span style="color: var(--text-muted);">Monthly: <strong id="preview_pkg_price" style="color: #34d399; font-family: var(--font-mono);"></strong></span>
                    </div>
                </div>

                <!-- Notes (Optional) -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.35rem;">
                        Mapping Notes (Optional)
                    </label>
                    <textarea 
                        name="notes" 
                        id="modal_notes" 
                        rows="2" 
                        class="reg-textarea" 
                        placeholder="Internal documentation or special conditions regarding this profile mapping"
                    ></textarea>
                </div>

                <!-- Safety Notice -->
                <div style="padding: 0.65rem 0.85rem; background: rgba(16, 185, 129, 0.06); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: var(--radius-sm); font-size: 0.76rem; color: #34d399; line-height: 1.4;">
                    <strong>Safe Action:</strong> Saving creates or updates records in the local billing database only. Zero write commands will be sent to the MikroTik router.
                </div>

            </div>

            <div style="padding: 1rem 1.5rem; background: rgba(0,0,0,0.2); border-top: 1px solid rgba(255,255,255,0.06); display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeMappingModal()">
                    Cancel
                </button>
                <button type="submit" class="rd-btn rd-btn-primary" id="save-mapping-btn">
                    Save Mapping
                </button>
            </div>
        </form>

    </div>
</div>

<script>
function openMappingModal(profileName, packageId, notes) {
    document.getElementById('modal_profile_name').value = profileName;
    const select = document.getElementById('modal_package_select');
    select.value = packageId || '';
    document.getElementById('modal_notes').value = notes || '';
    
    onModalPackageChange(select);

    const backdrop = document.getElementById('mappingModalBackdrop');
    backdrop.style.display = 'flex';
}

function closeMappingModal() {
    const backdrop = document.getElementById('mappingModalBackdrop');
    backdrop.style.display = 'none';
}

function onModalPackageChange(select) {
    const preview = document.getElementById('modal_pkg_preview');
    const selectedOption = select.options[select.selectedIndex];
    
    if (select.value && selectedOption) {
        const name = selectedOption.getAttribute('data-name');
        const speed = selectedOption.getAttribute('data-speed');
        const upload = selectedOption.getAttribute('data-upload');
        const price = selectedOption.getAttribute('data-price');

        document.getElementById('preview_pkg_name').textContent = name;
        document.getElementById('preview_pkg_speed').textContent = speed + ' Mbps (↓' + speed + 'M / ↑' + upload + 'M)';
        document.getElementById('preview_pkg_price').textContent = '{{ setting("currency_symbol", "৳") }}' + parseFloat(price).toFixed(2) + '/mo';
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
}

// Close modal when clicking outside
window.addEventListener('click', function(e) {
    const backdrop = document.getElementById('mappingModalBackdrop');
    if (e.target === backdrop) {
        closeMappingModal();
    }
});
</script>
@endsection
