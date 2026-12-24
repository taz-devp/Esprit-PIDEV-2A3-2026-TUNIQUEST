<?php
/**
 * views/review_write.php  (Front Office)  =  "Write a review"
 * Champs : étoiles (1 à 5), texte de la review, photo de l'expérience (facultative).
 * Expects: $experienceId (int), $experienceLabel (string), $myReview (ReviewModel|null),
 *          $errors (array), $old (array), $csrfToken (string)
 */
ob_start();
$errors = $errors ?? [];
$old = $old ?? [];
$currentRating = (int) ($old['rating'] ?? 0);
?>
<style>
    .container textarea {
        width: 100%; padding: 10px 12px; border: 1px solid var(--chrome-border);
        border-radius: 6px; font-size: 14px; font-family: inherit; outline: none; background: #fff;
        resize: vertical; min-height: 120px;
    }
    .container textarea:focus { border-color: var(--chrome-blue); }
    .field-hint { font-size: 12px; color: var(--chrome-text-light); margin-top: 4px; }
</style>

<div class="container">
    <h1>Write a review</h1>
    <p class="field-hint">Experience: <strong><?= htmlspecialchars($experienceLabel, ENT_QUOTES, 'UTF-8') ?></strong></p>

    <?php if ($myReview !== null): ?>
        <div class="alert alert-success">You already reviewed this experience.
            <a href="index.php?action=review_edit&amp;review_id=<?= $myReview->getReviewId() ?>">Edit my review</a>
        </div>
    <?php else: ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div id="js-errors" class="alert alert-error" style="display:none" role="alert"></div>

        <form method="POST" enctype="multipart/form-data"
              action="index.php?action=review_write&amp;experience_id=<?= (int) $experienceId ?>"
              data-validate="review" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <label>Your rating</label>
            <?php require __DIR__ . '/partials/star_picker.php'; ?>

            <label for="commentaire">Write my review</label>
            <textarea id="commentaire" name="commentaire" maxlength="500" required
                      placeholder="Tell others what you liked (10 to 500 characters)"><?= htmlspecialchars((string) ($old['commentaire'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            <div class="field-hint">10 to 500 characters.</div>

            <?php require __DIR__ . '/partials/photo_field.php'; ?>

            <button type="submit">Publish review</button>
        </form>
    <?php endif; ?>

    <div class="switch-link">
        <a href="index.php?action=reviews&amp;experience_id=<?= (int) $experienceId ?>">Cancel</a>
    </div>
</div>
<script src="assets/js/review.js"></script>
<?php
$content = ob_get_clean();
$title = 'Write a review - TuniQuest';
require __DIR__ . '/layout.php';
