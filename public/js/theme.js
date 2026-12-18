/**
 * Global Theme System (Dark / Light Mode)
 * ISP Management System
 */
(function () {
    'use strict';

    function getTheme() {
        return localStorage.getItem('theme') || document.documentElement.getAttribute('data-theme') || 'light';
    }

    function updateAllCharts(theme) {
        var isLight = theme === 'light';
        var gridColor = isLight ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.05)';
        var textColor = isLight ? '#475569' : '#94a3b8';

        if (typeof Chart !== 'undefined') {
            Chart.defaults.color = textColor;
            Chart.defaults.borderColor = gridColor;

            if (Chart.instances) {
                Object.values(Chart.instances).forEach(function (chart) {
                    try {
                        if (chart.options && chart.options.scales) {
                            Object.values(chart.options.scales).forEach(function (scale) {
                                if (scale.grid) {
                                    scale.grid.color = gridColor;
                                }
                                if (scale.ticks) {
                                    scale.ticks.color = textColor;
                                }
                            });
                        }
                        if (chart.options && chart.options.plugins && chart.options.plugins.tooltip) {
                            chart.options.plugins.tooltip.backgroundColor = isLight ? 'rgba(255, 255, 255, 0.96)' : 'rgba(15, 23, 42, 0.95)';
                            chart.options.plugins.tooltip.titleColor = isLight ? '#0f172a' : '#e2e8f0';
                            chart.options.plugins.tooltip.bodyColor = isLight ? '#334155' : '#94a3b8';
                            chart.options.plugins.tooltip.borderColor = isLight ? 'rgba(0, 0, 0, 0.1)' : 'rgba(255, 255, 255, 0.1)';
                        }
                        chart.update('none');
                    } catch (err) {
                        // ignore chart update errors
                    }
                });
            }
        }
    }

    function setTheme(theme, updateCharts) {
        if (typeof updateCharts === 'undefined') {
            updateCharts = true;
        }

        document.documentElement.setAttribute('data-theme', theme);
        if (theme === 'light') {
            document.documentElement.classList.add('theme-light');
        } else {
            document.documentElement.classList.remove('theme-light');
        }

        try {
            localStorage.setItem('theme', theme);
            document.cookie = 'theme=' + theme + '; path=/; max-age=31536000; SameSite=Lax';
        } catch (e) {
            // localStorage might be unavailable in private browsing
        }

        var toggleBtns = document.querySelectorAll('.theme-toggle-btn');
        toggleBtns.forEach(function (btn) {
            var label = theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
            btn.setAttribute('title', label);
            btn.setAttribute('aria-label', label);
        });

        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: theme } }));

        if (updateCharts) {
            updateAllCharts(theme);
        }
    }

    function toggleTheme() {
        var current = getTheme();
        var next = current === 'dark' ? 'light' : 'dark';
        setTheme(next, true);
    }

    // Expose helpers globally
    window.ThemeSystem = {
        getTheme: getTheme,
        setTheme: setTheme,
        toggleTheme: toggleTheme,
        updateAllCharts: updateAllCharts
    };
    window.toggleTheme = toggleTheme;

    // Attach listeners once DOM is ready
    document.addEventListener('DOMContentLoaded', function () {
        var currentTheme = getTheme();
        setTheme(currentTheme, true);

        var toggleBtns = document.querySelectorAll('.theme-toggle-btn');
        toggleBtns.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                toggleTheme();
            });
        });
    });
})();
