<?php
/**
 * views/admin_reports.php  (Back Office)
 * Signalements (JOIN reviews + users x2 + experiences) : filtre, changement de statut, suppression.
 * Expects: $user (UserModel), $reports (ReviewReportModel[]), $statusFilter (string|null),
 *          $flash (string|null), $errors (array), $csrfToken (string)
 */
ob_start();
$errors = $errors ?? [];
$flash = $flash ?? null;
$filters = $filters ?? ['status' => '', 'category' => '', 'q' => ''];
$filteredTotal = $filteredTotal ?? count($reports);
$page = $page ?? 1;
$pages = $pages ?? 1;
$isFiltered = $filters['status'] !== '' || $filters['category'] !== '' || $filters['q'] !== '';
$keep = array_filter($filters, static fn($v) => $v !== '');
$stars = static fn(int $n): string => str_repeat('★', $n) . str_repeat('☆', 5 - $n);
?>
<style>
    .alert { padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
    .alert-error { background: #fee2e2; color: var(--red); }
    .alert-success { background: #dcfce7; color: var(--green); }
    .badge-pending { background: #fef3c7; color: #92400e; }
    .badge-accepted { background: #fee2e2; color: var(--red); }
    .badge-rejected { background: #e5e7eb; color: #374151; }
    .badge-hidden { background: #fef3c7; color: #92400e; }
    .badge-visible { background: #dcfce7; color: var(--green); }
    .filters { margin-bottom: 16px; font-size: 13px; }
    .filters a { margin-right: 12px; color: var(--text-light); text-decoration: none; padding: 4px 10px; border-radius: 12px; }
    .filters a.on { background: #e0e7ff; color: var(--accent-dark); font-weight: 600; }
    .quote { color: var(--text-light); font-size: 13px; max-width: 280px; }
    .btns form { display: inline; }
    .btns button { border: none; border-radius: 6px; padding: 5px 10px; font-size: 12px; cursor: pointer; margin: 2px 2px 0 0; }
    .btn-accept { background: #fee2e2; color: var(--red); }
    .btn-reject { background: #e5e7eb; color: #374151; }
    .btn-pending { background: #fef3c7; color: #92400e; }
    .btn-del { background: none; color: var(--red); }
    .filter-form { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-bottom: 16px; font-size: 13px; }
    .filter-form label { display: block; font-size: 12px; color: var(--text-light); margin-bottom: 3px; }
    .filter-form input, .filter-form select { padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; background: #fff; }
    .filter-form button { padding: 8px 16px; border: none; border-radius: 6px; background: var(--accent); color: #fff; cursor: pointer; font-size: 13px; }
    .filter-form a { color: var(--text-light); text-decoration: none; padding-bottom: 8px; }
    .pager { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 16px; font-size: 13px; }
    .pager a, .pager span { padding: 5px 11px; border: 1px solid #d1d5db; border-radius: 6px; text-decoration: none; color: var(--accent-dark); background: #fff; }
    .pager span.current { background: var(--accent); border-color: var(--accent); color: #fff; font-weight: 700; }
    .badge-cat { background: #e0e7ff; color: var(--accent-dark); }
</style>

<?php if ($flash): ?>
    <div class="alert alert-success"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $error): ?>
            <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Signalements (<?= (int) $filteredTotal ?><?= $isFiltered ? ' résultat' . ($filteredTotal > 1 ? 's' : '') : '' ?>)</h2>

    <form method="GET" action="reviews.php" class="filter-form">
        <input type="hidden" name="action" value="admin_reports">
        <div>
            <label for="q">Rechercher (motif, commentaire, utilisateurs)</label>
            <input type="text" id="q" name="q" maxlength="60" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div>
            <label for="status">Statut</label>
            <select id="status" name="status">
                <option value="">Tous</option>
                <?php foreach (ReviewReportController::STATUSES as $s): ?>
                    <option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= ['pending' => 'En attente', 'accepted' => 'Accepté', 'rejected' => 'Refusé'][$s] ?? $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="category">Catégorie</label>
            <select id="category" name="category">
                <option value="">Tous</option>
                <?php foreach (ReviewReportController::CATEGORIES as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $filters['category'] === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Filtrer</button>
        <?php if ($isFiltered): ?><a href="reviews.php?action=admin_reports">Réinitialiser</a><?php endif; ?>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th><th>Avis signalé</th><th>Auteur de l’avis</th><th>Signalé par</th>
                <th>Catégorie</th><th>Motif</th><th>Statut</th><th>Date</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($reports as $report): /** @var ReviewReportModel $report */ ?>
            <tr>
                <td><?= $report->getReportId() ?></td>
                <td>
                    <div><strong><?= htmlspecialchars($report->getExperienceLabel(), ENT_QUOTES, 'UTF-8') ?></strong>
                        <span style="color:#f59e0b"><?= htmlspecialchars($stars($report->getReviewRating()), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div class="quote"><?= htmlspecialchars($report->getReviewCommentaire(), ENT_QUOTES, 'UTF-8') ?></div>
                    <span class="badge badge-<?= $report->getReviewStatus() === 'hidden' ? 'hidden' : 'visible' ?>">
                        Avis <?= $report->getReviewStatus() === 'hidden' ? 'masqué' : 'visible' ?>
                    </span>
                </td>
                <td><?= htmlspecialchars($report->getReviewAuthor(), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($report->getReporterUsername(), ENT_QUOTES, 'UTF-8') ?></td>
                <td><span class="badge badge-cat"><?= htmlspecialchars(ReviewReportController::CATEGORIES[$report->getCategory()] ?? 'Autre', ENT_QUOTES, 'UTF-8') ?></span></td>
                <td class="quote"><?= htmlspecialchars($report->getReason(), ENT_QUOTES, 'UTF-8') ?></td>
                <td><span class="badge badge-<?= htmlspecialchars($report->getStatus(), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars((['pending' => 'En attente', 'accepted' => 'Accepté', 'rejected' => 'Refusé'][$report->getStatus()] ?? $report->getStatus()), ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><?= htmlspecialchars($report->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="btns">
                    <?php foreach (['accepted' => ['Accepter', 'btn-accept'], 'rejected' => ['Refuser', 'btn-reject'], 'pending' => ['Rouvrir', 'btn-pending']] as $value => [$label, $class]): ?>
                        <?php if ($report->getStatus() !== $value): ?>
                            <form method="POST" action="reviews.php?action=admin_report_status"
                                  <?= $value === 'accepted' ? 'data-confirm="Accepter ce signalement ? L’avis sera masqué."' : '' ?>>
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="report_id" value="<?= $report->getReportId() ?>">
                                <input type="hidden" name="status" value="<?= $value ?>">
                                <button type="submit" class="<?= $class ?>"><?= $label ?></button>
                            </form>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <form method="POST" action="reviews.php?action=admin_report_delete" data-confirm="Supprimer ce signalement ?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="report_id" value="<?= $report->getReportId() ?>">
                        <button type="submit" class="btn-del">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($reports)): ?>
            <tr><td colspan="9"><?= $isFiltered ? 'Aucun signalement ne correspond à vos filtres.' : 'Aucun signalement.' ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?php $action = 'admin_reports'; $baseParams = $keep; require __DIR__ . '/partials/pagination.php'; ?>
</div>
<script src="assets/js/review.js"></script>
<?php
$content = ob_get_clean();
$title = 'Signalements';
$activePage = 'reports';
require __DIR__ . '/layout_admin.php';
