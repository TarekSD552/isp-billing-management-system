@extends('layouts.customer')

@section('title', __('portal.open_new_ticket'))

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <div>
        <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">{{ __('portal.submit_complaint') }}</h1>
        <p style="color: var(--text-muted); font-size: 0.88rem;">{{ __('portal.submit_complaint_desc') }}</p>
    </div>
    <div>
        <a href="{{ route('customer.tickets.index') }}" class="rd-btn rd-btn-outline">
            &larr; {{ __('portal.back_to_tickets') }}
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 800px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            {{ __('portal.describe_problem') }}
        </h2>
    </div>

    <form action="{{ route('customer.tickets.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                <div>
                    <label class="rd-label">{{ __('portal.problem_category') }} <span style="color: var(--danger);">*</span></label>
                    <select name="category_id" class="rd-select" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">{{ __('portal.severity_priority') }} <span style="color: var(--danger);">*</span></label>
                    <select name="priority" class="rd-select" required>
                        <option value="medium" {{ old('priority', 'medium') === 'medium' ? 'selected' : '' }}>{{ __('portal.priority_medium') }}</option>
                        <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>{{ __('portal.priority_low') }}</option>
                        <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>{{ __('portal.priority_high') }}</option>
                        <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>{{ __('portal.priority_urgent') }}</option>
                    </select>
                </div>
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">{{ __('portal.issue_summary') }} <span style="color: var(--danger);">*</span></label>
                <input type="text" name="subject" class="rd-input" placeholder="{{ __('portal.issue_summary_placeholder') }}" value="{{ old('subject') }}" required>
                @error('subject')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">{{ __('portal.detailed_description') }} <span style="color: var(--danger);">*</span></label>
                <textarea name="description" class="rd-textarea" rows="4" placeholder="{{ __('portal.detailed_description_placeholder') }}" required>{{ old('description') }}</textarea>
                @error('description')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">{{ __('portal.attach_screenshot') }}</label>
                <input type="file" name="attachment" class="rd-input" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt">
                <span style="font-size: 0.75rem; color: var(--text-dim);">{{ __('portal.permitted_files') }}</span>
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('customer.tickets.index') }}" class="rd-btn rd-btn-outline">{{ __('portal.cancel') }}</a>
            <button type="submit" class="rd-btn rd-btn-primary">{{ __('portal.submit_support_ticket') }}</button>
        </div>
    </form>
</div>
@endsection
