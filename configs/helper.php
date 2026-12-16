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

if (!function_exists('current_user')) {
    // Thông tin người dùng đang đăng nhập (lưu trong session sau khi xác thực MySQL)
    function current_user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return !empty($_SESSION['user']);
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool
    {
        return (current_user()['role'] ?? '') === 'admin';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }
}

if (!function_exists('csrf_field')) {
    // In thẻ hidden chứa token vào form
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('csrf_verify')) {
    function csrf_verify(): bool
    {
        $token = $_POST['_csrf'] ?? '';

        return is_string($token)
            && !empty($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $token);
    }
}

if (!function_exists('flash_set')) {
    // Ghi thông báo dùng một lần (hiển thị sau khi redirect)
    function flash_set(string $type, string $message): void
    {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('flash_get')) {
    function flash_get(): ?array
    {
        if (empty($_SESSION['_flash'])) {
            return null;
        }

        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);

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
