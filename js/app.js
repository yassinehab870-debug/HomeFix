/*
 * HomeFix front-end behaviour (no inline handlers, D14).
 *  - [data-toggle-password="id"] shows / hides a password field.
 *  - [data-dropdown] with a [data-dropdown-toggle] button opens on click; Escape or a
 *    click outside closes it. Used by the dynamic menu and the notification bell.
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
}());
