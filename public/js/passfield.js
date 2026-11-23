/* Adds a "দেখান / লুকান" button to every password box (works on the installer, login and admin pages). */
(function () {
    'use strict';
    var css = '.pw{position:relative;display:block}.pw>input{width:100%;padding-right:4.6rem !important;box-sizing:border-box}' +
        '.pw__t{position:absolute;right:.4rem;top:50%;transform:translateY(-50%);border:0;background:#eef0f3;color:#333;border-radius:6px;padding:.25rem .6rem;font:inherit;font-size:.82rem;cursor:pointer;line-height:1.4}' +
        '.pw__t:hover{background:#e0e3e8}';
    var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);

    function enhance(input) {
        if (input.getAttribute('data-pw')) { return; }
        input.setAttribute('data-pw', '1');
        var wrap = document.createElement('span'); wrap.className = 'pw';
        input.parentNode.insertBefore(wrap, input); wrap.appendChild(input);
        var b = document.createElement('button'); b.type = 'button'; b.className = 'pw__t'; b.textContent = 'দেখান';
        b.setAttribute('aria-label', 'পাসওয়ার্ড দেখান বা লুকান');
        b.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            b.textContent = show ? 'লুকান' : 'দেখান';
        });
        wrap.appendChild(b);
    }
    function run() { Array.prototype.forEach.call(document.querySelectorAll('input[type=password]'), enhance); }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
