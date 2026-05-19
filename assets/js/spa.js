// ===== SPA Navigation - keeps music playing across page changes =====
(function () {
    'use strict';

    var mainEl = document.querySelector('main.container');
    if (!mainEl) return;

    // Pages that must do a real full reload
    var RELOAD_PAGES = ['logout.php', '/admin/', 'login.php', 'register.php', 'profile.php'];

    function mustReload(url) {
        if (!url || url.charAt(0) === '#') return true;
        for (var i = 0; i < RELOAD_PAGES.length; i++) {
            if (url.indexOf(RELOAD_PAGES[i]) !== -1) return true;
        }
        // External links
        if (url.indexOf('http') === 0 && url.indexOf(location.hostname) === -1) return true;
        return false;
    }

    // Also reload if current page is a reload page (e.g. form on login.php)
    function currentPageMustReload() {
        return mustReload(window.location.pathname);
    }

    function navigate(url, push) {
        mainEl.style.opacity = '0.5';
        mainEl.style.transition = 'opacity 0.15s';

        fetch(url, { credentials: 'same-origin' })
            .then(function(r){ return r.text(); })
            .then(function(html){
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var newMain = doc.querySelector('main.container');
                if (!newMain) { window.location.href = url; return; }

                mainEl.innerHTML = newMain.innerHTML;
                mainEl.style.opacity = '1';

                var t = doc.querySelector('title');
                if (t) document.title = t.textContent;

                if (push) history.pushState({ url: url }, '', url);
                window.scrollTo(0, 0);

                // Re-run inline scripts in new content (only non-bound ones)
                mainEl.querySelectorAll('script').forEach(function(old){
                    var s = document.createElement('script');
                    s.textContent = old.textContent;
                    document.head.appendChild(s);
                    document.head.removeChild(s);
                });
            })
            .catch(function(){ window.location.href = url; });
    }

    // Intercept link clicks
    document.addEventListener('click', function(e){
        var a = e.target.closest('a[href]');
        if (!a) return;
        var href = a.getAttribute('href');
        if (mustReload(href)) return;
        if (a.target === '_blank') return;
        if (a.hasAttribute('data-spa-skip')) return; // skip SPA for this link
        e.preventDefault();
        navigate(href, true);
    });

    // Intercept form submits
    document.addEventListener('submit', function(e){
        var form = e.target;

        // Skip if form has data-spa-skip attribute
        if (form.hasAttribute('data-spa-skip')) return;

        var action = form.getAttribute('action') || '';
        var resolvedAction = action || window.location.pathname;

        // Skip if current page or action is a reload page
        if (mustReload(resolvedAction)) return;
        if (currentPageMustReload()) return;

        // Skip file uploads
        if (form.enctype === 'multipart/form-data') return;

        e.preventDefault();

        var method = (form.method || 'get').toLowerCase();

        if (method === 'get') {
            var params = new URLSearchParams(new FormData(form)).toString();
            var url = resolvedAction + (params ? '?' + params : '');
            navigate(url, true);
            return;
        }

        // POST
        var data = new FormData(form);
        fetch(resolvedAction, { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function(r){
                // If redirected after POST (e.g. after comment/rating), do a real reload
                // to ensure session/header updates correctly
                if (r.redirected) {
                    window.location.href = r.url;
                    return null;
                }
                return r.text();
            })
            .then(function(html){
                if (!html) return;
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var newMain = doc.querySelector('main.container');
                if (!newMain) return;
                mainEl.innerHTML = newMain.innerHTML;
                mainEl.querySelectorAll('script').forEach(function(old){
                    var s = document.createElement('script');
                    s.textContent = old.textContent;
                    document.head.appendChild(s);
                    document.head.removeChild(s);
                });
                window.scrollTo(0, 0);
            })
            .catch(function(){ form.submit(); });
    });

    // Back/forward
    window.addEventListener('popstate', function(e){
        if (e.state && e.state.url) navigate(e.state.url, false);
    });

    history.replaceState({ url: window.location.href }, '', window.location.href);
})();
