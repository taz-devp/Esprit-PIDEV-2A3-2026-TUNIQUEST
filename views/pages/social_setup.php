<?php // Aide affichée sur le PC du site tant que les clés manquent. Variables : $provider, $name, $uri ?>
<div class="bradcam_area breadcam_bg_2"><h3>Activer <?= e($name) ?></h3></div>
<div class="container tq-setup">
    <p>Le bouton est prêt. Il manque les deux clés que <?= e($name) ?> donne au propriétaire du site.</p>
    <ol>
        <?php if ($provider === 'google'): ?>
            <li>Ouvrez <a href="https://console.cloud.google.com/auth/clients" target="_blank" rel="noopener">Google Auth Platform, page Clients</a> et créez un projet.</li>
            <li>Cliquez sur <strong>Create client</strong> et choisissez <strong>Web application</strong>.</li>
            <li>Dans <strong>Authorized redirect URIs</strong>, collez l’adresse ci-dessous.</li>
            <li>Copiez le <strong>Client ID</strong> et le <strong>Client secret</strong> (le secret ne s’affiche qu’une fois).</li>
        <?php else: ?>
            <li>Ouvrez <a href="https://developers.facebook.com/apps" target="_blank" rel="noopener">Meta for Developers</a> et créez une application avec <strong>Facebook Login</strong>, en autorisant <strong>email</strong>.</li>
            <li>Dans les réglages de Facebook Login, collez l’adresse ci-dessous dans <strong>Valid OAuth Redirect URIs</strong>. Une adresse localhost est normalement acceptée tant que l’application est en développement.</li>
            <li>Copiez l’<strong>App ID</strong> et l’<strong>App secret</strong> (App settings, Basic).</li>
        <?php endif; ?>
        <li>Créez le fichier <code>config/social.local.php</code> avec le texte ci-dessous et mettez vos clés.</li>
    </ol>
    <h4>Adresse de retour</h4>
    <pre><?= e($uri) ?></pre>
    <h4>config/social.local.php</h4>
    <pre><?= e("<?php return [\n    '$provider' => ['id' => 'VOTRE_ID', 'secret' => 'VOTRE_SECRET'],\n];") ?></pre>
    <p>Gardez ce fichier pour vous : ne l’envoyez à personne et ne le mettez pas sur GitHub.</p>
    <a class="tq-social-btn" href="index.php?page=register">Retour à l’inscription</a>
</div>
