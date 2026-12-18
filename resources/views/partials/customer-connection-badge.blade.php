@php
    $conn = $status ?? ($customer?->internet_status ?? [
        'state' => 'unknown',
        'label' => 'Unknown',
        'tooltip' => 'Live network status is currently unavailable.',
    ]);

    $state = $conn['state'] ?? 'unknown';
    $label = $conn['label'] ?? ucfirst($state);
    $tooltip = $conn['tooltip'] ?? '';

    $badgeClass = match($state) {
        'online' => 'badge-success',
        'offline' => 'badge-danger',
        'not_configured' => 'badge-warning',
        default => 'badge-neutral',
    };
@endphp

<span class="rd-badge {{ $badgeClass }} conn-badge conn-badge-{{ $state }}" 
      title="{{ $tooltip }}"
      data-bs-toggle="tooltip"
      data-connection-state="{{ $state }}"
      style="font-size: 0.70rem; padding: 0.16rem 0.52rem; display: inline-flex; align-items: center; gap: 0.35rem; cursor: help; max-width: fit-content; line-height: 1.2; font-weight: 600; letter-spacing: 0.01em;">
    @if($state === 'online')
        <span class="pulse-dot" style="width: 6px; height: 6px;" aria-hidden="true"></span>
    @elseif($state === 'offline')
        <span class="conn-dot-static conn-dot-offline" style="width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block;" aria-hidden="true"></span>
    @else
        <span class="conn-dot-static conn-dot-unknown" style="width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: 0.6; display: inline-block;" aria-hidden="true"></span>
    @endif
    <span>{{ $label }}</span>
</span>
