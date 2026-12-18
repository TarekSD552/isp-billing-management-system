@extends('layouts.platform')

@section('title', 'Edit Tenant - ' . $tenant->name)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('platform.tenants.show', $tenant) }}" class="p-2 text-slate-400 hover:text-white bg-slate-800/80 hover:bg-slate-700/80 rounded-lg transition border border-slate-700/50">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Edit ISP Tenant</h1>
                <p class="text-sm text-slate-400">Update company metadata and administrative details for <span class="text-indigo-400 font-semibold">{{ $tenant->name }}</span></p>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="p-4 bg-rose-500/10 border border-rose-500/30 rounded-xl text-rose-300 text-sm">
            <div class="font-semibold mb-1">Please fix the following validation errors:</div>
            <ul class="list-disc list-inside space-y-1 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 sm:p-8 shadow-sm">
        <form action="{{ route('platform.tenants.update', $tenant) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Name -->
                <div class="md:col-span-2">
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">ISP / Company Name <span class="text-rose-400">*</span></label>
                    <input type="text" name="name" id="name" required value="{{ old('name', $tenant->name) }}"
                           class="w-full px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Slug -->
                <div>
                    <label for="slug" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">URL Slug <span class="text-rose-400">*</span></label>
                    <input type="text" name="slug" id="slug" required value="{{ old('slug', $tenant->slug) }}"
                           class="w-full px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                    <p class="text-xs text-slate-500 mt-1">Unique subdomain or route identifier.</p>
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Account Status <span class="text-rose-400">*</span></label>
                    <select name="status" id="status" required
                            class="w-full px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                        <option value="active" {{ old('status', $tenant->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ old('status', $tenant->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="expired" {{ old('status', $tenant->status) === 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="pending" {{ old('status', $tenant->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>

                <!-- Owner Name -->
                <div>
                    <label for="owner_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Owner / Contact Person</label>
                    <input type="text" name="owner_name" id="owner_name" value="{{ old('owner_name', $tenant->owner_name) }}"
                           class="w-full px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Contact Email -->
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Contact Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email', $tenant->email) }}"
                           class="w-full px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Phone -->
                <div>
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Contact Phone</label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone', $tenant->phone) }}"
                           class="w-full px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Address -->
                <div class="md:col-span-2">
                    <label for="address" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Office Address</label>
                    <textarea name="address" id="address" rows="2"
                              class="w-full px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">{{ old('address', $tenant->address) }}</textarea>
                </div>

                <!-- Timezone -->
                <div>
                    <label for="timezone" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Timezone</label>
                    <input type="text" name="timezone" id="timezone" value="{{ old('timezone', $tenant->timezone) }}"
                           class="w-full px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Currency -->
                <div>
                    <label for="currency" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Currency</label>
                    <input type="text" name="currency" id="currency" value="{{ old('currency', $tenant->currency) }}"
                           class="w-full px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Notes -->
                <div class="md:col-span-2">
                    <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Internal Notes</label>
                    <textarea name="notes" id="notes" rows="3"
                              class="w-full px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">{{ old('notes', $tenant->notes) }}</textarea>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-800 flex items-center justify-end gap-3">
                <a href="{{ route('platform.tenants.show', $tenant) }}" class="px-5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold rounded-xl border border-slate-700/60 transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold rounded-xl transition shadow-lg shadow-indigo-500/20">
                    Update Tenant
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
