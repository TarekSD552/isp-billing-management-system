/**
 * Rongdhonu ISP & Multi-Tenant SaaS Platform
 * Universal Accessible Password Visibility Toggle & Deduplication Engine
 * 
 * Guarantees EXACTLY ONE password visibility toggle per password input:
 * - Detects existing template-level toggle buttons and attaches to them without duplicating.
 * - Automatically initializes bare password fields with a single, accessible toggle button.
 * - Deduplicates if any container ever contains multiple toggle buttons.
 * - Suppresses form submission (type="button", e.preventDefault).
 * - Full Light Mode & Dark Mode, Desktop & Mobile support.
 */
(function (window, document) {
    'use strict';

    var EYE_SHOW_SVG = '<svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>';
    var EYE_HIDE_SVG = '<svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" /></svg>';

    var TOGGLE_BUTTON_SELECTORS = '.pw-toggle-btn, .reg-password-toggle-btn, .reg-password-toggle, .pwd-toggle-btn, .auth-pass-toggle-btn, button[data-pw-toggle]';
    var CONTAINER_SELECTORS = '.pw-toggle-wrap, .reg-password-wrapper, .auth-input-field-wrap';

    /**
     * Authoritative toggle handler
     */
    function togglePw(target, buttonEl) {
        var input = null;
        var btn = null;

        if (!target || (target && typeof target.preventDefault === 'function')) {
            target = 'password';
            if (!buttonEl) {
                buttonEl = document.getElementById('togglePasswordBtn');
            }
        }

        if (typeof target === 'string') {
            input = document.getElementById(target);
            if (buttonEl && (buttonEl.nodeType === 1 || buttonEl instanceof HTMLElement)) {
                btn = buttonEl;
            } else if (input) {
                var container = input.closest(CONTAINER_SELECTORS) || input.parentElement;
                btn = container ? container.querySelector(TOGGLE_BUTTON_SELECTORS) : null;
            }
        } else if (target && (target.nodeType === 1 || target instanceof HTMLElement)) {
            if (target.tagName === 'INPUT') {
                input = target;
                if (buttonEl) {
                    btn = buttonEl;
                } else {
                    var c = input.closest(CONTAINER_SELECTORS) || input.parentElement;
                    btn = c ? c.querySelector(TOGGLE_BUTTON_SELECTORS) : null;
                }
            } else {
                btn = target;
                var wrap = btn.closest(CONTAINER_SELECTORS) || btn.parentElement;
                if (wrap) {
                    input = wrap.querySelector('input[type="password"], input[type="text"]');
                }
            }
        }

        if (!input) return;

        // Anti-bounce / Duplicate Call Guard: Prevents dual-execution if inline onclick + addEventListener fire in same tick
        var now = Date.now ? Date.now() : new Date().getTime();
        if (input._lastPwToggleTime && (now - input._lastPwToggleTime) < 120) {
            return;
        }
        input._lastPwToggleTime = now;

        var isCurrentlyPassword = (input.type === 'password');
        input.type = isCurrentlyPassword ? 'text' : 'password';

        if (btn) {
            btn.setAttribute('type', 'button');
            btn.setAttribute('aria-pressed', isCurrentlyPassword ? 'true' : 'false');
            btn.setAttribute('aria-label', isCurrentlyPassword ? 'Hide password' : 'Show password');
            btn.setAttribute('title', isCurrentlyPassword ? 'Hide password' : 'Show password');

            var showIcon = btn.querySelector('.pw-eye-show, #eyeIcon, #pppoeEyeIcon, [data-eye-show]');
            var hideIcon = btn.querySelector('.pw-eye-hide, #eyeSlashIcon, #pppoeEyeSlashIcon, [data-eye-hide]');

            if (showIcon && hideIcon) {
                if (isCurrentlyPassword) {
                    showIcon.style.setProperty('display', 'none', 'important');
                    hideIcon.style.setProperty('display', 'inline-block', 'important');
                    showIcon.classList.add('is-hidden');
                    hideIcon.classList.remove('is-hidden');
                } else {
                    showIcon.style.setProperty('display', 'inline-block', 'important');
                    hideIcon.style.setProperty('display', 'none', 'important');
                    showIcon.classList.remove('is-hidden');
                    hideIcon.classList.add('is-hidden');
                }
            } else {
                btn.innerHTML = isCurrentlyPassword ? EYE_HIDE_SVG : EYE_SHOW_SVG;
            }
        }

        try {
            var len = input.value.length;
            input.focus();
            if (input.setSelectionRange) {
                input.setSelectionRange(len, len);
            }
        } catch (e) {
            // Ignore if input is not focusable or selection range unsupported
        }
    }

    /**
     * Deduplication scanner & initializer
     * Scans all password fields and ensures EXACTLY ONE toggle button exists per field.
     */
    function initPasswordToggles(root) {
        var context = root || document;
        if (!context || !context.querySelectorAll) return;

        var inputs = context.querySelectorAll('input[type="password"]');
        for (var i = 0; i < inputs.length; i++) {
            var input = inputs[i];

            // Locate container
            var container = input.closest(CONTAINER_SELECTORS) || input.parentElement;
            if (!container) continue;

            // Search for existing toggle buttons within the container
            var buttons = container.querySelectorAll(TOGGLE_BUTTON_SELECTORS);

            // Deduplication Check: If multiple toggle buttons exist, remove the duplicates immediately
            if (buttons.length > 1) {
                for (var b = 1; b < buttons.length; b++) {
                    buttons[b].remove();
                }
                buttons = container.querySelectorAll(TOGGLE_BUTTON_SELECTORS);
            }

            var btn = buttons.length > 0 ? buttons[0] : null;

            // Also check for any generic button with password aria/title inside container
            if (!btn) {
                var genericButtons = container.querySelectorAll('button[type="button"]');
                for (var g = 0; g < genericButtons.length; g++) {
                    var gBtn = genericButtons[g];
                    var aria = (gBtn.getAttribute('aria-label') || '').toLowerCase();
                    var title = (gBtn.getAttribute('title') || '').toLowerCase();
                    if (aria.indexOf('password') !== -1 || title.indexOf('password') !== -1 || gBtn.querySelector('svg')) {
                        btn = gBtn;
                        break;
                    }
                }
            }

            if (btn) {
                // An existing toggle was found. DO NOT create another one!
                btn.setAttribute('type', 'button');
                input.setAttribute('data-pw-toggle-init', 'true');
                btn.setAttribute('data-pw-toggle-init', 'true');

                // If button doesn't have an inline onclick, bind click listener
                if (!btn.hasAttribute('onclick') && !btn.hasAttribute('data-pw-click-bound')) {
                    btn.setAttribute('data-pw-click-bound', 'true');
                    btn.addEventListener('click', (function(inp, bEl) {
                        return function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            togglePw(inp, bEl);
                        };
                    })(input, btn));
                } else if (btn.hasAttribute('onclick')) {
                    // Mark as bound so duplicate listeners are prevented
                    btn.setAttribute('data-pw-click-bound', 'true');
                }
            } else {
                // No toggle exists. Create exactly one toggle button.
                if (input.getAttribute('data-pw-toggle-init') === 'true') {
                    continue;
                }

                // Ensure container has relative positioning
                if (!input.closest(CONTAINER_SELECTORS)) {
                    var wrapper = document.createElement('div');
                    wrapper.className = 'pw-toggle-wrap';
                    input.parentNode.insertBefore(wrapper, input);
                    wrapper.appendChild(input);
                    container = wrapper;
                }

                if (!input.classList.contains('pw-toggle-input')) {
                    input.classList.add('pw-toggle-input');
                }

                btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'pw-toggle-btn';
                btn.tabIndex = -1;
                btn.setAttribute('aria-label', 'Show password');
                btn.setAttribute('title', 'Show password');
                btn.setAttribute('aria-pressed', 'false');
                btn.setAttribute('data-pw-toggle', 'true');
                btn.setAttribute('data-pw-toggle-init', 'true');
                btn.setAttribute('data-pw-click-bound', 'true');
                btn.innerHTML = EYE_SHOW_SVG + EYE_HIDE_SVG.replace('<svg ', '<svg style="display:none;" ');

                btn.addEventListener('click', (function(inp, bEl) {
                    return function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        togglePw(inp, bEl);
                    };
                })(input, btn));

                container.appendChild(btn);
                input.setAttribute('data-pw-toggle-init', 'true');
            }
        }
    }

    // Auto-run on DOMContentLoaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initPasswordToggles(document);
        });
    } else {
        initPasswordToggles(document);
    }

    // Expose global methods and backward-compatible aliases
    window.togglePw = togglePw;
    window.togglePasswordVisibility = togglePw;
    window.toggleInputPassword = togglePw;
    window.togglePppoeVisibility = function (btn) {
        togglePw('pppoe_password', btn);
    };
    window.initPasswordToggles = initPasswordToggles;

})(window, document);
