<?php
/**
 * views/partials/pagination.php
 * Pagination réutilisable (Front Office et Back Office). Conserve les filtres de l'URL.
 * Expects: $action (string, ex. 'reviews'), $page (int), $pages (int), $baseParams (array de filtres/paramètres à conserver)
 * Les valeurs sont toutes échappées avec http_build_query + htmlspecialchars.
 */
if ($pages > 1):
    $link = static function (int $n) use ($action, $baseParams): string {
        $params = ['action' => $action] + $baseParams;
        if ($n > 1) {
            $params['page'] = $n;
        }
        return htmlspecialchars('reviews.php?' . http_build_query($params), ENT_QUOTES, 'UTF-8');
    };
?>
<nav class="pager" aria-label="Pagination">
    <?php if ($page > 1): ?><a href="<?= $link($page - 1) ?>">&laquo; Précédent</a><?php endif; ?>
    <?php for ($n = 1; $n <= $pages; $n++): ?>
        <?php if ($n === $page): ?>
            <span class="current" aria-current="page"><?= $n ?></span>
        <?php else: ?>
            <a href="<?= $link($n) ?>"><?= $n ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $pages): ?><a href="<?= $link($page + 1) ?>">Suivant &raquo;</a><?php endif; ?>
</nav>
<?php endif; ?>
