<?php
/**
 * views/reviews.php  (Front Office)  =  "All reviews" d'une expérience
 * Liste des reviews visibles + barre d'actions "All reviews (N)" / "Write a review".
 * (Le formulaire d'écriture est dans views/review_write.php.)
 * Affichage uniquement : aucune requête SQL.
 * Expects: $experienceId (int), $experienceLabel (string), $reviews (ReviewModel[]),
 *          $summary (array average,count), $myReview (ReviewModel|null),
 *          $flash (string|null), $csrfToken (string)
 */
ob_start();
$flash = $flash ?? null;
$stars = static fn(int $n): string => str_repeat('★', $n) . str_repeat('☆', 5 - $n);
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$reviewCount = (int) $summary['count'];
$myReviewId = $myReview !== null ? $myReview->getReviewId() : 0;
?>
<style>
    .review { border-top: 1px solid var(--chrome-border); padding: 16px 0; }
    .review .meta { font-size: 12px; color: var(--chrome-text-light); }
    .review .stars { color: #f9ab00; letter-spacing: 1px; }
    .review p { margin: 6px 0; white-space: pre-wrap; }
    .review .photo { display: inline-block; margin: 6px 0 4px; }
    .review .photo img { max-width: 220px; max-height: 160px; object-fit: cover; border-radius: 8px; border: 1px solid var(--chrome-border); display: block; }
    .actions { display: flex; gap: 14px; align-items: center; font-size: 13px; }
    .actions a { color: var(--chrome-blue); text-decoration: none; }
    .actions form { display: inline; }
    .actions button.link { margin: 0; width: auto; padding: 0; background: none; color: var(--chrome-red); font-size: 13px; }
    .summary { font-size: 14px; color: var(--chrome-text-light); }
    .badge-mine { background: #e6f4ea; color: var(--chrome-green); }
    .head-row { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 8px; }
    .head-row h1 { margin-bottom: 4px; }
</style>

<div class="container wide">
    <div class="head-row">
        <div>
            <h1>Reviews: <?= htmlspecialchars($experienceLabel, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="summary">
                <?php if ($reviewCount > 0): ?>
                    <span class="stars" style="color:#f9ab00"><?= $stars((int) round($summary['average'])) ?></span>
                    <?= htmlspecialchars((string) $summary['average'], ENT_QUOTES, 'UTF-8') ?>/5
                    (<?= $reviewCount ?> review<?= $reviewCount > 1 ? 's' : '' ?>)
                <?php else: ?>
                    No review yet. Be the first to share your experience!
                <?php endif; ?>
            </p>
        </div>
        <?php require __DIR__ . '/partials/review_actions.php'; ?>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <h2 id="all-reviews" style="font-size:16px; margin-top:20px">All reviews (<?= $reviewCount ?>)</h2>
    <?php if (empty($reviews)): ?>
        <p class="summary">Nothing to show.</p>
    <?php endif; ?>

    <?php foreach ($reviews as $review): /** @var ReviewModel $review */ ?>
        <div class="review">
            <div class="meta">
                <span class="stars"><?= htmlspecialchars($stars($review->getRating()), ENT_QUOTES, 'UTF-8') ?></span>
                by <strong><?= htmlspecialchars($review->getAuthorUsername(), ENT_QUOTES, 'UTF-8') ?></strong>
                on <?= htmlspecialchars($review->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?>
                <?php if ($review->getUserId() === $currentUserId): ?>
                    <span class="badge badge-mine">Your review</span>
                <?php endif; ?>
            </div>
            <p><?= htmlspecialchars($review->getCommentaire(), ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($review->getPhotoUrl() !== ''): ?>
                <a class="photo" href="<?= htmlspecialchars($review->getPhotoUrl(), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                    <img src="<?= htmlspecialchars($review->getPhotoUrl(), ENT_QUOTES, 'UTF-8') ?>" alt="Photo shared by <?= htmlspecialchars($review->getAuthorUsername(), ENT_QUOTES, 'UTF-8') ?>">
                </a>
            <?php endif; ?>
            <div class="actions">
                <?php if ($review->getUserId() === $currentUserId): ?>
                    <a href="index.php?action=review_edit&amp;review_id=<?= $review->getReviewId() ?>">Edit</a>
                    <form method="POST" action="index.php?action=review_delete" data-confirm="Delete your review?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="review_id" value="<?= $review->getReviewId() ?>">
                        <input type="hidden" name="back" value="reviews&amp;experience_id=<?= (int) $experienceId ?>">
                        <button type="submit" class="link">Delete</button>
                    </form>
                <?php else: ?>
                    <a href="index.php?action=review_report&amp;review_id=<?= $review->getReviewId() ?>">Report</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="switch-link">
        <a href="index.php?action=experiences">Back to experiences</a>
    </div>
</div>
<script src="assets/js/review.js"></script>
<?php
$content = ob_get_clean();
$title = 'Reviews - MyApp';
require __DIR__ . '/layout.php';
