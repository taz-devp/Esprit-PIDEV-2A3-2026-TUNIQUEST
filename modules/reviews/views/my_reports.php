<?php
/**
 * views/my_reports.php  (Front Office)
 * Liste de MES signalements (JOIN reviews + users + experiences) : modifier / supprimer tant qu'ils sont "pending".
 * Affichage uniquement : aucune requête SQL.
 * Expects: $myReports (ReviewReportModel[]), $flash (string|null), $errors (array), $csrfToken (string)
 */
ob_start();
$errors = $errors ?? [];
$flash = $flash ?? null;
$stars = static fn(int $n): string => str_repeat('★', $n) . str_repeat('☆', 5 - $n);
?>
<style>
    .actions { display: flex; gap: 14px; align-items: center; font-size: 13px; }
    .actions a { color: var(--chrome-blue); text-decoration: none; }
    .actions form { display: inline; }
    .actions button.link { margin: 0; width: auto; padding: 0; background: none; color: var(--chrome-red); font-size: 13px; }
    .badge-pending { background: #fef3c7; color: #92400e; }
    .badge-accepted { background: #e6f4ea; color: var(--chrome-green); }
    .badge-rejected { background: #e8eaed; color: #3c4043; }
    .quote { color: var(--chrome-text-light); font-size: 13px; max-width: 260px; }
    .stars { color: #f9ab00; }
    .field-hint { font-size: 12px; color: var(--chrome-text-light); margin-top: 4px; }
</style>

<div class="container wide">
    <h1>Mes signalements</h1>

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

    <?php if (empty($myReports)): ?>
        <p>Vous n’avez signalé aucun avis. <a href="reviews.php?action=experiences">Voir les éléments à noter</a></p>
    <?php else: ?>
        <div class="field-hint">Vous pouvez modifier ou supprimer un signalement tant qu’il est <strong>en attente</strong>.</div>
        <table>
            <thead>
                <tr><th>Avis signalé</th><th>Catégorie</th><th>Mon motif</th><th>Statut</th><th>Date</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($myReports as $report): /** @var ReviewReportModel $report */ ?>
                <tr>
                    <td>
                        <a href="reviews.php?action=reviews&amp;experience_id=<?= $report->getExperienceId() ?>">
                            <?= htmlspecialchars($report->getExperienceLabel(), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <div class="quote">
                            <span class="stars"><?= htmlspecialchars($stars($report->getReviewRating()), ENT_QUOTES, 'UTF-8') ?></span>
                            par <?= htmlspecialchars($report->getReviewAuthor(), ENT_QUOTES, 'UTF-8') ?><br>
                            <?= htmlspecialchars($report->getReviewCommentaire(), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </td>
                    <td><?= htmlspecialchars(ReviewReportController::CATEGORIES[$report->getCategory()] ?? 'Autre', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($report->getReason(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <span class="badge badge-<?= htmlspecialchars($report->getStatus(), ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((['pending' => 'En attente', 'accepted' => 'Accepté', 'rejected' => 'Refusé'][$report->getStatus()] ?? $report->getStatus()), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($report->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?php if ($report->getStatus() === 'pending'): ?>
                            <div class="actions">
                                <a href="reviews.php?action=report_edit&amp;report_id=<?= $report->getReportId() ?>">Modifier</a>
                                <form method="POST" action="reviews.php?action=report_delete" data-confirm="Supprimer ce signalement ?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="report_id" value="<?= $report->getReportId() ?>">
                                    <button type="submit" class="link">Supprimer</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <span class="field-hint">Traité</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<script src="assets/js/review.js"></script>
<?php
$content = ob_get_clean();
$title = 'Mes signalements - TuniQuest';
require __DIR__ . '/layout.php';
