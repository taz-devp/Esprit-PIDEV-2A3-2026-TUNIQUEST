<div class="container">

    <a href="destinations.php">&larr; Retour aux destinations</a>

    <?= tq_img($destination['image'] ?? '', $destination['nom'], (int) $destination['id'], 'medina', 'class="tq-hero mt-4"') ?>
    <div class="row">
        <div class="col-md-8">
            <h2><?= htmlspecialchars($destination['nom']) ?>, <?= htmlspecialchars($destination['pays']) ?></h2>
            <p><?= nl2br(htmlspecialchars($destination['description'])) ?></p>
        </div>
        <div class="col-md-4">
            <p>Prix moyen</p>
            <h3><?= e(money($destination['prix_moyen'])) ?></h3>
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
                <?= tq_img('', $p['nom'] . ' ' . $p['type'], (int) $p['id'], 'guide', 'class="card-img-top" style="height:180px;object-fit:cover"') ?>
                <div class="card-body">
                    <span class="badge badge-info"><?= htmlspecialchars($p['type']) ?></span>
                    <h5 class="mt-2"><?= htmlspecialchars($p['nom']) ?></h5>
                    <?php if (!empty($p['description'])): ?>
                        <p><?= htmlspecialchars($p['description']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($p['adresse'])): ?>
                        <p><small><i class="fa fa-map-marker"></i> <?= htmlspecialchars($p['adresse']) ?></small></p>
                    <?php endif; ?>
                    <strong><?= e(money($p['prix_entree'])) ?></strong>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

