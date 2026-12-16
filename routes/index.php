<?php

$action = $_GET['action'] ?? '/';

match ($action) {
    '/'                 => (new HomeController)->index(),
    'login'             => (new AuthController)->login(),
    'register'          => (new AuthController)->register(),
    'logout'            => (new AuthController)->logout(),
    'admin-login'       => (new AuthController)->adminLogin(),
    'admin-logout'      => (new AuthController)->adminLogout(),
    'admin'             => (new HomeController)->admin(),
    'checkout'          => (new HomeController)->checkout(),
    'checkout-confirm'  => (new HomeController)->checkoutConfirm(),
    'order-tracking'    => (new HomeController)->orderTracking(),
    default             => (new HomeController)->index(),
};
