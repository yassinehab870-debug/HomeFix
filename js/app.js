/*
 * HomeFix front-end behaviour (no inline handlers, D14).
 *  - [data-toggle-password="id"] shows / hides a password field.
 *  - [data-dropdown] with a [data-dropdown-toggle] button opens on click; Escape or a
 *    click outside closes it. Used by the dynamic menu and the notification bell.
 *  - form[data-confirm="question"] asks before submitting (accept offer, cancel request).
 *  - [data-filter-input="selector"] hides items whose text does not contain the query.
 *  - [data-category-pill="id"] buttons set the [data-category-select] in the same form.
 *  - select[data-autosubmit] submits its form on change (offer sorting).
 *  - [data-panel-toggle="id"] shows / hides the [data-panel] with that id; buttons sharing a
 *    data-panel-group close each other's panels. [data-panel-close] hides its panel.
 *  - a[data-history-back] goes back one page when there is history (else follows its href).
 *  - [data-notif-poll="url"] re-reads the unread count every minute while the tab is
 *    visible and updates the bell badge (FR-5.1). Stops quietly if the session ends.
 */
(function () {
    'use strict';

    var EYE = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    var EYE_OFF = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';

    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-toggle-password'));
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.innerHTML = show ? EYE_OFF : EYE;
        });
    });

    function closeAll(except) {
        document.querySelectorAll('[data-dropdown].open').forEach(function (dropdown) {
            if (dropdown !== except && !dropdown.contains(except)) {
                dropdown.classList.remove('open');
                var toggle = dropdown.querySelector('[data-dropdown-toggle]');
                if (toggle) { toggle.setAttribute('aria-expanded', 'false'); }
            }
        });
    }

    document.querySelectorAll('[data-dropdown-toggle]').forEach(function (toggle) {
        toggle.addEventListener('click', function (event) {
            event.stopPropagation();
            var dropdown = toggle.closest('[data-dropdown]');
            var open = !dropdown.classList.contains('open');
            closeAll(dropdown);
            dropdown.classList.toggle('open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('[data-dropdown-menu]')) { closeAll(null); }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { closeAll(null); }
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) { event.preventDefault(); }
        });
    });

    document.querySelectorAll('[data-filter-input]').forEach(function (input) {
        var selector = input.getAttribute('data-filter-input');
        input.addEventListener('input', function () {
            var query = input.value.trim().toLowerCase();
            var items = document.querySelectorAll(selector);
            var shown = 0;
            items.forEach(function (item) {
                var match = item.textContent.toLowerCase().indexOf(query) !== -1;
                item.hidden = !match;
                if (match) { shown++; }
            });
            var empty = items.length ? items[0].parentElement.querySelector('[data-filter-empty]') : null;
            if (empty) { empty.hidden = shown !== 0; }
        });
    });

    document.querySelectorAll('[data-category-select]').forEach(function (select) {
        var form = select.form;
        var pills = form.querySelectorAll('[data-category-pill]');
        function sync() {
            pills.forEach(function (pill) {
                pill.classList.toggle('active', pill.getAttribute('data-category-pill') === select.value);
            });
        }
        pills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                select.value = pill.getAttribute('data-category-pill');
                sync();
            });
        });
        select.addEventListener('change', sync);
        form.addEventListener('reset', function () { setTimeout(sync, 0); });
    });

    document.querySelectorAll('[data-panel-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var panel = document.getElementById(button.getAttribute('data-panel-toggle'));
            if (!panel) { return; }
            var group = button.getAttribute('data-panel-group');
            if (group) {
                document.querySelectorAll('[data-panel-group="' + group + '"]').forEach(function (other) {
                    var otherPanel = document.getElementById(other.getAttribute('data-panel-toggle'));
                    if (otherPanel && otherPanel !== panel) { otherPanel.hidden = true; }
                });
            }
            panel.hidden = !panel.hidden;
            if (!panel.hidden) {
                var first = panel.querySelector('input:not([type=hidden]), textarea');
                if (first) { first.focus(); }
            }
        });
    });
    document.querySelectorAll('[data-panel-close]').forEach(function (button) {
        button.addEventListener('click', function () {
            var panel = button.closest('[data-panel]');
            if (panel) { panel.hidden = true; }
        });
    });

    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () { select.form.submit(); });
    });

    document.querySelectorAll('a[data-history-back]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            if (window.history.length > 1) {
                e.preventDefault();
                window.history.back();
            }
        });
    });

    var bell = document.querySelector('[data-notif-poll]');
    if (bell && window.fetch) {
        var button = bell.querySelector('[data-dropdown-toggle]');
        var timer = null;
        var showCount = function (count) {
            var badge = button.querySelector('.notif-count');
            if (count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'notif-count';
                    button.appendChild(badge);
                }
                badge.textContent = String(count);
            } else if (badge) {
                badge.remove();
            }
            button.setAttribute('aria-label', 'Notifications' + (count > 0 ? ' (' + count + ' unread)' : ''));
        };
        var poll = function () {
            if (document.hidden) { return; }
            fetch(bell.getAttribute('data-notif-poll'), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            }).then(function (response) {
                if (!response.ok || response.redirected) { throw new Error('stopped'); }
                return response.json();
            }).then(function (data) {
                if (data && typeof data.unread === 'number') { showCount(data.unread); }
            }).catch(function () {
                clearInterval(timer);
            });
        };
        timer = setInterval(poll, 60000);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) { poll(); }
        });
    }
}());
