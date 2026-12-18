@extends('layouts.app')

@section('title', __('navigation.admin') . ' - ' . __('navigation.add_role'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #6366f1;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.admin') }} — {{ __('navigation.add_role') }}</h1>
            <p class="page-desc">Create a new access role and configure its specific operational permissions.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.roles.index') }}" class="rd-btn rd-btn-secondary">
            Back to Roles
        </a>
    </div>
</div>

<form action="{{ route('admin.roles.store') }}" method="POST">
    @csrf

    <div class="rd-card" style="margin-bottom: 1.5rem; max-width: 1000px;">
        <h3 style="margin-top: 0; margin-bottom: 1.25rem; font-size: 1.1rem; color: var(--text-heading);">Role Information</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
            <div>
                <label class="rd-label" for="name">Role Name *</label>
                <input type="text" name="name" id="name" class="rd-form-control" required value="{{ old('name') }}" placeholder="e.g. NOC Engineer">
                @error('name') <span style="color: var(--danger); font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="rd-label" for="description">Description / Operational Scope</label>
                <input type="text" name="description" id="description" class="rd-form-control" value="{{ old('description') }}" placeholder="e.g. Router configs, ticket troubleshooting and customer verification">
                @error('description') <span style="color: var(--danger); font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    <!-- Permissions Grid -->
    <div class="rd-card" style="max-width: 1000px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.85rem; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-heading);">Privileges &amp; Capabilities</h3>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0.25rem 0 0 0;">Check all actions granted to operators under this security role.</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <button type="button" class="rd-btn rd-btn-xs rd-btn-secondary" onclick="toggleAllGlobal(true)">Select All</button>
                <button type="button" class="rd-btn rd-btn-xs rd-btn-secondary" onclick="toggleAllGlobal(false)">Deselect All</button>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 1.25rem;">
            @foreach($allPermissions as $groupName => $perms)
            @php $groupSlug = \Illuminate\Support\Str::slug($groupName); @endphp
            <div class="rd-card" style="margin: 0; background: var(--bg-surface-secondary, rgba(255,255,255,0.02)); border: 1px solid var(--border-subtle); display: flex; flex-direction: column;">
                <div style="padding: 0.85rem 1rem; border-bottom: 1px solid var(--border-subtle); display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.02);">
                    <div style="font-weight: 700; font-size: 0.88rem; color: var(--text-heading); text-transform: uppercase; letter-spacing: 0.05em;">
                        {{ $groupName }}
                        <span class="rd-badge badge-neutral" style="font-size: 0.68rem; margin-left: 0.35rem; font-weight: normal;">{{ count($perms) }}</span>
                    </div>
                    <div style="display: flex; gap: 0.35rem;">
                        <button type="button" class="rd-btn rd-btn-xs rd-btn-secondary" style="font-size: 0.7rem; padding: 0.2rem 0.45rem;" onclick="toggleGroup('{{ $groupSlug }}', true)">All</button>
                        <button type="button" class="rd-btn rd-btn-xs rd-btn-secondary" style="font-size: 0.7rem; padding: 0.2rem 0.45rem;" onclick="toggleGroup('{{ $groupSlug }}', false)">None</button>
                    </div>
                </div>
                <div style="padding: 0.75rem 1rem; display: flex; flex-direction: column; gap: 0.5rem; flex: 1;">
                    @foreach($perms as $perm)
                    <label class="perm-tile" id="perm-tile-{{ $perm->id }}" style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; padding: 0.6rem 0.75rem; border-radius: 6px; border: 1px solid var(--border-subtle); background: var(--bg-surface, #ffffff); cursor: pointer; transition: all 0.15s ease;">
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-weight: 600; font-size: 0.86rem; color: var(--text-heading);">{{ $perm->name }}</div>
                            @if($perm->description)
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.15rem; line-height: 1.35;">{{ $perm->description }}</div>
                            @endif
                            <code style="font-size: 0.7rem; color: var(--text-dim); display: inline-block; margin-top: 0.25rem;">{{ $perm->slug }}</code>
                        </div>
                        <input type="checkbox" 
                               name="permissions[]" 
                               value="{{ $perm->id }}" 
                               class="perm-checkbox group-{{ $groupSlug }}" 
                               onchange="updateTileState(this)"
                               style="width: 17px; height: 17px; accent-color: var(--primary); cursor: pointer; flex-shrink: 0; margin-top: 0.2rem;">
                    </label>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; border-top: 1px solid var(--border-subtle); padding-top: 1.25rem;">
            <a href="{{ route('admin.roles.index') }}" class="rd-btn rd-btn-secondary">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Save New Role</button>
        </div>
    </div>
</form>

<script>
function updateTileState(checkbox) {
    const tile = checkbox.closest('.perm-tile');
    if (tile) {
        if (checkbox.checked) {
            tile.style.borderColor = 'var(--primary, #6366f1)';
            tile.style.background = 'rgba(99, 102, 241, 0.05)';
        } else {
            tile.style.borderColor = 'var(--border-subtle)';
            tile.style.background = 'var(--bg-surface, #ffffff)';
        }
    }
}

function toggleGroup(groupSlug, checked) {
    document.querySelectorAll('.group-' + groupSlug).forEach(cb => {
        cb.checked = checked;
        updateTileState(cb);
    });
}

function toggleAllGlobal(checked) {
    document.querySelectorAll('.perm-checkbox').forEach(cb => {
        cb.checked = checked;
        updateTileState(cb);
    });
}
</script>
@endsection
