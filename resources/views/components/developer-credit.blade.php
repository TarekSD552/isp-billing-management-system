@props([
    'prefix' => null, // Default true: shows localized "Developer: "
    'class' => '',
])

@php
    $creditSetting = (string) setting('developer_credit', '© Tarek Rahaman');
    $facebookUrl = 'https://www.facebook.com/profile.php?id=100062564562333';
    $developerName = 'Tarek Rahaman';
    $showPrefix = $prefix ?? true;

    // Clean out copyright symbol from setting string if present so we render it uniformly
    $cleanSetting = trim(str_replace(['©', '&copy;'], '', $creditSetting));

    // Support optional custom suffix if setting was extended (e.g. "Tarek Rahaman Core Engine")
    $suffix = '';
    if (str_contains($cleanSetting, $developerName)) {
        $parts = explode($developerName, $cleanSetting, 2);
        $suffix = trim($parts[1] ?? '');
    } elseif ($cleanSetting !== '' && $cleanSetting !== $developerName) {
        $developerName = $cleanSetting;
    }
@endphp

<span class="developer-credit {{ $class }}" data-developer-credit="{{ $creditSetting }}">
    @if($showPrefix)
        <span class="developer-credit-label">{{ __('common.developer') }}:</span>
    @endif
    <span class="developer-credit-symbol">&copy;</span>
    <a href="{{ $facebookUrl }}" 
       target="_blank" 
       rel="noopener noreferrer" 
       class="developer-credit-link" 
       title="{{ $creditSetting }} — Facebook Profile"
       aria-label="{{ $developerName }} (opens Facebook profile in a new tab)">
        <span class="developer-credit-name">{{ $developerName }}</span>
        <svg class="developer-credit-icon" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M3.5 2.5H9.5V8.5M9.5 2.5L2.5 9.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </a>
    @if(!empty($suffix))
        <span class="developer-credit-suffix">{{ $suffix }}</span>
    @endif
</span>
