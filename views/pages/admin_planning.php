<?php
/**
 * Back-office ADMIN : planning mensuel.
 * Variables : $month (DateTimeImmutable), $resourceId, $resources, $byDay ['Y-m-d' => reservations]
 */
$mois = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
$tone = ['Confirmée' => 'ok', 'En attente' => 'wait', 'En attente de paiement' => 'pay'];
$label = $mois[(int)$month->format('n') - 1] . ' ' . $month->format('Y');
$url = fn(DateTimeImmutable $m): string => 'index.php?page=planning&m=' . $m->format('Y-m') . ($resourceId ? '&resource=' . $resourceId : '');

$all = [];
foreach ($byDay as $rows) {
    foreach ($rows as $r) {
        $all[$r['id']] = $r;
    }
}
$count = fn(string $status): int => count(array_filter($all, fn($r) => $r['status'] === $status));
$busiest = '';
$max = 0;
foreach ($byDay as $day => $rows) {
    if (count($rows) > $max) {
        $max = count($rows);
        $busiest = date('d/m', strtotime($day));
    }
}
$offset = (int)$month->format('N') - 1;
$days = (int)$month->format('t');
$today = date('Y-m-d');
$selected = isset($byDay[$today]) ? $today : (array_key_first($byDay) ?? $month->format('Y-m-01'));
?>
<div class="page-head">
    <div>
        <h2>Planning</h2>
        <p>Les réservations actives, jour par jour. Cliquez sur un jour pour voir le détail.</p>
    </div>
    <form method="get" action="index.php" class="actions">
        <input type="hidden" name="page" value="planning">
        <input type="hidden" name="m" value="<?= e($month->format('Y-m')) ?>">
        <select class="form-control" name="resource" aria-label="Filtrer par ressource" data-autosubmit>
            <option value="0">Toutes les ressources</option>
            <?php foreach ($resources as $res): ?>
                <option value="<?= (int)$res['id'] ?>" <?= $resourceId === (int)$res['id'] ? 'selected' : '' ?>><?= e($res['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="grid grid-4">
    <?php foreach ([
        ['Réservations du mois', count($all)],
        ['Confirmées', $count('Confirmée')],
        ['En attente', $count('En attente') + $count('En attente de paiement')],
        ['Jour le plus chargé', $busiest ?: '—'],
    ] as [$name, $value]): ?>
        <div class="card"><div class="card-body"><p class="stat-value"><?= e((string)$value) ?></p><p class="stat-label"><?= e($name) ?></p></div></div>
    <?php endforeach; ?>
</div>

<div class="tqc-layout">
    <div class="card">
        <div class="card-body">
            <div class="tqc-head">
                <a class="btn btn-outline-neutral btn-sm" href="<?= e($url($month->modify('-1 month'))) ?>">&#8249; Précédent</a>
                <h3 class="card-title"><?= e($label) ?></h3>
                <a class="btn btn-outline-neutral btn-sm" href="<?= e($url($month->modify('+1 month'))) ?>">Suivant &#8250;</a>
            </div>
            <div class="tqc-week"><span>Lun</span><span>Mar</span><span>Mer</span><span>Jeu</span><span>Ven</span><span>Sam</span><span>Dim</span></div>
            <div class="tqc-grid">
                <?= str_repeat('<span></span>', $offset) ?>
                <?php for ($d = 1; $d <= $days; $d++): ?>
                    <?php $key = $month->format('Y-m-') . str_pad((string)$d, 2, '0', STR_PAD_LEFT); $rows = $byDay[$key] ?? []; ?>
                    <button type="button" class="tqc-day<?= $key === $today ? ' today' : '' ?><?= $key === $selected ? ' selected' : '' ?><?= count($rows) >= 4 ? ' heavy' : '' ?>" data-day="<?= e($key) ?>">
                        <span class="num"><?= $d ?></span>
                        <?php foreach (array_slice($rows, 0, 2) as $r): ?>
                            <span class="chip <?= $tone[$r['status']] ?? '' ?>"><?= e(date('H:i', strtotime($r['start_date']))) ?> <?= e($r['resource_name']) ?></span>
                        <?php endforeach; ?>
                        <?php if (count($rows) > 2): ?><span class="more">+<?= count($rows) - 2 ?> autre(s)</span><?php endif; ?>
                    </button>
                <?php endfor; ?>
            </div>
            <div class="tqc-legend"><span class="chip ok">Confirmée</span><span class="chip wait">En attente</span><span class="chip pay">En attente de paiement</span></div>
        </div>
    </div>

    <div class="card tqc-detail">
        <div class="card-body">
            <?php for ($d = 1; $d <= $days; $d++): ?>
                <?php $key = $month->format('Y-m-') . str_pad((string)$d, 2, '0', STR_PAD_LEFT); $rows = $byDay[$key] ?? []; ?>
                <div data-panel="<?= e($key) ?>" <?= $key === $selected ? '' : 'hidden' ?>>
                    <h3 class="card-title"><?= $d ?> <?= e($label) ?></h3>
                    <p class="card-subtitle"><?= count($rows) ?> réservation(s)</p>
                    <ul class="tqc-list">
                        <?php foreach ($rows as $r): ?>
                            <li class="<?= $tone[$r['status']] ?? '' ?>">
                                <strong><?= e($r['resource_name']) ?> × <?= (int)$r['quantity'] ?></strong>
                                <span><?= e($r['user_name']) ?></span>
                                <span><?= e(fmtDateTime($r['start_date'])) ?> → <?= e(fmtDateTime($r['end_date'])) ?></span>
                                <a href="index.php?page=reservation-edit&amp;id=<?= (int)$r['id'] ?>">#<?= (int)$r['id'] ?> · <?= e($r['status']) ?></a>
                            </li>
                        <?php endforeach; ?>
                        <?php if (!$rows): ?><li class="none">Journée libre.</li><?php endif; ?>
                    </ul>
                </div>
            <?php endfor; ?>
        </div>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('.tqc-day').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.tqc-day').forEach(function (b) { b.classList.toggle('selected', b === btn); });
            document.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== btn.getAttribute('data-day'); });
        });
    });
    var filter = document.querySelector('[data-autosubmit]');
    filter.addEventListener('change', function () { filter.form.submit(); });
})();
</script>
