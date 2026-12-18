{{-- Support Tickets & Complaints + Assigned Inventory Hardware Cards --}}
<div class="overview-grid-row" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
    
    {{-- CARD 11: SUPPORT TICKETS & COMPLAINTS --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(239, 68, 68, 0.12); color: #f87171; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                    {{ __('customers.support_tickets_complaints') }}
                </h4>
            </div>
            @php
                $openTicketsCount = $customer->complaints->whereNotIn('status', ['resolved', 'closed'])->count();
                $latestTicket = $customer->complaints->first();
            @endphp
            @if($openTicketsCount > 0)
                <span class="rd-badge badge-warning" style="font-size: 0.72rem;">
                    {{ $openTicketsCount }} Open {{ Str::plural('Ticket', $openTicketsCount) }}
                </span>
            @else
                <span class="rd-badge badge-success" style="font-size: 0.72rem;">
                    No Active Complaints
                </span>
            @endif
        </div>

        @if($latestTicket)
            <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.85rem;">
                <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); border-radius: 6px; padding: 0.65rem 0.85rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
                        <a href="{{ route('admin.tickets.show', $latestTicket) }}" style="font-family: var(--font-mono); font-weight: 700; color: var(--primary-light); text-decoration: none;">
                            {{ $latestTicket->ticket_number }}
                        </a>
                        <div style="display: flex; align-items: center; gap: 0.35rem;">
                            <span class="rd-badge {{ $latestTicket->priority === 'critical' ? 'badge-danger' : ($latestTicket->priority === 'high' ? 'badge-warning' : 'badge-neutral') }}" style="font-size: 0.65rem; padding: 0.1rem 0.35rem;">
                                {{ ucfirst($latestTicket->priority) }}
                            </span>
                            <span class="rd-badge {{ $latestTicket->status === 'resolved' || $latestTicket->status === 'closed' ? 'badge-success' : 'badge-warning' }}" style="font-size: 0.65rem; padding: 0.1rem 0.35rem;">
                                {{ ucfirst(str_replace('_', ' ', $latestTicket->status)) }}
                            </span>
                        </div>
                    </div>
                    <div style="font-weight: 600; color: var(--text-main); margin-bottom: 0.25rem;">
                        {{ $latestTicket->subject }}
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; font-size: 0.75rem; color: var(--text-dim);">
                        <span>Category: {{ $latestTicket->category?->name ?? 'General' }}</span>
                        <span>{{ $latestTicket->created_at->format('d M Y') }}</span>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div>
                        <span class="saas-def-label">Assigned Staff / Tech</span>
                        <div class="saas-def-val" style="font-size: 0.82rem;">
                            {{ $latestTicket->technician?->name ?: 'Unassigned' }}
                        </div>
                    </div>
                    <div>
                        <span class="saas-def-label">Total Historical Tickets</span>
                        <div class="saas-def-val" style="font-weight: 700;">
                            {{ $customer->complaints->count() }}
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div style="padding: 1.5rem 1rem; text-align: center; color: var(--text-dim);">
                <div style="font-size: 1.5rem; margin-bottom: 0.35rem; opacity: 0.6;">🎫</div>
                <div style="font-weight: 600; font-size: 0.88rem; color: var(--text-main);">No Support Tickets</div>
                <p style="font-size: 0.78rem; margin: 0.25rem 0 0 0; line-height: 1.4;">
                    This subscriber has no active or pending technical support complaints.
                </p>
            </div>
        @endif

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 0.75rem; color: var(--text-dim);">
                SLA &amp; Technical Support
            </span>
            <a href="{{ route('admin.tickets.index', ['customer_id' => $customer->id]) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <span>View All Tickets</span> &rarr;
            </a>
        </div>
    </div>

    {{-- CARD 12: ASSIGNED INVENTORY HARDWARE --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(236, 72, 153, 0.12); color: #f472b6; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
                <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                    {{ __('customers.assigned_inventory_equipment') }}
                </h4>
            </div>
            <span class="saas-tab-badge" style="font-size: 0.72rem;">
                {{ $customer->equipmentAssignments->count() }} {{ Str::plural('Asset', $customer->equipmentAssignments->count()) }}
            </span>
        </div>

        @if($customer->equipmentAssignments->isNotEmpty())
            <div style="display: flex; flex-direction: column; gap: 0.5rem; max-height: 190px; overflow-y: auto;">
                @foreach($customer->equipmentAssignments as $assignment)
                    @php
                        $item = $assignment->item;
                        $device = $assignment->device;
                        $serial = $assignment->serial_number ?: ($device?->serial_number ?: '—');
                        $mac = $assignment->mac_address ?: ($device?->mac_address ?: '—');
                    @endphp
                    <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); border-radius: 6px; padding: 0.5rem 0.75rem; display: flex; align-items: center; justify-content: space-between; font-size: 0.8rem;">
                        <div>
                            <div style="font-weight: 700; color: var(--text-main);">
                                {{ $item?->name ?: 'Hardware Device' }}
                            </div>
                            <div style="font-size: 0.75rem; color: var(--text-dim); display: flex; align-items: center; gap: 0.5rem; margin-top: 0.15rem;">
                                <span>SN: <code style="font-family: var(--font-mono); color: var(--cyan-fiber);">{{ $serial }}</code></span>
                                @if($mac !== '—')
                                    <span>&bull; MAC: <span style="font-family: var(--font-mono);">{{ $mac }}</span></span>
                                @endif
                            </div>
                        </div>
                        <span class="rd-badge {{ $assignment->status === 'active' || $assignment->status === 'assigned' ? 'badge-success' : 'badge-neutral' }}" style="font-size: 0.65rem; padding: 0.1rem 0.35rem;">
                            {{ ucfirst($assignment->status ?: 'Assigned') }}
                        </span>
                    </div>
                @endforeach
            </div>
        @else
            <div style="padding: 1.5rem 1rem; text-align: center; color: var(--text-dim);">
                <div style="font-size: 1.5rem; margin-bottom: 0.35rem; opacity: 0.6;">📦</div>
                <div style="font-weight: 600; font-size: 0.88rem; color: var(--text-main);">No Physical Equipment Assigned</div>
                <p style="font-size: 0.78rem; margin: 0.25rem 0 0 0; line-height: 1.4;">
                    No hardware assets (routers, switches, adapters) have been deployed from inventory to this account.
                </p>
            </div>
        @endif

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 0.75rem; color: var(--text-dim);">
                Asset tracking &amp; inventory binding
            </span>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-infrastructure');" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <span>View Infrastructure</span> &rarr;
            </button>
        </div>
    </div>
</div>
