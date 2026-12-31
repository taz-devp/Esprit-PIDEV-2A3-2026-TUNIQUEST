// Menu du back office : ouverture sur mobile + lien actif toujours visible.
(function () {
    var root = document.documentElement;
    var side = document.querySelector('.tq-side');
    if (!side) { return; }
    // les boutons ☰ des modules visaient un "offcanvas" Bootstrap qui n'existe plus
    document.querySelectorAll('[data-bs-target="#sidebar"]').forEach(function (b) {
        b.removeAttribute('data-bs-toggle');
        b.removeAttribute('data-bs-target');
        b.setAttribute('data-sidebar-toggle', '');
        b.setAttribute('aria-controls', 'tq-sidebar');
    });
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-sidebar-toggle]')) {
            e.preventDefault();
            root.classList.toggle('tq-side-open');
        } else if (e.target.closest('.tq-side-shade')) {
            root.classList.remove('tq-side-open');
        }
    }, true);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { root.classList.remove('tq-side-open'); }
    });
    // une seule case ouverte à la fois (anciens navigateurs sans <details name>)
    var groups = side.querySelectorAll('.tq-side-group');
    groups.forEach(function (g) {
        g.addEventListener('toggle', function () {
            if (g.open) { groups.forEach(function (o) { if (o !== g) { o.open = false; } }); }
        });
    });
    var active = side.querySelector('.is-active');
    if (active) { side.scrollTop = active.offsetTop - side.clientHeight / 2; }
})();
