<?php

return [
    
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
    'hotels'          => ['HotelController', 'index'],
    'hotel'           => ['HotelController', 'show'],
    'admin-hotels'    => ['HotelController', 'admin'],
    'restaurants'       => ['RestaurantController', 'index'],
    'restaurant'        => ['RestaurantController', 'show'],
    'admin-restaurants' => ['RestaurantController', 'admin'],
    'admin-promos'      => ['PromoController', 'index'],
    'receipt'           => ['ReservationController', 'receipt'],
    'payment-webhook' => ['ReservationController', 'paymentWebhook'],
    'edit-reservation' => ['ReservationController', 'edit'],

    
    'login'          => ['UserController', 'login'],
    'logout'         => ['UserController', 'logout'],
    'register'       => ['UserController', 'register'],
    'reset-password' => ['UserController', 'resetPassword'],

    'dashboard'      => ['DashboardController', 'index'],
    'profile'        => ['UserController', 'profile'],
    'security'       => ['UserController', 'security'],
    'history'        => ['UserController', 'history'],
    'admin'          => ['UserController', 'admin'],
    'reservations'   => ['ReservationController', 'index'],   
    'reservation-edit' => ['ReservationController', 'adminEdit'],
    'resources'      => ['ResourceController', 'index'],      
    'payments'       => ['ReservationController', 'payments'], 
];
