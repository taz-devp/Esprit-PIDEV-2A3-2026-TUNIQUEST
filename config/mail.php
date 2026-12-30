<?php
/**
 * Envoi des codes (2FA, mot de passe oublie). La page Administration > Configuration e-mail cree config/mail.local.php.
 * Pour de vrais emails : creez config/mail.local.php (a ne pas partager), exemple Gmail :
 *
 *   <?php return [
 *       'mode'     => 'smtp',
 *       'user'     => 'votre.adresse@gmail.com',
 *       'password' => 'MOT_DE_PASSE_D_APPLICATION',   // pas le mot de passe du compte
 *       'from'     => 'votre.adresse@gmail.com',
 *   ];
 */
$config = [
    'mode'     => 'log',          // 'log' (terminal), 'smtp' (vrai envoi) ou 'mail' (fonction PHP)
    'host'     => 'ssl://smtp.gmail.com',
    'port'     => 465,
    'user'     => '',
    'password' => '',
    'from'     => 'no-reply@tuniquest.tn',
];
$local = __DIR__ . '/mail.local.php';
return is_file($local) ? array_merge($config, require $local) : $config;
