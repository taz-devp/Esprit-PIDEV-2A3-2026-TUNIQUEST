// Menu du compte : se ferme avec un clic ailleurs ou la touche Echap.
(function () {
    var me = document.querySelector('.tq-me');
    if (!me) { return; }
    document.addEventListener('click', function (e) { if (!me.contains(e.target)) { me.open = false; } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { me.open = false; } });
})();

// Devise : choix (cookie) et petit convertisseur.
(function () {
    document.querySelectorAll('[data-currency]').forEach(function (b) {
        b.addEventListener('click', function () {
            document.cookie = 'currency=' + b.dataset.currency + ';path=/;max-age=31536000;samesite=Lax';
            location.reload();
        });
    });
    var panel = document.getElementById('tqConv'), toggle = document.getElementById('tqConvBtn');
    var amount = document.getElementById('tqAmount'), out = document.getElementById('tqResult');
    toggle.addEventListener('click', function () {
        panel.hidden = !panel.hidden;
        toggle.setAttribute('aria-expanded', String(!panel.hidden));
    });
    function convert() {
        var text = amount.value.trim().replace(',', '.');
        if (text === '') { out.textContent = ''; return; }
        if (!/^\d+(\.\d{1,3})?$/.test(text)) { out.textContent = 'Saisissez un montant positif (chiffres seulement).'; out.className = 'error'; return; }
        var tnd = Number(text) * Number(document.querySelector('[name=tqFrom]:checked').value), rates = JSON.parse(out.dataset.rates);
        out.className = '';
        out.textContent = Object.keys(rates).map(function (c) { return (tnd / rates[c].rate).toFixed(2) + ' ' + c; }).join('  =  ');
    }
    amount.addEventListener('input', convert);
    document.querySelectorAll('[name=tqFrom]').forEach(function (r) { r.addEventListener('change', convert); });
})();
