<footer class="app-footer">
    <div>
        @php
            $rawFooterText = setting('footer_text', '© ' . date('Y') . ' ' . isp_name() . '. All rights reserved.');
            // Prevent duplicate developer attribution in the same footer if footer_text contains legacy credit
            $cleanFooterText = preg_replace('/\s*\.?\s*Developed by.*$/i', '.', $rawFooterText);
        @endphp
        <span>{{ $cleanFooterText }}</span>
    </div>
    <div style="display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap;">
        <span>{{ __('common.system_version') }}: <strong style="color: var(--primary-light);">v1.0.0</strong></span>
        <x-developer-credit />
    </div>
</footer>
