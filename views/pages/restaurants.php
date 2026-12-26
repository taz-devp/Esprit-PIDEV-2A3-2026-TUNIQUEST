<?php // Front : $restaurants, $cities, $city ?>
<div class="bradcam_area breadcam_bg_1">
    <h3>Nos restaurants</h3>
</div>

<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container">
        <form method="get" action="index.php" class="tq-filter">
            <input type="hidden" name="page" value="restaurants">
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label>Ville</label>
                    <select class="form-control" name="city">
                        <option value="">Toutes les villes</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= e($c) ?>" <?= $city === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md-2">
                    <label class="d-block">&nbsp;</label>
                    <button type="submit" class="tq-filter-btn">Filtrer</button>
                </div>
            </div>
        </form>
        <div class="row">
            <?php foreach ($restaurants as $i => $h): ?>
                <div class="col-xl-4 col-md-6 mb-5">
                    <div class="single_offers">
                        <div class="about_thumb">
                            <img src="<?= e($h['image_url'] ?: asset('front/img/offers/' . (($i % 3) + 1) . '.png')) ?>" alt="<?= e($h['name']) ?>">
                        </div>
                        <h3><?= e($h['name']) ?></h3>
                        <p class="tq-meta"><?= e($h['city']) ?><?= $h['cuisine'] !== '' ? ' · ' . e($h['cuisine']) : '' ?></p>
                        <ul>
                            <li><?= (int)$h['rooms'] ?> type(s) de table</li>
                            <?php if ($h['price_from'] !== null): ?>
                                <li>à partir de <?= number_format((float)$h['price_from'], 2) ?> TND</li>
                            <?php endif; ?>
                        </ul>
                        <a href="index.php?page=restaurant&amp;id=<?= (int)$h['id'] ?>" class="book_now">voir le restaurant</a>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($restaurants)): ?>
                <div class="col-12 text-center"><p>Aucun restaurant pour le moment.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
