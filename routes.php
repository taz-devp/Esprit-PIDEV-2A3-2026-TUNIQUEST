<?php
return [
    // Site
    'home'           => ['HomeController', 'index'],
    'contact'        => ['ContactController', 'index'],
    'credits'        => ['AboutController', 'credits'],

    // Compte
    'login'          => ['UserController', 'login'],
    'logout'         => ['UserController', 'logout'],
    'register'       => ['UserController', 'register'],
    'reset-password' => ['UserController', 'resetPassword'],
    'profile'        => ['UserController', 'profile'],
    'security'       => ['UserController', 'security'],
    'history'        => ['UserController', 'history'],

    // Administration
    'dashboard'      => ['DashboardController', 'index'],
    'statistics'     => ['DashboardController', 'statistics'],
    'site-qr'        => ['DashboardController', 'siteQr'],
    'admin'          => ['UserController', 'admin'],
    'messages'       => ['ContactController', 'messages'],
    'mail-config'    => ['MailController', 'index'],
];
