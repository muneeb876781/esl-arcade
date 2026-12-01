{{-- Picks light/dark before the page draws (no flash). Default is light; a saved choice wins. --}}
<script>
    (function () {
        var saved = null;
        try { saved = localStorage.getItem('gh-theme'); } catch (e) {}
        function apply(t) { document.documentElement.setAttribute('data-theme', t); }
        apply(saved === 'dark' ? 'dark' : 'light');

        window.ghToggleTheme = function () {
            var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            apply(next);
            try { localStorage.setItem('gh-theme', next); } catch (e) {}
        };
    })();
</script>
