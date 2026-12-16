<?php

/**
 * Controller xác thực người dùng với 2 khu vực ĐỘC LẬP HOÀN TOÀN:
 * 1. Khách hàng (Storefront): cookie TECHSTORE_CUSTOMER_SESSID + $_SESSION['customer_auth']
 * 2. Quản trị / Nhân viên (Admin Portal): cookie TECHSTORE_ADMIN_SESSID + $_SESSION['admin_auth']
 *
 * Hai khu vực không bao giờ ghi đè session, CSRF token hoặc đăng xuất chéo của nhau.
 */
class AuthController
{
    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    // =========================================================
    // 1A. ĐĂNG NHẬP KHÁCH HÀNG (index.php?action=login)
    // =========================================================
    public function login(): void
    {
        set_no_cache_headers();
        $redirectUrl = trim((string) ($_POST['redirect'] ?? $_GET['redirect'] ?? ''));

        // Nếu đang có phiên Khách hàng hợp lệ -> chuyển về trang khách hàng (không chuyển sang Admin)
        if (is_customer_logged_in()) {
            if (is_safe_redirect_url($redirectUrl) && !str_contains($redirectUrl, 'action=admin')) {
                redirect($redirectUrl);
            }
            redirect('index.php');
        }

        $error = null;
        $old   = ['login' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['login'] = trim((string) ($_POST['login'] ?? ''));
            $password     = (string) ($_POST['password'] ?? '');

            if (!csrf_verify('customer')) {
                $error = 'Phiên làm việc đã hết hạn, vui lòng thử lại!';
            } elseif ($old['login'] === '' || $password === '') {
                $error = 'Vui lòng nhập đầy đủ tài khoản và mật khẩu!';
            } else {
                $user = $this->userModel->findByLogin($old['login']);

                if (!$user || !verify_password($password, $user['password'])) {
                    $error = 'Sai tài khoản hoặc mật khẩu!';
                } elseif (($user['role'] ?? '') !== 'customer') {
                    // Tách biệt tuyệt đối: tài khoản Admin/Nhân viên phải đăng nhập tại Cổng Quản trị
                    $error = 'Tài khoản Quản trị / Nhân viên không đăng nhập tại cổng Khách hàng! Vui lòng đăng nhập tại Cổng Quản trị.';
                } else {
                    // Đổi Session ID riêng cho cookie TECHSTORE_CUSTOMER_SESSID (chống Session Fixation)
                    session_regenerate_id(true);

                    unset($_SESSION['user'], $_SESSION['admin_auth']);
                    $_SESSION['customer_auth'] = [
                        'id'        => (int) $user['id'],
                        'full_name' => $user['full_name'],
                        'username'  => $user['username'],
                        'email'     => $user['email'],
                        'phone'     => $user['phone'],
                        'role'      => 'customer',
                    ];
                    $_SESSION['_csrf_customer'] = bin2hex(random_bytes(32));

                    flash_set('success', 'Xin chào ' . $user['full_name'] . '! Bạn đã đăng nhập tài khoản khách hàng thành công.', 'customer');

                    $target = $redirectUrl;
                    if (str_contains($target, 'action=admin')) {
                        flash_set('warning', 'Tài khoản khách hàng không có quyền truy cập trang Quản trị!', 'customer');
                        $target = 'index.php';
                    }
                    if (!is_safe_redirect_url($target)) {
                        $target = 'index.php';
                    }

                    redirect($target);
                }
            }
        }

        $title = 'Đăng nhập Khách hàng - TECH STORE';
        $view  = 'login';

        require_once PATH_VIEW . 'main.php';
    }

    // =========================================================
    // 1B. ĐĂNG NHẬP QUẢN TRỊ / NHÂN VIÊN (index.php?action=admin-login)
    // =========================================================
    public function adminLogin(): void
    {
        set_no_cache_headers();

        // Nếu đã có phiên Admin/Nhân viên hợp lệ -> luôn vào thẳng Trang Quản trị
        if (is_admin_logged_in()) {
            redirect('index.php?action=admin');
        }

        $error = null;
        $old   = ['login' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['login'] = trim((string) ($_POST['login'] ?? ''));
            $password     = (string) ($_POST['password'] ?? '');

            if (!csrf_verify('admin')) {
                $error = 'Phiên làm việc Quản trị đã hết hạn, vui lòng thử lại!';
            } elseif ($old['login'] === '' || $password === '') {
                $error = 'Vui lòng nhập đầy đủ tài khoản Quản trị và mật khẩu!';
            } else {
                $user = $this->userModel->findByLogin($old['login']);

                if (!$user || !verify_password($password, $user['password'])) {
                    $error = 'Sai tài khoản hoặc mật khẩu quản trị!';
                } elseif (!is_admin_role($user['role'] ?? '')) {
                    // Chặn tuyệt đối tài khoản Khách hàng đăng nhập vào Cổng Quản trị
                    $error = 'Tài khoản khách hàng không có quyền đăng nhập vào khu vực Quản trị!';
                } else {
                    // Đổi Session ID riêng cho cookie TECHSTORE_ADMIN_SESSID (không ảnh hưởng Khách hàng)
                    session_regenerate_id(true);

                    $role = (string) $user['role'];
                    unset($_SESSION['user'], $_SESSION['customer_auth']);
                    $_SESSION['admin_auth'] = [
                        'id'          => (int) $user['id'],
                        'full_name'   => $user['full_name'],
                        'username'    => $user['username'],
                        'email'       => $user['email'],
                        'phone'       => $user['phone'],
                        'role'        => $role,
                        'permissions' => admin_permissions($role),
                    ];
                    $_SESSION['_csrf_admin'] = bin2hex(random_bytes(32));

                    $roleLabel = $role === 'admin' ? 'Quản trị viên' : 'Nhân viên';
                    flash_set('success', 'Xin chào ' . $user['full_name'] . ' (' . $roleLabel . ')! Chào mừng trở lại Cổng Quản trị.', 'admin');

                    // Không bao giờ chuyển nhầm Admin sang trang khách hàng sau khi đăng nhập
                    redirect('index.php?action=admin');
                }
            }
        }

        $title = 'Đăng nhập Quản trị - TECH STORE Admin';
        $view  = 'admin_login';

        require_once PATH_VIEW . 'main.php';
    }

    // =========================================================
    // 2. ĐĂNG KÝ TÀI KHOẢN KHÁCH HÀNG
    // =========================================================
    public function register(): void
    {
        set_no_cache_headers();

        if (is_customer_logged_in()) {
            redirect('index.php');
        }

        $error = null;
        $old   = [
            'full_name' => '',
            'username'  => '',
            'email'     => '',
            'phone'     => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'full_name' => trim((string) ($_POST['full_name'] ?? '')),
                'username'  => strtolower(trim((string) ($_POST['username'] ?? ''))),
                'email'     => strtolower(trim((string) ($_POST['email'] ?? ''))),
                'phone'     => trim((string) ($_POST['phone'] ?? '')),
            ];

            $password        = (string) ($_POST['password'] ?? '');
            $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
            $agree           = isset($_POST['agree']);

            if (!csrf_verify('customer')) {
                $error = 'Phiên làm việc đã hết hạn, vui lòng thử lại!';
            } elseif (
                $old['full_name'] === '' || $old['username'] === '' ||
                $old['email'] === '' || $old['phone'] === '' ||
                $password === '' || $confirmPassword === ''
            ) {
                $error = 'Vui lòng nhập đầy đủ tất cả các trường!';
            } elseif (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 100) {
                $error = 'Họ và tên phải có độ dài từ 2 đến 100 ký tự!';
            } elseif (!preg_match('/^[a-z0-9_]{3,30}$/', $old['username'])) {
                $error = 'Tên đăng nhập chỉ gồm chữ không dấu, số, dấu gạch dưới và dài 3 - 30 ký tự!';
            } elseif (in_array($old['username'], ['admin', 'administrator', 'root', 'staff'], true)) {
                $error = "Tên đăng nhập '{$old['username']}' là tài khoản quản trị hệ thống!";
            } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Địa chỉ email không hợp lệ!';
            } elseif (!preg_match('/^0\d{9}$/', $old['phone'])) {
                $error = 'Số điện thoại phải bắt đầu bằng số 0 và gồm đúng 10 chữ số!';
            } elseif (mb_strlen($password) < 6) {
                $error = 'Mật khẩu phải có tối thiểu 6 ký tự!';
            } elseif ($password !== $confirmPassword) {
                $error = 'Mật khẩu nhập lại không trùng khớp!';
            } elseif (!$agree) {
                $error = 'Bạn cần đồng ý với điều khoản dịch vụ để tạo tài khoản!';
            } elseif ($this->userModel->findByUsername($old['username'])) {
                $error = "Tên đăng nhập \"{$old['username']}\" đã có người sử dụng!";
            } elseif ($this->userModel->findByEmail($old['email'])) {
                $error = "Địa chỉ email \"{$old['email']}\" đã được đăng ký tài khoản khác!";
            } else {
                try {
                    $this->userModel->create([
                        'full_name' => $old['full_name'],
                        'username'  => $old['username'],
                        'email'     => $old['email'],
                        'phone'     => $old['phone'],
                        'password'  => hash_password($password),
                        'role'      => 'customer',
                    ]);

                    flash_set('success', 'Đăng ký thành công! Vui lòng đăng nhập bằng tài khoản vừa tạo.', 'customer');
                    $redirectTarget = trim((string) ($_POST['redirect'] ?? $_GET['redirect'] ?? ''));
                    $loginTarget = 'index.php?action=login';
                    if (is_safe_redirect_url($redirectTarget) && !str_contains($redirectTarget, 'action=admin')) {
                        $loginTarget .= '&redirect=' . urlencode($redirectTarget);
                    }
                    redirect($loginTarget);
                } catch (PDOException $e) {
                    $error = ((int) $e->getCode() === 23000)
                        ? 'Tên đăng nhập hoặc email đã được sử dụng, vui lòng chọn thông tin khác!'
                        : 'Không thể tạo tài khoản lúc này. Vui lòng thử lại sau!';
                }
            }
        }

        $title = 'Đăng ký tài khoản - TECH STORE';
        $view  = 'register';

        require_once PATH_VIEW . 'main.php';
    }

    // =========================================================
    // 3A. ĐĂNG XUẤT KHÁCH HÀNG (CHỈ hủy phiên TECHSTORE_CUSTOMER_SESSID)
    // =========================================================
    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify('customer')) {
            redirect('index.php');
        }

        unset($_SESSION['customer_auth'], $_SESSION['user']);
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), // TECHSTORE_CUSTOMER_SESSID -> không ảnh hưởng TECHSTORE_ADMIN_SESSID
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        session_start();
        session_regenerate_id(true);

        set_no_cache_headers();
        flash_set('success', 'Bạn đã đăng xuất tài khoản khách hàng thành công.', 'customer');
        redirect('index.php?action=login');
    }

    // =========================================================
    // 3B. ĐĂNG XUẤT QUẢN TRỊ / NHÂN VIÊN (CHỈ hủy phiên TECHSTORE_ADMIN_SESSID)
    // =========================================================
    public function adminLogout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify('admin')) {
            redirect('index.php?action=admin-login');
        }

        unset($_SESSION['admin_auth'], $_SESSION['user']);
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), // TECHSTORE_ADMIN_SESSID -> không ảnh hưởng TECHSTORE_CUSTOMER_SESSID
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        session_start();
        session_regenerate_id(true);

        set_no_cache_headers();
        flash_set('success', 'Bạn đã đăng xuất khỏi Cổng Quản trị thành công.', 'admin');
        redirect('index.php?action=admin-login');
    }
}
