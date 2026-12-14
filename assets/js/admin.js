/* Админ-панель: горизонтальный свайп между вкладками «Статьи» и «Пользователи» */
(function () {
    'use strict';

    var shell = document.querySelector('.admin-shell');
    var tabs = document.querySelector('[data-admin-tabs]');
    if (!shell || !tabs) return;

    var startX = 0;
    var startY = 0;
    var tracking = false;
    var axis = null;

    function isIgnored(target) {
        return !!(target && target.closest &&
            target.closest('a, button, input, select, textarea, label, table, [contenteditable="true"], [data-no-swipe]'));
    }

    shell.addEventListener('touchstart', function (event) {
        if (event.touches.length !== 1 || isIgnored(event.target)) {
            tracking = false;
            return;
        }
        startX = event.touches[0].clientX;
        startY = event.touches[0].clientY;
        axis = null;
        tracking = true;
    }, { passive: true });

    shell.addEventListener('touchmove', function (event) {
        if (!tracking || event.touches.length !== 1) return;

        var dx = event.touches[0].clientX - startX;
        var dy = event.touches[0].clientY - startY;

        if (!axis && (Math.abs(dx) > 8 || Math.abs(dy) > 8)) {
            axis = Math.abs(dx) > Math.abs(dy) * 1.2 ? 'x' : 'y';
        }

        // Вертикальный жест — это скролл страницы, свайп отменяем.
        if (axis === 'y') {
            tracking = false;
        }
    }, { passive: true });

    shell.addEventListener('touchend', function (event) {
        if (!tracking) return;
        tracking = false;

        var touch = event.changedTouches && event.changedTouches[0];
        if (!touch) return;

        var dx = touch.clientX - startX;
        var dy = touch.clientY - startY;
        if (Math.abs(dx) < 60 || Math.abs(dx) < Math.abs(dy) * 1.4) return;

        var active = tabs.querySelector('.admin-tab.active');
        var current = active ? active.getAttribute('href') : '';

        if (dx < 0 && current.indexOf('tab=articles') !== -1) {
            window.location.assign('?tab=users');
        } else if (dx > 0 && current.indexOf('tab=users') !== -1) {
            window.location.assign('?tab=articles');
        }
    }, { passive: true });

    shell.addEventListener('touchcancel', function () {
        tracking = false;
    }, { passive: true });
})();
