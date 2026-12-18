@extends('layouts.app')

@section('title', 'PPPoE Subscriber Management')

@section('content')
<div class="rd-page-header d-flex justify-content-between align-items-center mb-4">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">PPPoE Subscribers</h1>
            <p class="page-subtitle" style="margin-bottom: 0;">Manage RouterOS PPP secrets, active broadband sessions, and customer bindings</p>
        </div>
    </div>
    <div class="rd-header-actions d-flex gap-2">
        <a href="{{ route('admin.network.monitoring.index', ['router_id' => $selectedRouter?->id]) }}" class="rd-btn rd-btn-outline" id="active-sessions-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
            </svg>
            <span>Active Sessions</span>
        </a>
        @if($selectedRouter && auth()->user()?->hasPermission('network.manage'))
            <a href="{{ route('admin.network.pppoe.create', ['router_id' => $selectedRouter->id]) }}" class="rd-btn rd-btn-primary" id="add-pppoe-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Add PPPoE User</span>
            </a>
        @endif
    </div>
</div>

@include('admin.network.pppoe.partials.subscribers_table', ['baseRoute' => 'admin.network.pppoe.index'])
@endsection
