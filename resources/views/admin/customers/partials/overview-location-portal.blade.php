{{-- Installation & Location + Customer Portal & Contact Cards --}}
<div class="overview-grid-row" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
    
    {{-- CARD 7: INSTALLATION & LOCATION --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(245, 158, 11, 0.12); color: #fbbf24; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                    {{ __('customers.installation_physical_location') }}
                </h4>
            </div>
            @php
                $latestInstall = $customer->installations->first();
            @endphp
            @if($latestInstall)
                <span class="rd-badge {{ $latestInstall->status === 'completed' ? 'badge-success' : ($latestInstall->status === 'pending' ? 'badge-warning' : 'badge-neutral') }}" style="font-size: 0.72rem;">
                    Installation: {{ ucfirst($latestInstall->status) }}
                </span>
            @else
                <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">Location On File</span>
            @endif
        </div>

        <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.85rem;">
            <div>
                <span class="saas-def-label">Physical Installation Address</span>
                <div class="saas-def-val" style="color: var(--text-main); line-height: 1.4;">
                    {{ $customer->installation_address ?: 'No physical address specified on file' }}
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                <div>
                    <span class="saas-def-label">Coverage Zone</span>
                    <div class="saas-def-val">
                        {{ $customer->area?->name ?: 'Unassigned Zone' }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">POP Terminal</span>
                    <div class="saas-def-val">
                        {{ $fiberInfo['olt']['pop'] ?? ($fiberInfo['olt']['pop_name'] ?? 'Main Central POP') }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Connection Date</span>
                    <div class="saas-def-val">
                        {{ $customer->connection_date ? $customer->connection_date->format('d M, Y') : 'Not Set' }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Installation Order</span>
                    <div class="saas-def-val">
                        @if($latestInstall)
                            <a href="{{ route('admin.installations.show', $latestInstall) }}" style="color: var(--primary-light); text-decoration: none; font-weight: 600;">
                                {{ $latestInstall->installation_code }}
                            </a>
                        @else
                            <span style="color: var(--text-dim);">No Order Linked</span>
                        @endif
                    </div>
                </div>
            </div>

            @if($latestInstall && $latestInstall->technician)
                <div style="background: rgba(255, 255, 255, 0.02); padding: 0.5rem 0.75rem; border-radius: 6px; border: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
                    <span style="font-size: 0.78rem; color: var(--text-dim);">Assigned Technician:</span>
                    <strong style="font-size: 0.82rem; color: var(--text-main);">{{ $latestInstall->technician->name }}</strong>
                </div>
            @endif
        </div>

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 0.75rem; color: var(--text-dim);">
                Coordinates &amp; Zone Mapping
            </span>
            @if(auth()->user()?->hasPermission('customers.edit'))
            <a href="{{ route('admin.customers.edit', $customer) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <span>Update Address</span> &rarr;
            </a>
            @endif
        </div>
    </div>

    {{-- CARD 8: CUSTOMER PORTAL & CONTACT SECURITY --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(16, 185, 129, 0.12); color: #34d399; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                    Customer Portal &amp; Contact
                </h4>
            </div>
            @if($customer->user && $customer->user->status === 'active')
                <span class="rd-badge badge-success" style="font-size: 0.72rem;">
                    Portal Active
                </span>
            @elseif($customer->user)
                <span class="rd-badge badge-warning" style="font-size: 0.72rem;">
                    Portal Inactive
                </span>
            @else
                <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">
                    Not Created
                </span>
            @endif
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; font-size: 0.85rem;">
            <div>
                <span class="saas-def-label">Primary Phone</span>
                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main);">
                    {{ $customer->phone }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">Alternative Phone</span>
                <div class="saas-def-val" style="font-family: var(--font-mono);">
                    {{ $customer->alt_phone ?: '—' }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">Email Address</span>
                <div class="saas-def-val" style="word-break: break-all;">
                    {{ $customer->email ?: 'No Email on File' }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">NID / Document</span>
                <div class="saas-def-val" style="font-family: var(--font-mono);">
                    {{ $customer->nid_number ?: 'Not Provided' }}
                </div>
            </div>

            <div style="grid-column: 1 / -1; background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 6px; padding: 0.65rem 0.85rem;">
                <div style="font-size: 0.76rem; font-weight: 700; color: #10b981; margin-bottom: 0.2rem;">
                    Self-Service Portal Login Identifier
                </div>
                <div style="font-size: 0.82rem; color: var(--text-main); display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <span>Phone: <strong style="font-family: var(--font-mono);">{{ $customer->phone }}</strong></span>
                    <span>&bull;</span>
                    <span>Code: <code style="font-family: var(--font-mono); color: var(--cyan-fiber);">{{ $customer->customer_code }}</code></span>
                </div>
                <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.25rem;">
                    Passcode hash secured. Plaintext passwords are never retrievable.
                </div>
            </div>
        </div>

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            @if(auth()->user()?->hasPermission('sms.send'))
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="openCustomerActionModal('smsModal')" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                </svg>
                <span>Send SMS</span>
            </button>
            @endif
            @if(auth()->user()?->hasPermission('customers.edit'))
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-contact');" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <span>Manage Security</span> &rarr;
            </button>
            @endif
        </div>
    </div>
</div>
