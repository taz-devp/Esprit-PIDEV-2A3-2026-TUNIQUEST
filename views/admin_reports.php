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
$statusFilter = $statusFilter ?? null;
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
    <h2>Review reports</h2>

    <div class="filters">
        <a href="index.php?action=admin_reports" class="<?= $statusFilter === null ? 'on' : '' ?>">All</a>
        <?php foreach (ReviewReportController::STATUSES as $s): ?>
            <a href="index.php?action=admin_reports&amp;status=<?= $s ?>" class="<?= $statusFilter === $s ? 'on' : '' ?>">
                <?= ucfirst($s) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th><th>Reported review</th><th>Review author</th><th>Reported by</th>
                <th>Reason</th><th>Status</th><th>Date</th><th>Actions</th>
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
                        Review <?= $report->getReviewStatus() === 'hidden' ? 'hidden' : 'visible' ?>
                    </span>
                </td>
                <td><?= htmlspecialchars($report->getReviewAuthor(), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($report->getReporterUsername(), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="quote"><?= htmlspecialchars($report->getReason(), ENT_QUOTES, 'UTF-8') ?></td>
                <td><span class="badge badge-<?= htmlspecialchars($report->getStatus(), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars(ucfirst($report->getStatus()), ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><?= htmlspecialchars($report->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="btns">
                    <?php foreach (['accepted' => ['Accept', 'btn-accept'], 'rejected' => ['Reject', 'btn-reject'], 'pending' => ['Reopen', 'btn-pending']] as $value => [$label, $class]): ?>
                        <?php if ($report->getStatus() !== $value): ?>
                            <form method="POST" action="index.php?action=admin_report_status"
                                  <?= $value === 'accepted' ? 'data-confirm="Accept this report? The review will be hidden."' : '' ?>>
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="report_id" value="<?= $report->getReportId() ?>">
                                <input type="hidden" name="status" value="<?= $value ?>">
                                <button type="submit" class="<?= $class ?>"><?= $label ?></button>
                            </form>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <form method="POST" action="index.php?action=admin_report_delete" data-confirm="Delete this report?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="report_id" value="<?= $report->getReportId() ?>">
                        <button type="submit" class="btn-del">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($reports)): ?>
            <tr><td colspan="8">No report.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<script src="assets/js/review.js"></script>
<?php
$content = ob_get_clean();
$title = 'Review reports';
$activePage = 'reports';
require __DIR__ . '/layout_admin.php';
