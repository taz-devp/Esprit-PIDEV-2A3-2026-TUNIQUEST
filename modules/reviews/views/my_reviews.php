<?php
/**
 * views/my_reviews.php  (Front Office)
 * Liste des reviews de l'utilisateur connecté (JOIN experiences).
 * Expects: $myReviews (ReviewModel[]), $flash (string|null), $errors (array), $csrfToken (string)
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
    .thumb { display: block; margin-top: 6px; width: 70px; height: 52px; object-fit: cover; border-radius: 6px; border: 1px solid var(--chrome-border); }
    .badge-hidden { background: #fef3c7; color: #92400e; }
    .badge-visible { background: #e6f4ea; color: var(--chrome-green); }
</style>

<div class="container wide">
    <h1>Mes avis</h1>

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

    <?php if (empty($myReviews)): ?>
        <p>Vous n’avez pas encore donné d’avis. <a href="reviews.php?action=experiences">Voir les éléments à noter</a></p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Élément</th><th>Note</th><th>Commentaire</th><th>Statut</th><th>Date</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($myReviews as $review): /** @var ReviewModel $review */ ?>
                <tr>
                    <td>
                        <a href="reviews.php?action=reviews&amp;experience_id=<?= $review->getExperienceId() ?>">
                            <?= htmlspecialchars($review->getExperienceLabel(), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </td>
                    <td style="color:#f9ab00"><?= htmlspecialchars($stars($review->getRating()), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?= htmlspecialchars($review->getCommentaire(), ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($review->getPhotoUrl() !== ''): ?>
                            <a href="<?= htmlspecialchars($review->getPhotoUrl(), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"><img class="thumb" src="<?= htmlspecialchars($review->getPhotoUrl(), ENT_QUOTES, 'UTF-8') ?>" alt="Review photo"></a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-<?= $review->getStatus() === 'hidden' ? 'hidden' : 'visible' ?>">
                            <?= $review->getStatus() === 'hidden' ? 'Masqué par un modérateur' : 'Visible' ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($review->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <div class="actions">
                            <?php if ($review->getStatus() === 'visible'): ?>
                                <a href="reviews.php?action=review_edit&amp;review_id=<?= $review->getReviewId() ?>">Modifier</a>
                            <?php endif; ?>
                            <form method="POST" action="reviews.php?action=review_delete" data-confirm="Supprimer cet avis ?">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="review_id" value="<?= $review->getReviewId() ?>">
                                <input type="hidden" name="back" value="my_reviews">
                                <button type="submit" class="link">Supprimer</button>
                            </form>
                        </div>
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
$title = 'Mes avis - TuniQuest';
require __DIR__ . '/layout.php';
