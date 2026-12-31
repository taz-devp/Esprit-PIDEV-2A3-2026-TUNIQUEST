<?php
// Variables : $resources (liste des ressources - voir HomeController)
$resources = $resources ?? [];
?>
<style>
.tq-tall img { height: 420px; object-fit: cover; }
.single_instagram img { height: 260px; object-fit: cover; }
.video_area .video_area_inner a.tq-wide { width: auto; height: auto; padding: 14px 30px; border-radius: 30px; color: #1F1F1F; font-size: 16px; font-weight: 600; line-height: 1.4; }
@media (max-width: 767px) { .tq-tall img { height: 260px; } .single_instagram img { height: 160px; } }
</style>
<!-- slider_area_start -->
<div class="slider_area">
    <div class="slider_active owl-carousel">
        <div class="single_slider d-flex align-items-center justify-content-center" style="background-position:center;background-image:linear-gradient(rgba(8,20,40,.45),rgba(8,20,40,.35)),url('<?= e(tq_photo('sidibou')) ?>')">
            <div class="container">
                <div class="slider_text text-center">
                    <h3>TUNIQUEST</h3>
                    <p>Réservez vos ressources et équipements en Tunisie</p>
                </div>
            </div>
        </div>
        <div class="single_slider d-flex align-items-center justify-content-center" style="background-position:center;background-image:linear-gradient(rgba(8,20,40,.45),rgba(8,20,40,.35)),url('<?= e(tq_photo('dunes')) ?>')">
            <div class="container">
                <div class="slider_text text-center">
                    <h3>Explorez la Tunisie</h3>
                    <p>Du désert de Douz aux plages du Cap Bon</p>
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
                        <span>À propos</span>
                        <h3>Toute la Tunisie sur un seul site</h3>
                    </div>
                    <p>TuniQuest réunit hôtels, restaurants, événements, itinéraires et défis. Choisissez vos envies, réservez en ligne et gagnez des récompenses en découvrant le pays.</p>
                    <a href="index.php?page=about" class="line-button">En savoir plus</a>
                </div>
            </div>
            <div class="col-xl-7 col-lg-7">
                <div class="about_thumb d-flex">
                    <div class="img_1 tq-tall">
                        <img src="<?= e(tq_photo('sidibou')) ?>" alt="">
                    </div>
                    <div class="img_2 tq-tall">
                        <img src="<?= e(tq_photo('dunes')) ?>" alt="">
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
                    <div class="single_offers<?= $res['soon'] ? ' tq-soldout' : '' ?>">
                        <div class="about_thumb">
                            <?= tq_img($res['image_url'], $res['name'] . ' ' . $res['type'], (int)$res['id']) ?>
                        </div>
                        <h3><?= e($res['name']) ?></h3>
                        <ul>
                            <li><?= e($res['type']) ?></li>
                            <li><?= money((float)($res['price'] ?? 0)) ?> / unité</li>
                            <li><?= (int)$res['available_now'] <= 0 ? 'Complet aujourd’hui, libre à d’autres dates' : e($res['status']) ?></li>
                        </ul>
                        <?php if ($res['soon']): ?>
                            <a href="#" class="book_now disabled">bientôt disponible</a>
                        <?php elseif ($isFree): ?>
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
<div class="video_area overlay" style="background-image:url('<?= e(tq_photo('oasis')) ?>')">
    <div class="video_area_inner text-center">
        <span>TUNIQUEST</span>
        <h3>Détendez-vous et profitez <br>
            de votre séjour </h3>
        <a class="tq-wide" href="destinations.php">Voir les destinations</a>
    </div>
</div>
<!-- video_area_end -->

<!-- about_area_start -->
<div class="about_area">
    <div class="container">
        <div class="row">
            <div class="col-xl-7 col-lg-7">
                <div class="about_thumb2 d-flex">
                    <div class="img_1 tq-tall">
                        <img src="<?= e(tq_photo('couscous')) ?>" alt="">
                    </div>
                    <div class="img_2 tq-tall">
                        <img src="<?= e(tq_photo('epices')) ?>" alt="">
                    </div>
                </div>
            </div>
            <div class="col-xl-5 col-lg-5">
                <div class="about_info">
                    <div class="section_title mb-20px">
                        <span>Saveurs locales</span>
                        <h3>Goûtez la cuisine tunisienne</h3>
                    </div>
                    <p>Couscous, brik, poisson grillé, épices de Nabeul : trouvez une bonne table et réservez-la gratuitement.</p>
                    <a href="index.php?page=restaurants" class="line-button">Voir les restaurants</a>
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
            <div class="single_rooms<?= $res['soon'] ? ' tq-soldout' : '' ?>">
                <div class="room_thumb">
                    <?= tq_img($res['image_url'], $res['name'] . ' ' . $res['type'], (int)$res['id']) ?>
                    <div class="room_heading d-flex justify-content-between align-items-center">
                        <div class="room_heading_inner">
                            <span><?= e($res['type']) ?></span>
                            <h3><?= e($res['name']) ?></h3>
                        </div>
                        <?php if (($res['status'] ?? '') === 'Disponible' && !$res['soon']): ?>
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
        <img src="<?= e(tq_photo('medina')) ?>" alt="">
        <div class="ovrelay">
            <a href="https://www.instagram.com/tuniquest1" target="_blank" rel="noopener" aria-label="Instagram TuniQuest">
                <i class="fa fa-instagram"></i>
            </a>
        </div>
    </div>
    <div class="single_instagram">
        <img src="<?= e(tq_photo('plage')) ?>" alt="">
        <div class="ovrelay">
            <a href="https://www.instagram.com/tuniquest1" target="_blank" rel="noopener" aria-label="Instagram TuniQuest">
                <i class="fa fa-instagram"></i>
            </a>
        </div>
    </div>
    <div class="single_instagram">
        <img src="<?= e(tq_photo('oasis')) ?>" alt="">
        <div class="ovrelay">
            <a href="https://www.instagram.com/tuniquest1" target="_blank" rel="noopener" aria-label="Instagram TuniQuest">
                <i class="fa fa-instagram"></i>
            </a>
        </div>
    </div>
    <div class="single_instagram">
        <img src="<?= e(tq_photo('flamants')) ?>" alt="">
        <div class="ovrelay">
            <a href="https://www.instagram.com/tuniquest1" target="_blank" rel="noopener" aria-label="Instagram TuniQuest">
                <i class="fa fa-instagram"></i>
            </a>
        </div>
    </div>
    <div class="single_instagram">
        <img src="<?= e(tq_photo('berbere')) ?>" alt="">
        <div class="ovrelay">
            <a href="https://www.instagram.com/tuniquest1" target="_blank" rel="noopener" aria-label="Instagram TuniQuest">
                <i class="fa fa-instagram"></i>
            </a>
        </div>
    </div>
</div>
<!-- instragram_area_end -->
