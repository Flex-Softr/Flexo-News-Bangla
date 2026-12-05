/* Date-range presets: <div data-daterange> with [data-preset] buttons and two date inputs. */
(function () {
    function iso(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
    function range(key) {
        var t = new Date(), y = t.getFullYear(), m = t.getMonth(), a, b = new Date(y, m, t.getDate());
        if (key === 'today') { a = b; }
        else if (key === 'yesterday') { a = new Date(y, m, t.getDate() - 1); b = a; }
        else if (key === '7') { a = new Date(y, m, t.getDate() - 6); }
        else if (key === '30') { a = new Date(y, m, t.getDate() - 29); }
        else if (key === 'month') { a = new Date(y, m, 1); }
        else if (key === 'lastmonth') { a = new Date(y, m - 1, 1); b = new Date(y, m, 0); }
        else if (key === 'year') { a = new Date(y, 0, 1); }
        return a ? [iso(a), iso(b)] : null;
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-daterange] [data-preset]');
        if (!btn) { return; }
        var box = btn.closest('[data-daterange]'), r = range(btn.getAttribute('data-preset')), inputs = box.querySelectorAll('input[type=date]');
        if (!r || inputs.length < 2) { return; }
        inputs[0].value = r[0]; inputs[1].value = r[1];
        Array.prototype.forEach.call(box.querySelectorAll('[data-preset]'), function (b) { b.classList.toggle('is-on', b === btn); });
        inputs[0].dispatchEvent(new Event('change', { bubbles: true }));
        if (box.hasAttribute('data-submit') && box.closest('form')) { box.closest('form').submit(); }
    });
    // keep "from" <= "to" while typing
    document.addEventListener('change', function (e) {
        var box = e.target.closest && e.target.closest('[data-daterange]');
        if (!box || e.target.type !== 'date') { return; }
        var i = box.querySelectorAll('input[type=date]');
        if (i[0].value && i[1].value && i[0].value > i[1].value) { if (e.target === i[0]) { i[1].value = i[0].value; } else { i[0].value = i[1].value; } }
    });
})();
