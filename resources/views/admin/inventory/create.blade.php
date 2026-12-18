@extends('layouts.app')

@section('title', 'Register Inventory Asset')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Register Inventory Asset</h1>
            <p class="page-desc" style="margin-bottom: 0;">Catalog a new hardware device, cable spool, or optical passive asset</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.inventory.index') }}" class="rd-btn rd-btn-outline" id="back-inventory-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Inventory</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 850px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Equipment Specification & Initial Stock
        </h2>
    </div>

    <form action="{{ route('admin.inventory.store') }}" method="POST">
        @csrf
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">Equipment Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="name" class="rd-input" placeholder="e.g. Huawei HG8310M ONU / 2-Core Drop Fiber" value="{{ old('name') }}" required>
                    @error('name')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Category <span style="color: var(--danger);">*</span></label>
                    <select name="category" class="rd-select" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Brand / Manufacturer</label>
                    <input type="text" name="brand" class="rd-input" placeholder="e.g. Huawei, MikroTik, CommScope" value="{{ old('brand') }}">
                </div>

                <div>
                    <label class="rd-label">Model Number / Part</label>
                    <input type="text" name="model" class="rd-input" placeholder="e.g. hEX S / V1600D" value="{{ old('model') }}">
                </div>

                <div>
                    <label class="rd-label">Unit of Measure <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="unit" class="rd-input" placeholder="pcs, meters, rolls, boxes" value="{{ old('unit', 'pcs') }}" required>
                </div>

                <div>
                    <label class="rd-label">Initial Quantity in Stock</label>
                    <input type="number" name="quantity" class="rd-input" min="0" value="{{ old('quantity', 0) }}">
                </div>

                <div>
                    <label class="rd-label">Purchase / Cost Price (BDT)</label>
                    <input type="number" step="0.01" name="purchase_price" class="rd-input" placeholder="0.00" value="{{ old('purchase_price') }}">
                </div>

                <div>
                    <label class="rd-label">Installation / Selling Price (BDT)</label>
                    <input type="number" step="0.01" name="selling_price" class="rd-input" placeholder="0.00" value="{{ old('selling_price') }}">
                </div>

                <div>
                    <label class="rd-label">Supplier / Vendor</label>
                    <input type="text" name="supplier" class="rd-input" placeholder="e.g. Tech Valley Distribution" value="{{ old('supplier') }}">
                </div>

                <div>
                    <label class="rd-label">Warranty Period (Months)</label>
                    <input type="number" name="warranty_months" class="rd-input" min="0" value="{{ old('warranty_months', 12) }}">
                </div>
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Item Notes</label>
                <textarea name="notes" class="rd-textarea" rows="2" placeholder="Warehouse rack, batch number, specifications...">{{ old('notes') }}</textarea>
            </div>

            <div style="margin-top: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <input type="checkbox" name="is_serialized" id="isSerialized" value="1" {{ old('is_serialized') ? 'checked' : '' }}>
                <label for="isSerialized" style="font-size: 0.9rem; color: var(--text-main); font-weight: 500; cursor: pointer;">
                    This equipment is Serial Number / MAC tracked (e.g. ONU, Router)
                </label>
            </div>

            <!-- Serialized Device Identifiers Section -->
            <div id="serializedDevicesSection" style="margin-top: 1.25rem; display: none; background: var(--bg-hover, rgba(255, 255, 255, 0.03)); border: 1px solid var(--border-color); border-radius: 8px; padding: 1.25rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem; padding-bottom: 0.6rem; border-bottom: 1px solid var(--border-color);">
                    <div>
                        <h4 style="font-size: 0.95rem; font-weight: 600; margin: 0; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color: var(--cyan-fiber, #06b6d4);">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                            </svg>
                            Physical Device Identifiers
                        </h4>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">
                            Each unit must have a unique Serial Number and optional MAC address.
                        </p>
                    </div>
                    <span id="deviceRowsCountBadge" class="rd-badge badge-primary">0 Devices</span>
                </div>
                <div id="deviceRowsContainer" style="display: flex; flex-direction: column; gap: 0.65rem;">
                    <!-- Dynamically populated via JS -->
                </div>
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.inventory.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Register Asset</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const isSerializedCheckbox = document.getElementById('isSerialized');
    const quantityInput = document.querySelector('input[name="quantity"]');
    const section = document.getElementById('serializedDevicesSection');
    const container = document.getElementById('deviceRowsContainer');
    const countBadge = document.getElementById('deviceRowsCountBadge');

    const oldDevices = @json(old('devices', []));

    function renderDeviceRows() {
        const isSerialized = isSerializedCheckbox.checked;
        const qty = parseInt(quantityInput.value, 10) || 0;

        if (isSerialized && qty > 0) {
            section.style.display = 'block';
            countBadge.textContent = `${qty} ${qty === 1 ? 'Device' : 'Devices'}`;

            // Save currently entered values before re-rendering
            const currentValues = [];
            const existingRows = container.querySelectorAll('.device-row');
            existingRows.forEach(row => {
                const snInput = row.querySelector('.device-sn-input');
                const macInput = row.querySelector('.device-mac-input');
                if (snInput) {
                    currentValues.push({
                        sn: snInput.value,
                        mac: macInput ? macInput.value : ''
                    });
                }
            });

            container.innerHTML = '';
            for (let i = 0; i < qty; i++) {
                let snVal = '';
                let macVal = '';

                if (currentValues[i]) {
                    snVal = currentValues[i].sn;
                    macVal = currentValues[i].mac;
                } else if (oldDevices[i]) {
                    snVal = oldDevices[i].serial_number || '';
                    macVal = oldDevices[i].mac_address || '';
                }

                const rowDiv = document.createElement('div');
                rowDiv.className = 'device-row';
                rowDiv.style.cssText = 'display: grid; grid-template-columns: 80px 1fr 1fr; gap: 0.75rem; align-items: center; background: var(--card-bg, #1e293b); padding: 0.65rem 0.85rem; border: 1px solid var(--border-color); border-radius: 6px;';
                rowDiv.innerHTML = `
                    <div style="font-weight: 600; font-size: 0.82rem; color: var(--text-muted);">
                        Device #${i + 1}
                    </div>
                    <div>
                        <input type="text" name="devices[${i}][serial_number]" class="rd-input device-sn-input" style="padding: 0.45rem 0.65rem; font-size: 0.85rem; font-family: var(--font-mono);" placeholder="Serial Number (S/N) *" value="${escapeHtml(snVal)}" required>
                    </div>
                    <div>
                        <input type="text" name="devices[${i}][mac_address]" class="rd-input device-mac-input" style="padding: 0.45rem 0.65rem; font-size: 0.85rem; font-family: var(--font-mono);" placeholder="MAC Address (Optional)" value="${escapeHtml(macVal)}">
                    </div>
                `;
                container.appendChild(rowDiv);
            }
        } else {
            section.style.display = 'none';
            container.innerHTML = '';
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    isSerializedCheckbox.addEventListener('change', renderDeviceRows);
    quantityInput.addEventListener('input', renderDeviceRows);

    renderDeviceRows();
});
</script>
@endsection
