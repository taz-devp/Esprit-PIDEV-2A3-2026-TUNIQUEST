<!-- bradcam_area_start -->
<div class="bradcam_area breadcam_bg_2">
    <h3>Créer un compte</h3>
</div>
<!-- bradcam_area_end -->

<section class="contact-section tq-auth">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <form class="form-contact" method="post" data-user-form="register" data-validate>
                    <div class="form-group">
                        <input class="form-control" type="text" name="full_name" placeholder="Nom complet" data-rules="required|name" required>
                    </div>
                    <div class="form-group">
                        <input class="form-control" type="email" name="email" placeholder="Email" data-rules="required|email|maxlen:150" required>
                    </div>
                    <div class="form-group">
                        <input class="form-control" type="password" name="password" minlength="6" placeholder="Mot de passe (min 6 caractères)" data-rules="required|minlen:6|maxlen:72" required>
                    </div>
                    <button type="submit" class="button button-contactForm boxed-btn">S'inscrire</button>
                </form>
                <p class="tq-auth-links">Déjà inscrit ? <a href="index.php?page=login">Se connecter</a></p>
            </div>
        </div>
    </div>
</section>
