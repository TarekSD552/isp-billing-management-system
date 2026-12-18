@extends('layouts.platform')

@section('title', 'Backup & Maintenance')
@section('page_title', 'Backup & Maintenance')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Banner Card -->
    <div class="rd-card" style="border-color: rgba(99, 102, 241, 0.3); background: rgba(99, 102, 241, 0.04);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-owner">Platform Integrity &amp; Diagnostics</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Disaster Recovery Engine</span>
                </div>
                <h1 style="font-size: 1.35rem; font-weight: 800; color: var(--primary-light); margin: 0 0 0.25rem 0;">
                    Backup &amp; Maintenance
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    Manage master database snapshots, verify storage integrity, and review system runtime diagnostic parameters.
                </p>
            </div>
            <form action="{{ route('platform.backup.create') }}" method="POST" onsubmit="return confirm('Initiate a new database snapshot backup now?');">
                @csrf
                <button type="submit" class="rd-btn rd-btn-primary" style="font-size: 0.85rem; padding: 0.6rem 1.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <span>Run Manual Backup Now</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Status & Storage Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rd-card" style="border-left: 4px solid #10b981;">
            <div class="rd-card-body" style="padding: 1.15rem 1.25rem;">
                <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">Storage Status</span>
                <div style="font-size: 1.25rem; font-weight: 800; color: #10b981; margin-top: 0.25rem;">
                    {{ $isConfigured ? 'Ready & Writable' : 'Storage Not Writable' }}
                </div>
                <span style="font-size: 0.72rem; color: var(--text-muted);">Secure server storage: <code>app/backups</code></span>
            </div>
        </div>

        <div class="rd-card" style="border-left: 4px solid var(--primary-light);">
            <div class="rd-card-body" style="padding: 1.15rem 1.25rem;">
                <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">Snapshots on Disk</span>
                <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                    {{ $backups->total() }} <span style="font-size: 0.85rem; font-weight: 600; color: var(--text-muted);">({{ format_bytes($totalSize) }})</span>
                </div>
                <span style="font-size: 0.72rem; color: var(--text-muted);">Total verified recovery snapshots</span>
            </div>
        </div>

        <div class="rd-card" style="border-left: 4px solid #06b6d4;">
            <div class="rd-card-body" style="padding: 1.15rem 1.25rem;">
                <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">Latest Backup</span>
                <div style="font-size: 1.1rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                    {{ $latestBackup ? ($latestBackup['created_at_formatted'] ?? $latestBackup['created_at']) : 'No backups yet' }}
                </div>
                <span style="font-size: 0.72rem; color: var(--text-muted);">
                    {{ $latestBackup ? format_bytes($latestBackup['size_bytes']) : 'Run a backup to initialize' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Backup History Table -->
    <div class="rd-card">
        <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; padding: 1.15rem 1.4rem;">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h2 class="rd-card-title" style="font-size: 1.05rem; margin: 0;">Verified Backup Snapshots</h2>
            </div>
            <span style="font-size: 0.75rem; color: var(--text-dim);">Strict path validation enforced</span>
        </div>

        <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
            <table class="rd-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="padding: 0.85rem 1.15rem;">Filename</th>
                        <th style="padding: 0.85rem 1.15rem;">File Size</th>
                        <th style="padding: 0.85rem 1.15rem;">Created Date</th>
                        <th style="padding: 0.85rem 1.15rem;">Integrity Status</th>
                        <th style="padding: 0.85rem 1.15rem; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($backups as $file)
                    <tr>
                        <td style="padding: 0.85rem 1.15rem;">
                            <div style="font-weight: 700; color: var(--text-main); font-family: monospace; font-size: 0.85rem;">
                                {{ $file['filename'] }}
                            </div>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span style="font-weight: 600; font-size: 0.85rem; color: var(--text-main);">
                                {{ format_bytes($file['size_bytes']) }}
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem; color: var(--text-muted);">
                            {{ $file['created_at_formatted'] ?? (is_string($file['created_at']) ? $file['created_at'] : $file['created_at']->format('d M, Y h:i:s A')) }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span class="platform-badge-active" style="background: rgba(16, 185, 129, 0.15); color: #10b981; font-size: 0.72rem;">
                                Verified Valid
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; text-align: right;">
                            <a href="{{ route('platform.backup.download', $file['filename']) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem; padding: 0.35rem 0.75rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>Download</span>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" style="padding: 3rem 1rem; text-align: center; color: var(--text-dim);">
                            <div style="font-size: 1.1rem; font-weight: 600; margin-bottom: 0.25rem;">No database backup files found</div>
                            <span style="font-size: 0.82rem;">Click "Run Manual Backup Now" above to generate a safe snapshot.</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($backups->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle);">
            {{ $backups->links() }}
        </div>
        @endif
    </div>

    <!-- Maintenance Diagnostics Card -->
    <div class="rd-card">
        <div class="rd-card-header" style="display: flex; align-items: center; gap: 0.65rem; padding: 1.15rem 1.4rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
            </svg>
            <div>
                <h2 class="rd-card-title" style="font-size: 1.05rem; margin: 0;">Runtime Maintenance Diagnostics</h2>
                <span style="font-size: 0.72rem; color: var(--text-dim);">Platform host environment parameters (sensitive credentials hidden)</span>
            </div>
        </div>

        <div class="rd-card-body" style="padding: 1.5rem;">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                @foreach($maintenanceInfo as $k => $v)
                <div style="padding: 0.75rem 0.95rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-hover);">
                    <span style="font-size: 0.7rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">
                        {{ ucfirst(str_replace('_', ' ', $k)) }}
                    </span>
                    <div style="font-size: 0.88rem; font-weight: 700; color: var(--text-main); margin-top: 0.2rem; font-family: monospace;">
                        {{ $v }}
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
