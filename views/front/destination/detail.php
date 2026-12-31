<?php
$pageTitle = $destination['nom'];
$front = BASE_URL . 'assets/front/montana-master/public/assets/';
require __DIR__ . '/../../layouts/front_header.php';
?>

<div class="container" style="padding-top:80px; padding-bottom:80px;">

    <a href="index.php#destinations">&larr; Retour aux destinations</a>

    <div class="row mt-4">
        <div class="col-md-8">
            <h2><?= htmlspecialchars($destination['nom']) ?>, <?= htmlspecialchars($destination['pays']) ?></h2>
            <p><?= nl2br(htmlspecialchars($destination['description'])) ?></p>
        </div>
        <div class="col-md-4">
            <p>Prix moyen</p>
            <h3><?= $destination['prix_moyen'] ?> DT</h3>
        </div>
    </div>

    <hr class="my-5">

    <h3 class="mb-4">Points d'intérêt (<?= count($points) ?>)</h3>

    <?php if (empty($points)): ?>
        <p>Aucun point d'intérêt pour cette destination pour le moment.</p>
    <?php else: ?>
    <div class="row">
        <?php foreach ($points as $p): ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <span class="badge badge-info"><?= htmlspecialchars($p['type']) ?></span>
                    <h5 class="mt-2"><?= htmlspecialchars($p['nom']) ?></h5>
                    <?php if (!empty($p['description'])): ?>
                        <p><?= htmlspecialchars($p['description']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($p['adresse'])): ?>
                        <p><small><i class="fa fa-map-marker"></i> <?= htmlspecialchars($p['adresse']) ?></small></p>
                    <?php endif; ?>
                    <strong><?= $p['prix_entree'] > 0 ? $p['prix_entree'] . ' DT' : 'Gratuit' ?></strong>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<?php require __DIR__ . '/../../layouts/front_footer.php'; ?>