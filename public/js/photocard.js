/*
 * News photo card (1200x630 JPG), drawn in the browser with <canvas>.
 *
 * Why the browser and not PHP? The browser shapes Bangla correctly (conjuncts,
 * vowel signs); PHP's GD does not on most hosting. It also costs the server nothing.
 *
 * Markup:   <button data-card-download data-card="{...json...}">
 *   click           -> draws the card and downloads it as a JPG
 *   data-card-auto  -> (staff only) draws it in the background and uploads it to the
 *                      server so it becomes the Facebook/WhatsApp preview image.
 */
(function () {
    'use strict';

    var W = 1200, H = 630;

    function loadImage(src) {
        return new Promise(function (resolve, reject) {
            var img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = function () { resolve(img); };
            img.onerror = reject;
            img.src = src;
        });
    }

    function fit(ctx, text, maxWidth, maxLines, sizes, weight) {
        for (var i = 0; i < sizes.length; i++) {
            ctx.font = weight + ' ' + sizes[i] + 'px "Noto Sans Bengali", sans-serif';
            var lines = wrap(ctx, text, maxWidth);
            if (lines.length <= maxLines) { return { size: sizes[i], lines: lines }; }
        }
        var size = sizes[sizes.length - 1];
        ctx.font = weight + ' ' + size + 'px "Noto Sans Bengali", sans-serif';
        var all = wrap(ctx, text, maxWidth).slice(0, maxLines);
        var last = all[maxLines - 1];
        while (ctx.measureText(last + '…').width > maxWidth && last.length > 1) { last = last.slice(0, -1); }
        all[maxLines - 1] = last + '…';
        return { size: size, lines: all };
    }

    function wrap(ctx, text, maxWidth) {
        var words = text.split(/\s+/), lines = [], line = '';
        words.forEach(function (word) {
            var test = line ? line + ' ' + word : word;
            if (line && ctx.measureText(test).width > maxWidth) { lines.push(line); line = word; } else { line = test; }
        });
        if (line) { lines.push(line); }
        return lines;
    }

    function roundRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
    }

    function render(d) {
        var fontsReady = Promise.all([
            document.fonts.load('800 56px "Noto Sans Bengali"', d.title),
            document.fonts.load('500 28px "Noto Sans Bengali"', d.title)
        ]).catch(function () { /* draw with the fallback font rather than fail */ });

        var photo = d.image ? loadImage(d.image).catch(function () { return null; }) : Promise.resolve(null);
        var logo = d.logo ? loadImage(d.logo).catch(function () { return null; }) : Promise.resolve(null);

        return Promise.all([fontsReady, photo, logo]).then(function (r) {
            var img = r[1], logoImg = r[2];
            var canvas = document.createElement('canvas');
            canvas.width = W; canvas.height = H;
            var ctx = canvas.getContext('2d');
            var FOOT = 84;

            // background: photo "cover", or a brand-colour gradient when there is no photo
            if (img) {
                var s = Math.max(W / img.width, (H - FOOT) / img.height);
                var iw = img.width * s, ih = img.height * s;
                ctx.drawImage(img, (W - iw) / 2, (H - FOOT - ih) / 2, iw, ih);
            } else {
                var g = ctx.createLinearGradient(0, 0, W, H);
                g.addColorStop(0, d.color); g.addColorStop(1, '#101418');
                ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
            }

            // dark gradient so the headline is readable on any photo
            var shade = ctx.createLinearGradient(0, 90, 0, H - FOOT);
            shade.addColorStop(0, 'rgba(0,0,0,0)'); shade.addColorStop(.55, 'rgba(0,0,0,.72)'); shade.addColorStop(1, 'rgba(0,0,0,.94)');
            ctx.fillStyle = shade; ctx.fillRect(0, 0, W, H - FOOT);

            // category chip
            var top = 40;
            if (d.category) {
                ctx.font = '700 30px "Noto Sans Bengali", sans-serif';
                var cw = ctx.measureText(d.category).width + 44;
                ctx.fillStyle = d.color; roundRect(ctx, 48, top, cw, 54, 8); ctx.fill();
                ctx.fillStyle = '#fff'; ctx.textBaseline = 'middle'; ctx.fillText(d.category, 70, top + 29);
            }

            // headline (bottom-aligned above the footer), shrinks to fit 4 lines
            var fitted = fit(ctx, d.title, W - 96, 4, [64, 58, 52, 46, 42, 38], 800);
            var lh = Math.round(fitted.size * 1.32);
            ctx.font = '800 ' + fitted.size + 'px "Noto Sans Bengali", sans-serif';
            ctx.fillStyle = '#fff'; ctx.textBaseline = 'alphabetic';
            ctx.shadowColor = 'rgba(0,0,0,.55)'; ctx.shadowBlur = 12;
            var y = H - FOOT - 34 - (fitted.lines.length - 1) * lh;
            fitted.lines.forEach(function (line, i) { ctx.fillText(line, 48, y + i * lh); });
            ctx.shadowBlur = 0;

            // footer band: logo/site name on the left, date + address on the right
            ctx.fillStyle = '#fff'; ctx.fillRect(0, H - FOOT, W, FOOT);
            ctx.fillStyle = d.color; ctx.fillRect(0, H - FOOT, W, 6);
            ctx.textBaseline = 'middle';
            if (logoImg) {
                var lhgt = 52, lw = logoImg.width * (lhgt / logoImg.height);
                ctx.drawImage(logoImg, 48, H - FOOT + 6 + (FOOT - 6 - lhgt) / 2, lw, lhgt);
            } else {
                ctx.fillStyle = d.color; ctx.font = '800 38px "Noto Sans Bengali", sans-serif';
                ctx.fillText(d.site, 48, H - FOOT / 2 + 3);
            }
            ctx.textAlign = 'right'; ctx.fillStyle = '#333';
            ctx.font = '600 25px "Noto Sans Bengali", sans-serif';
            ctx.fillText(d.date || '', W - 48, H - FOOT / 2 - 12);
            ctx.fillStyle = '#777'; ctx.font = '500 22px "Noto Sans Bengali", sans-serif';
            ctx.fillText(d.host || '', W - 48, H - FOOT / 2 + 20);
            ctx.textAlign = 'left';

            return new Promise(function (resolve, reject) {
                canvas.toBlob(function (blob) { blob ? resolve(blob) : reject(new Error('toBlob')); }, 'image/jpeg', 0.92);
            });
        });
    }

    function download(blob, name) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url; a.download = name;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
    }

    function upload(blob, url) {
        var token = (document.querySelector('meta[name="csrf-token"]') || {}).content;
        var form = new FormData();
        form.append('card', blob, 'card.jpg');
        return fetch(url, { method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (res) { if (!res.ok) { throw new Error(res.status); } });
    }

    function data(el) { try { return JSON.parse(el.getAttribute('data-card')); } catch (e) { return null; } }

    // click -> download
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-card-download]');
        if (!btn) { return; }
        e.preventDefault();
        var d = data(btn);
        if (!d || btn.disabled) { return; }
        var label = btn.querySelector('[data-label]') || btn, old = label.textContent;
        btn.disabled = true; label.textContent = 'তৈরি হচ্ছে…';
        render(d).then(function (blob) {
            download(blob, d.file);
            if (d.upload) { upload(blob, d.upload).then(function () { btn.removeAttribute('data-card-auto'); }).catch(function () {}); }
        }).catch(function () {
            alert('কার্ড তৈরি করা যায়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।');
        }).then(function () { btn.disabled = false; label.textContent = old; });
    });

    // staff: make missing / outdated share cards in the background, one at a time
    var queue = Array.prototype.slice.call(document.querySelectorAll('[data-card-auto]'));
    (function next() {
        var el = queue.shift();
        if (!el) { return; }
        var d = data(el);
        if (!d || !d.upload) { return next(); }
        render(d).then(function (blob) { return upload(blob, d.upload); })
            .then(function () { el.removeAttribute('data-card-auto'); el.classList.add('card-ready'); })
            .catch(function () { /* try again next time the page is opened */ })
            .then(next);
    })();

    window.PhotoCard = { render: render };
})();
