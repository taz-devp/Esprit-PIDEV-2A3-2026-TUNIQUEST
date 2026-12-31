<?php // Front : $hotel, $rooms ?>
<div class="bradcam_area breadcam_bg_1">
    <h3><?= e($hotel['name']) ?></h3>
</div>

<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container">
        <p>
            <strong><?= e($hotel['city']) ?></strong><?= $hotel['stars'] ? ' · ' . str_repeat('★', (int)$hotel['stars']) : '' ?>
            <?php if ($hotel['address']): ?><br><?= e($hotel['address']) ?><?php endif; ?>
            <?php if ($hotel['phone']): ?><br><?= e($hotel['phone']) ?><?php endif; ?>
            <?php if ($hotel['website']): ?><br><a href="<?= e($hotel['website']) ?>" target="_blank" rel="noopener noreferrer">Site officiel</a><?php endif; ?>
        </p>
        <p><?= nl2br(e($hotel['description'])) ?></p>
        <h4 class="mt-5 mb-4">Chambres</h4>
        <div class="row">
            <?php foreach ($rooms as $res): ?>
                <div class="col-xl-4 col-md-6 mb-5">
                    <div class="single_offers<?= $res['soon'] ? ' tq-soldout' : '' ?>">
                        <?php if ($res['soon']): ?><div class="tq-soon">Available soon</div><?php endif; ?>
                        <h3><?= e($res['name']) ?></h3>
                        <p class="tq-meta"><?= e($res['description']) ?></p>
                        <ul>
                            <li><?= money((float)$res['price']) ?> / unité</li>
                        </ul>
                        <?php if ($res['soon']): ?>
                            <a href="#" class="book_now disabled">available soon</a>
                        <?php elseif ($res['status'] === 'Disponible'): ?>
                            <a href="#test-form" class="book_now popup-with-form" data-resource="<?= (int)$res['id'] ?>">réserver</a>
                        <?php else: ?>
                            <a href="#" class="book_now disabled">indisponible</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($rooms)): ?>
                <div class="col-12"><p>Aucune chambre disponible pour le moment.</p></div>
            <?php endif; ?>
        </div>
        <p><a href="index.php?page=hotels">← Tous les hôtels</a></p>
    </div>
</div>
