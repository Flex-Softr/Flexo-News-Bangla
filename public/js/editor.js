/*
 * News editor (Quill 2). Output is plain, clean HTML written to <input id="body">; the server
 * sanitises it again (App\Support\HtmlSanitizer), so only what is listed there survives.
 *
 * Custom blocks:
 *   figure   <figure class="fig fig--50 fig--center"><img src alt><figcaption>…</figcaption></figure>
 *   gallery  <div class="gallery gallery--3"><img …><img …></div>
 *   embed    <div class="embed embed--yt"><iframe src="https://www.youtube-nocookie.com/embed/ID"></iframe></div>
 */
document.addEventListener('DOMContentLoaded', function () {
    'use strict';
    var area = document.getElementById('ed-area'), input = document.getElementById('body');
    if (!area || !window.Quill) { return; }

    var Quill = window.Quill, Delta = Quill.import('delta'), BlockEmbed = Quill.import('blots/block/embed');
    var BN = '০১২৩৪৫৬৭৮৯';
    var bn = function (n) { return String(n).replace(/\d/g, function (d) { return BN[d]; }); };

    /* ---------------------------------------------------------------- blots */
    function readFigure(n) {
        var img = n.querySelector('img'), cap = n.querySelector('figcaption');
        var cls = n.className || '';
        return {
            src: img ? img.getAttribute('src') : '', alt: img ? (img.getAttribute('alt') || '') : '',
            w: img ? img.getAttribute('width') || '' : '', h: img ? img.getAttribute('height') || '' : '',
            caption: cap ? cap.textContent : '',
            size: (cls.match(/fig--(25|50|75|100)/) || [0, '100'])[1],
            align: (cls.match(/fig--(left|center|right)/) || [0, 'center'])[1]
        };
    }
    function paintFigure(n, v) {
        n.className = 'fig fig--' + (v.size || '100') + ' fig--' + (v.align || 'center');
        n.textContent = '';
        var img = document.createElement('img');
        img.setAttribute('src', v.src); img.setAttribute('alt', v.alt || '');
        if (v.w) { img.setAttribute('width', v.w); } if (v.h) { img.setAttribute('height', v.h); }
        n.appendChild(img);
        if (v.caption) { var c = document.createElement('figcaption'); c.textContent = v.caption; n.appendChild(c); }
    }
    class Figure extends BlockEmbed {
        static create(v) { var n = super.create(); n.setAttribute('contenteditable', 'false'); paintFigure(n, v); return n; }
        static value(n) { return readFigure(n); }
    }
    Figure.blotName = 'figure'; Figure.tagName = 'figure'; Figure.className = 'fig';

    class Gallery extends BlockEmbed {
        static create(v) {
            var n = super.create(); n.setAttribute('contenteditable', 'false');
            var items = v.items || [], cols = v.cols || Math.min(Math.max(items.length, 2), 3);
            n.className = 'gallery gallery--' + cols;
            items.forEach(function (it) {
                var img = document.createElement('img'); img.setAttribute('src', it.src); img.setAttribute('alt', it.alt || '');
                if (it.w) { img.setAttribute('width', it.w); } if (it.h) { img.setAttribute('height', it.h); }
                n.appendChild(img);
            });
            return n;
        }
        static value(n) {
            return {
                cols: +((n.className.match(/gallery--(\d)/) || [0, 3])[1]),
                items: Array.prototype.map.call(n.querySelectorAll('img'), function (i) { return { src: i.getAttribute('src'), alt: i.getAttribute('alt') || '', w: i.getAttribute('width') || '', h: i.getAttribute('height') || '' }; })
            };
        }
    }
    Gallery.blotName = 'gallery'; Gallery.tagName = 'div'; Gallery.className = 'gallery';

    class Embed extends BlockEmbed {
        static create(v) {
            var n = super.create(); n.setAttribute('contenteditable', 'false');
            n.className = 'embed ' + (v.kind === 'fb' ? 'embed--fb' : 'embed--yt');
            var f = document.createElement('iframe'); f.setAttribute('src', v.src); f.setAttribute('loading', 'lazy'); f.setAttribute('allowfullscreen', '');
            n.appendChild(f); return n;
        }
        static value(n) { var f = n.querySelector('iframe'); return { src: f ? f.getAttribute('src') : '', kind: /facebook/.test(n.className) ? 'fb' : 'yt' }; }
    }
    Embed.blotName = 'embed'; Embed.tagName = 'div'; Embed.className = 'embed';

    Quill.register({ 'formats/figure': Figure, 'formats/gallery': Gallery, 'formats/embed': Embed }, true);

    /* ---------------------------------------------------------------- editor */
    var quill = new Quill(area, {
        theme: 'snow',
        placeholder: 'এখানে সংবাদ লিখুন…',
        modules: { table: true, toolbar: '#ed-toolbar', history: { delay: 800, maxStack: 200, userOnly: true } },
        formats: ['bold', 'italic', 'underline', 'strike', 'header', 'list', 'blockquote', 'align', 'link', 'figure', 'gallery', 'embed', 'table']
    });

    // load saved HTML (figures / galleries / embeds come back as blocks)
    var clip = quill.clipboard;
    clip.addMatcher('FIGURE', function (node) { var v = readFigure(node); return v.src ? new Delta().insert({ figure: v }) : new Delta(); });
    clip.addMatcher('DIV', function (node, delta) {
        var c = node.className || '';
        if (/(^|\s)gallery(\s|$)/.test(c)) { var g = Gallery.value(node); return g.items.length ? new Delta().insert({ gallery: g }) : new Delta(); }
        if (/(^|\s)embed(\s|$)/.test(c)) { var e = Embed.value(node); return e.src ? new Delta().insert({ embed: e }) : new Delta(); }
        return delta;
    });
    clip.addMatcher('IMG', function (node) {          // a bare <img> (old content) becomes a normal figure
        var src = node.getAttribute('src'); return src ? new Delta().insert({ figure: { src: src, alt: node.getAttribute('alt') || '', caption: '', size: '100', align: 'center' } }) : new Delta();
    });
    if (input.value.trim()) { quill.setContents(clip.convert({ html: input.value }), 'silent'); }

    /* ---------------------------------------------------------------- output */
    function html() {
        var h = quill.getSemanticHTML().replace(/&nbsp;/g, ' ').replace(/\s*data-sel="1"/g, '').replace(/\s*contenteditable="false"/g, '');
        h = h.replace(/<p>(\s|&nbsp;|<br>)*<\/p>/g, '');   // empty paragraphs
        return quill.getText().trim() === '' && !/<(figure|img|iframe)/.test(h) ? '' : h;
    }
    function sync() { input.value = html(); count(); }
    function count() {
        var t = quill.getText().trim(), n = t ? t.split(/\s+/).length : 0;
        document.getElementById('ed-count').textContent = 'শব্দ: ' + bn(n);
    }
    quill.on('text-change', sync);
    var form = input.closest('form'); if (form) { form.addEventListener('submit', sync); }
    count();

    /* ---------------------------------------------------------------- toolbar extras */
    var wrap = document.getElementById('ed'), bar = document.getElementById('ed-toolbar'), panel = document.getElementById('ed-fig');
    function at() { var r = quill.getSelection(); return r ? r.index + r.length : quill.getLength(); }
    // a picture must never land inside a table cell: jump to just after the table
    function outsideTable(i) {
        var line = quill.getLine(Math.min(i, quill.getLength() - 1))[0];
        var t = line && line.domNode ? line.domNode.closest('table') : null, tb = t ? Quill.find(t) : null;
        return tb ? quill.getIndex(tb) + tb.length() : i;
    }
    function putBlocks(blocks) {
        var i = outsideTable(at());
        blocks.forEach(function (b) { quill.insertEmbed(i, b[0], b[1], 'user'); i += 1; });
        quill.setSelection(i, 0, 'silent'); sync();
    }
    // store site-relative paths so the content survives a domain change
    function rel(u) { return String(u).replace(/^https?:\/\/[^/]+(?=\/uploads\/)/, ''); }
    function fromItem(m) { return { src: rel(m.url), alt: m.alt || '', w: m.w || '', h: m.h || '', caption: m.caption || '', size: '100', align: 'center' }; }

    bar.addEventListener('click', function (e) {
        var b = e.target.closest('[data-act]'); if (!b) { return; }
        var a = b.getAttribute('data-act');
        if (a === 'undo') { quill.history.undo(); }
        else if (a === 'redo') { quill.history.redo(); }
        else if (a === 'full') { wrap.classList.toggle('ed--full'); document.documentElement.classList.toggle('mp-open', wrap.classList.contains('ed--full')); }
        else if (a === 'images') { Media.pick({ multiple: true }, function (items) { putBlocks(items.map(function (m) { return ['figure', fromItem(m)]; })); }); }
        else if (a === 'gallery') {
            Media.pick({ multiple: true }, function (items) {
                if (items.length < 2) { alert('গ্যালারির জন্য কমপক্ষে ২টি ছবি বাছুন।'); return; }
                putBlocks([['gallery', { cols: Math.min(items.length, 3), items: items.map(fromItem) }]]);
            });
        }
        else if (a === 'table') {
            var rc = (window.prompt('কত সারি × কত কলাম? (যেমন 3x3)', '3x3') || '').match(/^(\d{1,2})\s*[x×*]\s*(\d{1,2})$/i);
            if (rc && +rc[1] > 0 && +rc[2] > 0 && +rc[1] <= 30 && +rc[2] <= 10) { quill.focus(); quill.getModule('table').insertTable(+rc[1], +rc[2]); sync(); drawTable(); }
        }
        else if (a === 'video') {
            var u = window.prompt('YouTube বা Facebook ভিডিওর লিংক দিন:');
            if (!u) { return; }
            var v = parseVideo(u.trim());
            if (!v) { alert('লিংকটি চেনা যায়নি। YouTube (watch, youtu.be, shorts) বা Facebook ভিডিও লিংক দিন।'); return; }
            putBlocks([['embed', v]]);
        }
    });

    function parseVideo(u) {
        var m = u.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|embed\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{6,15})/);
        if (m) { return { kind: 'yt', src: 'https://www.youtube-nocookie.com/embed/' + m[1] }; }
        if (/^https:\/\/(www\.|m\.|web\.)?(facebook\.com|fb\.watch)\//i.test(u)) {
            return { kind: 'fb', src: 'https://www.facebook.com/plugins/video.php?href=' + encodeURIComponent(u) + '&show_text=false' };
        }
        return null;
    }

    /* ---------------------------------------------------------------- click a picture -> edit panel */
    var current = null;
    function select(node) {
        if (current) { current.removeAttribute('data-sel'); }
        current = node;
        if (!node) { panel.hidden = true; panel.textContent = ''; return; }
        node.setAttribute('data-sel', '1');
        draw();
    }
    function btn(label, on, act) { return '<button type="button" class="' + (on ? 'is-on' : '') + '" data-f="' + act + '">' + label + '</button>'; }
    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    var MOVE = '<button type="button" data-f="up" title="উপরে সরান">▲</button><button type="button" data-f="down" title="নিচে সরান">▼</button>';
    function draw() {
        panel.hidden = false;
        if (current.matches('figure')) {
            var v = readFigure(current);
            panel.innerHTML = '<b>ছবি</b> ' +
                ['25', '50', '75', '100'].map(function (s) { return btn(bn(s) + '%', v.size === s, 'size:' + s); }).join('') + '<i></i>' +
                [['left', 'বাম'], ['center', 'মাঝ'], ['right', 'ডান']].map(function (a) { return btn(a[1], v.align === a[0], 'align:' + a[0]); }).join('') + '<i></i>' +
                '<input data-f="alt" placeholder="Alt (ছবির বর্ণনা)" value="' + esc(v.alt) + '">' +
                '<input data-f="caption" placeholder="ক্যাপশন" value="' + esc(v.caption) + '">' +
                MOVE + '<button type="button" class="del" data-f="del">🗑 মুছুন</button>';
        } else if (current.classList.contains('gallery')) {
            var g = Gallery.value(current);
            panel.innerHTML = '<b>গ্যালারি (' + bn(g.items.length) + ' টি)</b> কলাম ' +
                ['2', '3', '4'].map(function (c) { return btn(bn(c), String(g.cols) === c, 'cols:' + c); }).join('') +
                '<button type="button" data-f="add">+ ছবি যোগ</button>' + MOVE + '<button type="button" class="del" data-f="del">🗑 মুছুন</button>';
        } else {
            panel.innerHTML = '<b>ভিডিও</b> ' + MOVE + '<button type="button" class="del" data-f="del">🗑 মুছুন</button>';
        }
    }
    function blotOf(node) { return Quill.find(node); }
    function change(fn) { fn(); draw(); sync(); }
    panel.addEventListener('click', function (e) {
        var b = e.target.closest('[data-f]'); if (!b || !current || b.tagName === 'INPUT') { return; }
        var f = b.getAttribute('data-f').split(':'), n = current;
        if (f[0] === 'size') { change(function () { var v = readFigure(n); v.size = f[1]; paintFigure(n, v); }); }
        else if (f[0] === 'align') { change(function () { var v = readFigure(n); v.align = f[1]; paintFigure(n, v); }); }
        else if (f[0] === 'cols') { change(function () { n.className = 'gallery gallery--' + f[1]; }); }
        else if (f[0] === 'add') {
            Media.pick({ multiple: true }, function (items) { change(function () { items.forEach(function (m) { var i = document.createElement('img'); i.setAttribute('src', rel(m.url)); i.alt = m.alt || ''; n.appendChild(i); }); }); });
        }
        else if (f[0] === 'up' || f[0] === 'down') { moveBlock(n, f[0]); }
        else if (f[0] === 'del') {
            var blot = blotOf(n); if (blot) { var idx = quill.getIndex(blot); quill.deleteText(idx, 1, 'user'); }
            select(null); sync();
        }
    });
    /* move a picture / gallery / video up or down by one block (delete + re-insert, so undo works) */
    function moveBlock(n, dir) {
        var blot = blotOf(n); if (!blot) { return; }
        var idx = quill.getIndex(blot), name = blot.statics.blotName, val = blot.value()[name], target;
        if (dir === 'up') {
            if (idx === 0) { return; }
            var pl = quill.getLine(idx - 1), pt = pl[0].domNode.closest('table'), ptb = pt ? Quill.find(pt) : null;
            target = ptb ? quill.getIndex(ptb) : idx - 1 - pl[1];
        } else {
            if (idx + 1 >= quill.getLength() - 1) { return; }
            var nl = quill.getLine(idx + 1), nt = nl[0].domNode.closest('table'), ntb = nt ? Quill.find(nt) : null;
            target = idx + (ntb ? ntb.length() : nl[0].length());
        }
        quill.deleteText(idx, 1, 'user');
        quill.insertEmbed(target, name, val, 'user');
        var again = Array.prototype.filter.call(quill.root.querySelectorAll(name === 'figure' ? 'figure.fig' : name === 'gallery' ? 'div.gallery' : 'div.embed'), function (x) { return Quill.find(x) && quill.getIndex(Quill.find(x)) === target; })[0];
        select(again || null); sync();
    }

    /* table tools appear while the cursor is inside a table */
    function drawTable() {
        var f = quill.getFormat(); if (current) { return; }
        if (!f.table) { panel.hidden = true; return; }
        panel.hidden = false;
        panel.innerHTML = '<b>টেবিল</b>' +
            [['rowAbove', '＋সারি ↑'], ['rowBelow', '＋সারি ↓'], ['colLeft', '＋কলাম ←'], ['colRight', '＋কলাম →'], ['delRow', '− সারি'], ['delCol', '− কলাম']].map(function (x) { return '<button type="button" data-t="' + x[0] + '">' + x[1] + '</button>'; }).join('') +
            '<button type="button" class="del" data-t="delTable">🗑 টেবিল মুছুন</button>';
    }
    panel.addEventListener('mousedown', function (e) { if (e.target.closest('[data-t]')) { e.preventDefault(); } });
    panel.addEventListener('click', function (e) {
        var b = e.target.closest('[data-t]'); if (!b) { return; }
        var t = quill.getModule('table'), k = b.getAttribute('data-t');
        ({ rowAbove: t.insertRowAbove, rowBelow: t.insertRowBelow, colLeft: t.insertColumnLeft, colRight: t.insertColumnRight, delRow: t.deleteRow, delCol: t.deleteColumn, delTable: t.deleteTable })[k].call(t);
        sync(); drawTable();
    });

    panel.addEventListener('input', function (e) {
        var f = e.target.getAttribute('data-f'); if (!current || !current.matches('figure')) { return; }
        var v = readFigure(current);
        if (f === 'alt') { v.alt = e.target.value; } else if (f === 'caption') { v.caption = e.target.value; } else { return; }
        paintFigure(current, v); current.setAttribute('data-sel', '1'); sync();
    });
    quill.root.addEventListener('click', function (e) {
        var n = e.target.closest('figure.fig, div.gallery, div.embed');
        select(n && quill.root.contains(n) ? n : null);
    });
    quill.on('selection-change', function (r) {
        if (r && current && !document.activeElement.closest('#ed-fig')) { select(null); }
        if (r) { drawTable(); }
    });

    /* ---------------------------------------------------------------- upload by drop / paste */
    var busy = 0;
    function uploadFiles(files) {
        var list = Array.prototype.filter.call(files, function (f) { return /^image\/(jpeg|png|webp)$/.test(f.type); });
        if (!list.length) { return; }
        var status = document.getElementById('ed-count'), idx = outsideTable(at());
        (function next(i) {
            if (i >= list.length) { status.textContent = ''; count(); return; }
            status.textContent = 'ছবি আপলোড হচ্ছে… (' + bn(i + 1) + '/' + bn(list.length) + ')';
            Media.compress(list[i]).then(function (small) { return Media.upload(small); }).then(function (m) {
                quill.insertEmbed(idx, 'figure', fromItem(m), 'user'); idx += 1; sync(); next(i + 1);
            }).catch(function (err) { alert(err.message); next(i + 1); });
        })(0);
    }
    quill.root.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
            e.preventDefault(); e.stopPropagation();
            var r = document.caretRangeFromPoint ? document.caretRangeFromPoint(e.clientX, e.clientY) : null;
            if (r) { var pos = quill.selection.normalizeNative({ startContainer: r.startContainer, startOffset: r.startOffset, endContainer: r.endContainer, endOffset: r.endOffset }); if (pos) { var rr = quill.selection.normalizedToRange(pos); quill.setSelection(rr.index, 0, 'silent'); } }
            uploadFiles(e.dataTransfer.files);
        }
    }, true);
    quill.root.addEventListener('paste', function (e) {
        var files = e.clipboardData && e.clipboardData.files;
        if (files && files.length) { e.preventDefault(); e.stopPropagation(); uploadFiles(files); }
    }, true);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && wrap.classList.contains('ed--full') && !document.querySelector('.mp')) { wrap.classList.remove('ed--full'); document.documentElement.classList.remove('mp-open'); }
    });

    window.NewsEditor = { quill: quill, html: html };
});
