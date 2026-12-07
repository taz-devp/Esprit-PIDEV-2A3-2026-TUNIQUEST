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
    .thumb { display: block; margin-top: 6px; width: 70px; height: 52px; object-fit: cover; border-radius: 6px; }
</style>

<div class="stats-grid">
    <div class="stat-card"><div class="label">Total reviews</div><div class="value"><?= (int) $totalReviews ?></div></div>
    <div class="stat-card"><div class="label">Hidden reviews</div><div class="value accent"><?= (int) $totalHidden ?></div></div>
    <div class="stat-card"><div class="label">Pending reports</div><div class="value red"><?= (int) $pendingReports ?></div></div>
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
    <h2>All reviews</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th><th>Experience</th><th>Author</th><th>Rating</th><th>Comment</th>
                <th>Status</th><th>Reports</th><th>Date</th><th></th>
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
                        <?= $review->getStatus() === 'hidden' ? 'Hidden' : 'Visible' ?>
                    </span>
                </td>
                <td>
                    <?= $review->getReportCount() ?>
                    <?php if ($review->getReportCount() >= ReviewController::FLAG_THRESHOLD): ?>
                        <span class="badge badge-flag">To check</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($review->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <form method="POST" action="index.php?action=admin_review_delete" data-confirm="Delete this review and its reports?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="review_id" value="<?= $review->getReviewId() ?>">
                        <button type="submit" class="danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($allReviews)): ?>
            <tr><td colspan="9">No review yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<script src="assets/js/review.js"></script>
<?php
$content = ob_get_clean();
$title = 'Reviews';
$activePage = 'reviews';
require __DIR__ . '/layout_admin.php';
