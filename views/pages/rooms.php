<?php
// Variables : $resources (liste des ressources - voir RoomsController)
$resources = $resources ?? [];
?>
<!-- bradcam_area_start -->
<div class="bradcam_area breadcam_bg_1">
    <h3>Nos ressources</h3>
</div>
<!-- bradcam_area_end -->

<!-- offers_area_start : liste dynamique des ressources -->
<div class="offers_area padding_top">
    <div class="container">
        <div class="row">
            <div class="col-xl-12">
                <div class="section_title text-center mb-100">
                    <span>Catalogue</span>
                    <h3>Toutes nos ressources</h3>
                </div>
            </div>
        </div>
        <div class="row">
            <?php foreach ($resources as $i => $res): ?>
                <?php $isFree = ($res['status'] ?? '') === 'Disponible'; ?>
                <div class="col-xl-4 col-md-6">
                    <div class="single_offers">
                        <div class="about_thumb">
                            <img src="<?= e($res['image_url'] ?: asset('front/img/offers/' . (($i % 3) + 1) . '.png')) ?>" alt="<?= e($res['name']) ?>">
                        </div>
                        <h3><?= e($res['name']) ?></h3>
                        <p class="tq-meta"><?= e($res['description']) ?></p>
                        <ul>
                            <li><?= e($res['type']) ?></li>
                            <li><?= (int)$res['available_now'] ?>/<?= (int)$res['total_qty'] ?> disponible(s)</li>
                            <li><?= number_format((float)($res['price'] ?? 0), 2) ?> TND / unité</li>
                            <li><?= e($res['status']) ?></li>
                        </ul>
                        <?php if ($isFree): ?>
                            <a href="#test-form" class="book_now popup-with-form" data-resource="<?= (int)$res['id'] ?>">réserver</a>
                        <?php else: ?>
                            <a href="#" class="book_now disabled">indisponible</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($resources)): ?>
                <div class="col-12 text-center"><p>Aucune ressource n'est disponible pour le moment.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<!-- offers_area_end -->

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
