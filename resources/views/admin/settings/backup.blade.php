@extends('layouts.app')

@section('title', __('settings.backup_title'))

@section('content')
{{-- ===== PAGE HEADER ===== --}}
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(185, 28, 28, 0.35)); border-color: rgba(239, 68, 68, 0.35);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #f87171;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 2.5v4.375m-16.5-4.375v4.375" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title">{{ __('settings.backup_management') }}</h1>
            <p class="rd-page-subtitle">{{ __('settings.backup_subtitle') }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <button type="button" class="rd-btn rd-btn-secondary" onclick="document.getElementById('uploadBackupModal').style.display='flex'" id="upload-backup-modal-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
            </svg>
            <span>{{ __('settings.upload_snapshot') }}</span>
        </button>
        <form action="{{ route('admin.settings.backup.run') }}" method="POST" id="create-backup-form" style="margin:0;">
            @csrf
            <button type="submit" class="rd-btn rd-btn-primary" {{ !$isConfigured ? 'disabled' : '' }} id="create-backup-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 2.5v4.375m-16.5-4.375v4.375" />
                </svg>
                <span>{{ __('settings.create_backup_now') }}</span>
            </button>
        </form>
    </div>
</div>

{{-- Storage Status Alert --}}
@if(!$isConfigured)
    <div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.75rem;">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="24" height="24" style="color:#f87171;flex-shrink:0;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
        </svg>
        <div>
            <div style="font-weight:700;color:#f87171;margin-bottom:.2rem;">Backup storage not configured</div>
            <div style="font-size:.85rem;color:var(--text-muted);">The local storage directory at <code style="font-family:var(--font-mono);font-size:.82rem;">storage/app/backups</code> is not writable by the server process. Please check filesystem permissions.</div>
        </div>
    </div>
@else
    <div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.75rem;">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="24" height="24" style="color:#10b981;flex-shrink:0;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div style="flex:1;">
            <div style="font-weight:700;color:#34d399;margin-bottom:.2rem;">Backup Storage Active &amp; Ready</div>
            <div style="font-size:.85rem;color:var(--text-muted);">Storage: <code style="font-family:var(--font-mono);font-size:.82rem;">storage/app/backups (Secure Local Storage)</code> &bull; Driver: <code style="font-family:var(--font-mono);font-size:.82rem;">{{ config('database.default') }}</code></div>
        </div>
        <div>
            <span class="rd-badge badge-success" style="font-size:.8rem;">Storage Ready</span>
        </div>
    </div>
@endif

<div class="rd-grid-responsive rd-grid-backup" style="gap:1.5rem;margin-bottom:1.5rem;align-items:start;">
    {{-- Left Column: Policy & Quick Upload --}}
    <div style="display:flex;flex-direction:column;gap:1.5rem;align-self:start;">
        {{-- Backup Policy Settings Form --}}
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                    </svg>
                    Backup Policy & Schedule
                </h3>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.settings.backup.update') }}" method="POST" id="backup-settings-form">
                    @csrf
                    <div class="form-group" style="margin-bottom:1.25rem;">
                        <label class="form-label" for="backup_enabled">Automated Scheduled Backups</label>
                        <select name="backup_enabled" id="backup_enabled" class="form-control">
                            <option value="1" {{ $settings['backup_enabled'] ? 'selected' : '' }}>Enabled (Daily at 02:00 AM)</option>
                            <option value="0" {{ !$settings['backup_enabled'] ? 'selected' : '' }}>Disabled</option>
                        </select>
                        <span style="font-size:.78rem;color:var(--text-dim);">Executed automatically by the background system scheduler.</span>
                    </div>

                    <div class="form-group" style="margin-bottom:1.25rem;">
                        <label class="form-label" for="backup_frequency">Backup Frequency</label>
                        <select name="backup_frequency" id="backup_frequency" class="form-control">
                            <option value="daily" {{ $settings['backup_frequency'] === 'daily' ? 'selected' : '' }}>Daily</option>
                            <option value="weekly" {{ $settings['backup_frequency'] === 'weekly' ? 'selected' : '' }}>Weekly</option>
                            <option value="monthly" {{ $settings['backup_frequency'] === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom:1.5rem;">
                        <label class="form-label" for="backup_retention_days">Retention Period (Days)</label>
                        <input type="number" name="backup_retention_days" id="backup_retention_days" class="form-control" value="{{ $settings['backup_retention_days'] }}" min="1" max="365" required>
                        <span style="font-size:.78rem;color:var(--text-dim);">Snapshots older than this period are automatically cleaned up.</span>
                    </div>

                    <button type="submit" class="rd-btn rd-btn-primary" style="width:100%;" id="save-backup-config-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Save Policy Configuration
                    </button>
                </form>
            </div>
        </div>

        {{-- Security Best Practices Notice --}}
        <div class="card backup-info-card">
            <div class="card-body" style="padding:1.25rem;">
                <div style="font-weight:700;color:var(--text-main);font-size:.9rem;margin-bottom:.5rem;display:flex;align-items:center;gap:.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16" style="color:var(--primary);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                    </svg>
                    Disaster Recovery & Protection
                </div>
                <ul style="font-size:.8rem;color:var(--text-muted);margin:0;padding-left:1.25rem;line-height:1.5;">
                    <li>Restore operations automatically archive a safety snapshot prior to replacement.</li>
                    <li>Files are verified against executable code injection and directory traversal.</li>
                    <li>Database credentials are never exposed in UI views or client payloads.</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Right Column: Existing Backup Snapshots --}}
    <div class="card">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
            <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z" />
                </svg>
                Available Database Backups
            </h3>
            <span class="rd-badge badge-neutral" id="backup-count-badge">{{ $backups->total() }} File(s)</span>
        </div>
        <div class="rd-table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Snapshot Filename</th>
                        <th>Size</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($backups as $b)
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:.5rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15" style="color:var(--primary);flex-shrink:0;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 2.5v4.375m-16.5-4.375v4.375" />
                                    </svg>
                                    <span style="font-family:var(--font-mono);font-size:.82rem;font-weight:600;color:var(--text-main);word-break:break-all;">{{ $b['filename'] }}</span>
                                </div>
                            </td>
                            <td>
                                <span style="font-family:var(--font-mono);font-size:.82rem;color:var(--text-muted);">{{ $b['size_formatted'] }}</span>
                            </td>
                            <td>
                                @if(($b['status'] ?? '') === 'Healthy')
                                    <span class="rd-badge badge-success" style="font-size:.72rem;">Healthy</span>
                                @elseif(($b['status'] ?? '') === 'Suspicious')
                                    <span class="rd-badge badge-warning" style="font-size:.72rem;">Suspicious</span>
                                @elseif(in_array($b['status'] ?? '', ['Corrupt', 'Empty', 'Invalid', 'Missing'], true))
                                    <span class="rd-badge badge-danger" style="font-size:.72rem;">{{ $b['status'] }}</span>
                                @else
                                    <span class="rd-badge badge-warning" style="font-size:.72rem;">{{ $b['status'] ?? 'Available' }}</span>
                                @endif
                            </td>
                            <td>
                                <span style="font-size:.82rem;color:var(--text-muted);white-space:nowrap;">{{ $b['created_at_formatted'] }}</span>
                            </td>
                            <td style="text-align:right;">
                                <div style="display:flex;justify-content:flex-end;gap:.35rem;flex-wrap:nowrap;">
                                    {{-- Download --}}
                                    <a href="{{ route('admin.settings.backup.download', $b['filename']) }}" class="rd-btn" style="padding:.3rem .6rem;font-size:.75rem;" title="Secure Download" id="download-{{ str_replace(['.', '-', '_'], '', $b['filename']) }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        Download
                                    </a>

                                    {{-- Restore Trigger Button --}}
                                    @if($b['is_valid'] ?? false)
                                        <button type="button" class="rd-btn" style="padding:.3rem .6rem;font-size:.75rem;background:rgba(245,158,11,.1);color:#fbbf24;border:1px solid rgba(245,158,11,.25);" title="Restore this snapshot" onclick="openRestoreModal('{{ $b['filename'] }}', '{{ $b['size_formatted'] }}')" id="restore-btn-{{ str_replace(['.', '-', '_'], '', $b['filename']) }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                            </svg>
                                            Restore
                                        </button>
                                    @else
                                        <button type="button" class="rd-btn" style="padding:.3rem .6rem;font-size:.75rem;background:rgba(100,116,139,.1);color:var(--text-dim);border:1px solid rgba(100,116,139,.2);cursor:not-allowed;" title="Cannot restore an invalid or suspicious backup" disabled id="restore-btn-{{ str_replace(['.', '-', '_'], '', $b['filename']) }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                            </svg>
                                            Restore
                                        </button>
                                    @endif

                                    {{-- Delete --}}
                                    <form action="{{ route('admin.settings.backup.destroy', $b['filename']) }}" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this database backup snapshot?');" class="d-inline" id="delete-backup-{{ str_replace(['.', '-', '_'], '', $b['filename']) }}-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rd-btn" style="padding:.3rem .6rem;font-size:.75rem;background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.25);" title="Delete Snapshot" id="delete-btn-{{ str_replace(['.', '-', '_'], '', $b['filename']) }}">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;padding:3rem 1.5rem;color:var(--text-muted);">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="36" height="36" style="margin:0 auto 0.75rem;display:block;opacity:.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 2.5v4.375m-16.5-4.375v4.375" />
                                </svg>
                                No database backup files found. Click "Create Backup Now" or "Upload Snapshot" to archive a database state.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($backups->hasPages())
            <div class="card-footer" style="padding:.85rem 1.25rem;">
                {{ $backups->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
</div>

{{-- ===== MODAL: RESTORE CONFIRMATION ===== --}}
<div id="restoreBackupModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.75);backdrop-filter:blur(8px);z-index:9999;align-items:center;justify-content:center;padding:1.5rem;">
    <div style="background:var(--bg-surface);border:1px solid rgba(245,158,11,.3);border-radius:16px;max-width:520px;width:100%;box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);overflow:hidden;">
        <div style="padding:1.25rem 1.5rem;border-bottom:1px solid var(--border-color);display:flex;align-items:center;justify-content:space-between;background:rgba(245,158,11,.08);">
            <div style="display:flex;align-items:center;gap:.65rem;">
                <div style="width:34px;height:34px;border-radius:10px;background:rgba(245,158,11,.2);border:1px solid rgba(245,158,11,.3);display:flex;align-items:center;justify-content:center;color:#fbbf24;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
                <div>
                    <h3 style="margin:0;font-size:1.1rem;font-weight:700;color:var(--text-main);">Confirm Database Restore</h3>
                    <p style="margin:0;font-size:.78rem;color:var(--text-muted);">Disaster recovery point-in-time restoration</p>
                </div>
            </div>
            <button type="button" class="rd-btn rd-btn-outline" style="padding:.25rem .55rem;" onclick="closeRestoreModal()">✕</button>
        </div>
        <form id="restoreBackupForm" method="POST" action="" style="margin:0;">
            @csrf
            <div style="padding:1.5rem;">
                <div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);border-radius:10px;padding:1rem;margin-bottom:1.25rem;">
                    <div style="font-weight:700;color:#f87171;font-size:.85rem;margin-bottom:.35rem;">CRITICAL WARNING: DESTRUCTIVE ACTION</div>
                    <p style="font-size:.8rem;color:var(--text-muted);margin:0;line-height:1.45;">
                        Restoring will overwrite current system database records with the contents of this snapshot.
                        Any data recorded after this snapshot was created will be replaced.
                    </p>
                </div>

                <div style="background:var(--bg-subtle);border-radius:10px;padding:.85rem 1rem;margin-bottom:1.25rem;">
                    <div style="font-size:.75rem;color:var(--text-dim);margin-bottom:.2rem;">TARGET SNAPSHOT FILE</div>
                    <div id="modalTargetFilename" style="font-family:var(--font-mono);font-size:.85rem;font-weight:700;color:var(--text-main);word-break:break-all;">-</div>
                    <div id="modalTargetSize" style="font-family:var(--font-mono);font-size:.78rem;color:var(--text-muted);margin-top:.2rem;">-</div>
                </div>

                <div style="margin-bottom:1.25rem;">
                    <label style="display:flex;align-items:flex-start;gap:.6rem;cursor:pointer;font-size:.82rem;color:var(--text-main);">
                        <input type="checkbox" name="confirm_restore_checkbox" id="confirmRestoreCheckbox" value="1" style="margin-top:.2rem;" onchange="checkRestoreReady()">
                        <span>I understand that this action replaces active database records and cannot be cancelled once started.</span>
                    </label>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label" for="confirmRestoreInput" style="font-size:.8rem;">Type <strong style="color:#fbbf24;">RESTORE</strong> below to confirm:</label>
                    <input type="text" name="confirm_restore" id="confirmRestoreInput" class="form-control" placeholder="RESTORE" autocomplete="off" oninput="checkRestoreReady()">
                </div>
            </div>
            <div style="padding:1rem 1.5rem;background:var(--bg-subtle);border-top:1px solid var(--border-color);display:flex;justify-content:flex-end;gap:.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeRestoreModal()">Cancel</button>
                <button type="submit" class="rd-btn" style="background:#dc2626;color:#ffffff;border:none;" id="executeRestoreBtn" disabled>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    Confirm & Restore Database
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL: UPLOAD BACKUP SNAPSHOT ===== --}}
<div id="uploadBackupModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.75);backdrop-filter:blur(8px);z-index:9999;align-items:center;justify-content:center;padding:1.5rem;">
    <div style="background:var(--bg-surface);border:1px solid var(--border-color);border-radius:16px;max-width:480px;width:100%;box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);overflow:hidden;">
        <div style="padding:1.25rem 1.5rem;border-bottom:1px solid var(--border-color);display:flex;align-items:center;justify-content:space-between;">
            <div style="display:flex;align-items:center;gap:.65rem;">
                <div style="width:34px;height:34px;border-radius:10px;background:rgba(59,130,246,.2);border:1px solid rgba(59,130,246,.3);display:flex;align-items:center;justify-content:center;color:#60a5fa;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                </div>
                <div>
                    <h3 style="margin:0;font-size:1.1rem;font-weight:700;color:var(--text-main);">Upload Database Backup</h3>
                    <p style="margin:0;font-size:.78rem;color:var(--text-muted);">Import a previously exported .sqlite, .db, or .sql snapshot</p>
                </div>
            </div>
            <button type="button" class="rd-btn rd-btn-outline" style="padding:.25rem .55rem;" onclick="document.getElementById('uploadBackupModal').style.display='none'">✕</button>
        </div>
        <form action="{{ route('admin.settings.backup.upload') }}" method="POST" enctype="multipart/form-data" style="margin:0;">
            @csrf
            <div style="padding:1.5rem;">
                <div class="form-group" style="margin-bottom:1.25rem;">
                    <label class="form-label" for="backup_file">Select Backup File</label>
                    <input type="file" name="backup_file" id="backup_file" class="form-control" accept=".sqlite,.db,.sql" required>
                    <span style="font-size:.78rem;color:var(--text-dim);">Supported formats: .sqlite, .db, .sql &bull; Max size: 50 MB</span>
                </div>
                <div style="font-size:.8rem;color:var(--text-muted);background:var(--bg-subtle);padding:.75rem;border-radius:8px;">
                    Uploaded files are checked for security signatures before being safely stored in the backup repository.
                </div>
            </div>
            <div style="padding:1rem 1.5rem;background:var(--bg-subtle);border-top:1px solid var(--border-color);display:flex;justify-content:flex-end;gap:.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="document.getElementById('uploadBackupModal').style.display='none'">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary" id="upload-backup-submit-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    Upload & Verify
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRestoreModal(filename, size) {
        document.getElementById('modalTargetFilename').textContent = filename;
        document.getElementById('modalTargetSize').textContent = 'Size: ' + size;
        document.getElementById('restoreBackupForm').action = "{{ url('/admin/settings/backup/restore') }}/" + encodeURIComponent(filename);
        document.getElementById('confirmRestoreCheckbox').checked = false;
        document.getElementById('confirmRestoreInput').value = '';
        document.getElementById('executeRestoreBtn').disabled = true;
        document.getElementById('restoreBackupModal').style.display = 'flex';
    }

    function closeRestoreModal() {
        document.getElementById('restoreBackupModal').style.display = 'none';
    }

    function checkRestoreReady() {
        const checkbox = document.getElementById('confirmRestoreCheckbox').checked;
        const text = document.getElementById('confirmRestoreInput').value.trim().toUpperCase();
        const btn = document.getElementById('executeRestoreBtn');
        
        // Either checkbox checked OR text is 'RESTORE'
        if (checkbox || text === 'RESTORE') {
            btn.disabled = false;
        } else {
            btn.disabled = true;
        }
    }
</script>
@endsection
