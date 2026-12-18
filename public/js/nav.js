/* Header drop-downs: menu > sub-menu > nested sub-menu.
 * The menu bar scrolls sideways on small screens (overflow), which would clip an absolutely placed list,
 * so the list is copied into a fixed panel under the item. Hover opens it with a mouse, the ▾ button with touch/keyboard. */
(function () {
    'use strict';
    var panel = null, openItem = null, timer = null;
    var canHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;
    // Finger taps: tapping a menu name that has a sub-menu must OPEN the sub-menu (not jump to the page).
    // The page itself stays reachable through the "সব দেখুন" link at the top of the list.
    // Phones (<= 680px): the strip shows main menus only and a tap goes straight to the page; sub-menus live in the ☰ drawer.
    function phone() { return window.matchMedia('(max-width: 680px)').matches; }
    var touching = !canHover;
    document.addEventListener('pointerdown', function (e) { touching = e.pointerType !== 'mouse'; }, true);

    function addAllLinks(root, parentHref, label, newTab) {
        var ul = root.querySelector('ul'); if (!ul) return;
        var li = document.createElement('li'); li.className = 'navsub__all';
        var a = document.createElement('a'); a.href = parentHref; a.textContent = 'সব দেখুন — ' + label;
        if (newTab) { a.target = '_blank'; a.rel = 'noopener'; }
        li.appendChild(a); ul.insertBefore(li, ul.firstChild);
    }

    function close() {
        clearTimeout(timer);
        if (panel) { panel.remove(); panel = null; }
        if (openItem) {
            openItem.classList.remove('is-open');
            var b = openItem.querySelector('.nav__caret'); if (b) b.setAttribute('aria-expanded', 'false');
            openItem = null;
        }
    }
    function later() { clearTimeout(timer); timer = setTimeout(close, 220); }

    function open(item) {
        if (openItem === item) return;
        close();
        var tpl = item.querySelector('[data-subtpl]'); if (!tpl) return;
        panel = document.createElement('div');
        panel.className = 'navpanel';
        panel.appendChild(tpl.content.cloneNode(true));
        var top = item.querySelector(':scope > a');
        if (touching && top) { addAllLinks(panel, top.href, top.textContent.trim(), top.target === '_blank'); }
        if (touching) {
            panel.querySelectorAll('li.has-sub').forEach(function (li) {
                var link = li.querySelector(':scope > a');
                var kids = li.querySelector(':scope > .navsub');
                if (link && kids) { addAllLinks(li, link.href, link.textContent.trim(), link.target === '_blank'); }
            });
        }
        document.body.appendChild(panel);
        var r = item.getBoundingClientRect(), w = panel.offsetWidth;
        panel.style.top = Math.round(r.bottom) + 'px';
        panel.style.left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)) + 'px';
        // nested lists open to the left when there is no room on the right
        if (r.left + w + 230 > window.innerWidth) panel.classList.add('navpanel--left');
        openItem = item; item.classList.add('is-open');
        var b = item.querySelector('.nav__caret'); if (b) b.setAttribute('aria-expanded', 'true');

        panel.addEventListener('mouseenter', function () { clearTimeout(timer); });
        panel.addEventListener('mouseleave', function () { if (canHover) later(); });
        panel.addEventListener('click', function (e) {
            var t = e.target.closest('.navsub__toggle');
            if (t) { t.parentNode.classList.toggle('is-open'); e.preventDefault(); return; }
            // finger: tapping the name of an entry that has children opens its list
            var a = touching && e.target.closest('li.has-sub > a');
            if (a) { a.parentNode.classList.toggle('is-open'); e.preventDefault(); }
        });
    }

    document.addEventListener('click', function (e) {
        if (phone()) { close(); return; }
        var caret = e.target.closest && e.target.closest('.nav__caret');
        if (caret) { var item = caret.closest('[data-sub]'); openItem === item ? close() : open(item); return; }
        var label = touching && e.target.closest && e.target.closest('.nav__item[data-sub] > a');
        if (label) { e.preventDefault(); var it = label.closest('[data-sub]'); openItem === it ? close() : open(it); return; }
        if (panel && !panel.contains(e.target)) close();
    });
    if (canHover) {
        document.addEventListener('mouseover', function (e) {
            if (phone()) return;
            var item = e.target.closest && e.target.closest('[data-sub]');
            if (item) { clearTimeout(timer); open(item); }
        });
        document.addEventListener('mouseout', function (e) {
            var item = e.target.closest && e.target.closest('[data-sub]');
            if (item && !(e.relatedTarget && item.contains(e.relatedTarget))) later();
        });
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    window.addEventListener('resize', close);
    window.addEventListener('scroll', function () { if (panel) close(); }, { passive: true });
})();

/* Desktop menu strip: when there are more menu items than fit, show ‹ › arrows, edge fade,
 * mouse-wheel and click-and-drag sideways scrolling (phones already swipe with a finger). */
(function () {
    'use strict';
    var strip = document.querySelector('.nav__scroll'); if (!strip) return;
    var wrap = document.createElement('div'); wrap.className = 'nav__wrap';
    strip.parentNode.insertBefore(wrap, strip); wrap.appendChild(strip);
    function btn(dir, label) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'nav__arrow nav__arrow--' + dir;
        b.setAttribute('aria-label', label); b.hidden = true; b.textContent = dir === 'prev' ? '‹' : '›'; wrap.appendChild(b);
        b.addEventListener('click', function () { strip.scrollBy({ left: (dir === 'prev' ? -1 : 1) * strip.clientWidth * 0.7, behavior: 'smooth' }); });
        return b;
    }
    // In a right-to-left page scrollLeft is negative; this site is left-to-right.
    var prev = btn('prev', 'আগের মেনু'), next = btn('next', 'পরের মেনু');
    function update() {
        var max = strip.scrollWidth - strip.clientWidth;
        prev.hidden = strip.scrollLeft <= 2;
        next.hidden = max <= 2 || strip.scrollLeft >= max - 2;
    }
    strip.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    if (window.ResizeObserver) new ResizeObserver(update).observe(strip);
    window.addEventListener('load', update); update();

    // wheel: vertical wheel moves the strip sideways while the mouse is over it
    strip.addEventListener('wheel', function (e) {
        if (strip.scrollWidth <= strip.clientWidth) return;
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) { strip.scrollLeft += e.deltaY; e.preventDefault(); }
    }, { passive: false });

    // click-and-drag with a mouse
    var down = false, sx = 0, sl = 0, moved = false;
    strip.addEventListener('mousedown', function (e) { if (e.button !== 0) return; down = true; moved = false; sx = e.pageX; sl = strip.scrollLeft; });
    window.addEventListener('mousemove', function (e) {
        if (!down) return; var dx = e.pageX - sx;
        if (Math.abs(dx) > 4) { moved = true; strip.classList.add('is-drag'); strip.scrollLeft = sl - dx; }
    });
    window.addEventListener('mouseup', function () { down = false; strip.classList.remove('is-drag'); });
    strip.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
    strip.addEventListener('dragstart', function (e) { e.preventDefault(); });
})();
