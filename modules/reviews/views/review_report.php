<?php
/**
 * views/review_report.php  (Front Office)
 * Formulaire pour signaler la review d'un autre utilisateur.
 * Expects: $review (ReviewModel), $errors (array), $old (array), $csrfToken (string)
 */
ob_start();
$errors = $errors ?? [];
$old = $old ?? [];
$selectedCategory = (string) ($old['category'] ?? '');
$stars = static fn(int $n): string => str_repeat('★', $n) . str_repeat('☆', 5 - $n);
?>
<style>
    .container textarea {
        width: 100%; padding: 10px 12px; border: 1px solid var(--chrome-border);
        border-radius: 6px; font-size: 14px; font-family: inherit; outline: none; background: #fff;
        resize: vertical; min-height: 80px;
    }
    .quote { background: var(--chrome-bg); border-radius: 6px; padding: 10px 14px; font-size: 14px; }
    .quote .stars { color: #f9ab00; }
    .field-hint { font-size: 12px; color: var(--chrome-text-light); margin-top: 4px; }
</style>

<div class="container">
    <h1>Signaler un avis</h1>

    <div class="quote">
        <div><span class="stars"><?= htmlspecialchars($stars($review->getRating()), ENT_QUOTES, 'UTF-8') ?></span>
            par <strong><?= htmlspecialchars($review->getAuthorUsername(), ENT_QUOTES, 'UTF-8') ?></strong></div>
        <div><?= htmlspecialchars($review->getCommentaire(), ENT_QUOTES, 'UTF-8') ?></div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" style="margin-top:14px">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div id="js-errors" class="alert alert-error" style="display:none" role="alert"></div>

    <form method="POST" action="reviews.php?action=review_report&amp;review_id=<?= $review->getReviewId() ?>"
          data-validate="report" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <label for="category">Catégorie</label>
        <select id="category" name="category" required>
            <option value="">-- Choisir une catégorie --</option>
            <?php foreach (ReviewReportController::CATEGORIES as $value => $label): ?>
                <option value="<?= $value ?>" <?= $selectedCategory === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>

        <label for="reason">Pourquoi signalez-vous cet avis ?</label>
        <textarea id="reason" name="reason" maxlength="255" required><?= htmlspecialchars((string) ($old['reason'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
        <div class="field-hint">10 à 255 caractères. Un administrateur examinera votre signalement.</div>

        <button type="submit">Envoyer le signalement</button>
    </form>

    <div class="switch-link">
        <a href="reviews.php?action=reviews&amp;experience_id=<?= $review->getExperienceId() ?>">Annuler</a>
        &middot; <a href="reviews.php?action=my_reports">Mes signalements</a>
    </div>
</div>
<script src="assets/js/review.js"></script>
<?php
$content = ob_get_clean();
$title = 'Signaler un avis - TuniQuest';
require __DIR__ . '/layout.php';
