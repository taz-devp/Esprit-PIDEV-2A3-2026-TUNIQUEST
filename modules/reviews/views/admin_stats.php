<?php
/**
 * views/admin_stats.php  (Back Office)
 * Statistiques du module : reviews et signalements (aucune requête SQL ici, tout vient des contrôleurs).
 * Graphiques en HTML/CSS pur (pas de bibliothèque JS : compatible avec la CSP 'self').
 * Expects: $user (UserModel), $reviewStats (array), $reportStats (array)
 */
ob_start();
$stars = static fn(int $n): string => str_repeat('★', $n) . str_repeat('☆', 5 - $n);
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$maxDay  = max(1, max($reviewStats['perDay']));
$maxDist = max(1, max($reviewStats['distribution']));
$maxCat  = max(1, max($reportStats['byCategory']));
$ratePct = $reportStats['total'] > 0 ? (int) round($reportStats['byStatus']['accepted'] * 100 / $reportStats['total']) : 0;
?>
<style>
    .grid2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 16px; margin-bottom: 16px; }
    .hbar { display: flex; align-items: center; gap: 10px; font-size: 13px; margin: 6px 0; }
    .hbar .lbl { width: 150px; color: var(--text-light); }
    .hbar .track { flex: 1; height: 12px; background: #eef0f4; border-radius: 6px; overflow: hidden; }
    .hbar .track span { display: block; height: 100%; background: var(--accent); }
    .hbar .track span.gold { background: #f59e0b; }
    .hbar .track span.red { background: var(--red); }
    .hbar .num { width: 40px; text-align: right; font-weight: 600; }
    .days { display: flex; align-items: flex-end; gap: 6px; height: 150px; padding-top: 10px; }
    .days .col { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; font-size: 11px; color: var(--text-light); }
    .days .col .b { width: 100%; background: var(--accent); border-radius: 4px 4px 0 0; min-height: 2px; }
    .days .col .n { font-weight: 600; color: var(--text); margin-bottom: 2px; }
    .days .col .d { margin-top: 4px; }
    .mini td, .mini th { padding: 8px 6px; font-size: 13px; }
    .muted { color: var(--text-light); font-size: 13px; }
</style>

<div class="stats-grid">
    <div class="stat-card"><div class="label">Total des avis</div><div class="value"><?= (int) $reviewStats['total'] ?></div></div>
    <div class="stat-card"><div class="label">Note moyenne</div><div class="value accent"><?= $reviewStats['visible'] > 0 ? $e($reviewStats['average']) . ' / 5' : '-' ?></div></div>
    <div class="stat-card"><div class="label">Avis à vérifier (auto)</div><div class="value red"><?= (int) $reviewStats['flagged'] ?></div></div>
    <div class="stat-card"><div class="label">Signalements (taux acceptés)</div><div class="value"><?= (int) $reportStats['total'] ?> <span class="muted">(<?= $ratePct ?>%)</span></div></div>
</div>

<div class="grid2">
    <div class="card">
        <h2>Avis par jour (<?= count($reviewStats['perDay']) ?> derniers jours)</h2>
        <div class="days">
            <?php foreach ($reviewStats['perDay'] as $day => $count): ?>
                <div class="col" title="<?= $e($day) ?>: <?= (int) $count ?> avis">
                    <span class="n"><?= $count > 0 ? (int) $count : '' ?></span>
                    <div class="b" style="height: <?= (int) round($count * 100 / $maxDay) ?>%"></div>
                    <span class="d"><?= $e(date('d/m', strtotime($day))) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <h2>Répartition des notes</h2>
        <?php foreach ($reviewStats['distribution'] as $n => $count): ?>
            <div class="hbar">
                <span class="lbl" style="color:#f59e0b"><?= $e($stars((int) $n)) ?></span>
                <span class="track"><span class="gold" style="width: <?= (int) round($count * 100 / $maxDist) ?>%"></span></span>
                <span class="num"><?= (int) $count ?></span>
            </div>
        <?php endforeach; ?>
        <p class="muted">Avis visibles seulement (<?= (int) $reviewStats['visible'] ?>). Masqués : <?= (int) $reviewStats['hidden'] ?>.</p>
    </div>
</div>

<div class="grid2">
    <div class="card">
        <h2>Signalements par catégorie</h2>
        <?php foreach ($reportStats['byCategory'] as $cat => $count): ?>
            <div class="hbar">
                <span class="lbl"><?= $e(ReviewReportController::CATEGORIES[$cat] ?? $cat) ?></span>
                <span class="track"><span class="red" style="width: <?= (int) round($count * 100 / $maxCat) ?>%"></span></span>
                <span class="num"><?= (int) $count ?></span>
            </div>
        <?php endforeach; ?>
        <p class="muted">
            En attente : <?= (int) $reportStats['byStatus']['pending'] ?> &middot;
            Acceptés : <?= (int) $reportStats['byStatus']['accepted'] ?> &middot;
            Refusés : <?= (int) $reportStats['byStatus']['rejected'] ?>
        </p>
    </div>

    <div class="card">
        <h2>Avis les plus signalés</h2>
        <?php if (empty($reviewStats['topReported'])): ?>
            <p class="muted">Aucun signalement pour le moment.</p>
        <?php else: ?>
            <table class="mini">
                <thead><tr><th>Élément</th><th>Auteur</th><th>Commentaire</th><th>Signalements</th></tr></thead>
                <tbody>
                <?php foreach ($reviewStats['topReported'] as $row): ?>
                    <tr>
                        <td><?= $e($row['experience'] ?? '') ?></td>
                        <td><?= $e($row['author']) ?></td>
                        <td class="muted"><?= $e(mb_strimwidth((string) $row['commentaire'], 0, 50, '…', 'UTF-8')) ?></td>
                        <td><strong><?= (int) $row['reports'] ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2>Éléments les mieux notés</h2>
    <?php if (empty($reviewStats['topExperiences'])): ?>
        <p class="muted">Aucun avis pour le moment.</p>
    <?php else: ?>
        <table class="mini">
            <thead><tr><th>Élément</th><th>Moyenne</th><th>Avis</th></tr></thead>
            <tbody>
            <?php foreach ($reviewStats['topExperiences'] as $row): ?>
                <tr>
                    <td><?= $e($row['experience']) ?></td>
                    <td><span style="color:#f59e0b"><?= $e($stars((int) round((float) $row['average']))) ?></span> <?= $e(round((float) $row['average'], 1)) ?></td>
                    <td><?= (int) $row['total'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
$title = 'Statistiques des avis';
$activePage = 'stats';
require __DIR__ . '/layout_admin.php';
