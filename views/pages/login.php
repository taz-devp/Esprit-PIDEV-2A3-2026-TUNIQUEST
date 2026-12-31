<!-- bradcam_area_start -->
<div class="bradcam_area breadcam_bg_2">
    <h3>Connexion</h3>
</div>
<!-- bradcam_area_end -->

<section class="contact-section tq-auth">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>

                <?php if (!empty($pending2fa)): ?>
                    <div class="alert alert-info">Un code à 6 chiffres a été envoyé à votre email (valable 5 minutes).</div>
                    <form class="form-contact" method="post" data-user-form="2fa" data-validate>
                <?= csrf_field() ?>
                        <div class="form-group">
                            <input class="form-control" type="text" name="code" maxlength="6" data-rules="required|digits:6" placeholder="Code de vérification (6 chiffres)" required>
                        </div>
                        <button type="submit" name="verify_2fa" class="button button-contactForm boxed-btn">Valider 2FA</button>
                    </form>
                <?php else: ?>
                    <form class="form-contact" method="post" data-user-form="login" data-validate>
                <?= csrf_field() ?>
                        <div class="form-group">
                            <input class="form-control" type="email" name="email" placeholder="Email" data-rules="required|email" required>
                        </div>
                        <div class="form-group">
                            <input class="form-control" type="password" name="password" placeholder="Mot de passe" data-toggle-target data-rules="required" required>
                            <button type="button" class="btn-toggle-pass" data-toggle-btn>Afficher / Masquer</button>
                        </div>
                        <button type="submit" class="button button-contactForm boxed-btn">Connexion</button>
                    </form>
                    <?php $socialVerb = 'Continuer'; require __DIR__ . '/_social_buttons.php'; ?>
                    <p class="tq-auth-links">
                        Pas encore de compte ? <a href="index.php?page=register">Créer un compte</a><br>
                        <a href="index.php?page=reset-password">Mot de passe oublié ?</a>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
