<script>
    (function () {
        var theme = null;
        try {
            var saved = window.localStorage.getItem('kost-theme');
            if (saved === 'dark' || saved === 'light') {
                theme = saved;
            }
        } catch (e) {}

        if (!theme) {
            theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
                ? 'dark'
                : 'light';
        }

        document.documentElement.setAttribute('data-bs-theme', theme);
    })();
</script>
