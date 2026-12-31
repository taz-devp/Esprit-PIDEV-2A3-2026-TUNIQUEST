<div class="bradcam_area breadcam_bg"><h3>Crédits photos</h3></div>
<div class="container tq-credits">
    <p>Photos publiées sur Wikimedia Commons sous licence libre, recadrées pour le site. Merci à leurs auteurs.</p>
    <ul>
        <?php foreach ($photos as [$file, $subject, $title, $author, $licence]): ?>
            <li>
                <img src="<?= e(tq_photo($file)) ?>" alt="" loading="lazy">
                <div>
                    <strong><?= e($subject) ?></strong>
                    <span><?= e($author) ?> &middot; <?= e($licence) ?></span>
                    <a href="https://commons.wikimedia.org/wiki/File:<?= e(rawurlencode(str_replace(' ', '_', $title))) ?>" target="_blank" rel="noopener">Voir la photo d’origine</a>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
