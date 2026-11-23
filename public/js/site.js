/*
 * Tiny site script (no framework, ~0.5 KB).
 *
 * View counter: public pages are served from cache, so PHP does not run on a
 * normal page view. After the page loads we send ONE small POST to count it.
 * sessionStorage prevents counting the same article twice in one browser tab.
 */
(function () {
    'use strict';

    var story = document.querySelector('[data-hit-url]');
    if (!story || !('sendBeacon' in navigator)) {
        return;
    }

    var url = story.getAttribute('data-hit-url');
    var key = 'hit:' + url;

    try {
        if (sessionStorage.getItem(key)) {
            return;
        }
        sessionStorage.setItem(key, '1');
    } catch (e) {
        /* private mode: just count it */
    }

    // Wait a moment so quick bounces and simple bots are not counted.
    window.setTimeout(function () {
        navigator.sendBeacon(url);
    }, 3000);
})();
