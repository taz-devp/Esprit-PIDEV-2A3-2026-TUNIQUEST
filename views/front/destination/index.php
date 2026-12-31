<?php
$pageTitle = 'Nos destinations';
$front = BASE_URL . 'assets/front/montana-master/public/assets/';
require __DIR__ . '/../../layouts/front_header.php';
?>

<div class="container" id="destinations" style="padding-top:80px; padding-bottom:80px;">
    <form id="filtres" class="form-row mb-3" onsubmit="return false">
        <div class="col-md-3 mb-2"><input id="f-q" class="form-control" placeholder="Rechercher une destination"></div>
        <div class="col-md-3 mb-2"><select id="f-type" class="form-control"><option value="">Tous les types de visite</option></select></div>
        <div class="col-md-3 mb-2"><select id="f-tri" class="form-control"><option value="nom">Trier par nom</option><option value="prix">Prix croissant</option><option value="points">Plus de points d'intérêt</option></select></div>
        <div class="col-md-3 mb-2"><label for="f-prix" class="mb-0">Budget max : <b id="f-val"></b> DT</label><input id="f-prix" type="range" class="custom-range"></div>
    </form>
    <p><span id="f-nb"></span> <button type="button" id="f-reset" class="btn btn-link">Réinitialiser les filtres</button></p>

    <div id="carte" style="height:420px;border-radius:12px;position:relative;z-index:0" class="mb-4"></div>

    <div id="comparateur" class="mb-4" aria-live="polite"></div>

    <div class="row" id="liste">
        <?php foreach ($destinations as $d): ?>
        <div class="col-md-4 mb-4" data-id="<?= (int) $d['id'] ?>">
            <div class="card h-100">

                <?php
                $img = trim($d['image'] ?? '');
                if ($img === '') {
                    $src = $front . 'img/offers/1.png';
                } elseif (preg_match('#^https?://#', $img)) {
                    $src = $img;
                } else {
                    $src = BASE_URL . ltrim($img, '/');
                }
                ?>
                <img src="<?= htmlspecialchars($src) ?>" class="card-img-top" alt=""
                     style="height:220px; object-fit:cover; background:#eee; min-height:220px;">


                <div class="card-body">
                    <h5><?= htmlspecialchars($d['nom']) ?>, <?= htmlspecialchars($d['pays']) ?></h5>
                    <p><?= htmlspecialchars(mb_substr($d['description'], 0, 100)) ?>...</p>
                    <strong><?= $d['prix_moyen'] ?> DT</strong>
                    <?php if ($d['nb_points'] > 5): ?>
                        <span class="badge badge-success">Populaire</span>
                    <?php endif; ?>
                    <p><small><?= $d['nb_points'] ?> point(s) d'intérêt</small></p>
                    <label class="d-block"><input type="checkbox" class="cmp" value="<?= (int) $d['id'] ?>"> Comparer</label>
                    <p class="mt-3 mb-0">
                        <a href="index.php?action=detail_destination&id=<?= $d['id'] ?>"
                           class="boxed-btn3">Voir les détails</a>
                    </p>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
window.addEventListener('load', function () {
    const data = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    const $id = i => document.getElementById(i);
    const esc = s => String(s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
    const norm = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    if (window.jQuery && jQuery.fn.niceSelect) jQuery('#filtres select').niceSelect('destroy');

    [...new Set(data.flatMap(d => d.types))].sort().forEach(t => $id('f-type').add(new Option(t, t)));
    const max = Math.ceil(Math.max(1, ...data.map(d => d.prix)));
    Object.assign($id('f-prix'), { min: 0, max: max, value: max });

    // Carte interactive (ignorée si Leaflet ne se charge pas)
    let carte, groupe;
    const marqueurs = {};
    if (window.L) {
        carte = L.map('carte', { scrollWheelZoom: false }).setView([34.5, 9.6], 6);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(carte);
        groupe = L.layerGroup().addTo(carte);
        data.filter(d => d.gps).forEach(d => {
            marqueurs[d.id] = L.marker(d.gps).bindPopup(
                `<b>${esc(d.nom)}</b><br>${d.prix} DT, ${d.points} point(s)<br><a href="index.php?action=detail_destination&id=${d.id}">Voir les détails</a>`);
        });
    } else $id('carte').textContent = 'Carte indisponible : vérifiez la connexion Internet.';

    // Filtres dynamiques
    function filtrer() {
        const q = norm($id('f-q').value), type = $id('f-type').value, tri = $id('f-tri').value;
        const prix = +$id('f-prix').value;
        $id('f-val').textContent = prix;
        const ok = data.filter(d => norm(d.nom + ' ' + d.pays).includes(q) && d.prix <= prix && (!type || d.types.includes(type)));
        ok.sort((a, b) => tri === 'prix' ? a.prix - b.prix : tri === 'points' ? b.points - a.points : a.nom.localeCompare(b.nom));
        document.querySelectorAll('#liste [data-id]').forEach(el => el.style.display = 'none');
        if (groupe) groupe.clearLayers();
        ok.forEach(d => {
            const el = document.querySelector(`#liste [data-id="${d.id}"]`);
            el.style.display = '';
            $id('liste').appendChild(el);
            if (marqueurs[d.id]) groupe.addLayer(marqueurs[d.id]);
        });
        $id('f-nb').textContent = ok.length ? ok.length + ' destination(s)' : 'Aucune destination. Élargissez vos filtres.';
    }

    // Comparateur (2 à 3 destinations)
    function comparer(e) {
        let coches = [...document.querySelectorAll('.cmp:checked')];
        if (coches.length > 3) { e.target.checked = false; alert('Vous pouvez comparer 3 destinations au maximum.'); return; }
        const sel = coches.map(c => data.find(d => d.id === +c.value));
        if (sel.length < 2) {
            $id('comparateur').textContent = sel.length ? 'Cochez une autre destination pour comparer.' : '';
            return;
        }
        const ligne = (titre, cle, meilleur, unite = '') => {
            const vals = sel.map(d => d[cle]);
            const top = meilleur && new Set(vals).size > 1 ? Math[meilleur](...vals) : null;
            return `<tr><th>${titre}</th>${vals.map(v => `<td class="${v === top ? 'table-success font-weight-bold' : ''}">${esc(v)}${unite}</td>`).join('')}</tr>`;
        };
        $id('comparateur').innerHTML = `<h4>Comparaison</h4><div class="table-responsive"><table class="table table-bordered">
            <tr><th></th>${sel.map(d => `<th>${esc(d.nom)}</th>`).join('')}</tr>
            ${ligne('Prix moyen', 'prix', 'min', ' DT')}
            ${ligne('Points d’intérêt', 'points', 'max')}
            ${ligne('Visites gratuites', 'gratuits', 'max')}
            ${ligne('Total des entrées', 'total', null, ' DT')}
            <tr><th>Types de visite</th>${sel.map(d => `<td>${esc(d.types.join(', ') || 'Aucun')}</td>`).join('')}</tr>
        </table></div>`;
        $id('comparateur').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    $id('filtres').addEventListener('input', filtrer);
    $id('filtres').addEventListener('change', filtrer);
    $id('f-reset').onclick = () => { $id('filtres').reset(); $id('f-prix').value = max; filtrer(); };
    document.querySelectorAll('.cmp').forEach(c => c.addEventListener('change', comparer));
    filtrer();
});
</script>

<?php require __DIR__ . '/../../layouts/front_footer.php'; ?>