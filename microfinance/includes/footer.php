    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            var root = document.documentElement;
            var checkbox = document.getElementById('themeToggle');
            function applyTheme(theme) {
                root.setAttribute('data-theme', theme);
                localStorage.setItem('mf-theme', theme);
                if (checkbox) checkbox.checked = (theme === 'dark');
            }
            if (checkbox) {
                checkbox.addEventListener('change', function() {
                    applyTheme(this.checked ? 'dark' : 'light');
                });
            }
            if (checkbox) {
                var t = root.getAttribute('data-theme');
                checkbox.checked = (t === 'dark');
            }
        })();
        (function() {
            var loading = document.getElementById('page-loading');
            if (!loading) return;
            function isInternalLink(a) {
                var href = a.getAttribute('href');
                if (!href || href === '#' || href.startsWith('javascript:')) return false;
                if (a.target === '_blank') return false;
                try {
                    var url = new URL(href, window.location.origin);
                    return url.origin === window.location.origin;
                } catch (e) {
                    return true;
                }
            }
            document.addEventListener('click', function(e) {
                var a = e.target.closest('a[href]');
                if (!a || !isInternalLink(a)) return;
                loading.classList.add('show');
            }, true);
        })();
    </script>
</body>
</html>
