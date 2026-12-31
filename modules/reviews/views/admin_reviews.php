<?php
/**
 * views/admin_reviews.php  (Back Office)
 * Toutes les reviews (JOIN users + experiences + nb de signalements). Suppression possible.
 * Expects: $user (UserModel), $allReviews (ReviewModel[]), $totalReviews (int), $totalHidden (int),
 *          $pendingReports (int), $flash (string|null), $errors (array), $csrfToken (string)
 */
ob_start();
$errors = $errors ?? [];
$flash = $flash ?? null;
$stars = static fn(int $n): string => str_repeat('★', $n) . str_repeat('☆', 5 - $n);
$filters = $filters ?? ['rating' => 0, 'q' => '', 'status' => ''];
$filteredTotal = $filteredTotal ?? count($allReviews);
$page = $page ?? 1;
$pages = $pages ?? 1;
$isFiltered = $filters['q'] !== '' || $filters['rating'] > 0 || $filters['status'] !== '';
$keep = [];
if ($filters['q'] !== '')      { $keep['q'] = $filters['q']; }
if ($filters['rating'] > 0)    { $keep['rating'] = $filters['rating']; }
if ($filters['status'] !== '') { $keep['status'] = $filters['status']; }
?>
<style>
    .alert { padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
    .alert-error { background: #fee2e2; color: var(--red); }
    .alert-success { background: #dcfce7; color: var(--green); }
    .badge-hidden { background: #fef3c7; color: #92400e; }
    .badge-visible { background: #dcfce7; color: var(--green); }
    .badge-flag { background: #fee2e2; color: var(--red); }
    td form { display: inline; }
    td button.danger { background: none; border: none; color: var(--red); cursor: pointer; font-size: 13px; padding: 0; }
    .comment { max-width: 340px; }
    .filter-form { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-bottom: 16px; font-size: 13px; }
    .filter-form label { display: block; font-size: 12px; color: var(--text-light); margin-bottom: 3px; }
    .filter-form input, .filter-form select { padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; background: #fff; }
    .filter-form button { padding: 8px 16px; border: none; border-radius: 6px; background: var(--accent); color: #fff; cursor: pointer; font-size: 13px; }
    .filter-form a { color: var(--text-light); text-decoration: none; padding-bottom: 8px; }
    .pager { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 16px; font-size: 13px; }
    .pager a, .pager span { padding: 5px 11px; border: 1px solid #d1d5db; border-radius: 6px; text-decoration: none; color: var(--accent-dark); background: #fff; }
    .pager span.current { background: var(--accent); border-color: var(--accent); color: #fff; font-weight: 700; }
    .flag-reason { display: block; font-size: 11px; color: var(--red); margin-top: 4px; }
    td button.ok { background: none; border: none; color: var(--green); cursor: pointer; font-size: 13px; padding: 0; margin-right: 8px; }
    .thumb { display: block; margin-top: 6px; width: 70px; height: 52px; object-fit: cover; border-radius: 6px; }
</style>

<div class="stats-grid">
    <div class="stat-card"><div class="label">Total des avis</div><div class="value"><?= (int) $totalReviews ?></div></div>
    <div class="stat-card"><div class="label">Avis masqués</div><div class="value accent"><?= (int) $totalHidden ?></div></div>
    <div class="stat-card"><div class="label">Signalements en attente</div><div class="value red"><?= (int) $pendingReports ?></div></div>
</div>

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
    <h2>Tous les avis (<?= (int) $filteredTotal ?><?= $isFiltered ? ' résultat' . ($filteredTotal > 1 ? 's' : '') : '' ?>)</h2>

    <form method="GET" action="reviews.php" class="filter-form">
        <input type="hidden" name="action" value="admin_reviews">
        <div>
            <label for="q">Rechercher (commentaire, auteur, élément)</label>
            <input type="text" id="q" name="q" maxlength="60" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div>
            <label for="status">Statut</label>
            <select id="status" name="status">
                <option value="">Tous</option>
                <?php foreach (['visible' => 'Visible', 'hidden' => 'Masqué', 'to_check' => 'À vérifier'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="rating">Note</label>
            <select id="rating" name="rating">
                <option value="">Tous</option>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>" <?= $filters['rating'] === $i ? 'selected' : '' ?>><?= $i ?> ★</option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit">Filtrer</button>
        <?php if ($isFiltered): ?><a href="reviews.php?action=admin_reviews">Réinitialiser</a><?php endif; ?>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th><th>Élément</th><th>Auteur</th><th>Note</th><th>Commentaire</th>
                <th>Statut</th><th>Signalements</th><th>Date</th><th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($allReviews as $review): /** @var ReviewModel $review */ ?>
            <tr>
                <td><?= $review->getReviewId() ?></td>
                <td><?= htmlspecialchars($review->getExperienceLabel(), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($review->getAuthorUsername(), ENT_QUOTES, 'UTF-8') ?></td>
                <td style="color:#f59e0b"><?= htmlspecialchars($stars($review->getRating()), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="comment">
                    <?= htmlspecialchars($review->getCommentaire(), ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($review->getPhotoUrl() !== ''): ?>
                        <a href="<?= htmlspecialchars($review->getPhotoUrl(), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"><img class="thumb" src="<?= htmlspecialchars($review->getPhotoUrl(), ENT_QUOTES, 'UTF-8') ?>" alt="Review photo"></a>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge badge-<?= $review->getStatus() === 'hidden' ? 'hidden' : 'visible' ?>">
                        <?= $review->getStatus() === 'hidden' ? 'Masqué' : 'Visible' ?>
                    </span>
                </td>
                <td>
                    <?= $review->getReportCount() ?>
                    <?php if ($review->isToCheck()): ?>
                        <span class="badge badge-flag">À vérifier</span>
                        <?php if ($review->isFlagged()): ?>
                            <span class="flag-reason">Auto : <?= htmlspecialchars($review->getFlagReason(), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($review->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <?php if ($review->isFlagged()): ?>
                        <form method="POST" action="reviews.php?action=admin_review_clear_flag">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="review_id" value="<?= $review->getReviewId() ?>">
                            <button type="submit" class="ok">Marquer comme vérifié</button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" action="reviews.php?action=admin_review_delete" data-confirm="Supprimer cet avis et ses signalements ?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="review_id" value="<?= $review->getReviewId() ?>">
                        <button type="submit" class="danger">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($allReviews)): ?>
            <tr><td colspan="9"><?= $isFiltered ? 'Aucun avis ne correspond à vos filtres.' : 'Aucun avis pour le moment.' ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?php $action = 'admin_reviews'; $baseParams = $keep; require __DIR__ . '/partials/pagination.php'; ?>
</div>
<script src="assets/js/review.js"></script>
<?php
$content = ob_get_clean();
$title = 'Avis';
$activePage = 'reviews';
require __DIR__ . '/layout_admin.php';
