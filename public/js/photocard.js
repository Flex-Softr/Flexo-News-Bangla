/*
 * News photo card, drawn in the browser with <canvas> and saved as JPG.
 *
 * Why the browser and not PHP? The browser shapes Bangla correctly (conjuncts,
 * vowel signs) with ANY font, including the ones the admin uploads. PHP's GD
 * cannot. It also costs the server nothing.
 *
 * PhotoCard.render(data, scale) -> Promise<Blob>
 *   data.template : bulletin | classic | gradient | panel | mono | quote | overlay
 *   data.size     : square 1080x1080 | portrait 1080x1350 | landscape 1200x630
 *
 * Markup:  <button data-card-download data-card='{json}'>   click = download JPG
 *          data-card-auto  (staff only) = draw the 1200x630 share image in the
 *          background and upload it, so Facebook/WhatsApp show it as the preview.
 */
(function () {
    'use strict';

    var SIZES = { square: [1080, 1080], portrait: [1080, 1350], landscape: [1200, 630] };
    var GOLD = '#f2b705';

    /* ---------------------------------------------------------------- helpers */
    function loadImage(src) {
        return new Promise(function (resolve, reject) {
            var img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = function () { resolve(img); };
            img.onerror = reject;
            img.src = src;
        });
    }

    function wrap(ctx, text, maxWidth) {
        var words = String(text).split(/\s+/), lines = [], line = '';
        words.forEach(function (word) {
            var test = line ? line + ' ' + word : word;
            if (line && ctx.measureText(test).width > maxWidth) { lines.push(line); line = word; } else { line = test; }
        });
        if (line) { lines.push(line); }
        return lines;
    }

    /** Largest font size (<= max) whose wrapped text fits the box in at most MAX_LINES lines (house rule: headlines are never longer than 2 lines). */
    var MAX_LINES = 2;
    function fit(ctx, text, fontFn, maxW, maxH, max, min, lh) {
        var size = max, lines;
        for (; size >= min; size -= 2) {
            ctx.font = fontFn(size);
            lines = wrap(ctx, text, maxW);
            if (lines.length <= MAX_LINES && lines.length * size * lh <= maxH) { return { size: size, lines: lines }; }
        }
        // still too long at the smallest size: keep 2 lines and end the second with "…"
        size = min; ctx.font = fontFn(size);
        lines = wrap(ctx, text, maxW);
        var maxLines = Math.max(1, Math.min(MAX_LINES, Math.floor(maxH / (size * lh))));
        if (lines.length > maxLines) {
            lines = lines.slice(0, maxLines);
            var last = lines[maxLines - 1];
            // the text that did not fit is dropped: first whole words, never half a word
            var parts = last.split(' ');
            while (parts.length > 1 && ctx.measureText(parts.join(' ') + '…').width > maxW) { parts.pop(); }
            last = parts.join(' ');
            while (last.length > 1 && ctx.measureText(last + '…').width > maxW) { last = last.slice(0, -1); }
            lines[maxLines - 1] = last + '…';
        }
        return { size: size, lines: lines };
    }

    function roundRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
    }

    /* ------------------------------------------------------------ render core */
    function render(d, scale) {
        var dim = SIZES[d.size] || SIZES.square, W = dim[0], H = dim[1];
        var headF = d.fontHead || 'Noto Sans Bengali', bodyF = d.fontBody || 'Noto Sans Bengali';
        var tail = ', "Noto Sans Bengali", sans-serif';
        var head = function (wt) { return function (s) { return wt + ' ' + s + 'px "' + headF + '"' + tail; }; };
        var body = function (wt) { return function (s) { return wt + ' ' + s + 'px "' + bodyF + '"' + tail; }; };

        // make sure every font is really loaded before drawing (else the canvas uses a fallback)
        var sample = (d.title || '') + (d.date || '') + (d.dateFull || '') + (d.cta || '') + (d.site || '');
        var fonts = Promise.all([
            document.fonts.load('700 40px "' + headF + '"', sample), document.fonts.load('400 24px "' + headF + '"', sample),
            document.fonts.load('700 24px "' + bodyF + '"', sample), document.fonts.load('400 24px "' + bodyF + '"', sample)
        ]).catch(function () {});
        var photo = d.image ? loadImage(d.image).catch(function () { return null; }) : Promise.resolve(null);
        var logo = (d.template === 'bulletin' && d.logoLight ? d.logoLight : d.logo) ? loadImage(d.template === 'bulletin' && d.logoLight ? d.logoLight : d.logo).catch(function () { return null; }) : Promise.resolve(null);

        return Promise.all([fonts, photo, logo]).then(function (r) {
            var img = r[1], logoImg = r[2];
            var canvas = document.createElement('canvas');
            canvas.width = Math.round(W * (scale || 1)); canvas.height = Math.round(H * (scale || 1));
            var ctx = canvas.getContext('2d');
            ctx.scale(scale || 1, scale || 1);
            ctx.textBaseline = 'alphabetic';
            var C = d.color || '#c8102e', INK = '#14181d';
            var P = Math.round(W * 0.05);   // outer padding

            /* ---- drawing primitives ---- */
            function photoBox(x, y, w, h, gray, radius) {
                ctx.save();
                if (radius) { roundRect(ctx, x, y, w, h, radius); ctx.clip(); } else { ctx.beginPath(); ctx.rect(x, y, w, h); ctx.clip(); }
                if (img) {
                    var s = Math.max(w / img.width, h / img.height), iw = img.width * s, ih = img.height * s;
                    if (gray) { ctx.filter = 'grayscale(1) contrast(1.05)'; }
                    ctx.drawImage(img, x + (w - iw) / 2, y + (h - ih) / 2, iw, ih);
                    ctx.filter = 'none';
                } else {
                    var g = ctx.createLinearGradient(x, y, x + w, y + h);
                    g.addColorStop(0, gray ? '#777' : C); g.addColorStop(1, '#101418');
                    ctx.fillStyle = g; ctx.fillRect(x, y, w, h);
                    ctx.fillStyle = 'rgba(255,255,255,.08)';
                    ctx.beginPath(); ctx.arc(x + w * .8, y + h * .3, h * .35, 0, 7); ctx.fill();
                }
                ctx.restore();
            }
            /** logo (or site name) inside a box; align: left | center | right */
            function drawLogo(x, y, w, h, align, textColor, label) {
                if (logoImg) {
                    var s = Math.min(w / logoImg.width, h / logoImg.height), lw = logoImg.width * s, lh = logoImg.height * s;
                    var lx = align === 'center' ? x + (w - lw) / 2 : align === 'right' ? x + w - lw : x;
                    ctx.drawImage(logoImg, lx, y + (h - lh) / 2, lw, lh);
                } else {
                    var f = fit(ctx, label || d.site || '', head(800), w, h, h * 0.55, 12, 1.1);
                    ctx.font = head(800)(f.size); ctx.fillStyle = textColor || C; ctx.textAlign = align;
                    ctx.fillText(f.lines[0], align === 'center' ? x + w / 2 : align === 'right' ? x + w : x, y + h / 2 + f.size * 0.33);
                    ctx.textAlign = 'left';
                }
            }
            function text(str, x, y, fontFn, size, color, align) {
                ctx.font = fontFn(size); ctx.fillStyle = color; ctx.textAlign = align || 'left';
                ctx.fillText(str, x, y); ctx.textAlign = 'left';
            }
            /** headline lines inside box, vertically centred (or bottom-aligned) */
            function headline(x, y, w, h, color, align, max, valign, wt) {
                var f = fit(ctx, d.title || '', head(wt || 800), w, h, max, Math.round(Math.min(W, H) * 0.04), 1.38), lh = f.size * 1.38;
                var total = f.lines.length * lh, top = valign === 'bottom' ? y + h - total : y + (h - total) / 2;
                ctx.font = head(wt || 800)(f.size); ctx.fillStyle = color; ctx.textAlign = align;
                f.lines.forEach(function (line, i) {
                    ctx.fillText(line, align === 'center' ? x + w / 2 : x, top + i * lh + f.size * 1.02);
                });
                ctx.textAlign = 'left';
            }
            function chip(label, x, y, size, bg, fg) {
                ctx.font = body(700)(size);
                var cw = ctx.measureText(label).width + size * 1.4, ch = size * 1.9;
                ctx.fillStyle = bg; roundRect(ctx, x, y, cw, ch, size * 0.3); ctx.fill();
                ctx.fillStyle = fg; ctx.fillText(label, x + size * 0.7, y + ch / 2 + size * 0.33);
                return cw;
            }
            function shade(y0, y1, a0, a1, rgb) {
                var g = ctx.createLinearGradient(0, y0, 0, y1);
                g.addColorStop(0, 'rgba(' + rgb + ',' + a0 + ')'); g.addColorStop(1, 'rgba(' + rgb + ',' + a1 + ')');
                ctx.fillStyle = g; ctx.fillRect(0, Math.min(y0, y1), W, Math.abs(y1 - y0));
            }
            var fs = Math.round(Math.min(W, H) * 0.028);   // footer font size
            var landscape = W > H;

            /* ------------------------------------------------ 1. classic (red band, framed photo) */
            function classic() {
                ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, W, H);
                var hh = H * (landscape ? 0.14 : 0.1);
                drawLogo(W * 0.3, hh * 0.12, W * 0.4, hh * 0.8, 'center');
                var py = hh, ph = H * 0.5;
                ctx.fillStyle = C; ctx.fillRect(0, py + ph * 0.55, W, H);   // red band starts behind the lower half of the photo
                photoBox(P, py, W - 2 * P, ph, false, 10);
                ctx.strokeStyle = GOLD; ctx.lineWidth = 6; roundRect(ctx, P, py, W - 2 * P, ph, 10); ctx.stroke();
                var ty = py + ph + H * 0.02, th = H - ty - H * 0.1;
                headline(P, ty, W - 2 * P, th, '#fff', 'center', Math.round(H * 0.07), 'middle');
                var fy = H - H * 0.04;
                text(d.date || '', P, fy, body(600), fs, '#fff');
                text(d.cta || '', W / 2, fy, body(700), fs, '#fff', 'center');
                text(d.host || '', W - P, fy, body(600), fs, '#fff', 'right');
            }

            /* ------------------------------------------------ 2. gradient (dark fade, centred title) */
            function gradient() {
                var ph = H * 0.62;
                photoBox(0, 0, W, ph, false);
                ctx.fillStyle = '#0d0d0d'; ctx.fillRect(0, ph - 1, W, H - ph + 1);
                shade(ph * 0.55, ph, 0, 1, '13,13,13');
                var g = ctx.createLinearGradient(0, ph, 0, H); g.addColorStop(0, 'rgba(0,0,0,0)'); g.addColorStop(1, C + 'aa');
                ctx.fillStyle = g; ctx.fillRect(0, ph, W, H - ph);
                if (d.category) { chip(d.category, P, P * 0.8, Math.round(H * 0.032), C, '#fff'); }
                if (d.date) {
                    ctx.font = body(700)(fs); var dw = ctx.measureText(d.date).width + fs * 2;
                    ctx.fillStyle = 'rgba(0,0,0,.55)'; roundRect(ctx, W / 2 - dw / 2, ph - fs * 1.8, dw, fs * 2.2, fs); ctx.fill();
                    text(d.date, W / 2, ph - fs * 0.25 + 1, body(700), fs, '#fff', 'center');
                }
                headline(P, ph + H * 0.03, W - 2 * P, H - ph - H * 0.03 - H * 0.12, '#fff', 'center', Math.round(H * 0.07), 'middle');
                var fy = H - H * 0.045;
                text(d.cta || '', P, fy - fs * 1.3, body(600), fs, 'rgba(255,255,255,.85)');
                text(d.host || '', P, fy, body(600), fs, 'rgba(255,255,255,.85)');
                ctx.fillStyle = 'rgba(255,255,255,.95)'; var lh = H * 0.075;
                roundRect(ctx, W - P - W * 0.22, H - lh - H * 0.03, W * 0.22, lh, 10); ctx.fill();
                drawLogo(W - P - W * 0.21, H - lh - H * 0.03 + lh * 0.12, W * 0.2, lh * 0.76, 'center');
            }

            /* ------------------------------------------------ 3. panel (photo + solid black panel) */
            function panel() {
                var ph = H * (landscape ? 0.58 : 0.6);
                ctx.fillStyle = '#050505'; ctx.fillRect(0, 0, W, H);
                photoBox(0, 0, W, ph, false);
                if (d.category) { chip(d.category, P, P * 0.8, Math.round(H * 0.03), C, '#fff'); }
                var bw = W * 0.26, bh = H * 0.1;
                ctx.fillStyle = '#050505'; roundRect(ctx, W / 2 - bw / 2, ph - bh / 2, bw, bh, 12); ctx.fill();
                drawLogo(W / 2 - bw / 2 + 8, ph - bh / 2 + bh * 0.1, bw - 16, bh * 0.8, 'center', '#fff');
                headline(P, ph + bh * 0.6, W - 2 * P, H - ph - bh * 0.6 - H * 0.09, '#fff', 'center', Math.round(H * 0.068), 'middle');
                var fy = H - H * 0.035;
                text('● ' + (d.cta || ''), P, fy, body(600), fs, '#cfcfcf');
                text(d.host || '', W - P, fy, body(600), fs, '#cfcfcf', 'right');
            }

            /* ------------------------------------------------ 4. mono (B/W photo, white base, round logo) */
            function mono() {
                ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, W, H);
                var ph = H * 0.6;
                photoBox(0, 0, W, ph, true);
                var r = H * 0.068, cy = ph;
                ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(W / 2, cy, r + 8, 0, 7); ctx.fill();
                ctx.save(); ctx.beginPath(); ctx.arc(W / 2, cy, r, 0, 7); ctx.clip();
                ctx.fillStyle = '#fff'; ctx.fillRect(W / 2 - r, cy - r, 2 * r, 2 * r);
                drawLogo(W / 2 - r * 0.85, cy - r * 0.5, r * 1.7, r, 'center', null, (d.site || '').split(/\s+/)[0]);
                ctx.restore();
                headline(P, ph + r + H * 0.01, W - 2 * P, H - ph - r - H * 0.01 - H * 0.1, INK, 'center', Math.round(H * 0.066), 'middle', 700);
                ctx.fillStyle = '#e3e6ea'; ctx.fillRect(P, H - H * 0.085, W - 2 * P, 2);
                var fy = H - H * 0.035;
                text(d.date || '', P, fy, body(600), fs, '#555');
                text(d.cta || '', W / 2, fy, body(700), fs, C, 'center');
                text(d.host || '', W - P, fy, body(600), fs, '#555', 'right');
            }

            /* ------------------------------------------------ 5. quote (white card, rounded photo, “ ” title) */
            function quote() {
                ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, W, H);
                var bar = H * 0.095;
                text(d.date || '', P, bar * 0.62, body(700), fs * 1.05, '#444');
                drawLogo(W - P - W * 0.25, bar * 0.12, W * 0.25, bar * 0.76, 'right');
                var py = bar, ph = H * (landscape ? 0.5 : 0.5);
                ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.25)'; ctx.shadowBlur = 18; ctx.shadowOffsetY = 6;
                ctx.fillStyle = '#fff'; roundRect(ctx, P * 0.8, py, W - 2 * P * 0.8, ph, 18); ctx.fill(); ctx.restore();
                photoBox(P * 0.8, py, W - 2 * P * 0.8, ph, false, 18);
                var tb = py + ph + H * 0.025, th = H - tb - H * 0.1;
                var t = d.title || '';
                var saved = d.title; d.title = '“' + t + '”';
                headline(P, tb, W - 2 * P, th, INK, 'center', Math.round(H * 0.06), 'middle', 700);
                d.title = saved;
                ctx.fillStyle = C; ctx.fillRect(0, H - H * 0.07, W, H * 0.07);
                text('« ' + (d.cta || '') + ' »', W / 2, H - H * 0.07 / 2 + fs * 0.33, body(700), fs * 1.1, '#fff', 'center');
            }

            /* ------------------------------------------------ 6. overlay (full photo, left headline) */
            function overlay() {
                var foot = H * 0.12;
                photoBox(0, 0, W, H - foot, false);
                shade(H * 0.2, H - foot, 0, 0.95, '0,0,0');
                ctx.fillStyle = C; ctx.fillRect(0, 0, W, H * 0.012);
                if (d.category) { chip(d.category, P, P * 0.8, Math.round(H * 0.036), C, '#fff'); }
                headline(P, H * 0.34, W - 2 * P, H - foot - H * 0.34 - H * 0.04, '#fff', 'left', Math.round(H * 0.075), 'bottom');
                ctx.fillStyle = '#fff'; ctx.fillRect(0, H - foot, W, foot);
                ctx.fillStyle = C; ctx.fillRect(0, H - foot, W, 6);
                drawLogo(P, H - foot + 12, W * 0.32, foot - 20, 'left');
                text(d.date || '', W - P, H - foot * 0.52, body(700), fs * 1.05, '#333', 'right');
                text((d.cta ? d.cta + ' · ' : '') + (d.host || ''), W - P, H - foot * 0.2, body(500), fs * 0.9, '#777', 'right');
            }

            /* ------------------------------------------------ 7. bulletin (deep-red, dotted, framed photo, white+yellow headline) */
            function bulletin() {
                // background: radial deep red with halftone dots fading in from the top and bottom edges
                var g = ctx.createRadialGradient(W / 2, H * 0.5, H * 0.1, W / 2, H * 0.5, H * 0.8);
                g.addColorStop(0, '#b80000'); g.addColorStop(0.65, '#8f0000'); g.addColorStop(1, '#4d0000');
                ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
                var step = Math.max(10, W * 0.011);
                function dots(y0, y1, up) {
                    for (var yy = y0; yy < y1; yy += step) {
                        var t = (yy - y0) / (y1 - y0); t = up ? 1 - t : t;
                        for (var xx = (Math.round(yy / step) % 2) * step / 2; xx < W; xx += step) {
                            ctx.fillStyle = 'rgba(0,0,0,' + (0.32 * (1 - t)).toFixed(3) + ')';
                            ctx.beginPath(); ctx.arc(xx, yy, step * 0.17 * (1 - t * 0.6), 0, 7); ctx.fill();
                        }
                    }
                }
                dots(0, H * 0.12, false); dots(H * 0.66, H * 0.96, false);

                var top = H * 0.116, ph = H * 0.548, foot = H * 0.054;
                // date (top left) and logo (top right)
                var df = Math.round(H * 0.034);
                text(d.dateFull || d.date || '', W * 0.063, top * 0.62, head(700), df, '#fff');
                drawLogo(W * 0.74, top * 0.1, W * 0.225, top * 0.8, 'right', '#fff', d.site);
                // framed photo
                var fx = W * 0.002, fw = W - 2 * fx;
                photoBox(fx, top, fw, ph, false, H * 0.026);
                ctx.strokeStyle = '#fff'; ctx.lineWidth = Math.max(3, H * 0.004);
                roundRect(ctx, fx, top, fw, ph, H * 0.026); ctx.stroke();
                // headline: first lines white, the last half yellow
                var ty = top + ph + H * 0.02, th = H - foot - ty - H * 0.012;
                var f = fit(ctx, d.title || '', head(800), W - 2 * P * 0.9, th, Math.round(H * (landscape ? 0.088 : 0.062)), Math.round(Math.min(W, H) * 0.04), 1.5), lh = f.size * 1.5;
                var whiteN = Math.ceil(f.lines.length / 2), y0 = ty + (th - f.lines.length * lh) / 2;
                ctx.font = head(800)(f.size); ctx.textAlign = 'center';
                f.lines.forEach(function (line, i) {
                    ctx.fillStyle = f.lines.length === 1 ? '#fff' : (i < whiteN ? '#fff' : '#ffd24a');
                    ctx.fillText(line, W / 2, y0 + i * lh + f.size * 1.05);
                });
                ctx.textAlign = 'left';
                // footer bar
                var fy = H - foot;
                ctx.fillStyle = 'rgba(60,0,0,.55)'; ctx.fillRect(0, fy, W, foot);
                ctx.fillStyle = 'rgba(255,255,255,.35)'; ctx.fillRect(0, fy, W, 2);
                var sf = Math.round(foot * 0.46), mid = fy + foot / 2 + sf * 0.34, ic = foot * 0.34, ix = W * 0.017;
                [['#1877f2', 'f'], ['#ff0000', '▶'], ['#111', '♪'], ['#d6249f', '◎']].forEach(function (b, i) {
                    var cx = ix + ic / 2 + i * (ic * 1.2);
                    ctx.fillStyle = b[0]; ctx.beginPath(); ctx.arc(cx, fy + foot / 2, ic / 2, 0, 7); ctx.fill();
                    ctx.fillStyle = '#fff'; ctx.font = head(700)(Math.round(ic * 0.62)); ctx.textAlign = 'center';
                    ctx.fillText(b[1], cx, fy + foot / 2 + ic * 0.22); ctx.textAlign = 'left';
                });
                text(d.site || '', ix + ic * 4.9, mid, head(700), sf, '#fff');
                text(d.cta || '', W / 2, mid, head(700), Math.round(sf * 1.08), '#fff', 'center');
                text(d.host || '', W - W * 0.017, mid, body(600), sf, '#fff', 'right');
            }

            ({ bulletin: bulletin, classic: classic, gradient: gradient, panel: panel, mono: mono, quote: quote, overlay: overlay }[d.template] || classic)();

            return new Promise(function (resolve, reject) {
                canvas.toBlob(function (blob) { blob ? resolve(blob) : reject(new Error('toBlob')); }, 'image/jpeg', 0.92);
            });
        });
    }

    /* ------------------------------------------------------------ download / upload */
    /** Facebook / Instagram / Messenger / Line ... open links in their own in-app browser (a WebView).
     *  Those cannot save a file from a "download" link or a blob URL, so there the card is shown as a
     *  picture on screen and the reader long-presses it to save (this works in every WebView). */
    function inAppBrowser() {
        return /FBAN|FBAV|FB_IAB|FBIOS|Instagram|Messenger|Line\/|Snapchat|TikTok|MicroMessenger|Twitter|LinkedInApp|; wv\)/i.test(navigator.userAgent || '');
    }

    function download(blob, name) {
        if (inAppBrowser() || !('download' in document.createElement('a'))) { return showViewer(blob, name); }
        var url = URL.createObjectURL(blob), a = document.createElement('a');
        a.href = url; a.download = name;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
    }

    function showViewer(blob, name) {
        if (!document.getElementById('pc-viewer-css')) {
            var st = document.createElement('style'); st.id = 'pc-viewer-css';
            st.textContent = '.pcv{position:fixed;inset:0;z-index:99999;background:#111;display:flex;flex-direction:column;align-items:center;justify-content:flex-start;gap:.7rem;padding:.8rem;overflow:auto;-webkit-overflow-scrolling:touch;font-family:inherit}'
                + '.pcv img{max-width:100%;max-height:68vh;object-fit:contain;border-radius:6px;-webkit-touch-callout:default;-webkit-user-select:auto;user-select:auto}'
                + '.pcv p{color:#fff;text-align:center;margin:0;font-size:1rem;line-height:1.5;max-width:30rem}.pcv b{color:#ffd24d}'
                + '.pcv__row{display:flex;gap:.6rem;flex-wrap:wrap;justify-content:center}'
                + '.pcv button,.pcv a{border:0;border-radius:8px;padding:.65rem 1.1rem;font:inherit;font-weight:700;background:#fff;color:#111;text-decoration:none;cursor:pointer}'
                + '.pcv .pcv__x{background:#c00;color:#fff}';
            document.head.appendChild(st);
        }
        var box = document.createElement('div'); box.className = 'pcv'; box.setAttribute('role', 'dialog');
        var img = document.createElement('img'); img.alt = 'ফটো কার্ড';
        var tip = document.createElement('p');
        tip.innerHTML = 'কার্ডটি সংরক্ষণ করতে <b>ছবির ওপর আঙুল চেপে ধরে রাখুন</b>, তারপর <b>“ছবি সংরক্ষণ করুন” / “Save image”</b> চাপুন।';
        var row = document.createElement('div'); row.className = 'pcv__row';

        var file = null;
        try { file = new File([blob], name, { type: 'image/jpeg' }); } catch (e) {}
        if (file && navigator.canShare && navigator.canShare({ files: [file] })) {
            var sh = document.createElement('button'); sh.type = 'button'; sh.textContent = 'শেয়ার / সংরক্ষণ';
            sh.onclick = function () { navigator.share({ files: [file] }).catch(function () {}); };
            row.appendChild(sh);
        }
        // Android: hand the page over to Chrome, where the normal download works
        if (/Android/i.test(navigator.userAgent)) {
            var ch = document.createElement('a'); ch.textContent = 'Chrome-এ খুলুন';
            ch.href = 'intent://' + location.host + location.pathname + location.search + '#Intent;scheme=' + location.protocol.replace(':', '') + ';package=com.android.chrome;end';
            row.appendChild(ch);
        } else {
            var hint = document.createElement('p'); hint.style.fontSize = '.85rem'; hint.style.opacity = '.8';
            hint.textContent = 'অথবা ওপরের/নিচের “⋯” মেনু থেকে “Open in Safari” বেছে সেখানে ডাউনলোড করুন।';
            tip.appendChild(hint);
        }
        var x = document.createElement('button'); x.type = 'button'; x.className = 'pcv__x'; x.textContent = 'বন্ধ করুন';
        x.onclick = function () { box.remove(); };
        row.appendChild(x);
        box.appendChild(tip); box.appendChild(img); box.appendChild(row);
        document.body.appendChild(box);

        // a data: URL (not blob:) is what every WebView can long-press-save
        var fr = new FileReader();
        fr.onload = function () { img.src = fr.result; };
        fr.readAsDataURL(blob);
    }

    function upload(blob, url) {
        var token = (document.querySelector('meta[name="csrf-token"]') || {}).content;
        var form = new FormData();
        form.append('card', blob, 'card.jpg');
        return fetch(url, { method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (res) { if (!res.ok) { throw new Error(res.status); } });
    }

    /** the Facebook/WhatsApp preview is always the landscape version, whatever size is downloaded */
    function shareImage(d) { return render(Object.assign({}, d, { size: 'landscape' })); }

    function data(el) { try { return JSON.parse(el.getAttribute('data-card')); } catch (e) { return null; } }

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
            if (window.portalEvent) { window.portalEvent('card', d.template); }   // public pages only; admin has no hit url
            if (d.upload) {
                shareImage(d).then(function (b) { return upload(b, d.upload); })
                    .then(function () { btn.removeAttribute('data-card-auto'); }).catch(function () {});
            }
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
        shareImage(d).then(function (blob) { return upload(blob, d.upload); })
            .then(function () { el.removeAttribute('data-card-auto'); el.classList.add('card-ready'); })
            .catch(function () { /* try again next time the page is opened */ })
            .then(next);
    })();

    window.PhotoCard = { render: render };
})();
