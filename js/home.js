/*
 * Landing page behaviour (moved out of the inline Phase 1 script, D14).
 *  - [data-service-search] filters the service cards on Enter, typing or the Search button.
 *  - [data-quick-category="Name"] links fill the search box and filter to that category.
 *  - #mobileNavToggle opens / closes the navigation below 768px.
 */
(function () {
    'use strict';

    var input = document.querySelector('[data-service-search]');
    var cards = document.querySelectorAll('#servicesGrid .service-card[data-category]');
    var empty = document.querySelector('[data-services-empty]');

    function filterServices(scroll) {
        var query = input ? input.value.toLowerCase().trim() : '';
        var shown = 0;
        cards.forEach(function (card) {
            var match = !query
                || card.getAttribute('data-category').toLowerCase().indexOf(query) !== -1
                || card.textContent.toLowerCase().indexOf(query) !== -1;
            card.style.display = match ? '' : 'none';
            if (match) { shown++; }
        });
        if (empty) { empty.hidden = shown > 0; }
        if (scroll) {
            var section = document.getElementById('services');
            if (section) { section.scrollIntoView({ behavior: 'smooth' }); }
        }
    }

    if (input) {
        input.addEventListener('keyup', function (e) {
            filterServices(e.key === 'Enter');
        });
        input.addEventListener('search', function () { filterServices(false); });
    }
    var button = document.querySelector('[data-service-search-button]');
    if (button) {
        button.addEventListener('click', function () { filterServices(true); });
    }
    document.querySelectorAll('[data-quick-category]').forEach(function (link) {
        link.addEventListener('click', function () {
            if (input) { input.value = link.getAttribute('data-quick-category'); }
            filterServices(false);
        });
    });

    var toggle = document.getElementById('mobileNavToggle');
    var menu = document.getElementById('siteNavMenu');
    if (toggle && menu) {
        toggle.addEventListener('click', function () {
            var open = menu.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        menu.addEventListener('click', function (e) {
            if (e.target.closest('a')) {
                menu.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }
}());
