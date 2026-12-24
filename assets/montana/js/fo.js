/* assets/montana/js/fo.js
 * Équivalent minimal du main.js de Montana (menu collant + menu mobile).
 * Fichier externe (pas de script inline) pour respecter la CSP : default-src 'self'. */
(function ($) {
    'use strict';

    // En-tête collant après 400px de défilement
    $(window).on('scroll', function () {
        $('#sticky-header').toggleClass('sticky', $(window).scrollTop() >= 400);
    });

    // Menu mobile (slicknav)
    $(document).ready(function () {
        var menu = $('ul#navigation');
        if (menu.length) {
            menu.slicknav({ prependTo: '.mobile_menu', closedSymbol: '+', openedSymbol: '-' });
        }
    });
})(jQuery);
