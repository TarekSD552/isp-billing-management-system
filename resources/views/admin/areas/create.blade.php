@extends('layouts.app')

@section('title', 'Add Coverage Area')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Add Coverage Area</h1>
            <p class="page-desc" style="margin-bottom: 0;">Define a new fiber distribution POP or geographical coverage zone</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.areas.index') }}" class="rd-btn rd-btn-outline" id="back-areas-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Areas</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 860px; margin: 0 auto;">
    <div class="rd-card-header">
        <h3 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span>Zone Specifications &amp; Routing Tag</span>
        </h3>
    </div>
    <div class="rd-card-body">
        @if ($errors->any())
            <div class="rd-alert rd-alert-danger" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger);">
                <ul style="margin: 0; padding-left: 1.2rem; color: var(--danger);">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.areas.store') }}" method="POST" id="create-area-form">
            @csrf

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.25rem; margin-bottom: 1.25rem;">
                <div class="rd-form-group" style="margin-bottom: 0;">
                    <label class="rd-label" for="name">Area / Zone Name <span style="color:#f87171;">*</span></label>
                    <input type="text" name="name" id="name" class="rd-input" placeholder="e.g. Uttara Sector 3 & 4" value="{{ old('name') }}" required>
                </div>

                <div class="rd-form-group" style="margin-bottom: 0;">
                    <label class="rd-label" for="code">Area Code <span style="color:#f87171;">*</span></label>
                    <input type="text" name="code" id="code" class="rd-input font-mono" placeholder="e.g. UTR-03" value="{{ old('code') }}" required style="font-weight: 700; text-transform: uppercase;">
                    <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                        Unique customer routing tag.
                    </span>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.25rem; margin-bottom: 1.25rem;">
                <div class="rd-form-group" style="margin-bottom: 0;">
                    <label class="rd-label" for="parent_id">Parent Distribution Hub (Optional)</label>
                    <select name="parent_id" id="parent_id" class="rd-select">
                        <option value="">None (Primary Regional POP)</option>
                        @foreach($parentAreas as $pArea)
                        <option value="{{ $pArea->id }}" {{ old('parent_id') == $pArea->id ? 'selected' : '' }}>
                            {{ $pArea->name }} ({{ $pArea->code }})
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="rd-form-group" style="margin-bottom: 0;">
                    <label class="rd-label" for="status">Zone Status <span style="color:#f87171;">*</span></label>
                    <select name="status" id="status" class="rd-select" required>
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active Zone</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive / Planned</option>
                    </select>
                </div>
            </div>

            <div class="rd-form-group">
                <label class="rd-label" for="description">Area Coverage Description / POP Address</label>
                <textarea name="description" id="description" class="rd-textarea" rows="3" placeholder="Hub location, fiber loop specs, landmarks...">{{ old('description') }}</textarea>
            </div>

            <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 0.75rem;">
                <a href="{{ route('admin.areas.index') }}" class="rd-btn rd-btn-outline">
                    Cancel
                </a>
                <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.75rem 2rem;">
                    Save Coverage Area
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
