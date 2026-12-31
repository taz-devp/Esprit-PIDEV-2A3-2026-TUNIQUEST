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
$filters = $filters ?? ['rating' => 0, 'photo' => false, 'q' => '', 'sort' => 'recent'];
$filteredTotal = $filteredTotal ?? $reviewCount;
$page = $page ?? 1;
$pages = $pages ?? 1;
$distribution = $distribution ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
// Paramètres à conserver dans les liens (filtres actifs)
$keep = ['experience_id' => $experienceId];
if ($filters['q'] !== '')        { $keep['q'] = $filters['q']; }
if ($filters['rating'] > 0)      { $keep['rating'] = $filters['rating']; }
if ($filters['photo'])           { $keep['photo'] = 1; }
if ($filters['sort'] !== 'recent') { $keep['sort'] = $filters['sort']; }
$isFiltered = $filters['q'] !== '' || $filters['rating'] > 0 || $filters['photo'] || $filters['sort'] !== 'recent';
$starLink = static function (int $n) use ($keep): string {
    $params = ['action' => 'reviews'] + array_diff_key($keep, ['rating' => 1]);
    if (($keep['rating'] ?? 0) !== $n) { $params['rating'] = $n; }   // un 2e clic retire le filtre
    return htmlspecialchars('reviews.php?' . http_build_query($params) . '#all-reviews', ENT_QUOTES, 'UTF-8');
};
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
    .dist { margin: 14px 0 18px; max-width: 420px; }
    .dist a { display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--chrome-text-light); text-decoration: none; padding: 2px 0; }
    .dist a:hover .bar span { background: #e09a00; }
    .dist a.on { font-weight: 700; color: var(--chrome-text); }
    .dist .lbl { width: 28px; white-space: nowrap; }
    .dist .bar { flex: 1; height: 10px; background: #eceff1; border-radius: 6px; overflow: hidden; }
    .dist .bar span { display: block; height: 100%; background: #f9ab00; }
    .dist .cnt { width: 64px; text-align: right; white-space: nowrap; }
    .filter-bar { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin: 14px 0 6px; padding: 12px; background: var(--chrome-bg); border-radius: 8px; }
    .filter-bar label { display: block; font-size: 12px; color: var(--chrome-text-light); margin: 0 0 3px; }
    .filter-bar input[type=text], .filter-bar select { padding: 8px 10px; border: 1px solid var(--chrome-border); border-radius: 6px; font-size: 13px; background: #fff; height: auto; }
    .filter-bar .check { display: flex; align-items: center; gap: 6px; padding-bottom: 8px; }
    .filter-bar .check label { margin: 0; font-size: 13px; }
    .filter-bar button, .filter-bar a.reset { width: auto; margin: 0; padding: 8px 16px; font-size: 13px; }
    .filter-bar a.reset { color: var(--chrome-text-light); text-decoration: none; }
    .pager { display: flex; gap: 6px; flex-wrap: wrap; justify-content: center; margin: 22px 0 6px; font-size: 13px; }
    .pager a, .pager span { padding: 6px 12px; border: 1px solid var(--chrome-border); border-radius: 6px; text-decoration: none; color: var(--chrome-blue); background: #fff; }
    .pager span.current { background: var(--chrome-blue); border-color: var(--chrome-blue); color: #fff; font-weight: 700; }
</style>

<div class="container wide">
    <div class="head-row">
        <div>
            <h1>Avis : <?= htmlspecialchars($experienceLabel, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="summary">
                <?php if ($reviewCount > 0): ?>
                    <span class="stars" style="color:#f9ab00"><?= $stars((int) round($summary['average'])) ?></span>
                    <?= htmlspecialchars((string) $summary['average'], ENT_QUOTES, 'UTF-8') ?>/5
                    (<?= $reviewCount ?> avis)
                <?php else: ?>
                    Aucun avis pour le moment. Soyez le premier à partager votre expérience !
                <?php endif; ?>
            </p>
        </div>
        <?php require __DIR__ . '/partials/review_actions.php'; ?>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($reviewCount > 0): ?>
        <!-- Répartition des notes : clic sur une ligne = filtre par note -->
        <div class="dist" aria-label="Répartition des notes">
            <?php foreach ($distribution as $n => $count): $pct = $reviewCount > 0 ? (int) round($count * 100 / $reviewCount) : 0; ?>
                <a href="<?= $starLink((int) $n) ?>" class="<?= $filters['rating'] === $n ? 'on' : '' ?>"
                   title="Voir seulement les avis <?= (int) $n ?> étoile(s)">
                    <span class="lbl"><?= (int) $n ?> ★</span>
                    <span class="bar"><span style="width: <?= $pct ?>%"></span></span>
                    <span class="cnt"><?= (int) $count ?> (<?= $pct ?>%)</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="GET" action="reviews.php" class="filter-bar">
        <input type="hidden" name="action" value="reviews">
        <input type="hidden" name="experience_id" value="<?= (int) $experienceId ?>">
        <div>
            <label for="q">Rechercher</label>
            <input type="text" id="q" name="q" maxlength="60" placeholder="mot ou auteur"
                   value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div>
            <label for="rating">Note</label>
            <select id="rating" name="rating">
                <option value="">Tous</option>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>" <?= $filters['rating'] === $i ? 'selected' : '' ?>><?= $i ?> étoile<?= $i > 1 ? 's' : '' ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label for="sort">Trier par</label>
            <select id="sort" name="sort">
                <?php foreach (['recent' => 'Plus récents', 'oldest' => 'Plus anciens', 'best' => 'Mieux notés', 'worst' => 'Moins bien notés'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="check">
            <input type="checkbox" id="photo" name="photo" value="1" <?= $filters['photo'] ? 'checked' : '' ?>>
            <label for="photo">Avec photo</label>
        </div>
        <button type="submit">Appliquer</button>
        <?php if ($isFiltered): ?>
            <a class="reset" href="reviews.php?action=reviews&amp;experience_id=<?= (int) $experienceId ?>#all-reviews">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <h2 id="all-reviews" style="font-size:16px; margin-top:20px">
        <?= $isFiltered ? 'Résultats' : 'Tous les avis' ?> (<?= (int) $filteredTotal ?><?= $isFiltered ? ' sur ' . $reviewCount : '' ?>)
    </h2>
    <?php if (empty($reviews)): ?>
        <p class="summary"><?= $isFiltered ? 'Aucun avis ne correspond à vos filtres.' : 'Rien à afficher.' ?></p>
    <?php endif; ?>

    <?php foreach ($reviews as $review): /** @var ReviewModel $review */ ?>
        <div class="review">
            <div class="meta">
                <span class="stars"><?= htmlspecialchars($stars($review->getRating()), ENT_QUOTES, 'UTF-8') ?></span>
                par <strong><?= htmlspecialchars($review->getAuthorUsername(), ENT_QUOTES, 'UTF-8') ?></strong>
                le <?= htmlspecialchars($review->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?>
                <?php if ($review->getUserId() === $currentUserId): ?>
                    <span class="badge badge-mine">Votre avis</span>
                <?php endif; ?>
            </div>
            <p><?= htmlspecialchars($review->getCommentaire(), ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($review->getPhotoUrl() !== ''): ?>
                <a class="photo" href="<?= htmlspecialchars($review->getPhotoUrl(), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                    <img src="<?= htmlspecialchars($review->getPhotoUrl(), ENT_QUOTES, 'UTF-8') ?>" alt="Photo partagée par <?= htmlspecialchars($review->getAuthorUsername(), ENT_QUOTES, 'UTF-8') ?>">
                </a>
            <?php endif; ?>
            <div class="actions">
                <?php if ($review->getUserId() === $currentUserId): ?>
                    <a href="reviews.php?action=review_edit&amp;review_id=<?= $review->getReviewId() ?>">Modifier</a>
                    <form method="POST" action="reviews.php?action=review_delete" data-confirm="Supprimer votre avis ?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="review_id" value="<?= $review->getReviewId() ?>">
                        <input type="hidden" name="back" value="reviews&amp;experience_id=<?= (int) $experienceId ?>">
                        <button type="submit" class="link">Supprimer</button>
                    </form>
                <?php else: ?>
                    <a href="reviews.php?action=review_report&amp;review_id=<?= $review->getReviewId() ?>">Signaler</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php $action = 'reviews'; $baseParams = array_diff_key($keep, ['page' => 1]); require __DIR__ . '/partials/pagination.php'; ?>

    <div class="switch-link">
        <a href="reviews.php?action=experiences">Retour aux éléments</a>
    </div>
</div>
<script src="assets/js/review.js"></script>
<?php
$content = ob_get_clean();
$title = 'Avis - TuniQuest';
require __DIR__ . '/layout.php';
