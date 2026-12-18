@extends('layouts.app')

@section('title', 'Configure Permissions: ' . $role->name)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title">Configure Role Privileges: {{ $role->name }}</h1>
            <p class="rd-page-subtitle">Manage granular access capabilities and authorizations for this role</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.roles.index') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Back to Roles</span>
        </a>
    </div>
</div>

@if($role->slug === 'super-admin')
<div class="rd-card" style="margin-bottom: 1.5rem; border-left: 3px solid var(--warning);">
    <div class="rd-card-body" style="display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.25rem;">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--warning); flex-shrink: 0;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.96-.833-2.732 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z" />
        </svg>
        <div>
            <strong style="color: var(--text-main);">Super Administrator Role</strong>
            <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0;">This role automatically inherits all system permissions via Gate::before. Permission toggles are cosmetic — Super Admins always have full access.</p>
        </div>
    </div>
</div>
@endif

<form action="{{ route('admin.roles.update', $role) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="rd-card" style="margin-bottom: 1.5rem;">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Role Metadata</span>
            </div>
        </div>
        <div class="rd-card-body">
            <div class="rd-form-group">
                <label class="rd-label" for="description">Role Description / Operational Scope</label>
                <input type="text" name="description" id="description" class="rd-input"
                    value="{{ old('description', $role->description) }}"
                    placeholder="e.g. Full system administrative privileges">
            </div>
        </div>
    </div>

    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
        <div style="font-size: 0.83rem; color: var(--text-muted);">
            Checked permissions will be assigned to this role. Super Admins bypass all checks regardless.
        </div>
        <div style="display: flex; gap: 0.5rem;">
            <button type="button" onclick="setAll(true)" class="rd-btn rd-btn-outline rd-btn-sm">Select All</button>
            <button type="button" onclick="setAll(false)" class="rd-btn rd-btn-outline rd-btn-sm">Clear All</button>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        @foreach($allPermissions as $group => $permissions)
        <div class="rd-card">
            <div class="rd-card-header" style="padding: 0.9rem 1.25rem; display: flex; justify-content: space-between; align-items: center;">
                <div class="rd-card-title" style="font-size: 0.84rem; text-transform: uppercase; letter-spacing: 0.06em;">
                    <span>{{ ucfirst($group) }}</span>
                </div>
                <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">{{ count($permissions) }} actions</span>
            </div>
            <div class="rd-card-body" style="padding: 0.9rem 1.25rem; display: flex; flex-direction: column; gap: 0.6rem;">
                @foreach($permissions as $perm)
                @php $isChecked = $role->permissions->contains('id', $perm->id); @endphp
                <label class="perm-tile{{ $isChecked ? ' perm-tile--on' : '' }}"
                    style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.65rem 0.9rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); background: transparent; cursor: pointer; transition: all 0.18s ease;">
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-weight: 600; font-size: 0.86rem; color: var(--text-main);">{{ $perm->name }}</div>
                        <div style="font-size: 0.7rem; color: var(--text-dim); font-family: var(--font-mono, monospace); margin-top: 0.1rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $perm->slug }}</div>
                    </div>
                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="perm-checkbox"
                        onchange="toggleTile(this)"
                        style="width: 17px; height: 17px; accent-color: var(--primary); cursor: pointer; flex-shrink: 0;"
                        {{ $isChecked ? 'checked' : '' }}>
                </label>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>

    <div style="display: flex; justify-content: flex-end; gap: 1rem; padding-bottom: 2rem;">
        <a href="{{ route('admin.roles.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
        <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.75rem 2.5rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            Save Role Permissions
        </button>
    </div>
</form>

<style>
.perm-tile--on { border-color: rgba(99,102,241,0.45) !important; background: rgba(99,102,241,0.07) !important; }
html[data-theme="light"] .perm-tile--on { border-color: rgba(99,102,241,0.4) !important; background: rgba(99,102,241,0.06) !important; }
</style>

<script>
function toggleTile(cb) {
    const tile = cb.closest('.perm-tile');
    if (!tile) return;
    if (cb.checked) { tile.classList.add('perm-tile--on'); } else { tile.classList.remove('perm-tile--on'); }
}
function setAll(state) {
    document.querySelectorAll('.perm-checkbox').forEach(cb => { cb.checked = state; toggleTile(cb); });
}
document.querySelectorAll('.perm-checkbox:checked').forEach(cb => { cb.closest('.perm-tile')?.classList.add('perm-tile--on'); });
</script>
@endsection