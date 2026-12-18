@extends('layouts.app')

@section('title', 'Open Trouble Ticket')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(185, 28, 28, 0.35)); border-color: rgba(239, 68, 68, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #f87171;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Open Support Ticket</h1>
            <p class="page-desc" style="margin-bottom: 0;">Create a customer trouble ticket, report optical faults, or register billing queries</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.tickets.index') }}" class="rd-btn rd-btn-outline" id="back-tickets-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Tickets</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 850px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Ticket Information & Assignment
        </h2>
    </div>

    <form action="{{ route('admin.tickets.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">Customer <span style="color: var(--danger);">*</span></label>
                    <select name="customer_id" class="rd-select" required>
                        <option value="">Select customer...</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ (old('customer_id') == $c->id || ($selectedCustomer && $selectedCustomer->id == $c->id)) ? 'selected' : '' }}>
                                {{ $c->full_name }} ({{ $c->customer_code }} - {{ $c->pppoe_username }})
                            </option>
                        @endforeach
                    </select>
                    @error('customer_id')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Issue Category <span style="color: var(--danger);">*</span></label>
                    <select name="category_id" class="rd-select" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Priority Level <span style="color: var(--danger);">*</span></label>
                    <select name="priority" class="rd-select" required>
                        <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>Low (Informational / General query)</option>
                        <option value="medium" {{ old('priority', 'medium') === 'medium' ? 'selected' : '' }}>Medium (Standard speed issue)</option>
                        <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>High (Intermittent line disconnects)</option>
                        <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Urgent (Fiber cut / Total outage)</option>
                    </select>
                </div>

                <div>
                    <label class="rd-label">Assign Technician</label>
                    <select name="technician_id" class="rd-select">
                        <option value="">Leave Unassigned</option>
                        @foreach($technicians as $tech)
                            <option value="{{ $tech->id }}" {{ old('technician_id') == $tech->id ? 'selected' : '' }}>{{ $tech->name }} ({{ $tech->phone }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Subject / Issue Summary <span style="color: var(--danger);">*</span></label>
                <input type="text" name="subject" class="rd-input" placeholder="e.g. Red LOS blinking on ONU / Internet down since 2 PM" value="{{ old('subject') }}" required>
                @error('subject')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Detailed Description of Problem <span style="color: var(--danger);">*</span></label>
                <textarea name="description" class="rd-textarea" rows="4" placeholder="Provide full diagnostic details, symptoms, customer remarks..." required>{{ old('description') }}</textarea>
                @error('description')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Diagnostic Screenshot or Attachment (Optional)</label>
                <input type="file" name="attachment" class="rd-input" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt">
                <span style="font-size: 0.75rem; color: var(--text-dim);">Max 5MB. Permitted types: JPG, PNG, WebP, PDF, TXT. Stored securely in private storage.</span>
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.tickets.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Submit Trouble Ticket</button>
        </div>
    </form>
</div>
@endsection
