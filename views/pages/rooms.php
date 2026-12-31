<?php // $items, $filters, $cities, $cuisines, $categories — voir RoomsController ?>
<div class="bradcam_area breadcam_bg_1"><h3>Nos ressources</h3></div>
<div class="offers_area padding_top">
    <div class="container">
        <div class="section_title text-center mb-50"><span>Catalogue</span><h3>Hôtels, restaurants et équipements</h3></div>
        <form method="get" action="index.php" class="tq-filter">
            <input type="hidden" name="page" value="rooms">
            <div class="form-row">
                <div class="form-group col-lg-3 col-md-6"><label for="f-q">Recherche</label>
                    <input class="form-control" id="f-q" type="search" name="q" maxlength="100" placeholder="nom, ville, cuisine..." value="<?= e($filters['q']) ?>"></div>
                <div class="form-group col-lg-3 col-md-6"><label>Catégorie</label>
                    <select class="form-control" name="category"><option value="">Toutes</option>
                        <?php foreach ($categories as $k => $label): ?><option value="<?= e($k) ?>" <?= $filters['category'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="form-group col-lg-3 col-md-6"><label>Ville</label>
                    <select class="form-control" name="city"><option value="">Toutes</option>
                        <?php foreach ($cities as $c): ?><option <?= $filters['city'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="form-group col-lg-3 col-md-6"><label>Cuisine (restaurants)</label>
                    <select class="form-control" name="cuisine"><option value="">Toutes</option>
                        <?php foreach ($cuisines as $c): ?><option <?= $filters['cuisine'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="form-group col-lg-3 col-md-6"><label>Étoiles (hôtels)</label>
                    <select class="form-control" name="stars"><option value="">Toutes</option>
                        <?php foreach ([3, 4, 5] as $n): ?><option value="<?= $n ?>" <?= $filters['stars'] === $n ? 'selected' : '' ?>><?= $n ?> étoiles et plus</option><?php endforeach; ?>
                    </select></div>
                <div class="form-group col-lg-3 col-md-6"><label for="f-price">Prix max (TND)</label>
                    <input class="form-control" id="f-price" type="number" name="max_price" min="0" step="1" value="<?= e($filters['max_price'] === null ? '' : (string)$filters['max_price']) ?>"></div>
                <div class="form-group col-lg-3 col-md-6"><label class="d-block">Disponibilité (guides, équipements)</label>
                    <label class="tq-check"><input type="checkbox" name="available" value="1" <?= $filters['available'] ? 'checked' : '' ?>> Dispo maintenant</label></div>
                <div class="form-group col-lg-3 col-md-6"><label class="d-block">&nbsp;</label><button type="submit" class="tq-filter-btn">Filtrer</button></div>
            </div>
            <p class="small text-muted mb-4"><?= count($items) ?> résultat(s) · <a href="index.php?page=rooms">Réinitialiser</a></p>
        </form>
        <div class="row">
            <?php foreach ($items as $i => $it): ?>
                <div class="col-xl-4 col-md-6 mb-5">
                    <div class="single_offers<?= !empty($it['soon']) ? ' tq-soldout' : '' ?>">
                        <div class="about_thumb"><?= tq_img($it['image'], $it['name'] . ' ' . ($it['category'] === 'restaurant' ? $it['cuisine'] : '') . ' ' . (['hotel' => 'Hôtel', 'restaurant' => 'Restaurant'][$it['category']] ?? ''), (int)$it['id']) ?></div>
                        <h3><?= e($it['name']) ?></h3>
                        <p class="tq-meta"><?= e($it['text']) ?></p>
                        <ul>
                            <li><?= e($categories[$it['category']]) ?><?= $it['city'] !== '' ? ' · ' . e($it['city']) : '' ?></li>
                            <?php if ($it['stars']): ?><li><?= str_repeat('★', $it['stars']) ?></li><?php endif; ?>
                            <?php if ($it['cuisine'] !== ''): ?><li><?= e($it['cuisine']) ?></li><?php endif; ?>
                            <li><?= $it['category'] === 'restaurant' ? 'Réservation gratuite' : ($it['price'] === null ? 'Pas de chambre en ligne' : ($it['category'] === 'hotel' ? 'À partir de ' : '') . money((float)$it['price'])) ?></li>
                        </ul>
                        <?php if ($it['url'] !== ''): ?>
                            <a href="<?= e($it['url']) ?>" class="book_now">voir et réserver</a>
                        <?php elseif (!empty($it['soon'])): ?>
                            <a href="#" class="book_now disabled">bientôt disponible</a>
                        <?php elseif ($it['bookable']): ?>
                            <a href="#test-form" class="book_now popup-with-form" data-resource="<?= (int)$it['id'] ?>">réserver</a>
                        <?php else: ?>
                            <a href="#" class="book_now disabled">indisponible</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$items): ?><div class="col-12 text-center"><p>Aucun résultat pour ces critères.</p></div><?php endif; ?>
        </div>
    </div>
</div>

<!-- forQuery_start -->
<div class="forQuery">
    <div class="container">
        <div class="row">
            <div class="col-xl-10 offset-xl-1 col-md-12">
                <div class="Query_border">
                    <div class="row align-items-center justify-content-center">
                        <div class="col-xl-6 col-md-6">
                            <div class="Query_text">
                                    <p>Une question ou une réservation ?</p>
                            </div>
                        </div>
                        <div class="col-xl-6 col-md-6">
                            <div class="phone_num">
                                    <a href="tel:+21622556615" class="mobile_no">+216 22556615</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- forQuery_end-->

<!-- instragram_area_start -->
<div class="instragram_area">
    <div class="single_instagram">
        <img src="<?= asset('front/img/instragram/1.png') ?>" alt="">
        <div class="ovrelay">
            <a href="#">
                <i class="fa fa-instagram"></i>
            </a>
        </div>
    </div>
    <div class="single_instagram">
        <img src="<?= asset('front/img/instragram/2.png') ?>" alt="">
        <div class="ovrelay">
            <a href="#">
                <i class="fa fa-instagram"></i>
            </a>
        </div>
    </div>
    <div class="single_instagram">
        <img src="<?= asset('front/img/instragram/3.png') ?>" alt="">
        <div class="ovrelay">
            <a href="#">
                <i class="fa fa-instagram"></i>
            </a>
        </div>
    </div>
    <div class="single_instagram">
        <img src="<?= asset('front/img/instragram/4.png') ?>" alt="">
        <div class="ovrelay">
            <a href="#">
                <i class="fa fa-instagram"></i>
            </a>
        </div>
    </div>
    <div class="single_instagram">
        <img src="<?= asset('front/img/instragram/5.png') ?>" alt="">
        <div class="ovrelay">
            <a href="#">
                <i class="fa fa-instagram"></i>
            </a>
        </div>
    </div>
</div>
<!-- instragram_area_end -->
