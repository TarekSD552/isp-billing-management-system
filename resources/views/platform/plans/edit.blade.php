@extends('layouts.platform')

@section('title', 'Edit Plan Template - ' . $plan->name)

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center gap-3">
        <a href="{{ route('platform.plans.index') }}" class="p-2 text-slate-400 hover:text-white bg-slate-800/80 hover:bg-slate-700/80 rounded-lg transition border border-slate-700/50">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Edit Plan Template</h1>
            <p class="text-xs text-slate-400 mt-1">Update template defaults. Existing subscriptions are never affected.</p>
        </div>
    </div>

    <form action="{{ route('platform.plans.update', $plan) }}" method="POST" class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 shadow-sm space-y-5">
        @csrf
        @method('PUT')

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div>
            <label for="name" class="block text-xs font-medium text-slate-300 mb-1">Plan Name <span class="text-rose-400">*</span></label>
            <input type="text" name="name" id="name" value="{{ old('name', $plan->name) }}" required class="form-input w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm">
        </div>

        <div>
            <label for="description" class="block text-xs font-medium text-slate-300 mb-1">Description (Optional)</label>
            <textarea name="description" id="description" rows="2" class="form-textarea w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm">{{ old('description', $plan->description) }}</textarea>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="duration_type" class="block text-xs font-medium text-slate-300 mb-1">Duration Type <span class="text-rose-400">*</span></label>
                <select name="duration_type" id="duration_type" required class="form-select w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm" onchange="togglePlanInputs()">
                    <option value="months" {{ old('duration_type', $plan->duration_type) === 'months' ? 'selected' : '' }}>Months</option>
                    <option value="years" {{ old('duration_type', $plan->duration_type) === 'years' ? 'selected' : '' }}>Years</option>
                    <option value="lifetime" {{ old('duration_type', $plan->duration_type) === 'lifetime' ? 'selected' : '' }}>Lifetime</option>
                </select>
            </div>

            <div id="plan_duration_val_group">
                <label for="duration_value" class="block text-xs font-medium text-slate-300 mb-1">Duration Value <span class="text-rose-400">*</span></label>
                <input type="number" name="duration_value" id="duration_value" min="1" max="120" value="{{ old('duration_value', $plan->duration_value ?? 1) }}" class="form-input w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="price" class="block text-xs font-medium text-slate-300 mb-1">Default Price (৳ / BDT) <span class="text-rose-400">*</span></label>
                <input type="number" step="0.01" min="0" name="price" id="price" value="{{ old('price', $plan->price) }}" required class="form-input w-full bg-slate-800 border-slate-700 rounded-xl text-white text-sm">
            </div>

            <div class="flex items-center pt-5">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $plan->is_active) ? 'checked' : '' }} class="rounded border-slate-700 bg-slate-800 text-indigo-600">
                    <span class="text-sm font-medium text-white">Active (available for quick selection)</span>
                </label>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
            <a href="{{ route('platform.plans.index') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold rounded-xl">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-indigo-600/20">Update Plan Template</button>
        </div>
    </form>
</div>

<script>
function togglePlanInputs() {
    const type = document.getElementById('duration_type').value;
    const group = document.getElementById('plan_duration_val_group');
    if (type === 'lifetime') {
        group.style.display = 'none';
        document.getElementById('duration_value').required = false;
    } else {
        group.style.display = 'block';
        document.getElementById('duration_value').required = true;
    }
}
document.addEventListener('DOMContentLoaded', togglePlanInputs);
</script>
@endsection
