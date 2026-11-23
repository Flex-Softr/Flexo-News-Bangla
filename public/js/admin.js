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
