<?php
// Copiez ce fichier en mail.php puis remplissez vos informations.
// IMPORTANT : ne publiez jamais mail.php sur GitHub (il contient un mot de passe).
return [
    // false = les emails ne sont PAS envoyés, ils sont seulement enregistrés dans storage/mails/
    'enabled'    => false,

    // Exemple Gmail : activer la validation en 2 étapes, puis créer un "mot de passe d'application"
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'secure'     => 'tls',
    'username'   => 'votre.email@gmail.com',
    'password'   => 'MOT_DE_PASSE_APPLICATION',
    'from_email' => 'votre.email@gmail.com',
    'from_name'  => 'Événements & Festivals',

    // Sur XAMPP/Windows, la vérification SSL échoue souvent : false en développement local uniquement
    'verify_ssl' => false,

    // Adresse du site (utilisée pour le lien vers le billet dans l'email)
    'base_url'   => 'http://localhost/events_app',
];
