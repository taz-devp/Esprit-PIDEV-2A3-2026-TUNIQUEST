<?php
$pageTitle = 'Nos destinations';
$front = BASE_URL . 'assets/front/montana-master/public/assets/';
require __DIR__ . '/../../layouts/front_header.php';
?>

<div class="container" id="destinations" style="padding-top:80px; padding-bottom:80px;">
    <div class="row">
        <?php foreach ($destinations as $d): ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100">

                <?php
                $img = trim($d['image'] ?? '');
                if ($img === '') {
                    $src = $front . 'img/offers/1.png';
                } elseif (preg_match('#^https?://#', $img)) {
                    $src = $img;
                } else {
                    $src = BASE_URL . ltrim($img, '/');
                }
                ?>
                <img src="<?= htmlspecialchars($src) ?>" class="card-img-top" alt=""
                     style="height:220px; object-fit:cover; background:#eee; min-height:220px;">


                <div class="card-body">
                    <h5><?= htmlspecialchars($d['nom']) ?>, <?= htmlspecialchars($d['pays']) ?></h5>
                    <p><?= htmlspecialchars(mb_substr($d['description'], 0, 100)) ?>...</p>
                    <strong><?= $d['prix_moyen'] ?> DT</strong>
                    <?php if ($d['nb_points'] > 5): ?>
                        <span class="badge badge-success">Populaire</span>
                    <?php endif; ?>
                    <p><small><?= $d['nb_points'] ?> point(s) d'intérêt</small></p>
                    <p class="mt-3 mb-0">
                        <a href="index.php?action=detail_destination&id=<?= $d['id'] ?>"
                           class="boxed-btn3">Voir les détails</a>
                    </p>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require __DIR__ . '/../../layouts/front_footer.php'; ?>