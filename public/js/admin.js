/*
 * Admin helpers (no framework).
 *  1. Sortable lists: drag a row by its ⠿ handle, or use ▲▼. When the list has
 *     data-url the new order is saved immediately with one small POST.
 *  2. Live preview of a chosen image file.
 *  3. Ad form: show the image fields or the code field depending on the type.
 */
(function () {
    'use strict';

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content;

    /* ---------- toast ---------- */
    var toastTimer;
    function toast(text, bad) {
        var el = document.getElementById('toast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'toast';
            document.body.appendChild(el);
        }
        el.textContent = text;
        el.className = 'toast is-on' + (bad ? ' toast--bad' : '');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { el.className = 'toast'; }, 1800);
    }

    /* ---------- sortable ---------- */
    function save(list) {
        var url = list.getAttribute('data-url');
        if (!url) { return; }
        var ids = Array.prototype.map.call(list.querySelectorAll(':scope > [data-id]'), function (row) {
            return Number(row.getAttribute('data-id'));
        });
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ ids: ids })
        }).then(function (r) {
            if (!r.ok) { throw new Error(r.status); }
            toast('ক্রম সংরক্ষিত ✓');
        }).catch(function () { toast('সংরক্ষণ হয়নি — পেজ রিফ্রেশ করে আবার চেষ্টা করুন', true); });
    }

    document.querySelectorAll('[data-sortable]').forEach(function (list) {
        var dragged = null;

        list.addEventListener('mousedown', function (e) {
            var row = e.target.closest('[data-id]');
            // Rows are only draggable while the handle is pressed, so text/inputs stay usable.
            if (row && row.parentNode === list) {
                row.draggable = !!e.target.closest('[data-handle]');
            }
        });
        list.addEventListener('dragstart', function (e) {
            dragged = e.target.closest('[data-id]');
            if (!dragged) { return; }
            e.dataTransfer.effectAllowed = 'move';
            try { e.dataTransfer.setData('text/plain', dragged.getAttribute('data-id')); } catch (x) { /* old Edge */ }
            requestAnimationFrame(function () { dragged.classList.add('is-dragging'); });
        });
        list.addEventListener('dragover', function (e) {
            if (!dragged) { return; }
            e.preventDefault();
            var over = e.target.closest('[data-id]');
            if (!over || over === dragged || over.parentNode !== list) { return; }
            var box = over.getBoundingClientRect();
            list.insertBefore(dragged, e.clientY < box.top + box.height / 2 ? over : over.nextSibling);
        });
        list.addEventListener('dragend', function () {
            if (!dragged) { return; }
            dragged.classList.remove('is-dragging');
            dragged.draggable = false;
            dragged = null;
            save(list);
        });
        list.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-move]');
            if (!btn) { return; }
            var row = btn.closest('[data-id]');
            if (btn.getAttribute('data-move') === 'up' && row.previousElementSibling) {
                list.insertBefore(row, row.previousElementSibling);
            } else if (btn.getAttribute('data-move') === 'down' && row.nextElementSibling) {
                list.insertBefore(row.nextElementSibling, row);
            } else { return; }
            row.classList.add('is-moved');
            setTimeout(function () { row.classList.remove('is-moved'); }, 600);
            save(list);
        });
    });

    /* ---------- image preview ---------- */
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var img = document.querySelector(input.getAttribute('data-preview'));
            var file = input.files && input.files[0];
            if (!img || !file) { return; }
            img.src = URL.createObjectURL(file);
            img.hidden = false;
        });
    });

    /* ---------- ad form ---------- */
    var adForm = document.querySelector('[data-ad-form]');
    if (adForm) {
        var type = adForm.querySelector('[data-ad-type]');
        var sync = function () {
            adForm.querySelector('[data-ad-image]').hidden = type.value !== 'image';
            adForm.querySelector('[data-ad-code]').hidden = type.value !== 'code';
        };
        type.addEventListener('change', sync);
        sync();
    }
})();

/* font dropdowns: show a live sample in the chosen font */
document.querySelectorAll('[data-font-select]').forEach(function (sel) {
    var sample = sel.closest('.settings__item') && sel.closest('.settings__item').querySelector('[data-font-sample]');
    if (!sample) { return; }
    function paint() { sample.style.fontFamily = '"' + sel.selectedOptions[0].dataset.family + '","Noto Sans Bengali",sans-serif'; }
    sel.addEventListener('change', paint); paint();
});

/*
 * Sidebar behaviour.
 *  - Desktop: the toggle button switches between full menu and an icon-only "rail" (remembered).
 *  - Phone/tablet (<= 900px): the menu is a drawer that slides over the page.
 *  - Each menu group can be collapsed/expanded (remembered); the group holding the current page stays open.
 */
(function () {
    'use strict';
    var root = document.documentElement;
    var MOBILE = 900;

    function store(key, val) { try { if (val === undefined) { return localStorage.getItem(key); } localStorage.setItem(key, val); } catch (e) { return null; } }

    var toggle = document.getElementById('sidebar-toggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            if (window.innerWidth > MOBILE) {
                var rail = root.classList.toggle('sb-rail');
                store('adm.sb', rail ? 'rail' : 'full');
            } else {
                root.classList.toggle('sb-open');
            }
        });
    }

    function closeDrawer() { root.classList.remove('sb-open'); }
    Array.prototype.forEach.call(document.querySelectorAll('[data-sidebar-close]'), function (el) { el.addEventListener('click', closeDrawer); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeDrawer(); } });
    window.addEventListener('resize', function () { if (window.innerWidth > MOBILE) { closeDrawer(); } });

    /* collapsible groups */
    var closed = {};
    try { closed = JSON.parse(store('adm.groups') || '{}') || {}; } catch (e) { closed = {}; }

    Array.prototype.forEach.call(document.querySelectorAll('.nav__group[data-group]'), function (group) {
        var key = group.getAttribute('data-group');
        var head = group.querySelector('.nav__head');
        function set(isClosed) {
            group.classList.toggle('is-closed', isClosed);
            if (head) { head.setAttribute('aria-expanded', isClosed ? 'false' : 'true'); }
        }
        set(!!closed[key] && !group.hasAttribute('data-has-active'));
        if (head) {
            head.addEventListener('click', function () {
                var now = !group.classList.contains('is-closed');
                set(now);
                closed[key] = now;
                store('adm.groups', JSON.stringify(closed));
            });
        }
    });

    /* keep the current page visible when the menu is long */
    var active = document.querySelector('.nav__item.is-active');
    if (active && active.scrollIntoView) { active.scrollIntoView({ block: 'nearest' }); }
})();


/* confirm() for any button with data-confirm, and bulk selection on the news list */
(function () {
    'use strict';
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-confirm]');
        if (b && !window.confirm(b.getAttribute('data-confirm'))) { e.preventDefault(); }
    });
    var form = document.getElementById('bulk-form');
    if (!form) { return; }
    var rows = function () { return Array.prototype.slice.call(document.querySelectorAll('[data-bulk-row]')); };
    var all = document.querySelector('[data-bulk-all]'), count = form.querySelector('[data-bulk-count]');
    var last = null;
    function sync() {
        var n = rows().filter(function (r) { return r.checked; }).length;
        form.hidden = n === 0;
        count.textContent = n.toLocaleString('bn-BD') + ' টি বাছাই করা';
        if (all) { all.checked = n > 0 && n === rows().length; }
    }
    document.addEventListener('change', function (e) {
        var t = e.target;
        if (t.matches('[data-bulk-all]')) { rows().forEach(function (r) { r.checked = t.checked; }); }
        sync();
    });
    document.addEventListener('click', function (e) {
        var t = e.target;
        if (!t.matches || !t.matches('[data-bulk-row]')) { return; }
        if (e.shiftKey && last && last !== t) {                       // shift+click = range
            var list = rows(), a = list.indexOf(last), b = list.indexOf(t);
            list.slice(Math.min(a, b), Math.max(a, b) + 1).forEach(function (r) { r.checked = t.checked; });
            sync();
        }
        last = t;
    });
    form.addEventListener('submit', function () {
        rows().filter(function (r) { return r.checked; }).forEach(function (r) {
            var i = document.createElement('input'); i.type = 'hidden'; i.name = 'ids[]'; i.value = r.value; form.appendChild(i);
        });
    });
})();

/* shared pager: choosing a size submits at once; "custom" shows a number box */
document.addEventListener('change', function (e) {
    var sel = e.target.closest && e.target.closest('[data-pager-select]');
    if (!sel) return;
    var form = sel.closest('form'), num = form.querySelector('[data-pager-num]'), page = form.querySelector('[name=page]');
    if (page) page.disabled = true; // a new size starts from page 1
    if (sel.value === 'custom') { num.hidden = false; num.focus(); num.select(); if (page) page.disabled = false; return; }
    num.value = sel.value;
    form.submit();
});

/* news form: the main category is not offered again among the extra ones */
(function () {
    var main = document.querySelector('[data-main-category]');
    if (!main) return;
    function sync() {
        document.querySelectorAll('[data-extra-cat]').forEach(function (l) {
            var same = l.getAttribute('data-extra-cat') === main.value;
            l.hidden = same;
            if (same) l.querySelector('input').checked = false;
        });
    }
    main.addEventListener('change', sync); sync();
})();

/* news form: pick places by typing (chips + hidden location_ids[]) */
document.querySelectorAll('[data-locpick]').forEach(function (box) {
    var q = box.querySelector('[data-q]'), list = box.querySelector('[data-list]'), chips = box.querySelector('[data-chips]'), timer;
    function has(id) { return !!chips.querySelector('input[value="' + id + '"]'); }
    function add(item) {
        if (has(item.id)) return;
        var s = document.createElement('span'); s.className = 'locpick__chip';
        s.appendChild(document.createTextNode(item.label));
        var i = document.createElement('input'); i.type = 'hidden'; i.name = 'location_ids[]'; i.value = item.id; s.appendChild(i);
        var b = document.createElement('button'); b.type = 'button'; b.setAttribute('data-remove', ''); b.textContent = '×'; s.appendChild(b);
        chips.appendChild(s);
    }
    function search() {
        fetch(box.getAttribute('data-url') + '?q=' + encodeURIComponent(q.value), { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (items) {
                list.innerHTML = '';
                items.forEach(function (item) {
                    var b = document.createElement('button'); b.type = 'button'; b.textContent = item.label;
                    b.addEventListener('click', function () { add(item); q.value = ''; list.hidden = true; });
                    list.appendChild(b);
                });
                list.hidden = !items.length;
            });
    }
    /* step-by-step drop-downs: বিভাগ -> জেলা -> উপজেলা -> ইউনিয়ন ... each choice opens the next level */
    var steps = box.querySelector('[data-steps]'), addBtn = box.querySelector('[data-step-add]');
    function stepsUrl(parent) { return box.getAttribute('data-url') + '?parent=' + parent; }
    function addStep(items) {
        if (!items.length) { return; }
        var s = document.createElement('select'); s.setAttribute('aria-label', 'এলাকা');
        var o = document.createElement('option'); o.value = ''; o.textContent = steps.children.length ? '— সব —' : '— বিভাগ/এলাকা বাছুন —'; s.appendChild(o);
        items.forEach(function (c) { var op = document.createElement('option'); op.value = c.id; op.textContent = c.name; s.appendChild(op); });
        steps.appendChild(s);
    }
    function picked() {
        var sel = Array.prototype.filter.call(steps.querySelectorAll('select'), function (s) { return s.value; });
        return sel.length ? { id: sel[sel.length - 1].value, label: sel.map(function (s) { return s.options[s.selectedIndex].text; }).join(' › ') } : null;
    }
    if (steps) {
        fetch(stepsUrl(0), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(addStep);
        steps.addEventListener('change', function (e) {
            var all = Array.prototype.slice.call(steps.querySelectorAll('select')), i = all.indexOf(e.target);
            all.slice(i + 1).forEach(function (s) { s.remove(); });
            addBtn.hidden = !picked();
            if (e.target.value) { fetch(stepsUrl(e.target.value), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(addStep); }
        });
        addBtn.addEventListener('click', function () {
            var p = picked(); if (!p) { return; }
            add(p);
            steps.innerHTML = ''; addBtn.hidden = true;
            fetch(stepsUrl(0), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(addStep);
        });
    }
    q.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 200); });
    q.addEventListener('focus', search);
    q.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    chips.addEventListener('click', function (e) { var r = e.target.closest('[data-remove]'); if (r) r.closest('.locpick__chip').remove(); });
    document.addEventListener('click', function (e) { if (!box.contains(e.target)) list.hidden = true; });
})
;

/* any button with data-copy="URL" copies it to the clipboard */
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-copy]');
    if (!b) { return; }
    e.preventDefault();
    var text = b.getAttribute('data-copy'), old = b.textContent;
    var done = function () { b.textContent = '✓ কপি হয়েছে'; setTimeout(function () { b.textContent = old; }, 1800); };
    var fallback = function () {
        var t = document.createElement('textarea'); t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
        document.body.appendChild(t); t.select();
        try { document.execCommand('copy') ? done() : window.prompt('লিংক:', text); } catch (x) { window.prompt('লিংক:', text); }
        document.body.removeChild(t);
    };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done, fallback); } else { fallback(); }
});
