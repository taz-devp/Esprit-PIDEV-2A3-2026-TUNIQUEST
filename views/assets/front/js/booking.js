/* TUNIQUEST - selecteur de creneau : calendrier, heures, quantite, total et disponibilite en direct.
   Les controles de saisie sont faits ici (JS) puis refaits cote serveur (PHP). */
(function ($) {
    "use strict";

    var MONTHS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    var MIN_MINUTES = 30, MAX_DAYS = 14, MAX_ADVANCE = 365;   // memes regles que le modele Reservation

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function dayKey(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function midnight(d) { return new Date(d.getFullYear(), d.getMonth(), d.getDate()); }
    function addDays(d, n) { return new Date(d.getFullYear(), d.getMonth(), d.getDate() + n); }
    function clock(min) { return pad(Math.floor(min / 60)) + ':' + pad(min % 60); }
    function at(day, min) { return new Date(day.getFullYear(), day.getMonth(), day.getDate(), Math.floor(min / 60), min % 60); }
    function pretty(d) { return pad(d.getDate()) + ' ' + (MONTHS[d.getMonth()].length > 4 ? MONTHS[d.getMonth()].slice(0, 4) + '.' : MONTHS[d.getMonth()]) + ' · ' + pad(d.getHours()) + ':' + pad(d.getMinutes()); }

    function Planner(form) {
        var $form = $(form), $res = $form.find('[name=resource_id]'), $qty = $form.find('[name=quantity]'),
            $start = $form.find('[name=start_date]'), $end = $form.find('[name=end_date]'), $hint = $form.find('[data-hint]');
        var today = midnight(new Date()), last = addDays(today, MAX_ADVANCE);
        var s = { from: null, to: null, start: 600, end: 720, picking: false }, view, cache = {}, timer = null, req = 0;

        function read($input) {   // "2027-03-05T10:00" -> {day, min}
            var m = /^(\d{4})-(\d\d)-(\d\d)T(\d\d):(\d\d)/.exec($input.val() || '');
            return m ? { day: new Date(+m[1], +m[2] - 1, +m[3]), min: +m[4] * 60 + +m[5] } : null;
        }
        var a = read($start), b = read($end);
        if (a && b) { s.from = a.day; s.to = b.day; s.start = a.min; s.end = b.min; }
        view = new Date((s.from || today).getFullYear(), (s.from || today).getMonth(), 1);

        function option() { return $res.is('select') ? $res.find('option:selected') : $res; }
        function resourceId() { return $res.val(); }

        function showHint(text, ok) {
            $hint.text(text || '').removeClass('ok ko').addClass(text ? (ok ? 'ok' : 'ko') : '');
        }

        /* Message d'erreur de saisie, ou null si tout est correct. */
        function problem() {
            var q = $.trim($qty.val()), total = +option().data('total') || 0;
            if (!resourceId()) { return 'Choisissez une ressource.'; }
            if (!s.from) { return 'Choisissez une date sur le calendrier.'; }
            if (!/^\d+$/.test(q) || +q < 1) { return 'La quantité doit être un nombre entier supérieur ou égal à 1.'; }
            if (total && +q > total) { return 'Quantité maximale : ' + total + '.'; }
            var from = at(s.from, s.start), to = at(s.to, s.end), minutes = (to - from) / 60000;
            if (from < new Date(Date.now() - 5 * 60000)) { return "L'heure d'arrivée est déjà passée."; }
            if (minutes <= 0) { return "Le départ doit être après l'arrivée."; }
            if (minutes < MIN_MINUTES) { return 'Durée minimale : ' + MIN_MINUTES + ' minutes.'; }
            if (minutes > MAX_DAYS * 1440) { return 'Durée maximale : ' + MAX_DAYS + ' jours.'; }
            return null;
        }

        function refresh() {
            var from = s.from && at(s.from, s.start), to = s.to && at(s.to, s.end);
            $start.val(from ? dayKey(from) + 'T' + clock(s.start) : '');
            $end.val(to ? dayKey(to) + 'T' + clock(s.end) : '');
            $form.find('[data-clock=start]').text(clock(s.start));
            $form.find('[data-clock=end]').text(clock(s.end));
            $form.find('[data-sum=start]').text(from ? pretty(from) : '—');
            $form.find('[data-sum=end]').text(to ? pretty(to) : '—');
            var minutes = from ? (to - from) / 60000 : 0, d = Math.floor(minutes / 1440), h = Math.floor(minutes % 1440 / 60), m = minutes % 60;
            $form.find('[data-sum=duration]').text(minutes > 0 ? [d ? d + ' j' : '', h ? h + ' h' : '', m ? m + ' min' : ''].join(' ').trim() : '');
            var price = +option().data('price'), q = parseInt($qty.val(), 10);
            $form.find('[data-sum=price]').text(resourceId() && q > 0 ? (price * q / (+$form.data('rate') || 1)).toFixed(2) + ' ' + ($form.data('label') || 'TND') : '—');
            draw();
            clearTimeout(timer);
            timer = setTimeout(check, 250);
        }

        function check() {
            var id = ++req;
            if (!resourceId() || !s.from) { showHint(''); return; }
            var error = problem();
            if (error) { showHint(error, false); return; }
            $.getJSON('index.php', { page: 'availability', resource_id: resourceId(), start_date: $start.val(), end_date: $end.val(), quantity: $qty.val() })
                .done(function (r) { if (id === req) { showHint(r.message, r.ok); } });
        }

        /* Places libres par jour du mois affiche (pastilles de couleur). */
        function load(month) {
            var key = resourceId() + '|' + month;
            if (!resourceId() || cache[key]) { return; }
            cache[key] = {};
            $.getJSON('index.php', { page: 'calendar-days', resource_id: resourceId(), month: month, exclude: $form.data('exclude') || 0 })
                .done(function (r) { cache[key] = r.days || {}; cache[key].total = r.total; draw(); });
        }

        function draw() {
            var month = view.getFullYear() + '-' + pad(view.getMonth() + 1), data = cache[resourceId() + '|' + month] || {};
            var $days = $form.find('[data-days]').empty(), offset = (view.getDay() + 6) % 7;
            var count = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate(), i;
            $form.find('[data-month]').text(MONTHS[view.getMonth()] + ' ' + view.getFullYear());
            for (i = 0; i < offset; i++) { $days.append('<span></span>'); }
            for (i = 1; i <= count; i++) {
                var day = new Date(view.getFullYear(), view.getMonth(), i), free = data[dayKey(day)];
                var $b = $('<button type="button"></button>').text(i).attr('data-date', dayKey(day));
                if (day < today || day > last) { $b.prop('disabled', true); }
                else if (data.total !== undefined) { $b.addClass(free === undefined || free >= data.total ? 'free' : (free > 0 ? 'part' : 'full')); }
                if (s.from && day >= s.from && day <= s.to) { $b.addClass('in'); }
                if (s.from && (+day === +s.from || +day === +s.to)) { $b.addClass('edge'); }
                $days.append($b);
            }
            load(month);
        }

        $form.on('click', '[data-days] button', function () {
            var p = $(this).attr('data-date').split('-'), day = new Date(+p[0], +p[1] - 1, +p[2]);
            if (s.picking && day > s.from && (day - s.from) / 86400000 <= MAX_DAYS) {   // 2e clic : fin de la periode
                s.to = day;
                s.picking = false;
            } else {                                                                     // 1er clic : un seul jour
                s.from = s.to = day;
                s.picking = true;
                var now = new Date(), next = Math.ceil((now.getHours() * 60 + now.getMinutes() + 5) / 30) * 30;
                if (+day === +today && s.start < next) { s.start = Math.min(next, 1380); }
                if (s.end <= s.start) { s.end = Math.min(s.start + 120, 1410); }
            }
            refresh();
        });
        $form.on('click', '[data-prev], [data-next]', function () {
            var step = $(this).is('[data-next]') ? 1 : -1, target = new Date(view.getFullYear(), view.getMonth() + step, 1);
            if (target >= new Date(today.getFullYear(), today.getMonth(), 1) && target <= last) { view = target; draw(); }
        });
        $form.on('click', '[data-time]', function () {
            var which = $(this).data('time'), v = s[which] - (s[which] % 30) + +$(this).data('step');
            s[which] = Math.max(0, Math.min(1410, v));
            refresh();
        });
        $form.on('click', '[data-hours]', function () {
            if (!s.from) { s.from = today; var n = new Date(); s.start = Math.min(Math.ceil((n.getHours() * 60 + n.getMinutes() + 5) / 30) * 30, 1410); }
            var to = new Date(at(s.from, s.start).getTime() + $(this).data('hours') * 3600000);
            s.to = midnight(to);
            s.end = to.getHours() * 60 + to.getMinutes();
            s.picking = false;
            refresh();
        });
        $form.on('click', '[data-qty]', function () {
            var total = +option().data('total') || 9999, q = (parseInt($qty.val(), 10) || 0) + +$(this).data('qty');
            $qty.val(Math.max(1, Math.min(total, q)));
            refresh();
        });
        $qty.on('input', refresh);
        $res.on('change', function () { $form.find('.nice-select').removeClass('tqp-error'); refresh(); });

        $form.on('submit', function (e) {
            var error = problem();
            if (!error) { return; }
            e.preventDefault();
            showHint(error, false);
            if (!resourceId()) { $form.find('.nice-select').addClass('tqp-error'); }
        });

        refresh();
        return {
            select: function (id) {
                $res.val(String(id));
                if ($.fn.niceSelect) { $res.niceSelect('update'); }
                cache = {};   // disponibilites a jour a chaque ouverture
                refresh();
            }
        };
    }

    $(function () {
        var planners = {};
        $('form[data-planner]').each(function () { planners[this.id] = Planner(this); });
        // Boutons "Reserver" d'une ressource : ouvrent le modal avec la ressource choisie
        $(document).on('click', '[data-resource]', function () {
            if (planners.bookingForm) { planners.bookingForm.select($(this).data('resource')); }
        });
    });
})(jQuery);
