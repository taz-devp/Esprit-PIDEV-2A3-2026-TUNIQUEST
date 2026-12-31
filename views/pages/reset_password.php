<!-- bradcam_area_start -->
<div class="bradcam_area breadcam_bg_2">
    <h3>Mot de passe oublié</h3>
</div>
<!-- bradcam_area_end -->

<section class="contact-section tq-auth">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <?php if (!empty($message)): ?>
                    <div class="alert alert-info"><?= e($message) ?></div>
                <?php endif; ?>

                <form class="form-contact mb-5" method="post" data-validate>
                <?= csrf_field() ?>
                    <div class="form-group">
                        <input class="form-control" type="email" name="email" placeholder="Votre email" data-rules="required|email" required>
                    </div>
                    <button type="submit" class="button button-contactForm boxed-btn">Envoyer le code</button>
                </form>

                <form class="form-contact" method="post" data-validate>
                <?= csrf_field() ?>
                    <div class="form-group">
                        <input class="form-control" type="text" name="token" placeholder="Token reçu" data-rules="required|minlen:8" required>
                    </div>
                    <div class="form-group">
                        <input class="form-control" type="password" name="new_password" placeholder="Nouveau mot de passe" data-rules="required|password" required>
                    </div>
                    <button type="submit" class="button button-contactForm boxed-btn">Réinitialiser</button>
                </form>
                <p class="tq-auth-links"><a href="index.php?page=login">Retour à la connexion</a></p>
            </div>
        </div>
    </div>
</section>
