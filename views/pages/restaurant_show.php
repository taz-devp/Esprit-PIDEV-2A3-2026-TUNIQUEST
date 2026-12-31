<?php // Front : $restaurant, $rooms ?>
<div class="bradcam_area breadcam_bg_1">
    <h3><?= e($restaurant['name']) ?></h3>
</div>

<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container">
        <?= tq_img($restaurant['image_url'], 'Restaurant ' . $restaurant['name'] . ' ' . $restaurant['cuisine'], (int)$restaurant['id'], 'table1', 'class="tq-hero"') ?>
        <p>
            <strong><?= e($restaurant['city']) ?></strong><?= $restaurant['cuisine'] !== '' ? ' · ' . e($restaurant['cuisine']) : '' ?>
            <?php if ($restaurant['address']): ?><br><?= e($restaurant['address']) ?><?php endif; ?>
            <?php if ($restaurant['phone']): ?><br><?= e($restaurant['phone']) ?><?php endif; ?>
            <?php if ($restaurant['website']): ?><br><a href="<?= e($restaurant['website']) ?>" target="_blank" rel="noopener noreferrer">Site officiel</a><?php endif; ?>
        </p>
        <p><?= nl2br(e($restaurant['description'])) ?></p>
        <h4 class="mt-5 mb-4">Tables</h4>
        <div class="row">
            <?php foreach ($rooms as $res): ?>
                <div class="col-xl-4 col-md-6 mb-5">
                    <div class="single_offers<?= $res['soon'] ? ' tq-soldout' : '' ?>">
                        <?php if ($res['soon']): ?><div class="tq-soon">Bientôt disponible</div><?php endif; ?>
                        <div class="about_thumb"><?= tq_img($res['image_url'], $res['name'] . ' ' . $res['type'], (int)$res['id']) ?></div>
                        <h3><?= e($res['name']) ?></h3>
                        <p class="tq-meta"><?= e($res['description']) ?></p>
                        <ul>
                            <li><?= (int)$res['available_now'] <= 0 ? 'Complet aujourd’hui, libre à d’autres dates' : 'Disponible' ?></li>
                            <li>Réservation gratuite</li>
                        </ul>
                        <?php if ($res['soon']): ?>
                            <a href="#" class="book_now disabled">bientôt disponible</a>
                        <?php elseif ($res['status'] === 'Disponible'): ?>
                            <a href="#test-form" class="book_now popup-with-form" data-resource="<?= (int)$res['id'] ?>">réserver</a>
                        <?php else: ?>
                            <a href="#" class="book_now disabled">indisponible</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($rooms)): ?>
                <div class="col-12"><p>Aucune table disponible pour le moment.</p></div>
            <?php endif; ?>
        </div>
        <p><a href="index.php?page=restaurants">← Tous les restaurants</a></p>
    </div>
</div>

<?php require_once TQ_ROOT . '/core/reviews_block.php'; tq_reviews_block((int) $restaurant['id'] * 10 + 4); ?>
