/* TUNIQUEST back-office (template Rhombus) : dropdowns + sidebar mobile, sans dépendance. */
(function () {
    'use strict';

    var body = document.body;

    function closeDropdowns(except) {
        document.querySelectorAll('.dropdown.open').forEach(function (d) {
            if (d !== except) {
                d.classList.remove('open');
                var t = d.querySelector('[data-dropdown-toggle]');
                if (t) { t.setAttribute('aria-expanded', 'false'); }
            }
        });
    }

    document.addEventListener('click', function (event) {
        // Dropdown (notifications, menu utilisateur)
        var toggle = event.target.closest('[data-dropdown-toggle]');
        if (toggle) {
            var dropdown = toggle.closest('.dropdown');
            var willOpen = !dropdown.classList.contains('open');
            closeDropdowns(dropdown);
            dropdown.classList.toggle('open', willOpen);
            toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            return;
        }
        if (!event.target.closest('.dropdown')) {
            closeDropdowns(null);
        }

        // Sidebar en offcanvas (écrans < 992px)
        if (event.target.closest('[data-sidebar-toggle]')) {
            body.classList.toggle('sidebar-open');
        } else if (event.target.closest('[data-sidebar-close]')) {
            body.classList.remove('sidebar-open');
        }

        // Les liens "#" ne doivent pas remonter en haut de page
        if (event.target.closest('a[href="#"]')) {
            event.preventDefault();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeDropdowns(null);
            body.classList.remove('sidebar-open');
        }
    });
})();
