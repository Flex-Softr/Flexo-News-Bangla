/* Menu builder: a flat, ordered list of rows {type, ref, name, label, url, new_tab, active, depth}.
 * Depth 0 = menu, 1 = sub-menu, 2 = nested sub-menu. Moves always carry the item's children with it.
 * On save the list is sent as JSON; the server checks every row again. */
(function () {
    'use strict';
    var form = document.getElementById('menu-form'); if (!form) return;
    var MAX = 2, items = JSON.parse(form.getAttribute('data-items') || '[]');
    var list = document.getElementById('mb-list'), empty = document.getElementById('mb-empty'), count = document.getElementById('mb-count');
    var dragFrom = null;
    var ICONS = {};
    var tpl = document.getElementById('mb-icons');
    if (tpl) { [].forEach.call(tpl.content.querySelectorAll('i[data-i]'), function (n) { ICONS[n.getAttribute('data-i')] = n.innerHTML; }); }

    function blockEnd(i) { var j = i + 1; while (j < items.length && items[j].depth > items[i].depth) j++; return j; }
    function blockMax(i) { var m = items[i].depth, e = blockEnd(i); for (var k = i; k < e; k++) m = Math.max(m, items[k].depth); return m; }
    function shift(i, d) { var e = blockEnd(i); for (var k = i; k < e; k++) items[k].depth += d; }

    function up(i) {
        var d = items[i].depth, p = i - 1;
        while (p >= 0 && items[p].depth > d) p--;
        if (p < 0 || items[p].depth < d) return;
        var blk = items.splice(i, blockEnd(i) - i); items.splice.apply(items, [p, 0].concat(blk)); render();
    }
    function down(i) {
        var e = blockEnd(i);
        if (e >= items.length || items[e].depth !== items[i].depth) return;
        var e2 = blockEnd(e), blk = items.splice(i, e - i);
        items.splice.apply(items, [e2 - blk.length, 0].concat(blk)); render();
    }
    function indent(i) {
        if (i === 0 || items[i - 1].depth < items[i].depth || blockMax(i) >= MAX) return;
        shift(i, 1); render();
    }
    function outdent(i) { if (items[i].depth === 0) return; shift(i, -1); render(); }
    function remove(i) {
        var e = blockEnd(i), n = e - i;
        if (n > 1 && !confirm('এর নিচের ' + (n - 1) + 'টি সাব-আইটেমও মুছে যাবে। মুছবেন?')) return;
        items.splice(i, n); render();
    }
    /* drop a dragged block before row `to` (as a sibling) or inside it (as first child) */
    function drop(from, to, inside) {
        var e = blockEnd(from);
        if (to >= from && to < e) return;
        var blk = items.splice(from, e - from);
        if (to > from) to -= blk.length;
        var at = inside ? to + 1 : to, depth = inside ? items[to].depth + 1 : (items[to] ? items[to].depth : 0);
        var prevDepth = at > 0 ? items[at - 1].depth : -1;
        depth = Math.max(0, Math.min(depth, prevDepth + 1));
        var span = Math.max.apply(null, blk.map(function (b) { return b.depth; })) - blk[0].depth;
        depth = Math.min(depth, MAX - span);
        var delta = depth - blk[0].depth;
        blk.forEach(function (b) { b.depth += delta; });
        items.splice.apply(items, [at, 0].concat(blk)); render();
    }

    function btn(icon, title, fn, disabled) {
        var b = document.createElement('button'); b.type = 'button'; b.innerHTML = ICONS[icon] || ''; b.title = title; b.setAttribute('aria-label', title); b.className = 'mb__btn';
        if (disabled) b.disabled = true; else b.addEventListener('click', fn);
        return b;
    }
    var TYPE = { category: 'বিভাগ', location: 'লোকেশন', link: 'লিংক' };

    function render() {
        list.innerHTML = '';
        items.forEach(function (it, i) {
            var li = document.createElement('li');
            li.className = 'mb__item mb__d' + it.depth + (it.active ? '' : ' is-off');
            li.draggable = false;
            var handle = document.createElement('span'); handle.className = 'mb__handle'; handle.innerHTML = ICONS.grip; handle.title = 'টেনে সরান';
            handle.addEventListener('mousedown', function () { li.draggable = true; });
            handle.addEventListener('touchstart', function () { li.draggable = false; }, { passive: true });
            li.addEventListener('dragstart', function (e) { dragFrom = i; li.classList.add('is-drag'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(i)); });
            li.addEventListener('dragend', function () { dragFrom = null; li.draggable = false; render(); });
            li.addEventListener('dragover', function (e) {
                if (dragFrom === null) return; e.preventDefault();
                var r = li.getBoundingClientRect(), lower = e.clientY > r.top + r.height / 2;
                li.classList.toggle('drop-before', !lower); li.classList.toggle('drop-inside', lower);
            });
            li.addEventListener('dragleave', function () { li.classList.remove('drop-before', 'drop-inside'); });
            li.addEventListener('drop', function (e) {
                e.preventDefault();
                var r = li.getBoundingClientRect(), lower = e.clientY > r.top + r.height / 2;
                if (dragFrom !== null) drop(dragFrom, i, lower);
            });

            var tag = document.createElement('span'); tag.className = 'mb__type'; tag.textContent = TYPE[it.type];
            var label = document.createElement('input'); label.type = 'text'; label.className = 'mb__label'; label.maxLength = 100;
            label.value = it.type === 'link' ? (it.label || '') : (it.label || ''); label.placeholder = it.type === 'link' ? 'নাম' : it.name;
            label.addEventListener('input', function () { it.label = label.value; });
            var meta = document.createElement('div'); meta.className = 'mb__main'; meta.appendChild(label);
            if (it.type === 'link') {
                var url = document.createElement('input'); url.type = 'text'; url.className = 'mb__url'; url.value = it.url || ''; url.placeholder = '/about বা https://…';
                url.addEventListener('input', function () { it.url = url.value; });
                meta.appendChild(url);
            } else {
                var nm = document.createElement('small'); nm.className = 'muted'; nm.textContent = it.name; meta.appendChild(nm);
            }
            var nt = document.createElement('label'); nt.className = 'mb__chk'; nt.title = 'নতুন ট্যাবে খুলবে';
            var cb1 = document.createElement('input'); cb1.type = 'checkbox'; cb1.checked = !!it.new_tab; cb1.addEventListener('change', function () { it.new_tab = cb1.checked; });
            nt.appendChild(cb1); nt.insertAdjacentHTML('beforeend', ' ' + ICONS.out);
            var on = document.createElement('label'); on.className = 'mb__chk'; on.title = 'দেখাবে';
            var cb2 = document.createElement('input'); cb2.type = 'checkbox'; cb2.checked = !!it.active;
            cb2.addEventListener('change', function () { it.active = cb2.checked; li.classList.toggle('is-off', !cb2.checked); });
            on.appendChild(cb2); on.appendChild(document.createTextNode(' দেখাও'));

            var canUp = false, p = i - 1; while (p >= 0 && items[p].depth > it.depth) p--; canUp = p >= 0 && items[p].depth === it.depth;
            var e = blockEnd(i), canDown = e < items.length && items[e].depth === it.depth;
            var tools = document.createElement('span'); tools.className = 'mb__tools';
            tools.appendChild(btn('up', 'উপরে', function () { up(i); }, !canUp));
            tools.appendChild(btn('down', 'নিচে', function () { down(i); }, !canDown));
            tools.appendChild(btn('left', 'বাইরে আনুন', function () { outdent(i); }, it.depth === 0));
            tools.appendChild(btn('right', 'সাব-মেনু করুন', function () { indent(i); }, i === 0 || items[i - 1].depth < it.depth || blockMax(i) >= MAX));
            tools.appendChild(btn('x', 'মুছুন', function () { remove(i); }));

            [handle, tag, meta, nt, on, tools].forEach(function (n) { li.appendChild(n); });
            list.appendChild(li);
        });
        empty.hidden = items.length > 0;
        count.textContent = items.length ? '(' + items.length + 'টি)' : '';
    }

    /* ---- adding ---- */
    function add(row) { items.push(Object.assign({ label: '', url: null, new_tab: false, active: true, depth: 0 }, row)); render(); list.lastChild && list.lastChild.scrollIntoView({ block: 'nearest' }); }
    form.addEventListener('click', function (e) {
        var c = e.target.closest('[data-add-cat]');
        if (c) add({ type: 'category', ref: +c.getAttribute('data-add-cat'), name: c.getAttribute('data-name') });
        var q = e.target.closest('[data-quick]');
        if (q) { e.preventDefault(); var p = q.getAttribute('data-quick').split('|'); add({ type: 'link', ref: null, name: p[0], label: p[0], url: p[1] }); }
    });
    var addLink = document.getElementById('mb-add-link');
    addLink.addEventListener('click', function () {
        var l = document.getElementById('mb-link-label'), u = document.getElementById('mb-link-url');
        if (!l.value.trim() || !/^(https?:\/\/\S+|\/\S*)$/.test(u.value.trim())) { alert('নাম এবং সঠিক ঠিকানা (/ বা http:// দিয়ে শুরু) দিন।'); return; }
        add({ type: 'link', ref: null, name: l.value.trim(), label: l.value.trim(), url: u.value.trim() }); l.value = ''; u.value = '';
    });
    var loc = document.getElementById('mb-loc'), res = document.getElementById('mb-loc-results'), t;
    if (loc) loc.addEventListener('input', function () {
        clearTimeout(t); t = setTimeout(function () {
            if (!loc.value.trim()) { res.innerHTML = ''; return; }
            fetch(form.getAttribute('data-search') + '?q=' + encodeURIComponent(loc.value), { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); }).then(function (rows) {
                    res.innerHTML = '';
                    rows.forEach(function (r) {
                        var b = document.createElement('button'); b.type = 'button'; b.textContent = '+ ' + r.label;
                        b.addEventListener('click', function () { add({ type: 'location', ref: r.id, name: r.label }); });
                        res.appendChild(b);
                    });
                });
        }, 200);
    });

    form.addEventListener('submit', function (e) {
        // the "start from auto copy" button belongs to another form; this is the real save
        document.getElementById('menu-tree').value = JSON.stringify(items.map(function (it) {
            return { type: it.type, ref: it.ref, label: it.label || '', url: it.url, new_tab: !!it.new_tab, active: !!it.active, depth: it.depth };
        }));
    });
    render();
})();
