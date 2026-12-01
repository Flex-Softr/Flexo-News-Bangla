/*
 * Web Push prompt (plain JS). A friendly bar first ("soft prompt"), the browser's own
 * permission box only after the visitor says yes — that keeps the allow-rate high and
 * a "Block" click from killing notifications for good.
 */
(function () {
    'use strict';
    var me = document.currentScript;
    if (!me || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) { return; }

    var KEY = me.dataset.key, DELAY = parseInt(me.dataset.delay || '8', 10) * 1000, SITE = me.dataset.site || '';
    var SNOOZE = 'pushSnooze';

    function b64(s) {
        var p = '='.repeat((4 - s.length % 4) % 4), r = atob((s + p).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(r, function (c) { return c.charCodeAt(0); });
    }
    function store(k, v) { try { v === undefined ? localStorage.removeItem(k) : localStorage.setItem(k, v); } catch (e) {} }
    function read(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }

    function subscribe(url, headers) {
        return navigator.serviceWorker.register('/sw.js').then(function () { return navigator.serviceWorker.ready; })
            .then(function (reg) {
                return reg.pushManager.getSubscription().then(function (s) {
                    return s || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(KEY) });
                });
            })
            .then(function (sub) {
                return fetch(url || '/push/subscribe', {
                    method: 'POST', credentials: 'same-origin',
                    headers: Object.assign({ 'Content-Type': 'application/json', 'Accept': 'application/json' }, headers || {}),
                    body: JSON.stringify(sub.toJSON())
                }).then(function (r) { if (!r.ok) { throw new Error('subscribe ' + r.status); } return sub; });
            });
    }
    window.PortalPush = { subscribe: subscribe, supported: true };
    if (me.hasAttribute('data-manual')) { return; }

    // already allowed: quietly re-register once a week (keeps the list fresh, fixes rotated keys)
    if (Notification.permission === 'granted') {
        var last = parseInt(read('pushSynced') || '0', 10);
        if (Date.now() - last > 7 * 864e5) { subscribe().then(function () { store('pushSynced', String(Date.now())); }).catch(function () {}); }
        return;
    }
    if (Notification.permission === 'denied') { return; }
    var snoozed = parseInt(read(SNOOZE) || '0', 10);
    if (snoozed && Date.now() < snoozed) { return; }

    // iPhone/iPad only allow push for sites added to the Home Screen
    var ios = /iphone|ipad|ipod/i.test(navigator.userAgent) && !navigator.standalone;
    if (ios) { return; }

    function show() {
        var bar = document.createElement('div');
        bar.className = 'pushbar';
        bar.setAttribute('role', 'dialog');
        bar.innerHTML = '<div class="pushbar__text"><strong>🔔 সর্বশেষ খবর সবার আগে পেতে চান?</strong><span>' +
            (SITE ? SITE + '-এর ' : '') + 'গুরুত্বপূর্ণ খবরের নোটিফিকেশন পাবেন। যেকোনো সময় বন্ধ করা যায়।</span></div>' +
            '<div class="pushbar__btns"><button type="button" class="pushbar__ok">হ্যাঁ, চালু করুন</button><button type="button" class="pushbar__no">পরে</button></div>';
        document.body.appendChild(bar);
        requestAnimationFrame(function () { bar.classList.add('is-in'); });
        function close() { bar.classList.remove('is-in'); setTimeout(function () { bar.remove(); }, 300); }
        bar.querySelector('.pushbar__no').addEventListener('click', function () { store(SNOOZE, String(Date.now() + 7 * 864e5)); close(); });
        bar.querySelector('.pushbar__ok').addEventListener('click', function () {
            close();
            Notification.requestPermission().then(function (p) {
                if (p === 'granted') { return subscribe().then(function () { store('pushSynced', String(Date.now())); }); }
                store(SNOOZE, String(Date.now() + 30 * 864e5));
            }).catch(function () {});
        });
    }
    setTimeout(show, Math.max(0, DELAY));
})();
