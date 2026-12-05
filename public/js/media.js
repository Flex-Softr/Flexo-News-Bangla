/*
 * Media library (plain JS, no framework).
 *
 *  Media.mount(el, {manage:true})          the library page (grid, filters, bulk delete, details, optimizer)
 *  Media.pick({multiple:true}, callback)   a pop-up window to choose images (news form, settings, editor ...)
 *  Media.compress(file)                    shrinks a photo IN THE BROWSER before upload (saves bandwidth + server CPU)
 *
 * Everything talks to /admin/media (JSON). Buttons marked [data-media-pick] inside a [data-media-field]
 * open the picker and store the chosen image id in a hidden input.
 */
(function () {
    'use strict';

    var BASE = (document.querySelector('meta[name="media-url"]') || {}).content || '/admin/media';
    var CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content;
    var MAX_SIDE = 2400;           // browser-side limit; the server then makes the final 1600px/quality version
    var BN = '০১২৩৪৫৬৭৮৯';

    function bn(n) { return String(n).replace(/\d/g, function (d) { return BN[d]; }); }
    function el(tag, cls, html) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (html !== undefined) { e.innerHTML = html; } return e; }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function fmt(bytes) { return bytes > 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB'; }
    function toast(text, bad) {
        var t = document.getElementById('toast');
        if (!t) { t = el('div'); t.id = 'toast'; document.body.appendChild(t); }
        t.textContent = text; t.className = 'toast is-on' + (bad ? ' toast--bad' : '');
        clearTimeout(toast.t); toast.t = setTimeout(function () { t.className = 'toast'; }, 2200);
    }
    function api(url, opts) {
        opts = opts || {};
        opts.headers = Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' }, opts.headers || {});
        if (opts.json) { opts.method = opts.method || 'POST'; opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(opts.json); }
        return fetch(url, opts).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (data) {
                if (!r.ok) { var e = new Error(data.message || ('ত্রুটি ' + r.status)); e.data = data; throw e; }
                return data;
            });
        });
    }

    /* ------------------------------------------------------------------ compress (in the browser) */
    function compress(file) {
        var okType = /^image\/(jpeg|png|webp)$/.test(file.type);
        if (!okType || !window.createImageBitmap) { return Promise.resolve(file); }
        return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bmp) {
            var w = bmp.width, h = bmp.height, scale = Math.min(1, MAX_SIDE / Math.max(w, h));
            if (scale === 1 && file.size <= 1.2 * 1048576) { bmp.close && bmp.close(); return file; }
            var c = document.createElement('canvas');
            c.width = Math.round(w * scale); c.height = Math.round(h * scale);
            var ctx = c.getContext('2d');
            ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);   // transparent PNG -> white, like the server does for JPEG
            ctx.drawImage(bmp, 0, 0, c.width, c.height);
            bmp.close && bmp.close();
            return new Promise(function (resolve) {
                c.toBlob(function (blob) {
                    if (!blob || blob.size >= file.size) { return resolve(file); }
                    var ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
                    resolve(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.' + ext, { type: blob.type }));
                }, 'image/webp', 0.9);
            });
        }).catch(function () { return file; });
    }

    function upload(file, onProgress) {
        return new Promise(function (resolve, reject) {
            var fd = new FormData(); fd.append('file', file);
            var x = new XMLHttpRequest();
            x.open('POST', BASE);
            x.setRequestHeader('Accept', 'application/json'); x.setRequestHeader('X-CSRF-TOKEN', CSRF); x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            x.upload.onprogress = function (e) { if (e.lengthComputable && onProgress) { onProgress(e.loaded / e.total); } };
            x.onload = function () {
                var data = {}; try { data = JSON.parse(x.responseText); } catch (e) { /* not json */ }
                if (x.status >= 200 && x.status < 300) { resolve(data); }
                else { reject(new Error((data.errors && data.errors.file && data.errors.file[0]) || data.message || ('আপলোড হয়নি (' + x.status + ')'))); }
            };
            x.onerror = function () { reject(new Error('নেটওয়ার্ক সমস্যা')); };
            x.send(fd);
        });
    }

    /* ------------------------------------------------------------------ the library widget */
    function Library(root, opt) {
        var self = this, manage = !!opt.manage, multiple = !!opt.multiple;
        var state = { page: 1, loading: false, next: null, items: [], selected: [], active: null, q: '', month: '', from: '', to: '', mine: false, unused: false };
        this.state = state;

        var months = '';
        try { months = JSON.parse(root.getAttribute('data-months') || opt.months || '[]'); } catch (e) { months = []; }
        if (!Array.isArray(months)) { months = []; }

        root.classList.add('ml');
        root.innerHTML =
            '<div class="ml__bar">' +
              '<input type="search" class="ml__q" placeholder="নাম বা বিবরণ দিয়ে খুঁজুন…">' +
              '<select class="ml__month"><option value="">সব সময়</option>' + months.map(function (m) { return '<option value="' + esc(m.value) + '">' + esc(m.label) + '</option>'; }).join('') + '</select>' +
              '<span class="ml__dates"><input type="date" class="ml__from" title="এই তারিখ থেকে"> – <input type="date" class="ml__to" title="এই তারিখ পর্যন্ত"></span>' +
              '<label class="ml__chk"><input type="checkbox" class="ml__mine"> শুধু আমার</label>' +
              '<label class="ml__chk"><input type="checkbox" class="ml__unused"> অব্যবহৃত</label>' +
              '<span class="ml__spacer"></span>' +
              '<label class="btn btn--sm ml__upbtn">⬆ আপলোড<input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden></label>' +
            '</div>' +
            (manage ? '<div class="ml__bulk" hidden><b class="ml__count"></b><button type="button" class="btn btn--ghost btn--sm ml__all">সব বাছুন</button><button type="button" class="btn btn--ghost btn--sm ml__none">বাতিল</button><button type="button" class="btn btn--danger btn--sm ml__del">মুছুন</button></div>' : '') +
            '<div class="ml__queue"></div>' +
            '<div class="ml__body"><div class="ml__main"><div class="ml__grid"></div><p class="ml__empty muted" hidden>কোনো ছবি নেই।</p><div class="ml__more" hidden><button type="button" class="btn btn--ghost">আরও দেখুন</button></div></div>' +
            '<aside class="ml__detail" hidden></aside></div>' +
            '<div class="ml__drop" hidden>ছবি এখানে ছেড়ে দিন</div>';

        var $ = function (s) { return root.querySelector(s); };
        var grid = $('.ml__grid'), detail = $('.ml__detail'), queue = $('.ml__queue'), empty = $('.ml__empty'), more = $('.ml__more');

        function params(page) {
            var p = new URLSearchParams({ page: page });
            if (state.q) { p.set('q', state.q); } if (state.month) { p.set('month', state.month); } if (state.from) { p.set('from', state.from); } if (state.to) { p.set('to', state.to); }
            if (state.mine) { p.set('mine', 1); } if (state.unused) { p.set('unused', 1); }
            return p.toString();
        }
        function load(reset) {
            if (state.loading) { return; }
            if (reset) { state.page = 1; state.items = []; grid.innerHTML = ''; }
            state.loading = true;
            api(BASE + '?' + params(state.page)).then(function (res) {
                res.data.forEach(function (it) { state.items.push(it); grid.appendChild(card(it)); });
                state.next = res.next; more.hidden = !res.next;
                var sel = $('.ml__month');
                if (sel.options.length <= 1 && res.months) { res.months.forEach(function (m) { var o = document.createElement('option'); o.value = m.value; o.textContent = m.label; sel.appendChild(o); }); }
                var st = document.getElementById('media-stats'); if (st && res.stats) { st.textContent = res.stats; }
                empty.hidden = state.items.length > 0;
            }).catch(function (e) { toast(e.message, true); }).then(function () { state.loading = false; });
        }
        this.reload = function () { load(true); };
        function refreshStats() {
            var st = document.getElementById('media-stats'); if (!st) { return; }
            api(BASE + '?page=1').then(function (r) { if (r.stats) { st.textContent = r.stats; } }).catch(function () {});
        }
        root.__reload = this.reload;

        function isSel(id) { return state.selected.indexOf(id) !== -1; }
        function card(it) {
            var c = el('div', 'ml__card'); c.dataset.id = it.id;
            c.innerHTML = '<img loading="lazy" decoding="async" src="' + esc(it.thumb) + '" alt="' + esc(it.alt) + '"><span class="ml__tick" aria-hidden="true">✓</span>';
            if (isSel(it.id)) { c.classList.add('is-sel'); }
            c.tabIndex = 0; c.setAttribute('role', 'button'); c.setAttribute('aria-label', it.name);
            c.addEventListener('click', function (ev) { onCard(it, c, ev); });
            c.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter') { ev.preventDefault(); showDetail(it); if (!manage) { if (!multiple) { state.selected = []; } if (!isSel(it.id)) { state.selected.push(it.id); } paint(); } }
                else if (ev.key === ' ') { ev.preventDefault(); toggle(it.id); state.last = it.id; paint(); }
            });
            return c;
        }
        function paint() {
            Array.prototype.forEach.call(grid.children, function (c) { c.classList.toggle('is-sel', isSel(+c.dataset.id)); c.classList.toggle('is-active', state.active && +c.dataset.id === state.active.id); });
            if (manage) {
                var bulk = $('.ml__bulk'); bulk.hidden = state.selected.length === 0;
                $('.ml__count').textContent = bn(state.selected.length) + ' টি বাছাই করা';
            }
            if (opt.onChange) { opt.onChange(self.selectedItems()); }
        }
        this.removeSelected = function () { removeMany(state.selected.slice()); };
        this.selectedItems = function () {
            return state.selected.map(function (id) { return state.items.filter(function (i) { return i.id === id; })[0]; }).filter(Boolean);
        };
        function toggle(id) {
            var i = state.selected.indexOf(id);
            if (i === -1) { if (!multiple && !manage) { state.selected = []; } state.selected.push(id); } else { state.selected.splice(i, 1); }
        }
        function onCard(it, c, ev) {
            if (ev.shiftKey && state.last != null && (manage || multiple)) {
                // range select from the last clicked card to this one
                var ids = state.items.map(function (i) { return i.id; }), a = ids.indexOf(state.last), b = ids.indexOf(it.id);
                if (a !== -1 && b !== -1) {
                    ids.slice(Math.min(a, b), Math.max(a, b) + 1).forEach(function (id) { if (!isSel(id)) { state.selected.push(id); } });
                    paint(); return;
                }
            }
            state.last = it.id;
            if (manage) {
                // checkbox-style multi select in the corner, otherwise open the details panel
                if (ev.target.classList.contains('ml__tick') || ev.ctrlKey || ev.metaKey || state.selected.length) { toggle(it.id); }
                else { showDetail(it); }
            } else {
                toggle(it.id); showDetail(it);
            }
            paint();
        }

        /* ---- detail panel */
        function showDetail(it) {
            state.active = it; detail.hidden = false;
            detail.innerHTML =
                '<img class="ml__big" src="' + esc(it.url) + '" alt="">' +
                '<dl class="ml__meta"><dt>ফাইল</dt><dd>' + esc(it.name) + '</dd><dt>মাপ</dt><dd>' + bn(it.w || '?') + ' × ' + bn(it.h || '?') + ' px · ' + bn(it.size) + '</dd><dt>আপলোড</dt><dd>' + esc(it.date) + (it.by ? ' · ' + esc(it.by) : '') + '</dd></dl>' +
                '<label>Alt টেক্সট (ছবির বর্ণনা, SEO-র জন্য)<input type="text" class="ml__alt" maxlength="200" value="' + esc(it.alt) + '"' + (it.can ? '' : ' disabled') + '></label>' +
                '<label>ক্যাপশন<input type="text" class="ml__cap" maxlength="300" value="' + esc(it.caption) + '"' + (it.can ? '' : ' disabled') + '></label>' +
                '<div class="ml__acts"><button type="button" class="btn btn--ghost btn--sm ml__copy">লিংক কপি</button><button type="button" class="btn btn--ghost btn--sm ml__use">কোথায় ব্যবহৃত?</button>' +
                (manage && it.can ? '<button type="button" class="btn btn--danger btn--sm ml__rm">মুছুন</button>' : '') + '</div><div class="ml__uses"></div>';

            var save = function () {
                var alt = detail.querySelector('.ml__alt').value, cap = detail.querySelector('.ml__cap').value;
                if (alt === it.alt && cap === it.caption) { return; }
                api(BASE + '/' + it.id, { method: 'PATCH', json: { alt: alt, caption: cap } }).then(function (n) { Object.assign(it, n); toast('সংরক্ষিত'); }).catch(function (e) { toast(e.message, true); });
            };
            detail.querySelectorAll('.ml__alt,.ml__cap').forEach(function (i) { i.addEventListener('change', save); });
            detail.querySelector('.ml__copy').onclick = function () { (navigator.clipboard ? navigator.clipboard.writeText(it.url) : Promise.reject()).then(function () { toast('লিংক কপি হয়েছে'); }, function () { window.prompt('লিংক:', it.url); }); };
            detail.querySelector('.ml__use').onclick = function () {
                var box = detail.querySelector('.ml__uses'); box.textContent = 'দেখা হচ্ছে…';
                api(BASE + '/' + it.id + '/usage').then(function (r) {
                    box.innerHTML = r.uses.length ? '<ul>' + r.uses.map(function (u) { return '<li>' + esc(u.type) + ': <a href="' + esc(u.url) + '">' + esc(u.title) + '</a></li>'; }).join('') + '</ul>' : '<span class="muted">কোথাও ব্যবহৃত হয়নি।</span>';
                });
            };
            var rm = detail.querySelector('.ml__rm');
            if (rm) { rm.onclick = function () { removeMany([it.id]); }; }
            paint();
        }

        /* ---- delete (single / bulk) */
        function removeMany(ids) {
            if (!ids.length) { return; }
            // warn about images that are in use
            Promise.all(ids.slice(0, 20).map(function (id) { return api(BASE + '/' + id + '/usage').then(function (r) { return r.uses.length; }).catch(function () { return 0; }); })).then(function (counts) {
                var used = counts.filter(function (c) { return c > 0; }).length;
                var msg = bn(ids.length) + ' টি ছবি মুছবেন? এটা আর ফেরানো যাবে না।' + (used ? '\n\n⚠ এর মধ্যে ' + bn(used) + ' টি ছবি সাইটের কোথাও ব্যবহৃত হচ্ছে, মুছলে সেখানে ছবি ভেঙে যাবে।' : '');
                if (!window.confirm(msg)) { return; }
                api(BASE + '/bulk-delete', { json: { ids: ids } }).then(function (r) {
                    toast(bn(r.deleted) + ' টি মোছা হয়েছে' + (r.skipped ? ', ' + bn(r.skipped) + ' টি মোছার অনুমতি নেই' : ''), !!r.skipped && !r.deleted);
                    state.selected = []; state.active = null; detail.hidden = true; self.reload(); paint(); refreshStats();
                    if (opt.onDeleted) { opt.onDeleted(); }
                }).catch(function (e) { toast(e.message, true); });
            });
        }

        /* ---- upload (compress in the browser, 2 at a time) */
        function addFiles(files) {
            var list = Array.prototype.filter.call(files, function (f) { return /^image\//.test(f.type); });
            if (!list.length) { toast('শুধু ছবি আপলোড করা যায়।', true); return; }
            var running = 0, idx = 0;
            (function next() {
                while (running < 2 && idx < list.length) { run(list[idx++]); }
            })();
            function run(file) {
                running++;
                var row = el('div', 'ml__q', '<span class="ml__qn">' + esc(file.name) + '</span><progress max="100" value="0"></progress><span class="ml__qs">ছোট করা হচ্ছে…</span>');
                queue.appendChild(row);
                var bar = row.querySelector('progress'), status = row.querySelector('.ml__qs');
                compress(file).then(function (small) {
                    status.textContent = 'আপলোড হচ্ছে…';
                    return upload(small, function (p) { bar.value = Math.round(p * 100); }).then(function (item) {
                        var saved = file.size > small.size ? ' · ' + bn(Math.round((1 - small.size / file.size) * 100)) + '% ছোট হয়েছে' : '';
                        status.textContent = '✓ ' + fmt(small.size) + saved;
                        state.items.unshift(item); grid.insertBefore(card(item), grid.firstChild); empty.hidden = true;
                        if (!manage) { if (!multiple) { state.selected = []; } state.selected.push(item.id); }
                        paint(); showDetail(item); refreshStats();
                        setTimeout(function () { row.remove(); }, 2500);
                    });
                }).catch(function (e) {
                    status.textContent = '✗ ' + e.message; row.classList.add('is-bad');
                }).then(function () { running--; (function n() { while (running < 2 && idx < list.length) { run(list[idx++]); } })(); });
            }
        }

        /* ---- wiring */
        var t;
        $('.ml__q').addEventListener('input', function (e) { clearTimeout(t); t = setTimeout(function () { state.q = e.target.value.trim(); load(true); }, 300); });
        $('.ml__month').addEventListener('change', function (e) { state.month = e.target.value; load(true); });
        ['from', 'to'].forEach(function (k) {
            var inp = $('.ml__' + k);
            inp.addEventListener('change', function () {
                state[k] = inp.value;
                var a = $('.ml__from'), b = $('.ml__to');
                if (state.from && state.to && state.from > state.to) { if (k === 'from') { b.value = state.to = state.from; } else { a.value = state.from = state.to; } }
                load(true);
            });
        });
        $('.ml__mine').addEventListener('change', function (e) { state.mine = e.target.checked; load(true); });
        $('.ml__unused').addEventListener('change', function (e) { state.unused = e.target.checked; load(true); });
        more.querySelector('button').addEventListener('click', function () { state.page = state.next; load(false); });
        var fi = $('.ml__upbtn input'); fi.addEventListener('change', function () { addFiles(fi.files); fi.value = ''; });
        if (manage) {
            $('.ml__all').addEventListener('click', function () { state.selected = state.items.map(function (i) { return i.id; }); paint(); });
            $('.ml__none').addEventListener('click', function () { state.selected = []; paint(); });
            $('.ml__del').addEventListener('click', function () { removeMany(state.selected.slice()); });
        }
        // drag & drop anywhere on the widget
        var drop = $('.ml__drop'), depth = 0;
        root.addEventListener('dragenter', function (e) { if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') !== -1) { depth++; drop.hidden = false; e.preventDefault(); } });
        root.addEventListener('dragover', function (e) { e.preventDefault(); });
        root.addEventListener('dragleave', function () { depth = Math.max(0, depth - 1); if (!depth) { drop.hidden = true; } });
        root.addEventListener('drop', function (e) { e.preventDefault(); depth = 0; drop.hidden = true; if (e.dataTransfer.files.length) { addFiles(e.dataTransfer.files); } });

        load(true);
    }

    /* ------------------------------------------------------------------ picker window */
    function pick(opt, done) {
        opt = opt || {};
        var back = el('div', 'mp'), box = el('div', 'mp__box'), head = el('div', 'mp__head'), body = el('div', 'mp__body'), foot = el('div', 'mp__foot');
        head.innerHTML = '<b>মিডিয়া থেকে ছবি বাছুন</b><button type="button" class="iconbtn" aria-label="বন্ধ">✕</button>';
        var ok = el('button', 'btn', 'ব্যবহার করুন'); ok.disabled = true; ok.type = 'button';
        var cancel = el('button', 'btn btn--ghost', 'বাতিল'); cancel.type = 'button';
        var del = el('button', 'btn btn--ghost mp__del', '🗑 মুছুন'); del.type = 'button'; del.hidden = true; del.title = 'বাছাই করা ছবি মিডিয়া থেকে মুছে ফেলুন';
        var info = el('span', 'muted'); foot.appendChild(info); foot.appendChild(del); foot.appendChild(cancel); foot.appendChild(ok);
        box.appendChild(head); box.appendChild(body); box.appendChild(foot); back.appendChild(box);
        document.body.appendChild(back); document.documentElement.classList.add('mp-open');

        // month list comes from the library page's data when present; otherwise skip the month filter
        var lib = new Library(body, {
            multiple: !!opt.multiple, manage: false,
            months: JSON.stringify(window.MEDIA_MONTHS || []),
            onChange: function (items) { ok.disabled = !items.length; del.hidden = !items.length; info.textContent = items.length ? bn(items.length) + ' টি বাছাই করা' : ''; }
        });
        function close() { document.removeEventListener('keydown', onKey); back.remove(); document.documentElement.classList.remove('mp-open'); }
        function onKey(e) { if (e.key === 'Escape') { close(); } }
        document.addEventListener('keydown', onKey);
        head.querySelector('button').onclick = close; cancel.onclick = close;
        back.addEventListener('mousedown', function (e) { if (e.target === back) { close(); } });
        del.onclick = function () { lib.removeSelected(); };
        ok.onclick = function () { var items = lib.selectedItems(); close(); if (items.length) { done(items); } };
    }

    /* ------------------------------------------------------------------ form fields: [data-media-field] */
    function initField(wrap) {
        var input = wrap.querySelector('input[type=hidden]'), img = wrap.querySelector('.media-field__preview');
        var clear = wrap.querySelector('[data-media-clear]'), empty = wrap.querySelector('.imgbox__empty'), nameEl = wrap.querySelector('.media-field__name');
        var form = wrap.closest('form'), fileName = wrap.getAttribute('data-file'), current = wrap.getAttribute('data-current') || '';
        var file = form && fileName ? form.querySelector('input[type=file][name="' + fileName + '"]') : null;
        function set(item) {
            input.value = item ? item.id : '';
            var src = item ? item.thumb : current;
            if (src) { img.src = src; }
            img.hidden = !src; clear.hidden = !item;
            if (empty) { empty.hidden = !!src; }
            if (nameEl) { nameEl.hidden = !item; nameEl.textContent = item ? 'নতুন ছবি বাছাই হয়েছে' + (item.name ? ': ' + item.name : '') : ''; }
            var box = wrap.querySelector('.imgbox'); if (box) { box.classList.toggle('imgbox--new', !!item); }
        }
        Array.prototype.forEach.call(wrap.querySelectorAll('[data-media-pick]'), function (btn) {
            btn.addEventListener('click', function () {
                pick({ multiple: false }, function (items) { set(items[0]); if (file) { file.value = ''; file.dispatchEvent(new Event('change')); } });
            });
        });
        clear.addEventListener('click', function () { set(null); });
        if (file) { file.addEventListener('change', function () { if (file.files.length) { set(null); } }); }
        // the form came back with an error: show the image that was already chosen
        if (wrap.getAttribute('data-old-id')) { set({ id: wrap.getAttribute('data-old-id'), thumb: wrap.getAttribute('data-old-thumb'), name: wrap.getAttribute('data-old-name') }); } else { set(null); }
    }
    Array.prototype.forEach.call(document.querySelectorAll('[data-media-field]'), initField);

    /* ---- plain file inputs (article image, ad, video thumbnail, logo ...): shrink in the browser too */
    Array.prototype.forEach.call(document.querySelectorAll('input[type=file][accept*="image/"]'), function (inp) {
        if (inp.closest('.ml') || inp.hidden) { return; }
        inp.addEventListener('change', function () {
            if (inp.__busy || !inp.files.length || !window.DataTransfer) { return; }
            var f = inp.files[0];
            compress(f).then(function (small) {
                if (small === f) { return; }
                var dt = new DataTransfer(); dt.items.add(small);
                inp.__busy = true; inp.files = dt.files; inp.__busy = false;
                toast('ছবি ছোট করা হয়েছে: ' + fmt(f.size) + ' → ' + fmt(small.size));
            });
        });
    });

    /* ------------------------------------------------------------------ the library page */
    var app = document.getElementById('media-app');
    if (app) { window.MEDIA_MONTHS = []; try { window.MEDIA_MONTHS = JSON.parse(app.getAttribute('data-months') || '[]'); } catch (e) { /* ignore */ } new Library(app, { manage: true }); }


    /* ---- image optimizer (admin/editor): re-compress old images in small batches */
    var ob = document.getElementById('optimize-btn');
    if (ob) {
        ob.addEventListener('click', function () {
            var status = document.getElementById('optimize-status'), bar = document.getElementById('optimize-bar');
            ob.disabled = true; status.hidden = false; status.textContent = 'খোঁজা হচ্ছে…';
            api(BASE + '/optimizable').then(function (r) {
                var ids = r.ids;
                if (!ids.length) { status.textContent = '✓ সব ছবি আগে থেকেই অপটিমাইজ করা আছে।'; ob.disabled = false; return; }
                if (!window.confirm(bn(ids.length) + ' টি ছবি অপটিমাইজ হবে (বর্তমান সেটিং অনুযায়ী)। চালিয়ে যাবেন?')) { status.hidden = true; ob.disabled = false; return; }
                bar.hidden = false; bar.value = 0;
                var done = 0, saved = 0;
                (function step() {
                    var batch = ids.slice(done, done + 4);
                    if (!batch.length) {
                        status.textContent = '✓ শেষ: ' + bn(ids.length) + ' টি ছবি দেখা হয়েছে, মোট ' + fmt(saved) + ' জায়গা বেঁচেছে।';
                        bar.hidden = true; ob.disabled = false; if (app) { app.__reload && app.__reload(); } return;
                    }
                    api(BASE + '/optimize', { json: { ids: batch } }).then(function (res) {
                        done += batch.length; saved += res.saved; bar.value = Math.round(done / ids.length * 100);
                        status.textContent = bn(done) + ' / ' + bn(ids.length) + ' · এ পর্যন্ত ' + fmt(saved) + ' বেঁচেছে';
                        step();
                    }).catch(function (e) { status.textContent = '✗ ' + e.message; ob.disabled = false; });
                })();
            }).catch(function (e) { status.textContent = '✗ ' + e.message; ob.disabled = false; });
        });
    }

    window.Media = { pick: pick, compress: compress, upload: upload, Library: Library };
})();
