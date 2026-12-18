{{-- 
    Shared Network Connection Path Topology Component
    Used by both Admin Customer Profile (Summary) and PPPoE Subscriber Details (Technical)
--}}
<div class="fiber-topology-wrapper connection-topology-bar">
    <div class="topology-header-row">
        <div class="topology-title-wrap">
            <span class="topology-title-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                </svg>
            </span>
            <h4 class="topology-title">
                {{ __('customers.connection_topology') ?? 'Connection Topology Path' }}
            </h4>
        </div>
        <div class="topology-legend" aria-label="Topology Status Legend">
            <span class="legend-item"><span class="legend-dot dot-green"></span> Online / Active</span>
            <span class="legend-item"><span class="legend-dot dot-red"></span> Offline / LOS</span>
            <span class="legend-item"><span class="legend-dot dot-gray"></span> Not Configured</span>
        </div>
    </div>

    {{-- Responsive Topology Flow --}}
    <div class="fiber-topology-flow">
        @foreach($topology as $index => $node)
            <div class="fiber-topology-node {{ $node['status_color'] }}" data-node-type="{{ $node['type'] }}">
                <div class="topology-node-header">
                    <span class="topology-node-type" title="{{ $node['label'] }}">{{ $node['label'] }}</span>
                    <span class="topology-node-pill pill-{{ $node['status_color'] }}" title="{{ $node['status'] }}">
                        <span class="topology-dot"></span>
                        <span class="pill-text">{{ $node['status'] }}</span>
                    </span>
                </div>

                <div class="topology-node-content">
                    @if(!empty($node['link']))
                        <a href="{{ $node['link'] }}" class="topology-node-name node-link" title="{{ $node['name'] }}">
                            {{ $node['name'] }}
                        </a>
                    @else
                        <span class="topology-node-name {{ $node['status_color'] === 'gray' ? 'name-dimmed' : '' }}" title="{{ $node['name'] }}">
                            {{ $node['name'] }}
                        </span>
                    @endif

                    @if(!empty($node['identifier']) && $node['identifier'] !== $node['name'] && $node['identifier'] !== 'Not Configured')
                        <span class="topology-node-id" title="{{ $node['identifier'] }}">
                            {{ $node['identifier'] }}
                        </span>
                    @endif
                </div>
            </div>

            @if(!$loop->last)
                @if($index === 2)
                    {{-- Desktop Arrow (visible in single-row layout >= 1024px) --}}
                    <div class="fiber-topology-arrow arrow-desktop-only" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </div>

                    {{-- Tablet Intermediate Flow Break (visible 641px - 1023px) --}}
                    <div class="fiber-topology-break-tablet" aria-hidden="true">
                        <span class="break-line"></span>
                        <div class="break-arrow-badge" title="Connection path continues below">
                            <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                            </svg>
                            <span>Path Flow</span>
                        </div>
                        <span class="break-line"></span>
                    </div>
                @else
                    <div class="fiber-topology-arrow" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </div>
                @endif
            @endif
        @endforeach
    </div>
</div>

<style>
/* =========================================================================
   CONNECTION TOPOLOGY PATH COMPONENT — BALANCED RESPONSIVE STYLES
   ========================================================================= */
.fiber-topology-wrapper {
    background: var(--bg-surface-elevated, rgba(15, 23, 42, 0.45));
    border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.08));
    border-radius: var(--radius-md, 12px);
    padding: 0.75rem 0.85rem;
    margin-bottom: 1.25rem;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    overflow-x: hidden;
}

/* Header & Legend */
.topology-header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 0.65rem;
}
.topology-title-wrap {
    display: flex;
    align-items: center;
    gap: 0.45rem;
}
.topology-title-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    border-radius: 6px;
    background: rgba(6, 182, 212, 0.15);
    color: var(--cyan-fiber, #06b6d4);
    flex-shrink: 0;
}
.topology-title {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--text-main, #f8fafc);
    margin: 0;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.topology-legend {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    font-size: 0.68rem;
    color: var(--text-dim, #94a3b8);
    flex-wrap: wrap;
}
.legend-item {
    display: inline-flex;
    align-items: center;
    gap: 0.28rem;
    white-space: nowrap;
}
.legend-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}
.legend-dot.dot-green {
    background: #10b981;
}
.legend-dot.dot-red {
    background: #ef4444;
}
.legend-dot.dot-gray {
    background: #64748b;
}

/* Flow Container */
.fiber-topology-flow {
    display: flex;
    align-items: stretch;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    gap: 0.25rem;
    overflow-x: visible;
}

/* Node Card */
.fiber-topology-node {
    background: var(--bg-surface, #1e293b);
    border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.08));
    border-radius: var(--radius-sm, 8px);
    padding: 0.5rem 0.55rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 64px;
    box-sizing: border-box;
    transition: border-color 0.2s ease, background 0.2s ease;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    min-width: 0;
}
.fiber-topology-node.green {
    border-color: rgba(16, 185, 129, 0.35);
}
.fiber-topology-node.red {
    border-color: rgba(239, 68, 68, 0.35);
}
.fiber-topology-node.gray {
    border-color: rgba(148, 163, 184, 0.18);
}

/* Node Header: Type + Status Pill */
.topology-node-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.25rem;
    margin-bottom: 0.35rem;
    min-width: 0;
}
.topology-node-type {
    font-size: 0.65rem;
    font-weight: 700;
    color: var(--text-dim, #94a3b8);
    text-transform: uppercase;
    letter-spacing: 0.03em;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    min-width: 0;
    flex: 1 1 auto;
}
.topology-node-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.22rem;
    font-size: 0.60rem;
    font-weight: 600;
    padding: 0.08rem 0.35rem;
    border-radius: 9999px;
    white-space: nowrap;
    flex-shrink: 0;
    line-height: 1.2;
    max-width: 65%;
}
.topology-node-pill .pill-text {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.topology-node-pill.pill-green {
    background: rgba(16, 185, 129, 0.14);
    color: #10b981;
}
.topology-node-pill.pill-green .topology-dot {
    background: #10b981;
}
.topology-node-pill.pill-red {
    background: rgba(239, 68, 68, 0.14);
    color: #ef4444;
}
.topology-node-pill.pill-red .topology-dot {
    background: #ef4444;
}
.topology-node-pill.pill-gray {
    background: rgba(148, 163, 184, 0.12);
    color: #94a3b8;
}
.topology-node-pill.pill-gray .topology-dot {
    background: #64748b;
}
.topology-dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}

/* Node Content: Primary Name + Secondary ID */
.topology-node-content {
    display: flex;
    flex-direction: column;
    gap: 0.12rem;
    min-width: 0;
    overflow: hidden;
}
.topology-node-name {
    font-size: 0.76rem;
    font-weight: 700;
    color: var(--text-main, #f8fafc);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    text-decoration: none;
    line-height: 1.25;
    min-width: 0;
    display: block;
}
.topology-node-name.name-dimmed {
    color: var(--text-dim, #94a3b8);
    font-weight: 600;
}
.topology-node-name.node-link {
    color: var(--cyan-fiber, #06b6d4);
}
.topology-node-name.node-link:hover {
    text-decoration: underline;
}
.topology-node-id {
    font-size: 0.66rem;
    color: var(--text-dim, #94a3b8);
    font-family: var(--font-mono, monospace);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.2;
    min-width: 0;
    display: block;
}

/* Connection Arrows */
.fiber-topology-arrow {
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-dim, #64748b);
    opacity: 0.55;
    flex: 0 0 14px;
    width: 14px;
    align-self: center;
}
.fiber-topology-arrow svg {
    width: 13px;
    height: 13px;
    flex-shrink: 0;
}

/* =========================================================================
   RESPONSIVE LAYOUT BREAKPOINTS
   ========================================================================= */

/* Desktop (>= 1024px): Complete 6-node flow in one balanced row */
@media (min-width: 1024px) {
    .fiber-topology-flow {
        flex-direction: row;
        flex-wrap: nowrap;
        gap: 0.25rem;
    }
    .fiber-topology-node {
        flex: 1 1 0;
        min-width: 0;
    }
    .fiber-topology-arrow {
        display: flex;
        flex: 0 0 14px;
        width: 14px;
    }
    .arrow-desktop-only {
        display: flex !important;
    }
    .fiber-topology-break-tablet {
        display: none !important;
    }
}

/* Tablet (641px - 1023px): Two balanced 3-node rows with connective flow badge */
@media (min-width: 641px) and (max-width: 1023px) {
    .fiber-topology-flow {
        flex-direction: row;
        flex-wrap: wrap;
        gap: 0.35rem;
    }
    .fiber-topology-node {
        flex: 1 1 calc((100% - 28px - 0.75rem) / 3);
        min-width: 0;
    }
    .fiber-topology-arrow {
        display: flex;
        flex: 0 0 14px;
        width: 14px;
    }
    .arrow-desktop-only {
        display: none !important;
    }
    .fiber-topology-break-tablet {
        display: flex !important;
        flex-basis: 100%;
        width: 100%;
        align-items: center;
        justify-content: center;
        padding: 0.35rem 0;
        gap: 0.65rem;
    }
    .break-line {
        flex: 1 1 auto;
        height: 1px;
        background: var(--border-subtle, rgba(255, 255, 255, 0.08));
    }
    .break-arrow-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.12rem 0.5rem;
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.65);
        border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.1));
        font-size: 0.62rem;
        font-weight: 600;
        color: var(--text-dim, #94a3b8);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        white-space: nowrap;
    }
    .break-arrow-badge svg {
        color: var(--cyan-fiber, #06b6d4);
    }
}

/* Mobile (<= 640px): Clean vertical stack */
@media (max-width: 640px) {
    .fiber-topology-flow {
        flex-direction: column;
        gap: 0.25rem;
    }
    .fiber-topology-node {
        width: 100%;
        min-width: 100%;
        max-width: 100%;
        flex: 0 0 auto;
    }
    .fiber-topology-arrow {
        display: flex !important;
        transform: rotate(90deg);
        height: 14px;
        margin: 0.1rem auto;
    }
    .arrow-desktop-only {
        display: flex !important;
        transform: rotate(90deg);
    }
    .fiber-topology-break-tablet {
        display: none !important;
    }
    .topology-header-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.35rem;
    }
    .topology-legend {
        width: 100%;
        gap: 0.5rem;
    }
}

/* =========================================================================
   LIGHT THEME ADAPTATION
   ========================================================================= */
html[data-theme="light"] .fiber-topology-wrapper,
body.theme-light .fiber-topology-wrapper {
    background: #f8fafc;
    border-color: #e2e8f0;
}
html[data-theme="light"] .fiber-topology-node,
body.theme-light .fiber-topology-node {
    background: #ffffff;
    border-color: #e2e8f0;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
}
html[data-theme="light"] .topology-title,
body.theme-light .topology-title,
html[data-theme="light"] .topology-node-name,
body.theme-light .topology-node-name {
    color: #0f172a;
}
html[data-theme="light"] .topology-node-type,
body.theme-light .topology-node-type,
html[data-theme="light"] .topology-node-id,
body.theme-light .topology-node-id,
html[data-theme="light"] .topology-legend,
body.theme-light .topology-legend {
    color: #64748b;
}
html[data-theme="light"] .break-arrow-badge,
body.theme-light .break-arrow-badge {
    background: #f1f5f9;
    border-color: #e2e8f0;
    color: #64748b;
}
html[data-theme="light"] .break-line,
body.theme-light .break-line {
    background: #e2e8f0;
}
</style>
