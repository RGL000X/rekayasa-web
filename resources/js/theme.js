// eM-Kost Light/Dark theme toggle. Persist `localStorage`. No-flash handled by inline script in layout.
(function () {
    var STORAGE_KEY = 'kost-theme';

    function getPreferred() {
        try {
            var saved = window.localStorage.getItem(STORAGE_KEY);
            if (saved === 'dark' || saved === 'light') { return saved; }
        } catch (e) { /* ignore */ }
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
})();
