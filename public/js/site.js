/*
 * Public site script (plain JS, no framework, ~4 KB).
 *   1. Top loading bar on navigation + image fade-in      (smooth loader)
 *   2. Slide-out menu, search toggle, home tabs
 *   3. "Load more" / infinite scroll on listings           (dynamic pagination)
 *   4. Click-to-play video facade
 *   5. View counter (public pages are cached, so PHP does not see a normal page view)
 */
(function () {
    'use strict';

    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    /* ---------- 1. loader + image fade ---------- */
    var loader = $('#loader');
    var loaderTimer;

    function loaderStart() {
        if (!loader) { return; }
        clearTimeout(loaderTimer);
        loader.className = 'loader';
        void loader.offsetWidth;            // restart the CSS transition
        loader.className = 'loader is-on';
    }
    function loaderDone() {
        if (!loader) { return; }
        loader.className = 'loader is-done';
        loaderTimer = setTimeout(function () { loader.className = 'loader'; }, 700);
    }

    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        if (a.target && a.target !== '_self') { return; }
        if (a.hasAttribute('download') || a.hasAttribute('data-no-loader') || a.closest('[data-more]')) { return; }
        if (a.origin !== location.origin) { return; }
        if (a.pathname === location.pathname && a.search === location.search) { return; }   // same page / #hash
        loaderStart();
    });
    document.addEventListener('submit', function (e) { if (!e.defaultPrevented) { loaderStart(); } });
    // Back/forward cache restores the page without reloading it: stop the bar.
    window.addEventListener('pageshow', loaderDone);

    function watchImages(root) {
        $$('img.fade:not(.is-loaded)', root).forEach(function (img) {
            var show = function () { img.classList.add('is-loaded'); };
            if (img.complete) { show(); } else { img.addEventListener('load', show); img.addEventListener('error', show); }
        });
    }
    watchImages(document);

    /* ---------- 2. drawer, search, tabs ---------- */
    var drawer = $('#drawer');
    var overlay = $('.drawer-overlay');

    function drawerToggle(open) {
        if (!drawer) { return; }
        if (open) {
            overlay.hidden = false;
            requestAnimationFrame(function () { overlay.classList.add('is-on'); });
        } else {
            overlay.classList.remove('is-on');
            setTimeout(function () { overlay.hidden = true; }, 250);
        }
        drawer.classList.toggle('is-open', open);
        drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
        document.body.classList.toggle('no-scroll', open);
    }
    $$('[data-drawer-open]').forEach(function (b) { b.addEventListener('click', function () { drawerToggle(true); }); });
    $$('[data-drawer-close]').forEach(function (b) { b.addEventListener('click', function () { drawerToggle(false); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { drawerToggle(false); } });

    var searchBox = $('[data-search]');
    if (searchBox) {
        $$('[data-search-toggle]').forEach(function (toggle) {
            toggle.addEventListener('click', function () {
                searchBox.hidden = !searchBox.hidden;
                if (!searchBox.hidden) { $('input', searchBox).focus(); }
            });
        });
    }

    $$('[data-tabs]').forEach(function (box) {
        $$('[data-tab]', box).forEach(function (btn) {
            btn.addEventListener('click', function () {
                $$('[data-tab]', box).forEach(function (b) { b.classList.toggle('is-active', b === btn); });
                $$('[data-panel]', box).forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== btn.getAttribute('data-tab'); });
            });
        });
    });

    /* ---------- 3. load more / infinite scroll ----------
       We fetch the NEXT page (a normal, cached HTML page), pick its items out and
       append them. No extra API: it works with the full-page cache and without JS
       the same button is just a link to page 2. */
    var more = $('[data-more]');
    var list = $('[data-list]');

    if (more && list && 'fetch' in window && 'DOMParser' in window) {
        var busy = false;
        var observer = null;

        var skeletons = function (add) {
            if (!add) { $$('.skeleton', list).forEach(function (s) { s.remove(); }); return; }
            var count = list.classList.contains('vgrid') ? 3 : 2;
            for (var i = 0; i < count; i++) {
                var s = document.createElement('div');
                s.className = 'skeleton';
                list.appendChild(s);
            }
        };

        var loadNext = function () {
            var url = more.getAttribute('data-next');
            if (busy || !url) { return; }
            busy = true;
            more.classList.add('is-loading');
            skeletons(true);
            loaderStart();

            fetch(url, { headers: { 'Accept': 'text/html' }, credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var nextList = $('[data-list]', doc);
                    var nextMore = $('[data-more]', doc);
                    if (!nextList) { throw new Error('no list'); }

                    skeletons(false);
                    Array.prototype.slice.call(nextList.children).forEach(function (item) {
                        item = document.importNode(item, true);
                        item.classList.add('is-new');
                        list.appendChild(item);
                    });
                    watchImages(list);

                    if (nextMore) {
                        more.setAttribute('data-next', nextMore.getAttribute('data-next'));
                        more.querySelector('a').href = nextMore.getAttribute('data-next');
                        more.classList.remove('is-loading');
                    } else {
                        if (observer) { observer.disconnect(); }
                        more.remove();
                    }
                    try { history.replaceState(null, '', location.href); } catch (x) { /* ignore */ }
                    loaderDone();
                })
                .catch(function () {
                    // Anything went wrong: fall back to a normal page load.
                    location.href = url;
                })
                .then(function () { busy = false; });
        };

        more.querySelector('a').addEventListener('click', function (e) { e.preventDefault(); loadNext(); });

        if (more.getAttribute('data-mode') === 'infinite' && 'IntersectionObserver' in window) {
            observer = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) { loadNext(); }
            }, { rootMargin: '500px 0px' });
            observer.observe(more);
        }
    }

    /* ---------- 4. video facade ---------- */
    $$('.player[data-embed]').forEach(function (box) {
        box.addEventListener('click', function () {
            var frame = document.createElement('iframe');
            frame.src = box.getAttribute('data-embed');
            frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            frame.allowFullscreen = true;
            frame.title = 'ভিডিও';
            box.innerHTML = '';
            box.appendChild(frame);
        }, { once: true });
    });

    /* ---------- 4a. share / photo-card events -> our own stats + Google Analytics ---------- */
    window.portalEvent = function (type, label) {
        var story = document.querySelector('[data-hit-url]');
        if (story && navigator.sendBeacon) { navigator.sendBeacon(story.getAttribute('data-hit-url') + '/' + type); }
        if (window.gtag) { window.gtag('event', type === 'card' ? 'photo_card_download' : 'share', { method: label || '' }); }
    };
    document.addEventListener('click', function (e) {
        var link = e.target.closest('.sharebox__links a, .sharebox__links button, [data-native-share]');
        if (link) { window.portalEvent('share', (link.textContent || '').trim()); }
    });

    /* ---------- 4b. share box: copy link + native share sheet (phones) ---------- */
    function toast(text) {
        var el = $('#toast');
        if (!el) { el = document.createElement('div'); el.id = 'toast'; document.body.appendChild(el); }
        el.textContent = text;
        el.className = 'toast is-on';
        clearTimeout(toast.t);
        toast.t = setTimeout(function () { el.className = 'toast'; }, 1800);
    }
    $$('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-copy');
            var done = function () { toast('লিংক কপি হয়েছে ✓'); };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done, function () { window.prompt('লিংক কপি করুন:', url); });
            } else { window.prompt('লিংক কপি করুন:', url); }
        });
    });

    // print: the button opens the browser's print dialog; the page's @media print CSS removes ads, menus and side content
    $$('[data-print]').forEach(function (btn) { btn.addEventListener('click', function () { window.print(); }); });
    window.addEventListener('beforeprint', function () {
        $$('img[loading="lazy"]').forEach(function (img) { img.loading = 'eager'; });   // lazy photos must be loaded before printing
        $$('[data-print-date]').forEach(function (el) {
            var d = new Date();
            el.textContent = d.toLocaleDateString('bn-BD', { year: 'numeric', month: 'long', day: 'numeric' }) + ', ' + d.toLocaleTimeString('bn-BD', { hour: '2-digit', minute: '2-digit', hour12: false });
        });
    });
    $$('[data-native-share]').forEach(function (btn) {
        if (!navigator.share) { return; }   // desktop browsers: the buttons next to it are enough
        btn.hidden = false;
        btn.addEventListener('click', function () {
            navigator.share({ title: btn.getAttribute('data-title'), url: btn.getAttribute('data-url') }).catch(function () {});
        });
    });

    /* ---------- 5. view counter ---------- */
    var story = $('[data-hit-url]');
    if (story && 'sendBeacon' in navigator) {
        var url = story.getAttribute('data-hit-url');
        var key = 'hit:' + url;
        var counted = false;
        try { counted = !!sessionStorage.getItem(key); if (!counted) { sessionStorage.setItem(key, '1'); } } catch (e) { /* private mode */ }
        if (!counted) {
            // Wait a moment so quick bounces and simple bots are not counted.
            setTimeout(function () { navigator.sendBeacon(url); }, 3000);
        }
    }
})();

/* contact / send-news form: stamp the time the page was opened (anti-spam: bots submit instantly) */
(function () {
    var f = document.querySelector('[data-ts]');
    if (f) { f.value = String(Date.now()); }
})();

/* header menu strip: swipe hint (edge fade), keep the current section in view, mouse drag on desktop */
(function () {
    var strip = document.querySelector('.nav__scroll');
    if (!strip) { return; }

    function edges() {
        var max = strip.scrollWidth - strip.clientWidth;
        strip.classList.toggle('has-left', strip.scrollLeft > 4);
        strip.classList.toggle('has-right', strip.scrollLeft < max - 4);
    }
    strip.addEventListener('scroll', function () {
        edges();
        window.dispatchEvent(new Event('scroll')); // nav.js closes an open sub-menu panel on scroll
    }, { passive: true });
    window.addEventListener('resize', edges);

    // bring the active section into view (e.g. you opened "খেলা" and it is the 9th item)
    var active = strip.querySelector('a.is-active');
    if (active && strip.scrollWidth > strip.clientWidth) {
        strip.scrollLeft = Math.max(0, active.offsetLeft - (strip.clientWidth - active.offsetWidth) / 2);
    }
    edges();

    // one small "there is more" nudge per visit on touch screens
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var seen = false;
    try { seen = !!sessionStorage.getItem('nav-nudge'); sessionStorage.setItem('nav-nudge', '1'); } catch (e) { /* private mode */ }
    if (!seen && !reduce && !active && 'ontouchstart' in window && strip.scrollWidth > strip.clientWidth + 40) {
        setTimeout(function () { strip.scrollTo({ left: 56, behavior: 'smooth' }); setTimeout(function () { strip.scrollTo({ left: 0, behavior: 'smooth' }); }, 700); }, 900);
    }

    // desktop: drag with the mouse (touch screens already swipe natively)
    var down = false, startX = 0, startLeft = 0, moved = false;
    strip.addEventListener('pointerdown', function (e) {
        if (e.pointerType !== 'mouse' || e.button !== 0) { return; }
        down = true; moved = false; startX = e.clientX; startLeft = strip.scrollLeft;
    });
    window.addEventListener('pointermove', function (e) {
        if (!down) { return; }
        var dx = e.clientX - startX;
        if (Math.abs(dx) > 5) { moved = true; strip.classList.add('is-dragging'); }
        if (moved) { strip.scrollLeft = startLeft - dx; }
    });
    window.addEventListener('pointerup', function () { down = false; strip.classList.remove('is-dragging'); });
    strip.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
})();

/* slide-out menu: smooth open / close of the sub-menus (the chevron turns with CSS) */
(function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!document.documentElement.animate) { return; }
    Array.prototype.forEach.call(document.querySelectorAll('.drawer__list details'), function (d) {
        var s = d.querySelector(':scope > summary'), ul = d.querySelector(':scope > ul');
        if (!s || !ul) { return; }
        s.addEventListener('click', function (e) {
            e.preventDefault();
            if (d._anim) { d._anim.cancel(); d._anim = null; }
            if (reduce) { d.open = !d.open; return; }
            var h;
            if (!d.open) {
                d.open = true; h = ul.offsetHeight;
                d._anim = ul.animate({ height: ['0px', h + 'px'], opacity: [0, 1] }, { duration: 240, easing: 'ease' });
                d._anim.onfinish = function () { d._anim = null; };
            } else {
                h = ul.offsetHeight;
                d._anim = ul.animate({ height: [h + 'px', '0px'], opacity: [1, 0] }, { duration: 200, easing: 'ease' });
                d._anim.onfinish = function () { d.open = false; d._anim = null; };
            }
        });
    });
})();
