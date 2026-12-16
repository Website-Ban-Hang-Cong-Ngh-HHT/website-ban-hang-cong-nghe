<?php

if (!function_exists('debug')) {
    function debug($data)
    {
        echo '<pre>';
        print_r($data);
        die;
    }
}

if (!function_exists('e')) {
    // Escape dữ liệu trước khi in ra HTML (chống XSS)
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('is_safe_redirect_url')) {
    // Chỉ cho phép chuyển hướng nội bộ về index.php (chống Open Redirect & Header Injection)
    function is_safe_redirect_url(string $url): bool
    {
        return $url !== '' && preg_match('/^index\.php(\?[^\r\n]*)?$/', $url) === 1;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url): void
    {
        $safeUrl = str_replace(["\r", "\n"], '', $url);
        if (!headers_sent()) {
            header('Location: ' . $safeUrl);
            exit;
        }
        echo '<script>window.location.href = ' . json_encode($safeUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>';
        exit;
    }
}

if (!function_exists('current_auth_area')) {
    // Khu vực phiên hiện tại: 'admin' (Quản trị/Nhân viên) hoặc 'customer' (Khách hàng)
    function current_auth_area(): string
    {
        return (defined('APP_AUTH_AREA') && APP_AUTH_AREA === 'admin') ? 'admin' : 'customer';
    }
}

if (!function_exists('is_admin_role')) {
    function is_admin_role(?string $role): bool
    {
        return in_array((string) $role, ['admin', 'staff'], true);
    }
}

if (!function_exists('admin_permissions')) {
    /**
     * Ma trận phân quyền khu vực quản trị:
     * - admin: toàn quyền hệ thống
     * - staff: nhân viên vận hành bán hàng (không quản lý tài khoản hệ thống, cài đặt, mã KM, báo cáo doanh thu tổng)
     */
    function admin_permissions(string $role): array
    {
        if ($role === 'admin') {
            return [
                'dashboard',
                'products',
                'categories',
                'orders',
                'customers',
                'comments',
                'coupons',
                'analytics',
                'accounts',
                'settings',
            ];
        }
        if ($role === 'staff') {
            return [
                'dashboard',
                'products',
                'categories',
                'orders',
                'customers',
                'comments',
            ];
        }
        return [];
    }
}

if (!function_exists('current_admin')) {
    // Phiên đăng nhập riêng cho Admin / Nhân viên (độc lập hoàn toàn với Khách hàng)
    function current_admin(): ?array
    {
        $admin = $_SESSION['admin_auth'] ?? null;
        if (!is_array($admin) || (int) ($admin['id'] ?? 0) <= 0 || !is_admin_role($admin['role'] ?? '')) {
            return null;
        }
        return $admin;
    }
}

if (!function_exists('is_admin_logged_in')) {
    function is_admin_logged_in(): bool
    {
        return current_admin() !== null;
    }
}

if (!function_exists('is_super_admin')) {
    function is_super_admin(): bool
    {
        return (current_admin()['role'] ?? '') === 'admin';
    }
}

if (!function_exists('is_staff')) {
    function is_staff(): bool
    {
        return (current_admin()['role'] ?? '') === 'staff';
    }
}

if (!function_exists('admin_has_permission')) {
    function admin_has_permission(string $permission): bool
    {
        $admin = current_admin();
        if (!$admin) {
            return false;
        }
        return in_array($permission, admin_permissions((string) ($admin['role'] ?? '')), true);
    }
}

if (!function_exists('current_customer')) {
    // Phiên đăng nhập riêng cho Khách hàng (độc lập hoàn toàn với Admin / Nhân viên)
    function current_customer(): ?array
    {
        $customer = $_SESSION['customer_auth'] ?? null;
        if (!is_array($customer) || (int) ($customer['id'] ?? 0) <= 0 || ($customer['role'] ?? '') !== 'customer') {
            return null;
        }
        return $customer;
    }
}

if (!function_exists('is_customer_logged_in')) {
    function is_customer_logged_in(): bool
    {
        return current_customer() !== null;
    }
}

if (!function_exists('current_user')) {
    // Trả về tài khoản đang đăng nhập theo đúng khu vực hiện tại (không bao giờ lấy chéo)
    function current_user(): ?array
    {
        return current_auth_area() === 'admin' ? current_admin() : current_customer();
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return current_user() !== null;
    }
}

if (!function_exists('is_admin')) {
    // Chỉ đúng khi có session Admin/Nhân viên hợp lệ trong khu vực quản trị
    function is_admin(): bool
    {
        return is_admin_logged_in();
    }
}

if (!function_exists('set_no_cache_headers')) {
    // Chống trình duyệt lưu cache / bfcache cho trang riêng tư và sau khi đăng xuất
    function set_no_cache_headers(): void
    {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Cache-Control: post-check=0, pre-check=0', false);
            header('Pragma: no-cache');
            header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
        }
    }
}

if (!function_exists('csrf_session_key')) {
    function csrf_session_key(?string $area = null): string
    {
        $target = $area ?? current_auth_area();
        return $target === 'admin' ? '_csrf_admin' : '_csrf_customer';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(?string $area = null): string
    {
        $key = csrf_session_key($area);
        if (empty($_SESSION[$key])) {
            $_SESSION[$key] = bin2hex(random_bytes(32));
        }

        return $_SESSION[$key];
    }
}

if (!function_exists('csrf_field')) {
    // In thẻ hidden chứa token vào form theo đúng khu vực
    function csrf_field(?string $area = null): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(csrf_token($area)) . '">';
    }
}

if (!function_exists('csrf_verify_token')) {
    function csrf_verify_token($token, ?string $area = null): bool
    {
        $key = csrf_session_key($area);
        return is_string($token)
            && !empty($_SESSION[$key])
            && hash_equals($_SESSION[$key], $token);
    }
}

if (!function_exists('csrf_verify')) {
    function csrf_verify(?string $area = null): bool
    {
        return csrf_verify_token($_POST['_csrf'] ?? '', $area);
    }
}

if (!function_exists('flash_session_key')) {
    function flash_session_key(?string $area = null): string
    {
        $target = $area ?? current_auth_area();
        return $target === 'admin' ? '_flash_admin' : '_flash_customer';
    }
}

if (!function_exists('flash_set')) {
    // Ghi thông báo dùng một lần riêng theo khu vực (hiển thị sau khi redirect)
    function flash_set(string $type, string $message, ?string $area = null): void
    {
        $_SESSION[flash_session_key($area)] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('flash_get')) {
    function flash_get(?string $area = null): ?array
    {
        $key = flash_session_key($area);
        if (empty($_SESSION[$key])) {
            return null;
        }

        $flash = $_SESSION[$key];
        unset($_SESSION[$key]);

        return $flash;
    }
}

if (!function_exists('hash_password')) {
    // Mã hoá mật khẩu theo chế độ PASSWORD_MODE trong configs/env.php
    function hash_password(string $plainPassword): string
    {
        if (defined('PASSWORD_MODE') && PASSWORD_MODE === 'hash') {
            return password_hash($plainPassword, PASSWORD_DEFAULT);
        }

        // Chế độ 'plain': lưu nguyên văn để dễ quan sát trong MySQL (chỉ dùng cho demo/học tập)
        return $plainPassword;
    }
}

if (!function_exists('verify_password')) {
    // Kiểm tra mật khẩu nhập vào với dữ liệu đang lưu trong MySQL.
    // Hỗ trợ cả tài khoản cũ đã lưu hash và tài khoản mới lưu chữ thường.
    function verify_password(string $plainPassword, string $storedPassword): bool
    {
        if (password_verify($plainPassword, $storedPassword)) {
            return true;
        }

        return hash_equals($storedPassword, $plainPassword);
    }
}

if (!function_exists('upload_file')) {
    function upload_file($folder, $file)
    {
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new Exception('File tải lên không hợp lệ!');
        }

        $maxSize = 5 * 1024 * 1024; // 5MB
        if (($file['size'] ?? 0) > $maxSize) {
            throw new Exception('Dung lượng file vượt quá giới hạn 5MB!');
        }

        $safeFolder = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $folder);
        if ($safeFolder === '') {
            $safeFolder = 'general';
        }

        $originalName = basename((string) ($file['name'] ?? ''));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($extension, $allowedExt, true)) {
            throw new Exception('Chỉ cho phép tải lên ảnh định dạng JPG, PNG, GIF hoặc WEBP!');
        }

        $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
        $targetDir = PATH_ASSETS_UPLOADS . $safeFolder . '/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $targetFile = $safeFolder . '/' . time() . '-' . ($safeBase ?: 'img') . '.' . $extension;

        if (move_uploaded_file($file['tmp_name'], PATH_ASSETS_UPLOADS . $targetFile)) {
            return $targetFile;
        }

        throw new Exception('Upload file không thành công!');
    }
}

if (!function_exists('kiem_tra_chuyen_trang_thai_don_hang')) {
    /**
     * Kiểm tra điều kiện chuyển trạng thái đơn hàng (PHP 1 cơ bản)
     * Quy tắc:
     * 1. Đi đúng thứ tự 1 chiều: pending -> confirmed -> processing -> shipping -> completed
     * 2. Không nhảy cóc, không quay ngược
     * 3. Chỉ được hủy (cancelled) khi đang ở pending (Chờ xác nhận) hoặc confirmed (Đã xác nhận)
     * 4. Khi đã completed hoặc cancelled thì khóa vĩnh viễn
     */
    function kiem_tra_chuyen_trang_thai_don_hang(string $trangThaiCu, string $trangThaiMoi): array
    {
        $tenTrangThai = [
            'pending'    => 'Chờ xác nhận',
            'confirmed'  => 'Đã xác nhận',
            'processing' => 'Đang chuẩn bị hàng',
            'shipping'   => 'Đang giao hàng',
            'completed'  => 'Đã giao thành công',
            'cancelled'  => 'Đã hủy',
        ];

        // Kiểm tra mã trạng thái có tồn tại không
        if (!isset($tenTrangThai[$trangThaiCu]) || !isset($tenTrangThai[$trangThaiMoi])) {
            return [
                'hopLe'    => false,
                'thongBao' => 'Trạng thái đơn hàng không hợp lệ!',
            ];
        }

        // Nếu chọn trùng trạng thái hiện tại
        if ($trangThaiCu === $trangThaiMoi) {
            return [
                'hopLe'    => false,
                'thongBao' => 'Đơn hàng hiện đã ở trạng thái "' . $tenTrangThai[$trangThaiCu] . '".',
            ];
        }

        // Nếu đơn đã hoàn thành hoặc đã hủy thì khóa vĩnh viễn
        if ($trangThaiCu === 'completed') {
            return [
                'hopLe'    => false,
                'thongBao' => 'Đơn hàng đã giao thành công, trạng thái đã được khóa vĩnh viễn và không thể chỉnh sửa!',
            ];
        }
        if ($trangThaiCu === 'cancelled') {
            return [
                'hopLe'    => false,
                'thongBao' => 'Đơn hàng đã hủy, không được phép khôi phục hoặc chuyển sang trạng thái khác!',
            ];
        }

        // Bảng quy định các trạng thái kế tiếp hợp lệ cho từng bước
        $cacBuocHopLe = [
            'pending'    => ['confirmed', 'cancelled'],  // Chờ xác nhận -> Đã xác nhận hoặc Hủy
            'confirmed'  => ['processing', 'cancelled'], // Đã xác nhận -> Đang chuẩn bị hàng hoặc Hủy
            'processing' => ['shipping'],                // Đang chuẩn bị hàng -> Đang giao hàng
            'shipping'   => ['completed'],               // Đang giao hàng -> Đã giao thành công
        ];

        $choPhep = $cacBuocHopLe[$trangThaiCu] ?? [];

        if (!in_array($trangThaiMoi, $choPhep, true)) {
            if ($trangThaiMoi === 'cancelled') {
                return [
                    'hopLe'    => false,
                    'thongBao' => 'Chỉ được phép hủy đơn hàng khi đang ở trạng thái "Chờ xác nhận" hoặc "Đã xác nhận"!',
                ];
            }

            // Kiểm tra quay ngược trạng thái
            $thuTu = [
                'pending'    => 1,
                'confirmed'  => 2,
                'processing' => 3,
                'shipping'   => 4,
                'completed'  => 5,
            ];
            if (isset($thuTu[$trangThaiMoi]) && isset($thuTu[$trangThaiCu]) && $thuTu[$trangThaiMoi] < $thuTu[$trangThaiCu]) {
                return [
                    'hopLe'    => false,
                    'thongBao' => 'Không được phép quay ngược từ "' . $tenTrangThai[$trangThaiCu] . '" về "' . $tenTrangThai[$trangThaiMoi] . '"!',
                ];
            }

            return [
                'hopLe'    => false,
                'thongBao' => 'Không được nhảy cóc trạng thái! Từ "' . $tenTrangThai[$trangThaiCu] . '" chỉ được chuyển sang trạng thái kế tiếp hợp lệ.',
            ];
        }

        return [
            'hopLe'    => true,
            'thongBao' => 'Hợp lệ',
        ];
    }
}
