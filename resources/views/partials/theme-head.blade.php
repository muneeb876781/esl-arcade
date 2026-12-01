{{-- Picks light/dark before the page draws (no flash). Saved choice wins, otherwise the device setting. --}}
<script>
    (function () {
        var saved = null;
        try { saved = localStorage.getItem('gh-theme'); } catch (e) {}
        var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
        function apply(t) { document.documentElement.setAttribute('data-theme', t); }
        apply(saved || (mq && mq.matches ? 'dark' : 'light'));

        // follow the device while the user hasn't picked a mode
        if (mq && !saved && mq.addEventListener) {
            mq.addEventListener('change', function (e) {
                var s = null; try { s = localStorage.getItem('gh-theme'); } catch (x) {}
                if (!s) apply(e.matches ? 'dark' : 'light');
            });
        }

        window.ghToggleTheme = function () {
            var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            apply(next);
            try { localStorage.setItem('gh-theme', next); } catch (e) {}
        };
    })();
</script>
