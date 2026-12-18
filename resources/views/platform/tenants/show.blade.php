@extends('layouts.platform')

@section('title', $tenant->name . ' - ISP Tenant Control Panel')
@section('page_title', 'ISP Details: ' . $tenant->name)

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Top Header Banner -->
    <div class="rd-card" style="border-color: rgba(99, 102, 241, 0.3); background: rgba(99, 102, 241, 0.04);">
        <div class="rd-card-body" style="padding: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.25rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <a href="{{ route('platform.tenants.index') }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="width: 36px; height: 36px; padding: 0; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </a>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.25rem;">
                        <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin: 0;">{{ $tenant->name }}</h1>
                        @if($tenant->isActive())
                            <span class="rd-badge badge-success">Active</span>
                        @elseif($tenant->isSuspended())
                            <span class="rd-badge badge-warning">Suspended</span>
                        @elseif($tenant->isPending())
                            <span class="rd-badge badge-neutral">Pending</span>
                        @else
                            <span class="rd-badge badge-danger">Expired</span>
                        @endif

                        @if($tenant->isLifetime())
                            <span class="rd-badge badge-info" style="background: rgba(168, 85, 247, 0.15); color: #c084fc;">Lifetime License</span>
                        @endif
                    </div>
                    <div style="font-size: 0.8rem; color: var(--text-dim);">
                        UUID: <code style="font-size: 0.75rem; color: var(--text-main);">{{ $tenant->uuid }}</code> &bull;
                        Slug: <code style="font-size: 0.75rem; color: var(--primary-light);">{{ $tenant->slug }}</code> &bull;
                        Provisioned: <strong>{{ $tenant->created_at->format('d M, Y') }}</strong>
                    </div>
                </div>
            </div>

            <!-- Actions Header -->
            <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                <a href="{{ route('platform.tenants.edit', $tenant) }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                    Edit ISP
                </a>

                @if($tenant->isActive())
                    <form action="{{ route('platform.tenants.suspend', $tenant) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Suspend {{ $tenant->name }}? Operational SaaS access will be blocked immediately.');">
                        @csrf
                        <button type="submit" class="rd-btn rd-btn-sm" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3);">
                            Suspend Tenant
                        </button>
                    </form>
                @else
                    <form action="{{ route('platform.tenants.activate', $tenant) }}" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" class="rd-btn rd-btn-sm" style="background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3);">
                            Activate Tenant
                        </button>
                    </form>
                @endif

                <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="document.getElementById('quickRenewModal').style.display='flex';">
                    + Renew / Extend Subscription
                </button>
            </div>
        </div>
    </div>

    <!-- Credential Confirmation Banner if just provisioned -->
    @if(session('owner_credentials'))
    <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35); border-radius: var(--radius-md); padding: 1.25rem 1.5rem; display: flex; flex-direction: column; gap: 0.75rem;">
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <div style="font-weight: 700; color: #10b981; font-size: 1rem;">
                ✓ New ISP Owner Provisioned Successfully
            </div>
            <span style="font-size: 0.75rem; color: var(--text-dim);">One-time display. Provide credentials securely to ISP Owner.</span>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; background: rgba(0,0,0,0.25); padding: 0.85rem; border-radius: var(--radius-sm);">
            <div>
                <span style="font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase;">Owner Name</span>
                <div style="font-weight: 700; color: var(--text-main);">{{ session('owner_credentials.name') }}</div>
            </div>
            <div>
                <span style="font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase;">Login Email</span>
                <div style="font-weight: 700; color: #38bdf8; font-family: monospace;">{{ session('owner_credentials.email') }}</div>
            </div>
            <div>
                <span style="font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase;">Temporary Password</span>
                <div style="font-weight: 700; color: #fbbf24; font-family: monospace;">{{ session('owner_credentials.password') }}</div>
            </div>
        </div>
    </div>
    @endif

    <!-- Operational Oversight Metrics Ribbon (Strictly Tenant-Specific, Zero Raw Passwords) -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem;">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 700; margin-bottom: 0.75rem;">
                Tenant Operational Oversight (Real Counts &bull; Protected Credentials)
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1.25rem;">
                <div>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">Total Customers</span>
                    <div style="font-size: 1.4rem; font-weight: 800; color: var(--text-main); margin-top: 0.15rem;">
                        {{ $operationalCounts['total_customers'] }}
                    </div>
                </div>
                <div>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">Active Customers</span>
                    <div style="font-size: 1.4rem; font-weight: 800; color: #10b981; margin-top: 0.15rem;">
                        {{ $operationalCounts['active_customers'] }}
                    </div>
                </div>
                <div>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">ISP Staff Accounts</span>
                    <div style="font-size: 1.4rem; font-weight: 800; color: var(--primary-light); margin-top: 0.15rem;">
                        {{ $operationalCounts['staff'] }}
                    </div>
                </div>
                <div>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">MikroTik Routers</span>
                    <div style="font-size: 1.4rem; font-weight: 800; color: #06b6d4; margin-top: 0.15rem;">
                        {{ $operationalCounts['routers'] }}
                    </div>
                </div>
                <div>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">OLTs Configured</span>
                    <div style="font-size: 1.4rem; font-weight: 800; color: #c084fc; margin-top: 0.15rem;">
                        {{ $operationalCounts['olts'] }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Grid: Left (Company & Owner & Onboarding) / Right (Subscription & Rental Ledger) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.5rem;">
        <!-- Left Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Section 1: Overview & Company Info -->
            <div class="rd-card">
                <div class="rd-card-header">
                    <div class="rd-card-title">ISP Company Information & Contact</div>
                </div>
                <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.85rem;">
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-dim);">ISP Name:</span>
                        <strong style="color: var(--text-main);">{{ $tenant->name }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-dim);">Subdomain / Slug:</span>
                        <code style="color: var(--primary-light);">{{ $tenant->slug }}</code>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-dim);">Owner / Lead:</span>
                        <strong style="color: var(--text-main);">{{ $owner?->name ?? ($tenant->owner_name ?? '—') }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-dim);">Official Email:</span>
                        <span style="color: var(--text-main);">{{ $tenant->email ?? '—' }}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-dim);">Official Phone:</span>
                        <span style="color: var(--text-main);">{{ $tenant->phone ?? '—' }}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-dim);">Headquarters Address:</span>
                        <span style="color: var(--text-main); text-align: right; max-width: 250px;">{{ $tenant->address ?? '—' }}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-dim);">Timezone & Currency:</span>
                        <span style="color: var(--text-main);">{{ $tenant->timezone }} &bull; {{ $tenant->currency }}</span>
                    </div>
                    @if($tenant->notes)
                    <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                        <span style="color: var(--text-dim); font-size: 0.75rem;">Internal Platform Notes:</span>
                        <div style="padding: 0.65rem; border-radius: var(--radius-sm); background: rgba(255,255,255,0.03); color: var(--text-muted); font-size: 0.8rem;">
                            {{ $tenant->notes }}
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Section 2: Owner Management -->
            <div class="rd-card" id="owner">
                <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
                    <div class="rd-card-title">Primary ISP Owner Account</div>
                    @if($owner)
                        <span class="rd-badge {{ $owner->status === 'active' ? 'badge-success' : 'badge-warning' }}">
                            {{ ucfirst($owner->status) }}
                        </span>
                    @endif
                </div>
                <div class="rd-card-body" style="padding: 1.25rem 1.5rem;">
                    @if($owner)
                    <!-- 1. Dedicated ISP Owner Login Access Card -->
                    <div class="isp-login-access-card" style="background: var(--bg-surface-elevated, rgba(99, 102, 241, 0.05)); border: 1px solid rgba(99, 102, 241, 0.25); border-radius: var(--radius-md); padding: 1.15rem 1.25rem; margin-bottom: 1.35rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.55rem;">
                                <div style="width: 30px; height: 30px; border-radius: 8px; background: rgba(99, 102, 241, 0.15); color: var(--primary-light); display: flex; align-items: center; justify-content: center;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                    </svg>
                                </div>
                                <div>
                                    <span style="font-size: 0.9rem; font-weight: 700; color: var(--text-main); display: block;">ISP Owner Login Access</span>
                                    <span style="font-size: 0.72rem; color: var(--text-dim);">Authorized tenant administrator portal access</span>
                                </div>
                            </div>
                            <span class="rd-badge {{ $owner->status === 'active' ? 'badge-success' : 'badge-warning' }}" style="font-size: 0.72rem;">
                                {{ ucfirst($owner->status) }}
                            </span>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; font-size: 0.82rem; margin-bottom: 0.85rem;">
                            <!-- ISP Company Name -->
                            <div style="background: rgba(0, 0, 0, 0.12); padding: 0.6rem 0.85rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
                                <span style="font-size: 0.68rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.04em; display: block; margin-bottom: 0.2rem;">ISP Company</span>
                                <strong style="color: var(--text-main); font-size: 0.88rem;">{{ $tenant->name }}</strong>
                            </div>

                            <!-- Login Username with Copy Button -->
                            <div style="background: rgba(0, 0, 0, 0.12); padding: 0.6rem 0.85rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                                <div style="min-width: 0;">
                                    <span style="font-size: 0.68rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.04em; display: block; margin-bottom: 0.2rem;">Login Username</span>
                                    <code id="card-owner-username-display" style="font-family: var(--font-mono); font-weight: 700; color: #38bdf8; font-size: 0.88rem; word-break: break-all;">{{ $owner->username }}</code>
                                </div>
                                <button type="button" class="rd-btn rd-btn-secondary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.72rem; flex-shrink: 0;" onclick="copyToClipboard('{{ $owner->username }}', this, 'Copied!')" title="Copy Username">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                    <span>Copy</span>
                                </button>
                            </div>

                            <!-- Login URL with Copy Button -->
                            <div style="background: rgba(0, 0, 0, 0.12); padding: 0.6rem 0.85rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                                <div style="min-width: 0;">
                                    <span style="font-size: 0.68rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.04em; display: block; margin-bottom: 0.2rem;">Login URL</span>
                                    <span style="font-family: var(--font-mono); font-weight: 600; color: var(--text-main); font-size: 0.85rem;" title="{{ url('/login') }}">/login</span>
                                </div>
                                <button type="button" class="rd-btn rd-btn-secondary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.72rem; flex-shrink: 0;" onclick="copyToClipboard('{{ url('/login') }}', this, 'Copied!')" title="Copy Login URL">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                    <span>Copy URL</span>
                                </button>
                            </div>
                        </div>

                        <!-- Card Action: Reset / Set New Password -->
                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.65rem; padding-top: 0.35rem; border-top: 1px solid rgba(255, 255, 255, 0.06);">
                            <span style="font-size: 0.72rem; color: var(--text-dim);">
                                Existing password hashes are safely secured. Set a new password or generate a strong key below.
                            </span>
                            <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="openResetPasswordModal();" style="padding: 0.35rem 0.85rem; font-size: 0.78rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                                <span>Reset / Set New Password</span>
                            </button>
                        </div>
                    </div>

                    <!-- 2. Edit Owner Form -->
                    <form action="{{ route('platform.tenants.owner.update', $tenant) }}" method="POST" style="margin-bottom: 1.25rem;">
                        @csrf
                        @method('PUT')
                        <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                                <div>
                                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.2rem; display: block; font-size: 0.8rem;">Owner Name *</label>
                                    <input type="text" name="name" class="rd-input" value="{{ old('name', $owner->name) }}" required>
                                </div>
                                <div>
                                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.2rem; display: block; font-size: 0.8rem;">Username *</label>
                                    <div style="display: flex; gap: 0.4rem;">
                                        <input type="text" name="username" id="owner-form-username-input" class="rd-input" value="{{ old('username', $owner->username) }}" required style="flex: 1;">
                                        <button type="button" class="rd-btn rd-btn-secondary rd-btn-sm" onclick="copyToClipboard('{{ $owner->username }}', this, 'Copied!')" title="Copy Username" style="padding: 0 0.65rem; flex-shrink: 0;">
                                            Copy
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                                <div>
                                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.2rem; display: block; font-size: 0.8rem;">Email Address (Optional)</label>
                                    <input type="email" name="email" class="rd-input" value="{{ old('email', $owner->email) }}">
                                </div>
                                <div>
                                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.2rem; display: block; font-size: 0.8rem;">Phone Number</label>
                                    <input type="text" name="phone" class="rd-input" value="{{ old('phone', $owner->phone) }}">
                                </div>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.35rem;">
                                <button type="submit" class="rd-btn rd-btn-secondary rd-btn-sm">
                                    Update Owner Details
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Account Controls: Status Toggle & Secure Password Reset -->
                    <div style="padding-top: 1rem; border-top: 1px solid var(--border-subtle); display: flex; flex-direction: column; gap: 0.85rem;">
                        <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-main);">Security Controls</div>
                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <form action="{{ route('platform.tenants.owner.toggle-status', $tenant) }}" method="POST" style="margin: 0;">
                                @csrf
                                <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem;">
                                    {{ $owner->status === 'active' ? 'Deactivate Owner Account' : 'Activate Owner Account' }}
                                </button>
                            </form>
                            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="openResetPasswordModal();" style="font-size: 0.75rem;">
                                🔑 Reset Owner Password
                            </button>
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-dim);">
                            Note: The current password hash is never exposed. When reset, a new password is typed and securely hashed on the server.
                        </div>
                    </div>
                    @else
                    <div style="padding: 1.5rem; text-align: center; color: var(--text-dim); font-size: 0.85rem;">
                        No owner account is currently linked to this tenant.
                    </div>
                    @endif
                </div>
            </div>

            <!-- Section 3: Onboarding & Branding State -->
            <div class="rd-card" id="onboarding">
                <div class="rd-card-header">
                    <div class="rd-card-title">Onboarding & Tenant Branding</div>
                </div>
                <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.85rem;">
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-dim);">Onboarding Status:</span>
                        @if($tenant->isOnboardingCompleted())
                            <span class="rd-badge badge-success">Completed ({{ $tenant->onboarding_completed_at->format('d M, Y') }})</span>
                        @else
                            <span class="rd-badge badge-warning">In Progress (Step {{ $tenant->onboarding_step ?? 1 }}/4)</span>
                        @endif
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-dim);">Custom Logo:</span>
                        <span style="color: var(--text-main); font-family: monospace; font-size: 0.8rem;">
                            {{ $tenant->logo_path ?? 'Default application branding' }}
                        </span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-dim);">Custom Favicon:</span>
                        <span style="color: var(--text-main); font-family: monospace; font-size: 0.8rem;">
                            {{ $tenant->favicon_path ?? 'Default application favicon' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Section 4: Commercial SaaS Subscription Fleet -->
            <div class="rd-card" id="subscription">
                <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
                    <div class="rd-card-title">Commercial Subscription Status</div>
                    @if($currentSubscription)
                        <span class="rd-badge {{ $currentSubscription->status === 'active' ? 'badge-success' : ($currentSubscription->status === 'expired' ? 'badge-danger' : 'badge-warning') }}">
                            {{ ucfirst($currentSubscription->status) }}
                        </span>
                    @else
                        <span class="rd-badge badge-neutral">No Active Sub</span>
                    @endif
                </div>
                <div class="rd-card-body" style="padding: 1.25rem 1.5rem;">
                    @if($currentSubscription)
                    <div style="display: flex; flex-direction: column; gap: 0.65rem; font-size: 0.85rem;">
                        <div style="display: flex; justify-content: space-between; padding-bottom: 0.4rem; border-bottom: 1px solid var(--border-subtle);">
                            <span style="color: var(--text-dim);">Plan / Template:</span>
                            <strong style="color: var(--text-main);">{{ $currentSubscription->plan_name ?? 'Custom Plan' }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-bottom: 0.4rem; border-bottom: 1px solid var(--border-subtle);">
                            <span style="color: var(--text-dim);">Duration:</span>
                            <span style="color: var(--text-main); font-weight: 600;">
                                @if($currentSubscription->isLifetime())
                                    <span style="color: #c084fc; font-weight: 700;">Lifetime Access</span>
                                @else
                                    {{ $currentSubscription->duration_value }} {{ $currentSubscription->duration_type }}
                                @endif
                            </span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-bottom: 0.4rem; border-bottom: 1px solid var(--border-subtle);">
                            <span style="color: var(--text-dim);">Start Date:</span>
                            <span style="color: var(--text-main);">{{ $currentSubscription->starts_at ? $currentSubscription->starts_at->format('d M, Y') : '—' }}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-bottom: 0.4rem; border-bottom: 1px solid var(--border-subtle);">
                            <span style="color: var(--text-dim);">Expiry Date:</span>
                            <span style="color: var(--text-main); font-weight: 700;">
                                @if($currentSubscription->isLifetime())
                                    <span style="color: #c084fc;">Perpetual (No Expiry)</span>
                                @else
                                    {{ $currentSubscription->expires_at ? $currentSubscription->expires_at->format('d M, Y') : '—' }}
                                @endif
                            </span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-bottom: 0.4rem; border-bottom: 1px solid var(--border-subtle);">
                            <span style="color: var(--text-dim);">Remaining Days:</span>
                            <span>
                                @if($currentSubscription->isLifetime())
                                    <span style="color: #c084fc; font-weight: 700;">Unlimited</span>
                                @else
                                    @php $rem = $currentSubscription->remainingDays(); @endphp
                                    @if($rem === null)
                                        —
                                    @elseif($rem <= 0)
                                        <span class="rd-badge badge-danger">Expired</span>
                                    @elseif($rem <= 15)
                                        <span class="rd-badge badge-warning">{{ $rem }} days left</span>
                                    @else
                                        <span class="rd-badge badge-success">{{ $rem }} days left</span>
                                    @endif
                                @endif
                            </span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-bottom: 0.4rem; border-bottom: 1px solid var(--border-subtle);">
                            <span style="color: var(--text-dim);">Rental Amount:</span>
                            <strong style="color: #10b981; font-size: 0.95rem;">
                                ৳{{ number_format($currentSubscription->amount, 2) }}
                            </strong>
                        </div>
                    </div>

                    <!-- Subscription Quick Controls -->
                    <div style="margin-top: 1rem; padding-top: 0.85rem; border-top: 1px solid var(--border-subtle); display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="document.getElementById('quickRenewModal').style.display='flex';">
                            Renew / Extend
                        </button>

                        @if(!$currentSubscription->isLifetime())
                        <form action="{{ route('platform.subscriptions.lifetime', $currentSubscription) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Convert subscription to perpetual Lifetime Access? Automatic expiry will be disabled.');">
                            @csrf
                            <button type="submit" class="rd-btn rd-btn-sm" style="background: rgba(168, 85, 247, 0.15); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.3);">
                                Convert to Lifetime
                            </button>
                        </form>
                        @endif

                        @if($currentSubscription->status === 'active')
                        <form action="{{ route('platform.subscriptions.suspend', $currentSubscription) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Suspend subscription?');">
                            @csrf
                            <button type="submit" class="rd-btn rd-btn-sm" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3);">
                                Suspend Sub
                            </button>
                        </form>
                        @elseif($currentSubscription->status === 'suspended')
                        <form action="{{ route('platform.subscriptions.resume', $currentSubscription) }}" method="POST" style="margin: 0;">
                            @csrf
                            <button type="submit" class="rd-btn rd-btn-sm" style="background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3);">
                                Resume Sub
                            </button>
                        </form>
                        @endif

                        <a href="{{ route('platform.subscriptions.show', $currentSubscription) }}" class="rd-btn rd-btn-outline rd-btn-sm">
                            Inspect Sub Details &rarr;
                        </a>
                    </div>
                    @else
                    <div style="padding: 1.5rem; text-align: center; color: var(--text-dim); font-size: 0.85rem;">
                        No subscription record active for this tenant.
                        <div style="margin-top: 0.75rem;">
                            <a href="{{ route('platform.subscriptions.create', ['tenant_id' => $tenant->id]) }}" class="rd-btn rd-btn-primary rd-btn-sm">
                                + Assign Initial Subscription
                            </a>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Section 5: Rental Payments Ledger for this Tenant -->
            <div class="rd-card" id="payments">
                <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
                    <div class="rd-card-title">SaaS Rental Payments (Collections)</div>
                    <button type="button" class="rd-btn rd-btn-secondary rd-btn-sm" onclick="document.getElementById('recordPaymentModal').style.display='flex';">
                        + Record Payment
                    </button>
                </div>
                <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
                    <table class="rd-table" style="width: 100%;">
                        <thead>
                            <tr>
                                <th style="padding: 0.75rem 1rem;">Date</th>
                                <th style="padding: 0.75rem 1rem;">Amount</th>
                                <th style="padding: 0.75rem 1rem;">Method</th>
                                <th style="padding: 0.75rem 1rem;">Reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $p)
                            <tr>
                                <td style="padding: 0.75rem 1rem; font-size: 0.8rem; color: var(--text-main);">
                                    {{ \Carbon\Carbon::parse($p->payment_date)->format('d M, Y') }}
                                </td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.85rem; font-weight: 700; color: #10b981;">
                                    ৳{{ number_format($p->amount, 2) }}
                                </td>
                                <td style="padding: 0.75rem 1rem;">
                                    <span class="rd-badge badge-neutral" style="text-transform: uppercase; font-size: 0.7rem;">
                                        {{ $p->payment_method }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.8rem; color: var(--text-dim); font-family: monospace;">
                                    {{ $p->transaction_reference ?? '—' }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" style="padding: 1.5rem; text-align: center; color: var(--text-dim); font-size: 0.82rem;">
                                    No SaaS rental payments recorded yet for this tenant.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 6: Subscription Audit History for this Tenant -->
    <div class="rd-card" id="history">
        <div class="rd-card-header">
            <div class="rd-card-title">Subscription Audit History (Immutable)</div>
        </div>
        <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
            <table class="rd-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="padding: 0.75rem 1rem;">Timestamp</th>
                        <th style="padding: 0.75rem 1rem;">Action</th>
                        <th style="padding: 0.75rem 1rem;">Duration</th>
                        <th style="padding: 0.75rem 1rem;">Previous Expiry</th>
                        <th style="padding: 0.75rem 1rem;">New Expiry</th>
                        <th style="padding: 0.75rem 1rem;">Amount</th>
                        <th style="padding: 0.75rem 1rem;">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($histories as $h)
                    @php
                        $actionBadge = match($h->action) {
                            'created', 'activated', 'resumed' => 'badge-success',
                            'renewed', 'extended', 'converted_to_lifetime' => 'badge-info',
                            'suspended' => 'badge-warning',
                            'expired', 'cancelled' => 'badge-danger',
                            default => 'badge-neutral',
                        };
                    @endphp
                    <tr>
                        <td style="padding: 0.75rem 1rem; font-size: 0.8rem; color: var(--text-dim); white-space: nowrap;">
                            {{ $h->created_at->format('d M, Y H:i') }}
                        </td>
                        <td style="padding: 0.75rem 1rem;">
                            <span class="rd-badge {{ $actionBadge }}" style="font-size: 0.72rem;">
                                {{ ucfirst(str_replace('_', ' ', $h->action)) }}
                            </span>
                        </td>
                        <td style="padding: 0.75rem 1rem; font-size: 0.82rem;">
                            {{ $h->duration_type === 'lifetime' ? 'Lifetime' : ($h->duration_value ? "{$h->duration_value} {$h->duration_type}" : '—') }}
                        </td>
                        <td style="padding: 0.75rem 1rem; font-size: 0.8rem; color: var(--text-dim);">
                            {{ $h->previous_expires_at ? $h->previous_expires_at->format('d M, Y') : '—' }}
                        </td>
                        <td style="padding: 0.75rem 1rem; font-size: 0.8rem; font-weight: 600; color: var(--text-main);">
                            {{ $h->new_expires_at ? $h->new_expires_at->format('d M, Y') : ($h->duration_type === 'lifetime' ? 'Perpetual' : '—') }}
                        </td>
                        <td style="padding: 0.75rem 1rem; font-size: 0.82rem; font-weight: 700; color: #10b981;">
                            {{ $h->amount ? '৳' . number_format($h->amount, 2) : '—' }}
                        </td>
                        <td style="padding: 0.75rem 1rem; font-size: 0.8rem; color: var(--text-muted); max-width: 250px;">
                            {{ $h->notes ?? '—' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" style="padding: 1.5rem; text-align: center; color: var(--text-dim); font-size: 0.82rem;">
                            No audit history records found for this tenant.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Quick Renewal / Extension (Phase 3 Engine) -->
<div id="quickRenewModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 100; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="width: 100%; max-width: 540px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);">
        <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
            <div class="rd-card-title">Renew / Extend Subscription: {{ $tenant->name }}</div>
            <button type="button" onclick="document.getElementById('quickRenewModal').style.display='none';" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: var(--text-dim);">&times;</button>
        </div>
        @if($currentSubscription)
        <form action="{{ route('platform.subscriptions.renew', $currentSubscription) }}" method="POST" style="margin: 0;">
            @csrf
            <div class="rd-card-body" style="display: flex; flex-direction: column; gap: 1rem; padding: 1.5rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Duration Type *</label>
                        <select name="duration_type" class="rd-input" required id="modalDurationType">
                            <option value="months">Months (Custom)</option>
                            <option value="years">Years (Custom)</option>
                        </select>
                    </div>
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Duration Value *</label>
                        <input type="number" name="duration_value" class="rd-input" min="1" value="1" required placeholder="e.g. 1, 3, 6, 12, 24">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Start Timeline *</label>
                        <select name="start_mode" class="rd-input" required id="modalStartMode" onchange="toggleCustomStartDate(this.value)">
                            <option value="auto">Auto (Active: Extend / Expired: Now)</option>
                            <option value="now">Immediate (From Now)</option>
                            <option value="custom">Specific Custom Date</option>
                        </select>
                    </div>
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Rental Amount (BDT) *</label>
                        <input type="number" step="0.01" min="0" name="amount" class="rd-input" value="{{ $currentSubscription->amount }}" required>
                    </div>
                </div>

                <div id="modalCustomStartDateDiv" style="display: none;">
                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Custom Start Date</label>
                    <input type="date" name="custom_start_date" class="rd-input" value="{{ date('Y-m-d') }}">
                </div>

                <!-- Record Payment Option -->
                <div style="padding: 0.85rem; border-radius: var(--radius-sm); background: rgba(255,255,255,0.03); border: 1px solid var(--border-subtle);">
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; font-size: 0.85rem; cursor: pointer;">
                        <input type="checkbox" name="record_payment" value="1" id="modalRecordPayment" onchange="togglePaymentInputs(this.checked)">
                        <span>Record SaaS rental payment immediately</span>
                    </label>

                    <div id="modalPaymentFields" style="display: none; margin-top: 0.75rem; display: none; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div>
                            <label class="rd-label" style="font-size: 0.75rem; margin-bottom: 0.2rem; display: block;">Payment Method</label>
                            <select name="payment_method" class="rd-input">
                                <option value="cash">Cash</option>
                                <option value="bkash">bKash</option>
                                <option value="nagad">Nagad</option>
                                <option value="rocket">Rocket</option>
                                <option value="bank">Bank</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="rd-label" style="font-size: 0.75rem; margin-bottom: 0.2rem; display: block;">Transaction Reference</label>
                            <input type="text" name="payment_reference" class="rd-input" placeholder="e.g. TRX12345">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Renewal Notes</label>
                    <textarea name="notes" rows="2" class="rd-input" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="document.getElementById('quickRenewModal').style.display='none';">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Apply Renewal / Extension</button>
            </div>
        </form>
        @else
        <div class="rd-card-body" style="padding: 1.5rem; text-align: center;">
            <p>No active subscription exists to renew. Please assign a new subscription first.</p>
            <a href="{{ route('platform.subscriptions.create', ['tenant_id' => $tenant->id]) }}" class="rd-btn rd-btn-primary rd-btn-sm" style="margin-top: 0.5rem;">
                + Create Initial Subscription
            </a>
        </div>
        @endif
    </div>
</div>

<!-- Modal: Secure Password Reset -->
@if($owner)
<div id="resetPasswordModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 100; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="width: 100%; max-width: 440px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);">
        <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
            <div class="rd-card-title">Secure Owner Password Reset</div>
            <button type="button" onclick="document.getElementById('resetPasswordModal').style.display='none';" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: var(--text-dim);">&times;</button>
        </div>
        <form action="{{ route('platform.tenants.owner.password', $tenant) }}" method="POST" style="margin: 0;">
            @csrf
            @method('PUT')
            <div class="rd-card-body" style="display: flex; flex-direction: column; gap: 1rem; padding: 1.5rem;">
                <div style="font-size: 0.82rem; color: var(--text-dim);">
                    Resetting password for: <strong style="color: var(--text-main);">{{ $owner->email }}</strong>
                </div>
                <div>
                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">New Password (min 8 chars) *</label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="password" class="rd-input pw-toggle-input" required minlength="8" placeholder="Type new secure password">
                        <button type="button" class="pw-toggle-btn" onclick="togglePw(this)" aria-label="Show password" title="Show password" tabindex="-1">
                            <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div style="padding: 0.75rem; border-radius: var(--radius-sm); background: rgba(99, 102, 241, 0.08); font-size: 0.75rem; color: var(--primary-light);">
                    The password will be hashed immediately upon saving. It cannot be recovered or displayed again. The owner will be required to update it on their next login.
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="document.getElementById('resetPasswordModal').style.display='none';">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Set New Password</button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Modal: Record Rental Payment for this Tenant -->
<div id="recordPaymentModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 100; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="width: 100%; max-width: 480px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);">
        <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
            <div class="rd-card-title">Record Rental Payment: {{ $tenant->name }}</div>
            <button type="button" onclick="document.getElementById('recordPaymentModal').style.display='none';" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: var(--text-dim);">&times;</button>
        </div>
        <form action="{{ route('platform.revenue.payments.store') }}" method="POST" style="margin: 0;">
            @csrf
            <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
            <input type="hidden" name="subscription_id" value="{{ $currentSubscription?->id }}">
            <div class="rd-card-body" style="display: flex; flex-direction: column; gap: 1rem; padding: 1.5rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Amount (BDT) *</label>
                        <input type="number" step="0.01" min="0" name="amount" class="rd-input" value="{{ $currentSubscription?->amount ?? 0 }}" required>
                    </div>
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Payment Date *</label>
                        <input type="date" name="payment_date" class="rd-input" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Payment Method *</label>
                        <select name="payment_method" class="rd-input" required>
                            <option value="cash">Cash</option>
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            <option value="rocket">Rocket</option>
                            <option value="bank">Bank</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Transaction Reference</label>
                        <input type="text" name="transaction_reference" class="rd-input" placeholder="e.g. TRX998877">
                    </div>
                </div>

                <div>
                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Notes</label>
                    <textarea name="notes" rows="2" class="rd-input" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="document.getElementById('recordPaymentModal').style.display='none';">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Save Payment Record</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Reset / Set New Password for Primary ISP Owner -->
<div id="resetPasswordModal" class="platform-modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.72); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 1.25rem;">
    <div class="rd-card" style="width: 100%; max-width: 480px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6); border: 1px solid var(--border-subtle); background: var(--bg-surface); border-radius: var(--radius-lg); overflow: hidden; animation: modalFadeIn 0.15s ease-out;" onclick="event.stopPropagation();">
        <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; padding: 1.15rem 1.5rem; border-bottom: 1px solid var(--border-subtle);">
            <div>
                <div class="rd-card-title" style="font-size: 1rem; font-weight: 800; color: var(--text-main); display: flex; align-items: center; gap: 0.45rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                    <span>Reset / Set New Owner Password</span>
                </div>
                <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.15rem;">
                    ISP: <strong style="color: var(--text-main);">{{ $tenant->name }}</strong> &bull; User: <code style="color: var(--primary-light); font-family: var(--font-mono);">{{ $owner?->username }}</code>
                </div>
            </div>
            <button type="button" onclick="closeResetPasswordModal();" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-dim); line-height: 1; padding: 0.2rem;" aria-label="Close modal">&times;</button>
        </div>

        <form action="{{ route('platform.tenants.owner.password', $tenant) }}" method="POST" id="form-reset-owner-password" style="margin: 0;" onsubmit="return handlePasswordSubmit(event)">
            @csrf
            @method('PUT')
            <div class="rd-card-body" style="display: flex; flex-direction: column; gap: 1.15rem; padding: 1.5rem;">
                
                <!-- Generator Ribbon -->
                <div style="background: rgba(99, 102, 241, 0.08); border: 1px dashed rgba(99, 102, 241, 0.35); border-radius: var(--radius-md); padding: 0.85rem 1rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                        <div>
                            <span style="font-weight: 700; font-size: 0.8rem; color: var(--text-main); display: block;">Generate Strong Password</span>
                            <span style="font-size: 0.72rem; color: var(--text-dim);">Cryptographically secure 16-character random key</span>
                        </div>
                        <button type="button" class="rd-btn rd-btn-secondary rd-btn-sm" id="btn-generate-password" onclick="handleGeneratePassword()" style="font-size: 0.75rem; padding: 0.3rem 0.75rem; border-color: rgba(99, 102, 241, 0.4);">
                            ⚡ Generate Strong Password
                        </button>
                    </div>

                    <!-- Temporary Generated Password Display Box (Hidden until generated) -->
                    <div id="generated_pwd_preview_wrap" style="display: none; margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid rgba(99, 102, 241, 0.2); flex-direction: column; gap: 0.45rem;">
                        <span style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 700;">Generated Temporary Password:</span>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; background: rgba(0, 0, 0, 0.25); padding: 0.5rem 0.75rem; border-radius: var(--radius-sm); border: 1px solid rgba(6, 182, 212, 0.3);">
                            <code id="generated_pwd_preview_text" style="font-family: var(--font-mono); font-size: 0.95rem; font-weight: 700; color: #38bdf8; word-break: break-all; user-select: all;"></code>
                            <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" id="btn-copy-generated-pwd" onclick="copyGeneratedPassword(this)" style="padding: 0.25rem 0.65rem; font-size: 0.72rem; flex-shrink: 0;">
                                📋 Copy Generated Password
                            </button>
                        </div>
                        <span style="font-size: 0.7rem; color: #f59e0b;">
                            ⚠️ Copy this temporary password now to provide to the ISP owner. Once this modal closes, this plaintext will not be retrievable.
                        </span>
                    </div>
                </div>

                <!-- New Password Field with Dedicated Eye Toggle Icon -->
                <div>
                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block; font-size: 0.8rem;">
                        New Password * <span style="font-weight: normal; color: var(--text-dim); font-size: 0.75rem;">(Min. 8 characters)</span>
                    </label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="password" id="modal_new_password" class="rd-input pw-toggle-input" required minlength="8" placeholder="Enter new password" autocomplete="new-password">
                        <button type="button" class="pw-toggle-btn" onclick="togglePw(this)" aria-label="Show/Hide password" title="Show/Hide password" tabindex="-1">
                            <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Confirm Password Field with Dedicated Eye Toggle Icon -->
                <div>
                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block; font-size: 0.8rem;">
                        Confirm Password *
                    </label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="password_confirmation" id="modal_new_password_confirmation" class="rd-input pw-toggle-input" required minlength="8" placeholder="Re-enter new password to confirm" autocomplete="new-password">
                        <button type="button" class="pw-toggle-btn" onclick="togglePw(this)" aria-label="Show/Hide password" title="Show/Hide password" tabindex="-1">
                            <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                    <div id="modal_pw_match_error" style="display: none; color: #ef4444; font-size: 0.72rem; margin-top: 0.25rem;">
                        Passwords do not match. Please verify both fields.
                    </div>
                </div>

                <div style="font-size: 0.72rem; color: var(--text-dim); line-height: 1.4;">
                    • The password will be hashed with bcrypt immediately on save.<br>
                    • The owner's existing sessions will be invalidated for security.<br>
                    • The owner will be required to change this password upon their next login.
                </div>
            </div>

            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem; border-top: 1px solid var(--border-subtle);">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeResetPasswordModal();">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary" id="btn-save-new-password">Save New Password</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleCustomStartDate(mode) {
        var el = document.getElementById('modalCustomStartDateDiv');
        if (el) el.style.display = (mode === 'custom') ? 'block' : 'none';
    }

    function togglePaymentInputs(checked) {
        var el = document.getElementById('modalPaymentFields');
        if (el) el.style.display = checked ? 'grid' : 'none';
    }

    /* =========================================================
       PASSWORD RESET MODAL & CRYPTOGRAPHIC GENERATOR
       ========================================================= */
    function openResetPasswordModal() {
        var modal = document.getElementById('resetPasswordModal');
        if (modal) {
            modal.style.display = 'flex';
            var firstInput = document.getElementById('modal_new_password');
            if (firstInput) firstInput.focus();
        }
    }

    function closeResetPasswordModal() {
        var modal = document.getElementById('resetPasswordModal');
        var newPw = document.getElementById('modal_new_password');
        var confirmPw = document.getElementById('modal_new_password_confirmation');
        var previewWrap = document.getElementById('generated_pwd_preview_wrap');
        var previewText = document.getElementById('generated_pwd_preview_text');
        var matchErr = document.getElementById('modal_pw_match_error');

        // Cleanly wipe plaintext credentials from DOM and memory
        if (newPw) {
            newPw.value = '';
            newPw.type = 'password';
        }
        if (confirmPw) {
            confirmPw.value = '';
            confirmPw.type = 'password';
        }
        if (previewText) previewText.textContent = '';
        if (previewWrap) previewWrap.style.display = 'none';
        if (matchErr) matchErr.style.display = 'none';

        // Reset eye icons to show state
        document.querySelectorAll('#resetPasswordModal .pw-eye-show').forEach(function(el) { el.style.display = ''; });
        document.querySelectorAll('#resetPasswordModal .pw-eye-hide').forEach(function(el) { el.style.display = 'none'; });

        if (modal) modal.style.display = 'none';
    }

    function generateSecurePassword(length) {
        length = length || 16;
        var charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*";
        var result = "";
        var values = new Uint32Array(length);
        window.crypto.getRandomValues(values);
        for (var i = 0; i < length; i++) {
            result += charset[values[i] % charset.length];
        }
        // Ensure minimum complexity requirements
        if (!/[A-Z]/.test(result) || !/[a-z]/.test(result) || !/[0-9]/.test(result) || !/[!@#$%^&*]/.test(result)) {
            return generateSecurePassword(length);
        }
        return result;
    }

    function handleGeneratePassword() {
        var pwd = generateSecurePassword(16);
        var newPw = document.getElementById('modal_new_password');
        var confirmPw = document.getElementById('modal_new_password_confirmation');
        var previewWrap = document.getElementById('generated_pwd_preview_wrap');
        var previewText = document.getElementById('generated_pwd_preview_text');
        var matchErr = document.getElementById('modal_pw_match_error');

        if (newPw) newPw.value = pwd;
        if (confirmPw) confirmPw.value = pwd;
        if (previewText) previewText.textContent = pwd;
        if (previewWrap) previewWrap.style.display = 'flex';
        if (matchErr) matchErr.style.display = 'none';
    }

    function copyGeneratedPassword(btn) {
        var previewText = document.getElementById('generated_pwd_preview_text');
        if (previewText && previewText.textContent) {
            copyToClipboard(previewText.textContent, btn, 'Copied Password!');
        }
    }

    function copyToClipboard(text, btnElement, successText) {
        if (!text) return;
        var originalHtml = btnElement ? btnElement.innerHTML : '';
        
        function showSuccess() {
            if (btnElement) {
                btnElement.innerHTML = '✓ ' + (successText || 'Copied!');
                btnElement.classList.add('rd-btn-success');
                setTimeout(function() {
                    btnElement.innerHTML = originalHtml;
                    btnElement.classList.remove('rd-btn-success');
                }, 2000);
            }
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(showSuccess).catch(function() {
                fallbackCopy(text, showSuccess);
            });
        } else {
            fallbackCopy(text, showSuccess);
        }
    }

    function fallbackCopy(text, callback) {
        var textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.top = '0';
        textarea.style.left = '0';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        try {
            document.execCommand('copy');
            if (callback) callback();
        } catch (e) {}
        document.body.removeChild(textarea);
    }

    function handlePasswordSubmit(e) {
        var p1 = document.getElementById('modal_new_password');
        var p2 = document.getElementById('modal_new_password_confirmation');
        var err = document.getElementById('modal_pw_match_error');

        if (p1 && p2 && p1.value !== p2.value) {
            e.preventDefault();
            if (err) err.style.display = 'block';
            p2.focus();
            return false;
        }
        if (err) err.style.display = 'none';
        return true;
    }

    // Backdrop click and Escape key dismissal
    document.addEventListener('DOMContentLoaded', function() {
        var modal = document.getElementById('resetPasswordModal');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeResetPasswordModal();
                }
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                var m = document.getElementById('resetPasswordModal');
                if (m && m.style.display !== 'none') {
                    closeResetPasswordModal();
                }
            }
        });
    });
</script>
@endsection
