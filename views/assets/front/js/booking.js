/* TUNIQUEST - modal de reservation : date+heure, pre-selection de la ressource, disponibilite en direct */
(function ($) {
    "use strict";

    function pad(n) { return n < 10 ? '0' + n : String(n); }
    function toLocal(d) {
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) +
               'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }

    $(function () {
        var $start = $('#bk-start'), $end = $('#bk-end'), $res = $('#default-select'),
            $qty = $('#booking-quantity'), $hint = $('#bk-hint'), timer = null, req = 0;

        function setMin() {
            var now = toLocal(new Date());
            $start.attr('min', now);
            $end.attr('min', $start.val() || now);
        }
        setMin();

        function showHint(text, ok) {
            $hint.text(text || '').removeClass('ok ko').addClass(text ? (ok ? 'ok' : 'ko') : '');
        }

        // Interroge le serveur : places libres sur le creneau choisi
        function checkAvailability() {
            if (!$res.val() || !$start.val() || !$end.val()) { showHint(''); return; }
            var id = ++req;
            $.getJSON('index.php', {
                page: 'availability',
                resource_id: $res.val(),
                start_date: $start.val(),
                end_date: $end.val(),
                quantity: $qty.val() || 1
            }).done(function (r) {
                if (id === req) { showHint(r.message, r.ok); }
            });
        }
        function scheduleCheck() { clearTimeout(timer); timer = setTimeout(checkAvailability, 250); }

        $start.on('change', function () {
            setMin();
            if ($start.val() && (!$end.val() || $end.val() <= $start.val())) {
                var d = new Date($start.val());
                d.setHours(d.getHours() + 1);
                $end.val(toLocal(d));
            }
            scheduleCheck();
        });
        $end.on('change input', scheduleCheck);
        $qty.on('change input', scheduleCheck);
        $res.on('change', scheduleCheck);

        // Boutons "Reserver" d'une ressource : ouvrent le modal avec la ressource choisie
        $(document).on('click', '[data-resource]', function () {
            $res.val(String($(this).data('resource')));
            if ($.fn.niceSelect) { $res.niceSelect('update'); }
            setMin();
            scheduleCheck();
        });

        // Le <select> est masque par nice-select : on valide a la main
        $('#bookingForm').on('submit', function (e) {
            if (!$res.val()) {
                e.preventDefault();
                $(this).find('.nice-select').css('border-color', '#dc3545');
                return;
            }
            if ($start.val() && $end.val() && $end.val() <= $start.val()) {
                e.preventDefault();
                showHint("La fin doit être postérieure au début.", false);
            }
        });
    });
})(jQuery);
