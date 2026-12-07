<?php
$pageTitle    = 'Dashboard';
$pageHeading  = 'Bonjour ' . ($_SESSION['utilisateur']['nom'] ?? 'Admin');
$pageSubtitle = 'Bienvenue sur le tableau de bord TuniQuest';
$active       = 'dashboard';
require __DIR__ . '/../../layouts/back_header.php';

// ---------- Aides d'affichage ----------
$palette = ['#16b8b0', '#28445f', '#389eb8', '#e6ae43', '#dc5967', '#898989'];

$ratio = function (int $part, int $total): int {
    return $total > 0 ? (int) round($part / $total * 100) : 0;
};
$maxOf = function (array $rows, string $key = 'total'): float {
    $max = 0;
    foreach ($rows as $r) { $max = max($max, (float) $r[$key]); }
    return $max;
};
$dt = function ($n, int $dec = 0): string {
    return number_format((float) $n, $dec, ',', ' ') . ' DT';
};

// Anneau : dégradé conique construit à partir des types de points
$ringStops = [];
$cumul = 0;
foreach ($pointsParType as $i => $row) {
    $part = $pointsTotal > 0 ? ($row['total'] / $pointsTotal * 100) : 0;
    $couleur = $palette[$i % count($palette)];
    $ringStops[] = $couleur . ' ' . round($cumul, 2) . '% ' . round($cumul + $part, 2) . '%';
    $cumul += $part;
}
$ringCss = $ringStops ? 'conic-gradient(' . implode(', ', $ringStops) . ')' : 'conic-gradient(#dcdcdc 0 100%)';

$maxDest  = $maxOf($pointsParDestination);
$maxPrix  = $maxOf($destinationsCheres, 'prix_moyen');
$nbAdmins = 0;
foreach ($utilisateursParRole as $r) { if ($r['role'] === 'admin') { $nbAdmins = (int) $r['total']; } }

// Cartes du haut : [libellé, valeur, icône, couleur, % de la barre (ou null), légende]
$stats = [
    ['Destinations',       $destinationsTotal, 'business', '#16b8b0', $ratio($destinationsAvecPoints, $destinationsTotal),
        $destinationsAvecPoints . ' avec points d\'intérêt'],
    ['Points d\'intérêt',  $pointsTotal,       'points',   '#389eb8', $ratio($pointsGratuits, $pointsTotal),
        $pointsGratuits . ' à entrée gratuite'],
    ['Utilisateurs',       $utilisateursTotal, 'users',    '#28445f', $ratio($nbAdmins, $utilisateursTotal),
        $nbAdmins . ' administrateur' . ($nbAdmins > 1 ? 's' : '')],
    ['Prix moyen',         $dt($prixMoyenDestinations), 'money', '#e6ae43', null,
        'Entrée moyenne : ' . $dt($prixMoyenEntree, 2)],
];
?>

<style>
    .st-top      { display: flex; justify-content: space-between; align-items: flex-start; gap: .5rem; }
    .st-value    { margin: 0 0 .35rem; font-size: 1.5rem; line-height: 1.2; font-weight: 700; color: var(--text-color-default, #202020); }
    .st-label    { margin: 0; color: var(--text-color-muted, #898989); }
    .st-bar-row  { display: flex; align-items: center; gap: 1rem; margin-top: 1.25rem; }
    .st-bar      { flex: 1; height: .5rem; border-radius: 999px; background: var(--background-color-highlight, #ebebeb); overflow: hidden; }
    .st-bar > i  { display: block; height: 100%; border-radius: 999px; }
    .st-pct      { font-size: .75rem; color: var(--text-color-muted, #898989); }
    .st-caption  { margin: 1.1rem 0 0; font-size: .8125rem; color: var(--text-color-muted, #898989); }
    .card-sub    { margin: 0; font-size: .875rem; color: var(--text-color-muted, #898989); }

    .ring-wrap   { display: grid; place-items: center; margin: 1.25rem 0; }
    .ring        { width: 13rem; height: 13rem; border-radius: 50%; display: grid; place-items: center; }
    .ring-hole   { width: 8rem; height: 8rem; border-radius: 50%; background: var(--background-color-default, #fff);
                   display: flex; flex-direction: column; align-items: center; justify-content: center; }
    .ring-hole b { font-size: 1.75rem; line-height: 1.1; color: var(--text-color-default, #202020); }
    .ring-hole span { font-size: .8125rem; color: var(--text-color-muted, #898989); }
    .legend      { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem 1.25rem; }
    .legend li   { display: flex; align-items: center; gap: .5rem; }
    .legend i    { width: .5rem; height: .5rem; border-radius: 50%; display: inline-block; }

    .cols        { display: flex; align-items: flex-end; gap: .6rem; height: 12.5rem; margin: 1.5rem 0 .5rem; }
    .col         { flex: 1; min-width: 0; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; gap: .35rem; }
    .col-bar     { width: 100%; max-width: 2.25rem; border-radius: 4px 4px 0 0; background: var(--color-primary, #16b8b0); min-height: 2px; }
    .col-bar:hover { background: var(--color-primary-dark, #0e918b); }
    .col-num     { font-size: .8125rem; font-weight: 600; }
    .col-names   { display: flex; gap: .6rem; }
    .col-names span { flex: 1; min-width: 0; text-align: center; font-size: .75rem; color: var(--text-color-muted, #898989);
                      overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .big-number  { margin: 1.75rem 0 .4rem; font-size: 2.0625rem; line-height: 1; font-weight: 700; color: var(--text-color-default, #202020); }
    .h-row       { margin-bottom: 1rem; }
    .h-row-top   { display: flex; justify-content: space-between; margin-bottom: .35rem; font-size: .9rem; }
    .h-track     { height: .5rem; border-radius: 999px; background: var(--background-color-highlight, #ebebeb); overflow: hidden; }
    .h-track > i { display: block; height: 100%; border-radius: 999px; background: var(--color-secondary, #28445f); }

    .alert-warn  { background: #fff4e0; color: #8a5a00; border: 1px solid #f3d9a4; padding: .75rem 1rem; border-radius: 8px; margin-bottom: 1rem; }
    .empty       { padding: 1.5rem 0; text-align: center; color: var(--text-color-muted, #898989); }
</style>

<?php if ($destinationsSansPoint > 0): ?>
    <div class="alert-warn">
        <?= $destinationsSansPoint ?> destination<?= $destinationsSansPoint > 1 ? 's n\'ont' : ' n\'a' ?> encore aucun point d'intérêt.
        <a href="<?= BASE_URL ?>index.php?action=add_point">Ajouter un point d'intérêt</a>
    </div>
<?php endif; ?>

<!-- Cartes de statistiques -->
<div class="bo-grid bo-grid-4">
    <?php foreach ($stats as [$label, $valeur, $icone, $couleur, $pct, $legende]): ?>
        <div class="card">
            <div class="card-body">
                <div class="st-top">
                    <div>
                        <p class="st-value"><?= htmlspecialchars((string) $valeur) ?></p>
                        <p class="st-label"><?= htmlspecialchars($label) ?></p>
                    </div>
                    <span style="color:<?= $couleur ?>"><?= bo_icon($icone, 26) ?></span>
                </div>
                <?php if ($pct !== null): ?>
                    <div class="st-bar-row">
                        <div class="st-bar" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                            <i style="width:<?= $pct ?>%; background:<?= $couleur ?>"></i>
                        </div>
                        <span class="st-pct"><?= $pct ?>%</span>
                    </div>
                <?php endif; ?>
                <p class="st-caption"><?= htmlspecialchars($legende) ?></p>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Graphiques -->
<div class="bo-grid bo-grid-3">

    <div class="card">
        <div class="card-body">
            <h3 class="card-title" style="margin-bottom:.35rem;">Points d'intérêt par type</h3>
            <p class="card-sub"><?= $pointsTotal ?> au total</p>
            <?php if ($pointsTotal === 0): ?>
                <p class="empty">Aucune donnée.</p>
            <?php else: ?>
                <div class="ring-wrap" role="img" aria-label="Répartition des points d'intérêt par type">
                    <div class="ring" style="background:<?= $ringCss ?>">
                        <div class="ring-hole"><b><?= $pointsTotal ?></b><span>points</span></div>
                    </div>
                </div>
                <ul class="legend">
                    <?php foreach ($pointsParType as $i => $row): ?>
                        <li>
                            <i style="background:<?= $palette[$i % count($palette)] ?>"></i>
                            <?= (int) $row['total'] ?> <?= htmlspecialchars($row['libelle']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h3 class="card-title" style="margin-bottom:.35rem;">Points d'intérêt par destination</h3>
            <p class="card-sub">Top <?= count($pointsParDestination) ?></p>
            <?php if (empty($pointsParDestination)): ?>
                <p class="empty">Aucune destination.</p>
            <?php else: ?>
                <div class="cols" role="img" aria-label="Nombre de points d'intérêt par destination">
                    <?php foreach ($pointsParDestination as $row):
                        $h = $maxDest > 0 ? round($row['total'] / $maxDest * 82) : 0; ?>
                        <div class="col" title="<?= htmlspecialchars($row['nom']) ?> : <?= (int) $row['total'] ?>">
                            <span class="col-num"><?= (int) $row['total'] ?></span>
                            <div class="col-bar" style="height:<?= $h ?>%"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="col-names">
                    <?php foreach ($pointsParDestination as $row): ?>
                        <span><?= htmlspecialchars($row['nom']) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h3 class="card-title" style="margin-bottom:.35rem;">Prix moyen par destination</h3>
            <p class="big-number"><?= $dt($prixMoyenDestinations) ?></p>
            <p class="card-sub" style="margin-bottom:1.5rem;">Sur <?= $destinationsTotal ?> destination<?= $destinationsTotal > 1 ? 's' : '' ?></p>
            <?php if (empty($destinationsCheres)): ?>
                <p class="empty">Aucune donnée.</p>
            <?php else: foreach ($destinationsCheres as $row):
                $w = $maxPrix > 0 ? round($row['prix_moyen'] / $maxPrix * 100) : 0; ?>
                <div class="h-row">
                    <div class="h-row-top"><span><?= htmlspecialchars($row['nom']) ?></span><b><?= $dt($row['prix_moyen']) ?></b></div>
                    <div class="h-track"><i style="width:<?= $w ?>%"></i></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<!-- Tableau + utilisateurs -->
<div class="bo-grid bo-grid-2-1">

    <div class="card">
        <div class="card-body">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem;">
                <div>
                    <h3 class="card-title" style="margin-bottom:.35rem;">Derniers points ajoutés</h3>
                    <p class="card-sub">Les 5 plus récents</p>
                </div>
                <a href="<?= BASE_URL ?>index.php?action=admin_points">Tout voir</a>
            </div>
            <?php if (empty($derniersPoints)): ?>
                <p class="empty">Aucun point d'intérêt pour le moment.</p>
            <?php else: ?>
                <div style="overflow-x:auto; margin-top:1rem;">
                    <table class="bo-table">
                        <thead>
                            <tr><th>Nom</th><th>Destination</th><th>Type</th><th>Entrée</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($derniersPoints as $p): ?>
                            <tr>
                                <td><a href="<?= BASE_URL ?>index.php?action=edit_point&id=<?= (int) $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?></a></td>
                                <td><?= htmlspecialchars($p['destination_nom']) ?></td>
                                <td><?= htmlspecialchars($p['type'] ?? '') ?></td>
                                <td><?= (float) $p['prix_entree'] > 0 ? $dt($p['prix_entree'], 2) : 'Gratuit' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h3 class="card-title" style="margin-bottom:.35rem;">Utilisateurs par rôle</h3>
            <p class="card-sub" style="margin-bottom:1.25rem;"><?= $utilisateursTotal ?> compte<?= $utilisateursTotal > 1 ? 's' : '' ?></p>
            <?php if (empty($utilisateursParRole)): ?>
                <p class="empty">Aucun utilisateur.</p>
            <?php else: foreach ($utilisateursParRole as $r): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; padding:.6rem 0; border-top:1px solid var(--border-color-subtle,#ececec);">
                    <span class="bo-badge"><?= htmlspecialchars($r['role']) ?></span>
                    <b><?= (int) $r['total'] ?></b>
                </div>
            <?php endforeach; endif; ?>
            <a href="<?= BASE_URL ?>index.php?action=admin_utilisateurs" style="display:inline-block; margin-top:1rem;">Gérer les utilisateurs</a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../layouts/back_footer.php'; ?>
