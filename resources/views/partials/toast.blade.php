@if(session('success') || session('error') || session('info') || $errors->any())
<div class="toast-container" id="toastContainer">
    @if(session('success'))
    <div class="rd-toast toast-success" onclick="this.remove()">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success); flex-shrink: 0;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span style="font-size: 0.88rem; font-weight: 500;">{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="rd-toast toast-error" onclick="this.remove()">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--danger); flex-shrink: 0;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
        </svg>
        <span style="font-size: 0.88rem; font-weight: 500;">{{ session('error') }}</span>
    </div>
    @endif

    @if(session('info'))
    <div class="rd-toast toast-info" onclick="this.remove()">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light); flex-shrink: 0;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
        </svg>
        <span style="font-size: 0.88rem; font-weight: 500;">{{ session('info') }}</span>
    </div>
    @endif

    @if($errors->any())
    <div class="rd-toast toast-error" onclick="this.remove()">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--danger); flex-shrink: 0;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
        </svg>
        <span style="font-size: 0.88rem; font-weight: 500;">{{ $errors->first() }}</span>
    </div>
    @endif
</div>
<script>
    setTimeout(() => {
        const container = document.getElementById('toastContainer');
        if (container) {
            container.style.transition = 'opacity 0.5s ease';
            container.style.opacity = '0';
            setTimeout(() => container.remove(), 500);
        }
    }, 5000);
</script>
@endif
