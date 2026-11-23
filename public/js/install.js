/* Setup wizard: steps are plain sections; without JavaScript every section is visible and the form still works. */
(function () {
    'use strict';
    var form = document.getElementById('wizard');
    var sections = Array.prototype.slice.call(form.querySelectorAll('[data-step]'));
    var pills = Array.prototype.slice.call(document.querySelectorAll('#steps li'));
    var current = 1;

    function q(name) { return form.elements[name]; }
    function driver() { var r = form.querySelector('input[name=db_driver]:checked'); return r ? r.value : 'mysql'; }

    function show(n) {
        current = n;
        sections.forEach(function (s) { s.hidden = Number(s.getAttribute('data-step')) !== n; });
        pills.forEach(function (p) {
            var i = Number(p.getAttribute('data-s'));
            p.className = i === n ? 'is-on' : (i < n ? 'is-done' : '');
        });
        if (n === 4) { summary(); }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function summary() {
        var rows = [['সাইটের নাম', q('site_name').value], ['ঠিকানা', q('site_url').value],
            ['ডাটাবেস', driver() === 'sqlite' ? 'SQLite' : q('db_name').value + ' @ ' + q('db_host').value],
            ['অ্যাডমিন ইমেইল', q('admin_email').value], ['ইউজারনেম', q('admin_username').value], ['নমুনা কনটেন্ট', q('demo').checked ? 'হ্যাঁ' : 'না']];
        document.getElementById('summary').innerHTML = rows.map(function (r) {
            return '<dt>' + r[0] + '</dt><dd>' + r[1].replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }) + '</dd>';
        }).join('');
    }

    function fail(msg) { var m = document.getElementById('testmsg'); m.className = 'bad'; m.textContent = msg; }

    function testDb() {
        var m = document.getElementById('testmsg');
        m.className = ''; m.textContent = 'পরীক্ষা হচ্ছে…';
        var body = new FormData();
        ['db_driver', 'db_host', 'db_port', 'db_name', 'db_user', 'db_password'].forEach(function (k) {
            var el = form.querySelector('[name=' + k + ']:checked') || q(k);
            if (el) { body.append(k, el.value); }
        });
        return fetch(form.getAttribute('action').replace(/\/install$/, '/install/test-db'), { method: 'POST', body: body, headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (r) { m.className = r.ok ? 'ok' : 'bad'; m.textContent = r.j.message; return r.ok; })
            .catch(function () { fail('সংযোগ পরীক্ষা করা যায়নি।'); return false; });
    }

    function valid(step) {
        var ok = true;
        sections[step - 1].querySelectorAll('input[required]').forEach(function (i) { if (!i.checkValidity()) { i.reportValidity(); ok = false; } });
        if (step === 3 && q('admin_password').value !== q('admin_password_confirmation').value) { alert('দুই জায়গার পাসওয়ার্ড মেলেনি।'); ok = false; }
        return ok;
    }

    form.querySelectorAll('[data-next]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (current === 2) {
                if (driver() === 'mysql' && (!q('db_name').value || !q('db_user').value)) { fail('ডাটাবেসের নাম ও ইউজার দিন।'); return; }
                testDb().then(function (ok) { if (ok) { show(3); } });
                return;
            }
            if (valid(current)) { show(current + 1); }
        });
    });
    form.querySelectorAll('[data-prev]').forEach(function (b) { b.addEventListener('click', function () { show(current - 1); }); });
    document.getElementById('testdb').addEventListener('click', testDb);

    form.querySelectorAll('input[name=db_driver]').forEach(function (r) {
        r.addEventListener('change', function () { form.querySelector('[data-mysql]').style.opacity = driver() === 'sqlite' ? .4 : 1; });
    });

    form.addEventListener('submit', function () {
        document.getElementById('busy').hidden = false;
        document.getElementById('go').disabled = true;
    });

    // The server may re-show the form with an error: start at the step that matters.
    if (document.querySelector('.alert--err') && document.querySelector('.checks .bad') === null && q('site_name').value) { show(4); } else { show(1); }
})();
