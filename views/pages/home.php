<?php
// Variables : $resources (liste des ressources - voir HomeController)
$resources = $resources ?? [];
?>
<!-- slider_area_start -->
<div class="slider_area">
    <div class="slider_active owl-carousel">
        <div class="single_slider d-flex align-items-center justify-content-center slider_bg_1">
            <div class="container">
                <div class="row">
                    <div class="col-xl-12">
                        <div class="slider_text text-center">
                            <h3>TUNIQUEST</h3>
                            <p>Réservez vos ressources et équipements en Tunisie</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="single_slider  d-flex align-items-center justify-content-center slider_bg_2">
            <div class="container">
                <div class="row">
                    <div class="col-xl-12">
                        <div class="slider_text text-center">
                            <h3>Explorez la Tunisie</h3>
                            <p>Du désert de Douz aux plages du Cap Bon</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="single_slider d-flex align-items-center justify-content-center slider_bg_1">
            <div class="container">
                <div class="row">
                    <div class="col-xl-12">
                        <div class="slider_text text-center">
                            <h3>TUNIQUEST</h3>
                            <p>Réservez vos ressources et équipements en Tunisie</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="single_slider  d-flex align-items-center justify-content-center slider_bg_2">
            <div class="container">
                <div class="row">
                    <div class="col-xl-12">
                        <div class="slider_text text-center">
                            <h3>Explorez la Tunisie</h3>
                            <p>Du désert de Douz aux plages du Cap Bon</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- slider_area_end -->

<!-- about_area_start -->
<div class="about_area">
    <div class="container">
        <div class="row">
            <div class="col-xl-5 col-lg-5">
                <div class="about_info">
                    <div class="section_title mb-20px">
                        <span>About Us</span>
                        <h3>A Luxuries Hotel <br>
                            with Nature</h3>
                    </div>
                    <p>Suscipit libero pretium nullam potenti. Interdum, blandit phasellus consectetuer dolor ornare
                        dapibus enim ut tincidunt rhoncus tellus sollicitudin pede nam maecenas, dolor sem. Neque
                        sollicitudin enim. Dapibus lorem feugiat facilisi faucibus et. Rhoncus.</p>
                    <a href="#" class="line-button">Learn More</a>
                </div>
            </div>
            <div class="col-xl-7 col-lg-7">
                <div class="about_thumb d-flex">
                    <div class="img_1">
                        <img src="<?= asset('front/img/about/about_1.png') ?>" alt="">
                    </div>
                    <div class="img_2">
                        <img src="<?= asset('front/img/about/about_2.png') ?>" alt="">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- about_area_end -->

<!-- offers_area_start -->
<div class="offers_area">
    <div class="container">
        <div class="row">
            <div class="col-xl-12">
                <div class="section_title text-center mb-100">
                    <span>Nos offres</span>
                    <h3>Ressources à la une</h3>
                </div>
            </div>
        </div>
        <div class="row">
            <?php foreach (array_slice($resources, 0, 3) as $i => $res): ?>
                <?php $isFree = ($res['status'] ?? '') === 'Disponible'; ?>
                <div class="col-xl-4 col-md-4">
                    <div class="single_offers">
                        <div class="about_thumb">
                            <img src="<?= e($res['image_url'] ?: asset('front/img/offers/' . (($i % 3) + 1) . '.png')) ?>" alt="<?= e($res['name']) ?>">
                        </div>
                        <h3><?= e($res['name']) ?></h3>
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

<!-- video_area_start -->
<div class="video_area video_bg overlay">
    <div class="video_area_inner text-center">
        <span>TUNIQUEST</span>
        <h3>Détendez-vous et profitez <br>
            de votre séjour </h3>
        <a href="https://www.youtube.com/watch?v=vLnPwxZdW4Y" class="video_btn popup-video">
            <i class="fa fa-play"></i>
        </a>
    </div>
</div>
<!-- video_area_end -->

<!-- about_area_start -->
<div class="about_area">
    <div class="container">
        <div class="row">
            <div class="col-xl-7 col-lg-7">
                <div class="about_thumb2 d-flex">
                    <div class="img_1">
                        <img src="<?= asset('front/img/about/1.png') ?>" alt="">
                    </div>
                    <div class="img_2">
                        <img src="<?= asset('front/img/about/2.png') ?>" alt="">
                    </div>
                </div>
            </div>
            <div class="col-xl-5 col-lg-5">
                <div class="about_info">
                    <div class="section_title mb-20px">
                        <span>Delicious Food</span>
                        <h3>We Serve Fresh and <br>
                            Delicious Food</h3>
                    </div>
                    <p>Suscipit libero pretium nullam potenti. Interdum, blandit phasellus consectetuer dolor ornare
                        dapibus enim ut tincidunt rhoncus tellus sollicitudin pede nam maecenas, dolor sem. Neque
                        sollicitudin enim. Dapibus lorem feugiat facilisi faucibus et. Rhoncus.</p>
                    <a href="#" class="line-button">Learn More</a>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- about_area_end -->

<!-- features_room_startt -->
<div class="features_room">
    <div class="container">
        <div class="row">
            <div class="col-xl-12">
                <div class="section_title text-center mb-100">
                    <span>Ressources</span>
                    <h3>Choisissez la meilleure option</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="rooms_here">
        <?php foreach (array_slice($resources, 0, 4) as $i => $res): ?>
            <div class="single_rooms">
                <div class="room_thumb">
                    <img src="<?= e($res['image_url'] ?: asset('front/img/rooms/' . (($i % 4) + 1) . '.png')) ?>" alt="<?= e($res['name']) ?>">
                    <div class="room_heading d-flex justify-content-between align-items-center">
                        <div class="room_heading_inner">
                            <span><?= e($res['type']) ?></span>
                            <h3><?= e($res['name']) ?></h3>
                        </div>
                        <?php if (($res['status'] ?? '') === 'Disponible'): ?>
                            <a href="#test-form" class="line-button popup-with-form" data-resource="<?= (int)$res['id'] ?>">réserver</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<!-- features_room_end -->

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
