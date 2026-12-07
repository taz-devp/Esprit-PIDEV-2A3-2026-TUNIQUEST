<?php

return [
    // Front-office (template Montana)
    'home'           => ['HomeController', 'index'],
    'rooms'          => ['RoomsController', 'index'],
    'about'          => ['AboutController', 'index'],
    'blog'           => ['BlogController', 'index'],
    'single-blog'    => ['BlogController', 'single'],
    'elements'       => ['ElementsController', 'index'],
    'contact'        => ['ContactController', 'index'],
    'book'           => ['ReservationController', 'book'],
    'my-reservations' => ['ReservationController', 'mine'],
    'availability'   => ['ReservationController', 'availability'],
    'payment'        => ['ReservationController', 'payment'],
    'edit-reservation' => ['ReservationController', 'edit'],

    // Authentification (affichee dans le layout front-office)
    'login'          => ['UserController', 'login'],
    'logout'         => ['UserController', 'logout'],
    'register'       => ['UserController', 'register'],
    'reset-password' => ['UserController', 'resetPassword'],

    // Back-office (template Rhombus)
    'dashboard'      => ['DashboardController', 'index'],
    'profile'        => ['UserController', 'profile'],
    'security'       => ['UserController', 'security'],
    'history'        => ['UserController', 'history'],
    'admin'          => ['UserController', 'admin'],
    'reservations'   => ['ReservationController', 'index'],   // admin
    'reservation-edit' => ['ReservationController', 'adminEdit'], // admin : modifier une reservation
    'resources'      => ['ResourceController', 'index'],      // admin
    'payments'       => ['ReservationController', 'payments'], // admin : argent encaisse
];
