@extends('layouts.app')

@section('title', 'Edit ' . $inventory->name)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Edit Inventory Item</h1>
            <p class="page-desc" style="margin-bottom: 0;">Modify catalog specifications for {{ $inventory->item_code }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.inventory.show', $inventory) }}" class="rd-btn rd-btn-outline" id="back-inventory-item-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Item</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 850px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
            </svg>
            Edit Item: {{ $inventory->name }}
        </h2>
    </div>

    <form action="{{ route('admin.inventory.update', $inventory) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">Equipment Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="name" class="rd-input" value="{{ old('name', $inventory->name) }}" required>
                </div>

                <div>
                    <label class="rd-label">Category <span style="color: var(--danger);">*</span></label>
                    <select name="category" class="rd-select" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('category', $inventory->category) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Brand</label>
                    <input type="text" name="brand" class="rd-input" value="{{ old('brand', $inventory->brand) }}">
                </div>

                <div>
                    <label class="rd-label">Model</label>
                    <input type="text" name="model" class="rd-input" value="{{ old('model', $inventory->model) }}">
                </div>

                <div>
                    <label class="rd-label">Unit of Measure <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="unit" class="rd-input" value="{{ old('unit', $inventory->unit) }}" required>
                </div>

                <div>
                    <label class="rd-label">Purchase / Cost Price (BDT)</label>
                    <input type="number" step="0.01" name="purchase_price" class="rd-input" value="{{ old('purchase_price', $inventory->purchase_price) }}">
                </div>

                <div>
                    <label class="rd-label">Selling / Installation Price (BDT)</label>
                    <input type="number" step="0.01" name="selling_price" class="rd-input" value="{{ old('selling_price', $inventory->selling_price) }}">
                </div>

                <div>
                    <label class="rd-label">Supplier</label>
                    <input type="text" name="supplier" class="rd-input" value="{{ old('supplier', $inventory->supplier) }}">
                </div>

                <div>
                    <label class="rd-label">Warranty (Months)</label>
                    <input type="number" name="warranty_months" class="rd-input" value="{{ old('warranty_months', $inventory->warranty_months) }}">
                </div>
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Item Notes</label>
                <textarea name="notes" class="rd-textarea" rows="2">{{ old('notes', $inventory->notes) }}</textarea>
            </div>

            <div style="margin-top: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                @if($inventory->devices()->exists())
                    <input type="checkbox" name="is_serialized" id="isSerialized" value="1" checked disabled>
                    <input type="hidden" name="is_serialized" value="1">
                    <label for="isSerialized" style="font-size: 0.9rem; color: var(--text-main); font-weight: 500; cursor: not-allowed;">
                        This equipment is Serial Number / MAC tracked <span style="font-size: 0.8rem; color: var(--text-muted);">(Locked: {{ $inventory->devices()->count() }} physical device(s) registered)</span>
                    </label>
                @else
                    <input type="checkbox" name="is_serialized" id="isSerialized" value="1" {{ old('is_serialized', $inventory->is_serialized) ? 'checked' : '' }}>
                    <label for="isSerialized" style="font-size: 0.9rem; color: var(--text-main); font-weight: 500; cursor: pointer;">
                        This equipment is Serial Number / MAC tracked (e.g. ONU, Router)
                    </label>
                @endif
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.inventory.show', $inventory) }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Update Item</button>
        </div>
    </form>
</div>
@endsection
