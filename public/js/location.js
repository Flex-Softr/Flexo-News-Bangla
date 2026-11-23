/* Place picker pieces for the public site:
 *   [data-loc-cascade]  drop-down levels (বিভাগ → জেলা → …), the deepest choice goes into a hidden input
 *   [data-locwidget]    the home "area news" section: tabs (+ sub-place chips) or a filter, loading stories on demand
 * Both ask /location-feed/{id}, which is cached on the server. Without JavaScript the first tab / the archive form still work. */
(function () {
    'use strict';
    var cache = {};

    function feed(base, id) {
        var url = base.replace(/\/$/, '') + (id ? '/' + id : '');
        if (cache[url]) return Promise.resolve(cache[url]);
        return fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (d) { cache[url] = d; return d; });
    }

    /* ---------- cascade ---------- */
    function initCascade(box) {
        var value = box.querySelector('[data-value]'), levels = box.querySelector('[data-levels]'), base = box.getAttribute('data-feed');
        var onPick = box.onPick || null;

        function setValue() {
            var sels = levels.querySelectorAll('select'), v = '';
            sels.forEach(function (s) { if (s.value) v = s.value; });
            value.value = v;
            return v;
        }
        function addLevel(children) {
            if (!children.length) return;
            var s = document.createElement('select');
            s.setAttribute('data-level', '');
            s.setAttribute('aria-label', 'এলাকা');
            var first = document.createElement('option'); first.value = ''; first.textContent = '— সব —'; s.appendChild(first);
            children.forEach(function (c) { var o = document.createElement('option'); o.value = c.id; o.textContent = c.name; s.appendChild(o); });
            levels.appendChild(s);
        }
        levels.addEventListener('change', function (e) {
            var sel = e.target.closest('select'); if (!sel) return;
            var all = Array.prototype.slice.call(levels.querySelectorAll('select')), i = all.indexOf(sel);
            all.slice(i + 1).forEach(function (s) { s.remove(); });
            var v = setValue();
            if (sel.value) feed(base, sel.value).then(function (d) { addLevel(d.children); if (box._pick) box._pick(sel.value, d); });
            else if (box._pick) box._pick(v || '', null);
        });
        if (!levels.querySelector('select')) feed(base, 0).then(function (d) { addLevel(d.children); });
    }

    /* ---------- home widget ---------- */
    function initWidget(w) {
        var base = w.getAttribute('data-feed'), body = w.querySelector('[data-body]'), chips = w.querySelector('[data-chips]');
        var tabs = w.querySelectorAll('[data-tabs] [data-loc]'), token = 0;

        function show(id) {
            var t = ++token;
            body.classList.add('is-loading');
            return feed(base, id).then(function (d) {
                if (t !== token) return d;
                body.innerHTML = d.html; body.classList.remove('is-loading');
                return d;
            }).catch(function () { body.classList.remove('is-loading'); });
        }
        function setChips(d, rootId) {
            if (!chips) return;
            chips.innerHTML = '';
            if (d.parent && String(d.id) !== String(rootId)) { addChip('‹ ' + d.parent.name, d.parent.id, true); }
            d.children.forEach(function (c) { addChip(c.name, c.id, false); });
        }
        function addChip(text, id, back) {
            var b = document.createElement('button'); b.type = 'button'; b.setAttribute('data-loc', id); b.textContent = text;
            if (back) b.className = 'is-back';
            chips.appendChild(b);
        }

        if (w.getAttribute('data-style') === 'filter') {
            var box = w.querySelector('[data-loc-cascade]');
            box._pick = function (id) { if (id) show(id); };
            var current = box.querySelector('[data-value]').value;
            return;
        }
        var activeTab = tabs.length ? tabs[0].getAttribute('data-loc') : null;
        tabs.forEach(function (b) {
            b.addEventListener('click', function () {
                tabs.forEach(function (t) { t.classList.remove('is-active'); }); b.classList.add('is-active');
                activeTab = b.getAttribute('data-loc');
                show(activeTab).then(function (d) { if (d) setChips(d, activeTab); });
            });
        });
        if (chips) chips.addEventListener('click', function (e) {
            var b = e.target.closest('[data-loc]'); if (!b) return;
            var id = b.getAttribute('data-loc');
            show(id).then(function (d) { if (d) setChips(d, activeTab); });
        });
    }

    function boot() {
        document.querySelectorAll('[data-locwidget]').forEach(function (w) {
            // the widget's own cascade needs its _pick set before the cascade starts listening
            initWidget(w);
        });
        document.querySelectorAll('[data-loc-cascade]').forEach(initCascade);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
