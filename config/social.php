<?php
/**
 * Connexion avec Google et Facebook.
 * Ne mettez PAS vos clés ici : créez config/social.local.php (à ne jamais partager ni pousser sur Git) :
 *
 *   <?php return [
 *       'google'   => ['id' => 'VOTRE_CLIENT_ID',  'secret' => 'VOTRE_CLIENT_SECRET'],
 *       'facebook' => ['id' => 'VOTRE_APP_ID',     'secret' => 'VOTRE_APP_SECRET'],
 *   ];
 *
 * Les étapes et l'adresse de retour à copier s'affichent en cliquant sur le bouton du site depuis localhost.
 */
$config = [
    'base_url' => '',   // vide = détection automatique ; sinon ex. https://www.monsite.tn
    'google' => [
        'name' => 'Google', 'id' => '', 'secret' => '', 'scope' => 'openid email profile',
        'auth_url'  => 'https://accounts.google.com/o/oauth2/v2/auth',
        'token_url' => 'https://oauth2.googleapis.com/token',
        'user_url'  => 'https://openidconnect.googleapis.com/v1/userinfo',
    ],
    'facebook' => [
        'name' => 'Facebook', 'id' => '', 'secret' => '', 'scope' => 'public_profile,email',
        'auth_url'  => 'https://www.facebook.com/v25.0/dialog/oauth',
        'token_url' => 'https://graph.facebook.com/v25.0/oauth/access_token',
        'user_url'  => 'https://graph.facebook.com/v25.0/me?fields=id,name,email',
    ],
];
$local = __DIR__ . '/social.local.php';
return is_file($local) ? array_replace_recursive($config, require $local) : $config;
