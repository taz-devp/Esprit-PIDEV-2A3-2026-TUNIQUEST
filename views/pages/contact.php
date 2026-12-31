<?php
// Variables : $error (string|null), $old (array) - valeurs saisies a re-afficher en cas d'erreur
$old = $old ?? [];
?>
<!-- bradcam_area_start -->
<div class="bradcam_area breadcam_bg_2">
    <h3>Contactez-nous</h3>
</div>
<!-- bradcam_area_end -->

<!-- ================ contact section start ================= -->
<section class="contact-section">
    <div class="container">
        <div class="d-none d-sm-block mb-5 pb-4">
            <iframe title="Localisation TUNIQUEST" width="100%" height="480" style="border:0"
                    loading="lazy"
                    src="https://www.openstreetmap.org/export/embed.html?bbox=10.17%2C36.88%2C10.21%2C36.92&amp;layer=mapnik&amp;marker=36.9%2C10.19"></iframe>
        </div>

        <div class="row">
            <div class="col-12">
                <h2 class="contact-title">Écrivez-nous</h2>
            </div>
            <div class="col-lg-8">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <form class="form-contact contact_form" action="index.php?page=contact" method="post" id="contactForm" data-validate>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <input class="form-control" name="name" id="name" type="text" placeholder="Votre nom" value="<?= e($old['name'] ?? '') ?>" required minlength="2" data-rules="required|minlen:2|maxlen:150">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <input class="form-control" name="email" id="email" type="email" placeholder="Votre email" value="<?= e($old['email'] ?? '') ?>" data-rules="required|email" required>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <input class="form-control" name="subject" id="subject" type="text" placeholder="Sujet" value="<?= e($old['subject'] ?? '') ?>" required minlength="4" data-rules="required|minlen:4|maxlen:255">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <textarea class="form-control w-100" name="message" id="message" cols="30" rows="9" placeholder="Votre message" required minlength="10" data-rules="required|minlen:10|maxlen:2000"><?= e($old['message'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mt-3">
                        <button type="submit" class="button button-contactForm boxed-btn">Envoyer</button>
                    </div>
                </form>
            </div>
            <div class="col-lg-3 offset-lg-1">
                <div class="media contact-info">
                    <span class="contact-info__icon"><i class="ti-home"></i></span>
                    <div class="media-body">
                        <h3>Raoued, Ariana</h3>
                        <p>Tunisie</p>
                    </div>
                </div>
                <div class="media contact-info">
                    <span class="contact-info__icon"><i class="ti-tablet"></i></span>
                    <div class="media-body">
                        <h3>+216 22556615</h3>
                        <p>Lun - Ven, 9h - 18h</p>
                    </div>
                </div>
                <div class="media contact-info">
                    <span class="contact-info__icon"><i class="ti-email"></i></span>
                    <div class="media-body">
                        <h3>tuniquest@esprit.tn</h3>
                        <p>Écrivez-nous à tout moment !</p>
                    </div>
                </div>
            </div>
        </div>

        <section class="ig" id="instagram" aria-labelledby="ig-title">
            <div class="ig-grid">
                <div>
                    <h2 id="ig-title">La Tunisie en images, sur Instagram</h2>
                    <p>Nos destinations, nos défis et les photos des voyageurs. Scannez le code avec votre téléphone, ou ouvrez la page directement.</p>
                    <a class="ig-btn" href="https://www.instagram.com/tuniquest1" target="_blank" rel="noopener"><i class="fa fa-instagram" aria-hidden="true"></i>Suivre @tuniquest1</a>
                    <div class="ig-photos" aria-hidden="true">
                        <?php foreach (['sidibou', 'dunes', 'flamants', 'poterie'] as $photo): ?><img src="<?= e(tq_photo($photo)) ?>" alt="" loading="lazy"><?php endforeach; ?>
                    </div>
                </div>
                <a class="ig-card" href="https://www.instagram.com/tuniquest1" target="_blank" rel="noopener">
                    <span class="ig-scan"><img src="public/images/instagram-qr.svg" alt="QR code de la page Instagram @tuniquest1" width="240" height="240"></span>
                    <span class="ig-name">@tuniquest1</span>
                    <span class="ig-hint">Scannez-moi</span>
                </a>
            </div>
        </section>
    </div>
</section>
<!-- ================ contact section end ================= -->
