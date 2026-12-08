<?php

$action = $_GET['action'] ?? '/';

match ($action) {
    '/'         => (new HomeController)->index(),
    'login'     => (new AuthController)->login(),
    'register'  => (new AuthController)->register(),
    'logout'    => (new AuthController)->logout(),
    'admin'             => (new HomeController)->admin(),
    'checkout'          => (new HomeController)->checkout(),
    'checkout-confirm'  => (new HomeController)->checkoutConfirm(),
    'order-tracking'    => (new HomeController)->orderTracking(),
    'product'           => (new HomeController)->product(),
    'products-json'     => (new ProductController)->json(),
    'products-sync'     => (new ProductController)->sync(),
    'product-create'    => (new ProductController)->create(),
    'product-update'    => (new ProductController)->update(),
    'product-delete'    => (new ProductController)->delete(),
    'product-detail-html' => (new StoreController)->productDetailHtml(),
    'products-filter'     => (new StoreController)->filterHtml(),
    'cart-html'           => (new StoreController)->cartHtml(),
    'cart-add'            => (new StoreController)->cartAdd(),
    'cart-update'         => (new StoreController)->cartUpdate(),
    'cart-remove'         => (new StoreController)->cartRemove(),
    'cart-clear'          => (new StoreController)->cartClear(),
    default             => (new HomeController)->index(),
};
