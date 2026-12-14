/* Страница питомца: вкладки, клавиатура и горизонтальный свайп */
(function () {
    'use strict';

    function initTabs() {
        var nav = document.querySelector('[data-tabs]');
        if (!nav) return;

        var links = Array.prototype.slice.call(nav.querySelectorAll('[data-tab]'));
        var panels = Array.prototype.slice.call(document.querySelectorAll('[data-panel]'));
        var host = document.querySelector('.pbc');
        var petId = host ? host.getAttribute('data-pet-id') : '';

        function activate(name, updateUrl, moveFocus) {
            var known = panels.some(function (panel) { return panel.dataset.panel === name; });
            if (!known) return;

            links.forEach(function (link) {
                var selected = link.dataset.tab === name;
                link.setAttribute('aria-selected', selected ? 'true' : 'false');
                link.setAttribute('tabindex', selected ? '0' : '-1');
                if (selected && moveFocus) {
                    link.focus();
                }
            });

            panels.forEach(function (panel) {
                panel.hidden = panel.dataset.panel !== name;
            });

            if (updateUrl && petId && window.history && history.replaceState) {
                history.replaceState(null, '', '?id=' + encodeURIComponent(petId) + '&tab=' + encodeURIComponent(name));
            }

            document.dispatchEvent(new CustomEvent('pet:tab', { detail: { name: name } }));
        }

        links.forEach(function (link) {
            link.addEventListener('click', function (event) {
                if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }
                event.preventDefault();
                activate(link.dataset.tab, true, false);
            });
        });

        nav.addEventListener('keydown', function (event) {
            var current = nav.querySelector('[data-tab][aria-selected="true"]');
            var index = links.indexOf(current);
            if (index === -1) return;

            var next = null;
            if (event.key === 'ArrowRight') {
                next = (index + 1) % links.length;
            } else if (event.key === 'ArrowLeft') {
                next = (index - 1 + links.length) % links.length;
            } else if (event.key === 'Home') {
                next = 0;
            } else if (event.key === 'End') {
                next = links.length - 1;
            } else {
                return;
            }

            event.preventDefault();
            activate(links[next].dataset.tab, true, true);
        });

        var current = nav.querySelector('[data-tab][aria-selected="true"]');
        activate(current ? current.dataset.tab : (links[0] ? links[0].dataset.tab : 'diary'), false, false);
    }

    function initSwipe() {
        var zone = document.querySelector('[data-swipe]');
        var nav = document.querySelector('[data-tabs]');
        if (!zone || !nav) return;

        var links = Array.prototype.slice.call(nav.querySelectorAll('[data-tab]'));
        var startX = 0;
        var startY = 0;
        var tracking = false;
        var axis = null;

        function ignoreTarget(target) {
            return !!(target && target.closest &&
                target.closest('a, button, input, select, textarea, summary, label, table, [contenteditable="true"], [data-no-swipe]'));
        }

        function activeIndex() {
            var current = nav.querySelector('[data-tab][aria-selected="true"]');
            return links.indexOf(current);
        }

        zone.addEventListener('touchstart', function (event) {
            if (event.touches.length !== 1 || ignoreTarget(event.target)) {
                tracking = false;
                return;
            }
            startX = event.touches[0].clientX;
            startY = event.touches[0].clientY;
            axis = null;
            tracking = true;
        }, { passive: true });

        zone.addEventListener('touchmove', function (event) {
            if (!tracking || event.touches.length !== 1) return;
            var dx = event.touches[0].clientX - startX;
            var dy = event.touches[0].clientY - startY;
            if (!axis && (Math.abs(dx) > 8 || Math.abs(dy) > 8)) {
                axis = Math.abs(dx) > Math.abs(dy) * 1.2 ? 'x' : 'y';
            }
            if (axis === 'y') tracking = false;
        }, { passive: true });

        zone.addEventListener('touchend', function (event) {
            if (!tracking) return;
            tracking = false;
            var touch = event.changedTouches && event.changedTouches[0];
            if (!touch) return;

            var dx = touch.clientX - startX;
            var dy = touch.clientY - startY;
            if (Math.abs(dx) < 55 || Math.abs(dx) < Math.abs(dy) * 1.4) return;

            var index = activeIndex();
            var next = dx < 0 ? index + 1 : index - 1;
            if (index === -1 || next < 0 || next >= links.length) return;

            zone.style.setProperty('--pb-swipe-from', dx < 0 ? '24px' : '-24px');
            links[next].click();
        }, { passive: true });

        zone.addEventListener('touchcancel', function () {
            tracking = false;
        }, { passive: true });
    }

    function initVetAccess() {
        var select = document.querySelector('[data-vet-access]');
        var group = document.getElementById('vet-expires-group');
        if (!select || !group) return;

        var input = document.getElementById('vet-expires');

        function sync() {
            var temporary = select.value === 'temporary';
            group.hidden = !temporary;
            if (input) {
                input.disabled = !temporary;
                if (!temporary) input.value = '';
            }
        }

        select.addEventListener('change', sync);
        sync();
    }

    document.addEventListener('DOMContentLoaded', function () {
        initTabs();
        initSwipe();
        initVetAccess();
    });
})();
