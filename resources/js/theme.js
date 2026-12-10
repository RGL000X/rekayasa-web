// eM-Kost Light/Dark theme toggle. Persist `localStorage`; no-flash handled by the shared theme init partial.
(function () {
    var STORAGE_KEY = 'kost-theme';

    function getSaved() {
        try {
            var saved = window.localStorage.getItem(STORAGE_KEY);
            if (saved === 'dark' || saved === 'light') { return saved; }
        } catch (e) { /* ignore */ }
        return null;
    }

    function getPreferred() {
        var saved = getSaved();
        if (saved) { return saved; }
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function apply(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        var label = theme === 'dark' ? 'Mode terang' : 'Mode gelap';
        document.querySelectorAll('[data-kost-theme-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
            var icon = btn.querySelector('[data-kost-theme-icon]');
            if (icon) {
                icon.className = (theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars') + ' kost-icon';
            }
        });
    }

    function toggle() {
        var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        try { window.localStorage.setItem(STORAGE_KEY, next); } catch (e) { /* ignore */ }
        apply(next);
    }

    apply(getPreferred());

    document.addEventListener('DOMContentLoaded', function () {
        apply(document.documentElement.getAttribute('data-bs-theme') || getPreferred());
        document.querySelectorAll('[data-kost-theme-toggle]').forEach(function (btn) {
            btn.addEventListener('click', toggle);
        });
    });

    if (window.matchMedia) {
        var systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
        var onSystemThemeChange = function (event) {
            if (!getSaved()) { apply(event.matches ? 'dark' : 'light'); }
        };
        if (systemTheme.addEventListener) {
            systemTheme.addEventListener('change', onSystemThemeChange);
        } else if (systemTheme.addListener) {
            systemTheme.addListener(onSystemThemeChange);
        }
    }

    window.addEventListener('storage', function (event) {
        if (event.key === STORAGE_KEY || event.key === null) {
            apply(getPreferred());
        }
    });
})();
