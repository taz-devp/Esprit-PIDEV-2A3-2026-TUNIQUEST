<?php
/**
 * views/partials/review_actions.php
 * Barre d'actions des reviews d'une expérience : "All reviews (N)"  +  bouton "Write a review".
 * A inclure dans la page de détail d'une expérience (module Marketplace) :
 *     $experienceId = 12; $reviewCount = 34; require __DIR__ . '/partials/review_actions.php';
 * Expects: $experienceId (int), $reviewCount (int)
 * Optional: $myReviewId (int) -> le bouton devient "Edit my review"
 */
$experienceId = (int) ($experienceId ?? 0);
$reviewCount  = (int) ($reviewCount ?? 0);
$myReviewId   = (int) ($myReviewId ?? 0);
?>
<style>
    .review-actions { display: flex; align-items: center; justify-content: flex-end; gap: 22px; flex-wrap: wrap; }
    .fo-page .review-actions a.ra-link { color: var(--chrome-text); font-weight: 600; font-size: 14px; text-decoration: underline; }
    .fo-page .review-actions a.ra-link:hover { color: var(--chrome-blue); }
    .fo-page .review-actions a.ra-btn {
        display: inline-flex; align-items: center; gap: 8px; background: var(--chrome-blue); color: #fff;
        font-weight: 700; font-size: 14px; padding: 10px 22px; border-radius: 999px; text-decoration: none; white-space: nowrap;
    }
    .fo-page .review-actions a.ra-btn:hover { background: var(--chrome-blue-dark); color: #fff; }
</style>
<div class="review-actions">
    <a class="ra-link" href="reviews.php?action=reviews&amp;experience_id=<?= $experienceId ?>">Tous les avis (<?= $reviewCount ?>)</a>
    <?php if ($myReviewId > 0): ?>
        <a class="ra-btn" href="reviews.php?action=review_edit&amp;review_id=<?= $myReviewId ?>">&#9998; Modifier mon avis</a>
    <?php else: ?>
        <a class="ra-btn" href="reviews.php?action=review_write&amp;experience_id=<?= $experienceId ?>">&#9998; Donner mon avis</a>
    <?php endif; ?>
</div>
