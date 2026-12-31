<?php
/* Back-office ADMIN : statistiques de toute la plateforme (graphiques en SVG, sans librairie).
   Variables : $period, $timeline, $statuses, $heatmap, $top, $ratings, $steps, $todo, $modules, $users, $details */
$monthNames = ['01' => 'janv.', '02' => 'févr.', '03' => 'mars', '04' => 'avr.', '05' => 'mai', '06' => 'juin', '07' => 'juil.', '08' => 'août', '09' => 'sept.', '10' => 'oct.', '11' => 'nov.', '12' => 'déc.'];
$monthLabel = static fn(string $ym): string => $monthNames[substr($ym, 5)] . ' ' . substr($ym, 2, 2);
$tnd = static fn(float $v): string => number_format($v, $v == floor($v) ? 0 : 2, ',', ' ') . ' TND';
$nb = static fn(int $v): string => number_format($v, 0, ',', ' ');
$pc = static fn(float $part, float $all): int => $all > 0 ? (int)round($part * 100 / $all) : 0;

// Mois en cours comparé au mois précédent : [classe, texte]
$trend = static function (array $serie): array {
    $v = array_values($serie);
    $now = end($v);
    $before = $v[count($v) - 2];
    if ($before == 0) {
        return $now > 0 ? ['up', 'Premiers résultats ce mois'] : ['flat', 'Rien ce mois-ci'];
    }
    $p = (int)round(($now - $before) * 100 / $before);
    return $p > 0 ? ['up', "▲ $p % face au mois dernier entier"] : ($p < 0 ? ['down', '▼ ' . abs($p) . ' % face au mois dernier entier'] : ['flat', 'Comme le mois dernier']);
};
$spark = static function (array $serie): string {
    $v = array_values($serie);
    $max = max(max($v), 1);
    $pts = [];
    foreach ($v as $i => $y) {
        $pts[] = round($i * 100 / (count($v) - 1), 1) . ',' . round(28 - $y * 25 / $max, 1);
    }
    return '<svg class="st-spark" viewBox="0 0 100 30" preserveAspectRatio="none" aria-hidden="true"><polyline points="' . implode(' ', $pts) . '"/></svg>';
};
// Haut d'axe rond : 1, 2, 5, 10, 20, 50…
$nice = static function (float $max): float {
    if ($max <= 4) { return 4; }
    $p = 10 ** floor(log10($max));
    foreach ([1, 2, 4, 5, 10] as $k) { if ($max <= $k * $p) { return $k * $p; } }
    return $max;
};

$money = array_sum($timeline['money']);
$bookings = array_sum($timeline['bookings']);
$count = array_column($statuses, 'n', 'label');
$total = array_sum($count);
$colors = ['Confirmée' => '#0f8a6d', 'En attente' => '#e8710a', 'Annulée' => '#1f6fb2', 'Refusée' => '#8a5cc4', 'Expirée' => '#8b929b'];
$reviews = array_sum($ratings);
$score = $reviews ? array_sum(array_map(static fn(int $s, int $n): int => $s * $n, array_keys($ratings), $ratings)) / $reviews : 0;
$days = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
$slots = ['Nuit', 'Matin', 'Après-midi', 'Soir'];
$hours = ['0 h – 6 h', '6 h – 12 h', '12 h – 18 h', '18 h – 24 h'];
$heatMax = max(array_map('max', $heatmap));

// Phrases « à retenir » : seulement ce que les chiffres montrent
$facts = [];
if ($money > 0) {
    $m = array_keys($timeline['money'], max($timeline['money']))[0];
    $facts[] = ['Meilleur mois', $monthLabel($m), $tnd((float)$timeline['money'][$m]) . ' encaissés'];
}
if ($heatMax > 0) {
    foreach ($heatmap as $d => $row) {
        $s = array_search($heatMax, $row, true);
        if ($s !== false) { $facts[] = ['Moment le plus demandé', $days[$d] . ' · ' . $slots[$s], $heatMax . ' arrivée(s)']; break; }
    }
}
if ($top) { $facts[] = ['La plus réservée', $top[0]['name'], (int)$top[0]['n'] . ' réservation(s)']; }

/** Graphique dans le temps : aire (montants) ou barres (nombres). */
$chart = static function (array $serie, string $color, bool $bars, callable $format) use ($nice, $monthLabel): void {
    $w = 640; $h = 250; $l = 56; $r = 12; $t = 14; $b = 30;
    $max = $nice((float)max($serie));
    $n = count($serie);
    $step = ($w - $l - $r) / $n;
    $y = static fn(float $v): float => round($t + ($h - $t - $b) * (1 - $v / $max), 1);
    $pts = [];
    $i = 0;
    foreach ($serie as $v) { $pts[] = [round($l + $step * ($i++ + .5), 1), $y((float)$v)]; }
    $id = 'g' . substr($color, 1);
    ?>
    <svg class="st-chart" viewBox="0 0 <?= $w ?> <?= $h ?>" aria-hidden="true" style="--c:<?= $color ?>">
        <defs><linearGradient id="<?= $id ?>" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="<?= $color ?>" stop-opacity=".32"/><stop offset="1" stop-color="<?= $color ?>" stop-opacity="0"/></linearGradient></defs>
        <?php for ($k = 0; $k <= 4; $k++): $v = $max * $k / 4; ?>
            <line class="st-grid" x1="<?= $l ?>" x2="<?= $w - $r ?>" y1="<?= $y($v) ?>" y2="<?= $y($v) ?>"/>
            <text class="st-tick" x="<?= $l - 8 ?>" y="<?= $y($v) + 4 ?>" text-anchor="end"><?= number_format($v, 0, ',', ' ') ?></text>
        <?php endfor; ?>
        <?php if (!$bars): $line = implode(' ', array_map(static fn(array $p): string => $p[0] . ',' . $p[1], $pts)); ?>
            <polygon fill="url(#<?= $id ?>)" points="<?= $pts[0][0] . ',' . $y(0) . ' ' . $line . ' ' . $pts[$n - 1][0] . ',' . $y(0) ?>"/>
            <polyline class="st-line" points="<?= $line ?>"/>
        <?php endif; ?>
        <?php $i = 0; foreach ($serie as $m => $v): [$x, $py] = $pts[$i]; $bw = min(34, $step * .56); $bh = $y(0) - $py; ?>
            <g class="st-hit" data-tip="<?= e($monthLabel($m) . ' : ' . $format($v)) ?>">
                <rect x="<?= round($x - $step / 2, 1) ?>" y="<?= $t ?>" width="<?= round($step, 1) ?>" height="<?= $h - $t ?>" fill="transparent"/>
                <?php if ($bars && $bh > 0): $q = min(5, $bh); ?>
                    <path class="st-bar" d="M<?= $x - $bw / 2 ?> <?= $y(0) ?>V<?= $py + $q ?>q0 -<?= $q ?> <?= $q ?> -<?= $q ?>h<?= $bw - 2 * $q ?>q<?= $q ?> 0 <?= $q ?> <?= $q ?>V<?= $y(0) ?>z"/>
                <?php elseif (!$bars): ?>
                    <circle class="st-dot" cx="<?= $x ?>" cy="<?= $py ?>" r="4.5"/>
                <?php endif; ?>
                <text class="st-tick" x="<?= $x ?>" y="<?= $h - 8 ?>" text-anchor="middle"><?= e($n > 6 ? substr($monthLabel($m), 0, -3) : $monthLabel($m)) ?></text>
            </g>
        <?php $i++; endforeach; ?>
    </svg>
<?php };
?>
<link rel="stylesheet" href="public/css/statistics.css?v=<?= (int)filemtime(__DIR__ . '/../../public/css/statistics.css') ?>">

<div class="st">
    <section class="st-hero">
        <div class="st-hero-text">
            <h2>Statistiques</h2>
            <p>L’activité de TuniQuest sur <?= $period ?> mois</p>
            <strong class="st-big"><?= e($tnd((float)$money)) ?></strong>
            <span>encaissés sur la période</span>
        </div>
        <div class="st-tools">
            <div class="st-periods" role="group" aria-label="Période">
                <?php foreach ([3, 6, 12] as $p): ?>
                    <a href="index.php?page=statistics&amp;mois=<?= $p ?>"<?= $p === $period ? ' class="on" aria-current="true"' : '' ?>><?= $p ?> mois</a>
                <?php endforeach; ?>
            </div>
            <a class="st-btn" href="index.php?page=statistics&amp;mois=<?= $period ?>&amp;export=csv">Exporter en Excel (CSV)</a>
            <button class="st-btn" type="button" data-st-print>Imprimer</button>
        </div>
    </section>

    <section class="st-kpis" aria-label="Chiffres clés">
        <?php
        $good = (int)($count['Confirmée'] ?? 0);
        foreach ([
            ['Réservations', $nb((int)$bookings), $trend($timeline['bookings']), $spark($timeline['bookings']), 'index.php?page=reservations'],
            ['Confirmées', $total ? $pc($good, $total) . ' %' : '—', ['flat', $good . ' sur ' . $total . ' réservation(s)'], '<div class="st-meter"><i style="width:' . $pc($good, $total) . '%"></i></div>', 'index.php?page=reservations'],
            ['Utilisateurs', $nb($users), $trend($timeline['users']), $spark($timeline['users']), 'index.php?page=admin'],
            ['Note des avis', $reviews ? number_format($score, 1, ',', '') . ' / 5' : '—', ['flat', $reviews . ' avis publié(s)'], '<div class="st-meter"><i style="width:' . $pc($score, 5) . '%"></i></div>', 'reviews.php?action=admin_reviews'],
        ] as [$label, $value, [$cls, $text], $extra, $href]): ?>
            <a class="st-card st-kpi" href="<?= e($href) ?>">
                <span class="st-label"><?= e($label) ?></span>
                <strong><?= e($value) ?></strong>
                <small class="st-<?= $cls ?>"><?= e($text) ?></small>
                <?= $extra ?>
            </a>
        <?php endforeach; ?>
    </section>

    <div class="st-row">
        <section class="st-card">
            <h3>Argent encaissé par mois <small>en TND</small></h3>
            <?php if ($money > 0) { $chart($timeline['money'], '#e8710a', false, static fn($v): string => $tnd((float)$v)); } else { ?>
                <p class="st-empty">Aucun paiement confirmé sur cette période.</p>
            <?php } ?>
        </section>
        <section class="st-card">
            <h3>Réservations par mois</h3>
            <?php if ($bookings > 0) { $chart($timeline['bookings'], '#1f6fb2', true, static fn($v): string => $v . ' réservation(s)'); } else { ?>
                <p class="st-empty">Aucune réservation sur cette période.</p>
            <?php } ?>
        </section>
    </div>

    <div class="st-row st-row-3">
        <section class="st-card">
            <h3>Statut des réservations</h3>
            <?php if (!$total): ?><p class="st-empty">Le détail apparaît dès la première réservation.</p><?php else: ?>
                <div class="st-donut">
                    <svg viewBox="0 0 120 120" aria-hidden="true">
                        <?php $at = 0; foreach ($colors as $label => $color): $share = ($count[$label] ?? 0) * 100 / $total; if (!$share) { continue; } ?>
                            <circle class="st-hit" data-tip="<?= e($label . ' : ' . $count[$label] . ' (' . $pc($count[$label], $total) . ' %)') ?>" cx="60" cy="60" r="46" fill="none" stroke="<?= $color ?>" stroke-width="15" pathLength="100"
                                stroke-dasharray="<?= round($share < 100 ? max($share - .8, .4) : 100, 2) ?> 100" stroke-dashoffset="<?= round(-$at, 2) ?>" transform="rotate(-90 60 60)"/>
                        <?php $at += $share; endforeach; ?>
                        <text x="60" y="61" text-anchor="middle" class="st-donut-n"><?= $total ?></text>
                        <text x="60" y="75" text-anchor="middle" class="st-tick">au total</text>
                    </svg>
                    <ul class="st-legend">
                        <?php foreach ($colors as $label => $color): if (empty($count[$label])) { continue; } ?>
                            <li><i style="background:<?= $color ?>"></i><?= e($label) ?><b><?= (int)$count[$label] ?></b></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </section>

        <section class="st-card">
            <h3>Quand arrivent les voyageurs ?</h3>
            <?php if (!$heatMax): ?><p class="st-empty">Les jours et heures d’arrivée s’afficheront ici.</p><?php else: ?>
                <table class="st-heat">
                    <thead><tr><td></td><?php foreach ($slots as $s): ?><th scope="col"><?= $s ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                        <?php foreach ($heatmap as $d => $row): ?>
                            <tr><th scope="row"><?= $days[$d] ?></th>
                                <?php foreach ($row as $s => $n): $a = $n / $heatMax; ?>
                                    <td class="st-hit" data-tip="<?= e($days[$d] . ', ' . $hours[$s] . ' : ' . $n . ' arrivée(s)') ?>" style="background:color-mix(in srgb, #b8450a <?= $n ? (int)round(12 + $a * 88) : 0 ?>%, #f4f1ee)<?= $a > .72 ? ';color:#fff' : '' ?>"><?= $n ?: '' ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <section class="st-card">
            <h3>À traiter</h3>
            <ul class="st-todo">
                <?php foreach ($todo as [$label, $n, $href]): ?>
                    <li><a href="<?= e($href) ?>"><b class="<?= $n ? 'on' : '' ?>"><?= $n ?></b><span><?= e($label) ?></span><em><?= $n ? 'Ouvrir' : 'À jour' ?></em></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <?php if ($facts): ?>
        <section class="st-facts" aria-label="À retenir">
            <?php foreach ($facts as [$title, $value, $detail]): ?>
                <div><small><?= e($title) ?></small><strong><?= e($value) ?></strong><span><?= e($detail) ?></span></div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <div class="st-row">
        <section class="st-card">
            <h3>Les ressources les plus réservées</h3>
            <?php if (!$top): ?><p class="st-empty">Le classement démarre avec la première réservation.</p><?php else: ?>
                <ol class="st-top">
                    <?php foreach ($top as $r): ?>
                        <li>
                            <?= tq_img($r['image_url'], $r['name'] . ' ' . $r['type'], (int)$r['id']) ?>
                            <div>
                                <strong><?= e($r['name']) ?></strong>
                                <div class="st-track"><i style="width:<?= $pc((int)$r['n'], (int)$top[0]['n']) ?>%"></i></div>
                            </div>
                            <p><b><?= (int)$r['n'] ?></b><small><?= e($tnd((float)$r['money'])) ?></small></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>

        <div class="st-stack">
            <section class="st-card">
                <h3>Répartition des notes</h3>
                <?php if (!$reviews): ?><p class="st-empty">Aucun avis publié.</p><?php else: ?>
                    <ul class="st-bars">
                        <?php foreach ($ratings as $s => $n): ?>
                            <li><span><?= $s ?> ★</span><div class="st-track st-gold"><i style="width:<?= $pc($n, $reviews) ?>%"></i></div><b><?= $n ?></b></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <section class="st-card">
                <h3>Parcours des défis</h3>
                <?php if (!$steps['Participations']): ?><p class="st-empty">Aucune participation pour le moment.</p><?php else: ?>
                    <ul class="st-bars st-steps">
                        <?php foreach ($steps as $label => $n): ?>
                            <li><span><?= e($label) ?></span><div class="st-track st-green"><i style="width:<?= $pc($n, $steps['Participations']) ?>%"></i></div><b><?= $n ?></b></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <h3 class="st-title">Contenu du site</h3>
    <section class="st-modules">
        <?php foreach ($modules as [$label, $n, $href, $photo]): ?>
            <a href="<?= e($href) ?>" style="background-image:url('<?= e(tq_photo($photo)) ?>')"><strong><?= $nb((int)$n) ?></strong><span><?= e($label) ?></span></a>
        <?php endforeach; ?>
    </section>

    <details class="st-card st-table">
        <summary>Voir les chiffres mois par mois</summary>
        <table>
            <thead><tr><th>Mois</th><th>Encaissé</th><th>Réservations</th><th>Nouveaux utilisateurs</th></tr></thead>
            <tbody>
                <?php foreach ($timeline['bookings'] as $m => $n): ?>
                    <tr><td><?= e($monthLabel($m)) ?></td><td><?= e($tnd((float)$timeline['money'][$m])) ?></td><td><?= (int)$n ?></td><td><?= (int)$timeline['users'][$m] ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </details>
    <p class="st-more">Plus de détails : <?php foreach ($details as [$label, $href]): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php endforeach; ?></p>
</div>
<div class="st-tip" role="status" hidden></div>
