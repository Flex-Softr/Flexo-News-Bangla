/* Header drop-downs: menu > sub-menu > nested sub-menu.
 * The menu bar scrolls sideways on small screens (overflow), which would clip an absolutely placed list,
 * so the list is copied into a fixed panel under the item. Hover opens it with a mouse, the ▾ button with touch/keyboard. */
(function () {
    'use strict';
    var panel = null, openItem = null, timer = null;
    var canHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;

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
            if (t) { t.parentNode.classList.toggle('is-open'); e.preventDefault(); }
        });
    }

    document.addEventListener('click', function (e) {
        var caret = e.target.closest && e.target.closest('.nav__caret');
        if (caret) { var item = caret.closest('[data-sub]'); openItem === item ? close() : open(item); return; }
        if (panel && !panel.contains(e.target)) close();
    });
    if (canHover) {
        document.addEventListener('mouseover', function (e) {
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
