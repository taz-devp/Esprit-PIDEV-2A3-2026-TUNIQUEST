<?php
/**
 * Page "Tableau de bord" (équivalent de index.html du template Rhombus).
 * Contenu spécifique uniquement : head / sidebar / header / footer / scripts sont assemblés par views/layout.php.
 * Variables : $isAdmin, $firstName, $stats, $byStatus, $byMonth, $trend, $topResources, $activity, $totalStock
 */
$moisCourts = ['01' => 'Janv.', '02' => 'Févr.', '03' => 'Mars', '04' => 'Avr.', '05' => 'Mai', '06' => 'Juin',
               '07' => 'Juil.', '08' => 'Août', '09' => 'Sept.', '10' => 'Oct.', '11' => 'Nov.', '12' => 'Déc.'];

// --- Camembert (statuts des réservations) : conic-gradient CSS, sans librairie ---
$palette = [
    ['css' => 'var(--primary)',         'cls' => 'bg-primary'],
    ['css' => 'var(--secondary-light)', 'cls' => 'bg-secondary-light'],
    ['css' => 'var(--info)',            'cls' => 'bg-info'],
    ['css' => 'var(--warning)',         'cls' => 'bg-warning'],
];
$statusTotal = array_sum($byStatus);
$stops = [];
$legend = [];
$acc = 0.0;
$i = 0;
foreach ($byStatus as $statusName => $count) {
    $color = $palette[$i % count($palette)];
    $start = $acc;
    $acc += $statusTotal > 0 ? ($count * 100 / $statusTotal) : 0;
    $stops[] = $color['css'] . ' ' . round($start, 2) . '% ' . round($acc, 2) . '%';
    $legend[] = ['name' => $statusName, 'count' => $count, 'cls' => $color['cls']];
    $i++;
}
$pieStyle = $statusTotal > 0
    ? 'background: conic-gradient(' . implode(', ', $stops) . ');'
    : 'background: var(--bg-muted);';

// --- Barres : réservations par mois (6 derniers mois) ---
$maxMonth = max(1, max($byMonth));
$sixMonthsTotal = array_sum($byMonth);

// --- Courbe : évolution sur 12 mois (SVG) ---
$trendValues = array_values($trend);
$trendCount = count($trendValues);
$maxTrend = max(1, max($trendValues));
$points = [];
foreach ($trendValues as $idx => $val) {
    $x = $trendCount > 1 ? round($idx * 300 / ($trendCount - 1), 2) : 0;
    $y = round(95 - ($val / $maxTrend) * 85, 2);
    $points[] = $x . ',' . $y;
}
$linePath = 'M' . implode(' L', $points);
$areaPath = $linePath . ' L300,100 L0,100 Z';
$trendTotal = array_sum($trendValues);
?>

<!-- page header -->
<div class="page-head">
    <div>
        <h2>Bonjour <?= e($firstName) ?></h2>
        <p>Bienvenue sur le tableau de bord TUNIQUEST<?= $isAdmin ? ' — vue globale de la plateforme' : ' — vue de votre activité' ?></p>
    </div>
    <div class="actions">
        <a href="index.php?page=home" class="btn btn-outline-neutral"><?= icon('chevron-right', 20, 'text-muted') ?>Voir le site</a>
        <a href="index.php?page=reservations" class="btn btn-primary">+ Nouvelle réservation</a>
    </div>
</div>

<!-- stat cards -->
<div class="grid grid-4">
    <?php foreach ($stats as $st): ?>
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-between gap-2">
                    <div>
                        <p class="stat-value"><?= e($st['value']) ?></p>
                        <p class="stat-label"><?= e($st['label']) ?></p>
                    </div>
                    <?= icon($st['icon'], 26, 'text-' . $st['color']) ?>
                </div>
                <div class="stat-foot">
                    <div class="progress" role="progressbar" aria-label="<?= e($st['label']) ?>" aria-valuenow="<?= (int)$st['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-<?= e($st['color']) ?>" style="width: <?= (int)$st['percent'] ?>%"></div>
                    </div>
                    <span class="pct"><?= (int)$st['percent'] ?>% <?= e($st['hint']) ?></span>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- argent encaissé (paiements) -->
<div class="grid grid-3" style="margin-top: 14px;">
    <?php foreach ([
        ['Total encaissé',      number_format($payments['total'], 2, ',', ' ') . ' TND', 'monetization-on', 'primary'],
        ['Encaissé ce mois-ci', number_format($payments['month'], 2, ',', ' ') . ' TND', 'trending-up',     'info'],
        ['Paiements confirmés', (string)$payments['count'],                              'account-balance-wallet', 'warning'],
    ] as [$pl, $pv, $pi, $pc]): ?>
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-between gap-2">
                    <div>
                        <p class="stat-value"><?= e($pv) ?></p>
                        <p class="stat-label"><?= e($pl) ?></p>
                    </div>
                    <?= icon($pi, 26, 'text-' . $pc) ?>
                </div>
                <div class="stat-foot"><a href="index.php?page=payments" class="pct">Voir le détail des paiements →</a></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- charts -->
<div class="grid grid-3" style="margin-top: 14px;">
    <div class="card">
        <div class="card-body" style="display:flex;flex-direction:column;height:100%;">
            <div class="card-head">
                <div>
                    <h3 class="card-title">Statut des réservations</h3>
                    <p class="card-subtitle"><?= $statusTotal ?> au total</p>
                </div>
            </div>
            <div class="pie" style="<?= $pieStyle ?>" role="img" aria-label="Répartition des réservations par statut"></div>
            <?php if (empty($legend)): ?>
                <p class="text-muted text-center">Aucune réservation pour le moment.</p>
            <?php else: ?>
                <ul class="legend">
                    <?php foreach ($legend as $l): ?>
                        <li><span class="dot <?= e($l['cls']) ?>"></span><?= (int)$l['count'] ?> <?= e($l['name']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="display:flex;flex-direction:column;height:100%;">
            <div class="card-head">
                <h3 class="card-title">Réservations par mois</h3>
            </div>
            <div class="bars" role="img" aria-label="Réservations des 6 derniers mois">
                <?php foreach ($byMonth as $ym => $count): ?>
                    <?php $mm = substr($ym, 5, 2); ?>
                    <div class="bar-col">
                        <span class="bar" style="height: <?= max(2, (int)round($count * 100 / $maxMonth)) ?>%" title="<?= e($moisCourts[$mm] ?? $mm) ?> : <?= (int)$count ?>"></span>
                        <span class="bar-label"><?= e($moisCourts[$mm] ?? $mm) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mini-stats">
                <div>
                    <p>6 derniers mois</p>
                    <p class="text-info fw-semibold"><?= (int)$sixMonthsTotal ?></p>
                </div>
                <div>
                    <p>Mois en cours</p>
                    <p class="text-primary fw-semibold"><?= (int)end($byMonth) ?></p>
                </div>
                <div>
                    <p>Stock total</p>
                    <p class="text-secondary fw-semibold"><?= (int)$totalStock ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="grid-column: span 1;">
        <div class="card-body" style="display:flex;flex-direction:column;height:100%;padding-bottom:1rem;">
            <div class="card-head">
                <h3 class="card-title">Évolution</h3>
            </div>
            <p class="big-number"><?= (int)$trendTotal ?></p>
            <p class="text-muted">Réservations sur les 12 derniers mois</p>
            <svg class="area" viewBox="0 0 300 100" preserveAspectRatio="none" role="img" aria-label="Évolution des réservations sur 12 mois">
                <path d="<?= e($areaPath) ?>" fill="var(--primary-lighter)"></path>
                <path d="<?= e($linePath) ?>" fill="none" stroke="var(--primary)" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round"></path>
            </svg>
        </div>
    </div>
</div>

<!-- top resources + activity -->
<div class="grid grid-2-1" style="margin-top: 14px;">
    <div class="card">
        <div class="card-body card-flush">
            <div class="card-head">
                <div>
                    <h3 class="card-title">Ressources les plus réservées</h3>
                    <p class="card-subtitle"><?= $isAdmin ? 'Toute la plateforme' : 'Vos réservations' ?></p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table table-striped-odd">
                    <thead>
                        <tr>
                            <th style="width:3rem;">No</th>
                            <th>Ressource</th>
                            <th>Réservations</th>
                            <th>Places</th>
                            <th>Stock</th>
                            <th class="text-end">Taux</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topResources)): ?>
                            <tr><td colspan="6" class="empty">Aucune réservation à afficher.</td></tr>
                        <?php else: ?>
                            <?php foreach ($topResources as $n => $r): ?>
                                <?php
                                $stock = (int)$r['total_qty'];
                                $rate = $stock > 0 ? min(100, (int)round(((int)$r['places']) * 100 / $stock)) : 0;
                                ?>
                                <tr>
                                    <td><?= $n + 1 ?>.</td>
                                    <td>
                                        <div class="cell-user">
                                            <span class="rb-avatar"><?= e(initials($r['name'])) ?></span>
                                            <div>
                                                <strong><?= e($r['name']) ?></strong>
                                                <span class="sub"><?= e($r['type']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= (int)$r['reservations'] ?></td>
                                    <td><?= (int)$r['places'] ?></td>
                                    <td><?= $stock ?></td>
                                    <td class="text-end">
                                        <span class="d-flex align-center gap-2" style="justify-content:flex-end;">
                                            <svg width="18" height="18" viewBox="0 0 18 18" style="transform: rotate(-90deg);" class="<?= $rate >= 90 ? 'text-primary' : 'text-info' ?>" aria-hidden="true">
                                                <circle cx="9" cy="9" r="7.5" fill="none" stroke="currentColor" stroke-width="1.75" pathLength="100" stroke-dasharray="<?= $rate ?> 100"></circle>
                                            </svg>
                                            <?= $rate ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="card-head">
                <div>
                    <h3 class="card-title">Activité récente</h3>
                    <p class="card-subtitle">Vos dernières actions</p>
                </div>
            </div>
            <?php if (empty($activity)): ?>
                <p class="text-muted" style="margin-top:1.5rem;">Aucune activité enregistrée.</p>
            <?php else: ?>
                <ul class="timeline">
                    <?php foreach ($activity as $act): ?>
                        <li>
                            <span class="tl-dot"></span>
                            <div>
                                <span class="tl-title"><?= e($act['details']) ?></span>
                                <span class="tl-sub"><?= e($act['created_at']) ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="index.php?page=history" class="btn btn-outline-neutral btn-block mt-4">Voir tout l'historique</a>
            <?php endif; ?>
        </div>
    </div>
</div>
