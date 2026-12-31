<?php
/**
 * views/review_edit.php  (Front Office)
 * Modification de SA review.
 * Expects: $review (ReviewModel), $errors (array), $old (array), $csrfToken (string)
 */
ob_start();
$errors = $errors ?? [];
$old = $old ?? [];
$stars = static fn(int $n): string => str_repeat('★', $n) . str_repeat('☆', 5 - $n);
$currentRating = (int) ($old['rating'] ?? $review->getRating());
$currentComment = (string) ($old['commentaire'] ?? $review->getCommentaire());
?>
<style>
    .container select, .container textarea {
        width: 100%; padding: 10px 12px; border: 1px solid var(--chrome-border);
        border-radius: 6px; font-size: 14px; font-family: inherit; outline: none; background: #fff;
    }
    .container textarea { resize: vertical; min-height: 90px; }
    .field-hint { font-size: 12px; color: var(--chrome-text-light); margin-top: 4px; }
</style>

<div class="container">
    <h1>Modifier mon avis</h1>
    <p class="field-hint">Élément : <strong><?= htmlspecialchars($review->getExperienceLabel(), ENT_QUOTES, 'UTF-8') ?></strong></p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div id="js-errors" class="alert alert-error" style="display:none" role="alert"></div>

    <form method="POST" enctype="multipart/form-data" action="reviews.php?action=review_edit&amp;review_id=<?= $review->getReviewId() ?>"
          data-validate="review" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <label>Votre note</label>
        <?php $currentRating = $currentRating; require __DIR__ . '/partials/star_picker.php'; ?>

        <label for="commentaire">Commentaire</label>
        <textarea id="commentaire" name="commentaire" maxlength="500" required><?= htmlspecialchars($currentComment, ENT_QUOTES, 'UTF-8') ?></textarea>
        <div class="field-hint">10 à 500 caractères.</div>

        <?php $currentPhotoUrl = $review->getPhotoUrl(); require __DIR__ . '/partials/photo_field.php'; ?>

        <button type="submit">Enregistrer</button>
    </form>

    <div class="switch-link">
        <a href="reviews.php?action=reviews&amp;experience_id=<?= $review->getExperienceId() ?>">Annuler</a>
    </div>
</div>
<script src="assets/js/review.js"></script>
<?php
$content = ob_get_clean();
$title = 'Modifier mon avis - TuniQuest';
require __DIR__ . '/layout.php';
