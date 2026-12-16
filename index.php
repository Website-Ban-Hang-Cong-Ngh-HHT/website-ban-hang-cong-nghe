<?php 

// Luôn trả về UTF-8 để tiếng Việt không bị lỗi font trên mọi môi trường
header('Content-Type: text/html; charset=UTF-8');

// Xác định khu vực truy cập để tách biệt hoàn toàn Cookie Session & biến Session giữa Admin/Nhân viên và Khách hàng
$currentAction = $_GET['action'] ?? '';
$adminActions = [
    'admin',
    'admin-login',
    'admin-logout',
    'admin-revenue-stats',
    'admin-coupons',
    'admin-coupon-save',
    'admin-coupon-toggle',
    'admin-coupon-delete',
    'update-order-status',
];
$authArea = in_array($currentAction, $adminActions, true) ? 'admin' : 'customer';
if (!defined('APP_AUTH_AREA')) {
    define('APP_AUTH_AREA', $authArea);
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name($authArea === 'admin' ? 'TECHSTORE_ADMIN_SESSID' : 'TECHSTORE_CUSTOMER_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    @session_start();
}

require_once './configs/env.php';
require_once './configs/helper.php';

// Tự động nạp Model và Controller (hỗ trợ đường dẫn Windows có dấu tiếng Việt)
spl_autoload_register(function ($class) {    
    $fileName = "$class.php";

    $fileModel      = PATH_MODEL . $fileName;
    $fileController = PATH_CONTROLLER . $fileName;

    if (is_file($fileModel) || file_exists($fileModel)) {
        require_once $fileModel;
    } 
    else if (is_file($fileController) || file_exists($fileController)) {
        require_once $fileController;
    }
});

// Điều hướng trang web
$currentAction = $_GET['action'] ?? '';
if ($currentAction === 'place-order') {
    (new OrderController)->placeOrder();
    exit;
}
if ($currentAction === 'update-order-status') {
    (new OrderController)->updateStatus();
    exit;
}
if ($currentAction === 'cancel-order') {
    (new OrderController)->cancelOrder();
    exit;
}
if ($currentAction === 'my-orders') {
    (new OrderController)->myOrders();
    exit;
}
if ($currentAction === 'admin-revenue-stats') {
    (new OrderController)->revenueStats();
    exit;
}
if ($currentAction === 'admin-coupons') {
    (new CouponController)->index();
    exit;
}
if ($currentAction === 'admin-coupon-save') {
    (new CouponController)->save();
    exit;
}
if ($currentAction === 'admin-coupon-toggle') {
    (new CouponController)->toggle();
    exit;
}
if ($currentAction === 'admin-coupon-delete') {
    (new CouponController)->delete();
    exit;
}
if ($currentAction === 'apply-coupon') {
    (new CouponController)->apply();
    exit;
}
require_once './routes/index.php';
