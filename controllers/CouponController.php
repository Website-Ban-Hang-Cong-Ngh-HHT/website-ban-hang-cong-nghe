<?php

/**
 * Controller quản lý mã khuyến mãi (Admin CRUD + Khách hàng áp dụng mã)
 * Dữ liệu được lưu trữ và xác thực trực tiếp trên MySQL (bảng `coupons`).
 */
class CouponController
{
    private CouponModel $couponModel;

    public function __construct()
    {
        $this->couponModel = new CouponModel();
    }

    private function jsonResponse(array $payload, int $statusCode = 200): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        }
        http_response_code($statusCode);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    private function readPayload(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode((string) $raw, true);
        return is_array($data) ? $data : $_POST;
    }

    private function verifyCsrfToken(array $payload, string $area): bool
    {
        return csrf_verify_token($payload['_csrf'] ?? '', $area);
    }

    private function normalizeDateTime(string $input, bool $isEnd = false): ?string
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }
        // Hỗ trợ cả 'YYYY-MM-DDTHH:MM', 'YYYY-MM-DD HH:MM:SS', 'YYYY-MM-DD'
        $trimmed = str_replace('T', ' ', $trimmed);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            $trimmed .= $isEnd ? ' 23:59:59' : ' 00:00:00';
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $trimmed)) {
            $trimmed .= $isEnd ? ':59' : ':00';
        }

        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $trimmed, $tz);
        if (!$dt || $dt->format('Y-m-d H:i:s') !== $trimmed) {
            return null;
        }
        return $dt->format('Y-m-d H:i:s');
    }

    private function formatCouponForClient(array $row): array
    {
        $tz  = new DateTimeZone('Asia/Ho_Chi_Minh');
        $now = new DateTimeImmutable('now', $tz);
        $startDt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $row['start_date'], $tz);
        $endDt   = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $row['end_date'], $tz);

        $isActive  = (int) ($row['is_active'] ?? 0) === 1;
        $maxUses   = $row['max_uses'] !== null ? (int) $row['max_uses'] : null;
        $usedCount = (int) ($row['used_count'] ?? 0);

        $effectiveState = 'active';
        $effectiveLabel = 'Đang hoạt động';
        if (!$isActive) {
            $effectiveState = 'inactive';
            $effectiveLabel = 'Ngừng hoạt động';
        } elseif ($startDt && $now < $startDt) {
            $effectiveState = 'scheduled';
            $effectiveLabel = 'Chưa bắt đầu';
        } elseif ($endDt && $now > $endDt) {
            $effectiveState = 'expired';
            $effectiveLabel = 'Đã hết hạn';
        } elseif ($maxUses !== null && $usedCount >= $maxUses) {
            $effectiveState = 'exhausted';
            $effectiveLabel = 'Hết lượt dùng';
        }

        return [
            'id'             => (int) $row['id'],
            'code'           => (string) $row['code'],
            'description'    => (string) ($row['description'] ?? ''),
            'discountType'   => (string) $row['discount_type'],
            'discountValue'  => (int) $row['discount_value'],
            'maxDiscount'    => $row['max_discount'] !== null ? (int) $row['max_discount'] : null,
            'minOrderAmount' => (int) ($row['min_order_amount'] ?? 0),
            'maxUses'        => $maxUses,
            'usedCount'      => $usedCount,
            'startDate'      => (string) $row['start_date'],
            'endDate'        => (string) $row['end_date'],
            'startDateInput' => $startDt ? $startDt->format('Y-m-d\TH:i') : '',
            'endDateInput'   => $endDt ? $endDt->format('Y-m-d\TH:i') : '',
            'startDateLabel' => $startDt ? $startDt->format('d/m/Y H:i') : (string) $row['start_date'],
            'endDateLabel'   => $endDt ? $endDt->format('d/m/Y H:i') : (string) $row['end_date'],
            'isActive'       => $isActive,
            'effectiveState' => $effectiveState,
            'effectiveLabel' => $effectiveLabel,
        ];
    }

    /**
     * Admin: Lấy danh sách toàn bộ mã khuyến mãi trong MySQL
     */
    public function index(): void
    {
        if (!is_admin_logged_in() || !admin_has_permission('coupons')) {
            $this->jsonResponse(['success' => false, 'message' => 'Bạn không có quyền Admin để quản lý mã khuyến mãi!'], 403);
            return;
        }

        try {
            $rows = $this->couponModel->all();
            $list = array_map([$this, 'formatCouponForClient'], $rows);
            $this->jsonResponse(['success' => true, 'coupons' => $list]);
        } catch (Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Không thể tải danh sách mã khuyến mãi.'], 500);
        }
    }

    /**
     * Admin: Tạo mới hoặc cập nhật mã khuyến mãi vào MySQL
     */
    public function save(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!is_admin_logged_in() || !admin_has_permission('coupons')) {
            $this->jsonResponse(['success' => false, 'message' => 'Bạn không có quyền Admin để tạo/sửa mã khuyến mãi!'], 403);
            return;
        }

        $payload = $this->readPayload();
        if (!$this->verifyCsrfToken($payload, 'admin')) {
            $this->jsonResponse(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang!'], 403);
            return;
        }

        $id            = (int) ($payload['id'] ?? 0);
        $code          = strtoupper(trim((string) ($payload['code'] ?? '')));
        $description   = trim((string) ($payload['description'] ?? ''));
        $discountType  = trim((string) ($payload['discountType'] ?? 'fixed'));
        $discountValue = filter_var($payload['discountValue'] ?? null, FILTER_VALIDATE_INT);
        $rawMaxDisc    = $payload['maxDiscount'] ?? null;
        $minOrder      = filter_var($payload['minOrderAmount'] ?? 0, FILTER_VALIDATE_INT);
        $rawMaxUses    = $payload['maxUses'] ?? null;
        $startDate     = $this->normalizeDateTime((string) ($payload['startDate'] ?? ''), false);
        $endDate       = $this->normalizeDateTime((string) ($payload['endDate'] ?? ''), true);
        $isActive      = isset($payload['isActive']) ? ((int) $payload['isActive'] === 1 || $payload['isActive'] === true) : true;

        if (!preg_match('/^[A-Z0-9_-]{3,50}$/', $code)) {
            $this->jsonResponse(['success' => false, 'message' => 'Mã khuyến mãi chỉ gồm chữ in hoa, số, gạch ngang/dưới (từ 3 - 50 ký tự)!'], 422);
            return;
        }

        if (!in_array($discountType, ['percent', 'fixed'], true)) {
            $this->jsonResponse(['success' => false, 'message' => 'Loại giảm giá không hợp lệ (chỉ hỗ trợ phần trăm hoặc số tiền cố định)!'], 422);
            return;
        }

        if ($discountValue === false || $discountValue <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Giá trị giảm phải là số nguyên lớn hơn 0!'], 422);
            return;
        }

        if ($discountType === 'percent' && $discountValue > 100) {
            $this->jsonResponse(['success' => false, 'message' => 'Phần trăm giảm giá phải nằm trong khoảng 1% - 100%!'], 422);
            return;
        }

        $maxDiscount = null;
        if ($discountType === 'percent' && $rawMaxDisc !== null && trim((string) $rawMaxDisc) !== '') {
            $parsedMaxDisc = filter_var($rawMaxDisc, FILTER_VALIDATE_INT);
            if ($parsedMaxDisc === false || $parsedMaxDisc <= 0) {
                $this->jsonResponse(['success' => false, 'message' => 'Mức giảm tối đa phải lớn hơn 0 hoặc để trống!'], 422);
                return;
            }
            $maxDiscount = $parsedMaxDisc;
        }

        if ($minOrder === false || $minOrder < 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Đơn hàng tối thiểu không được là số âm!'], 422);
            return;
        }

        $maxUses = null;
        if ($rawMaxUses !== null && trim((string) $rawMaxUses) !== '') {
            $parsedMaxUses = filter_var($rawMaxUses, FILTER_VALIDATE_INT);
            if ($parsedMaxUses === false || $parsedMaxUses < 1) {
                $this->jsonResponse(['success' => false, 'message' => 'Số lượt sử dụng tối đa phải >= 1 (hoặc để trống nếu không giới hạn)!'], 422);
                return;
            }
            $maxUses = $parsedMaxUses;
        }

        if (!$startDate || !$endDate) {
            $this->jsonResponse(['success' => false, 'message' => 'Vui lòng chọn ngày bắt đầu và ngày kết thúc hợp lệ!'], 422);
            return;
        }

        if (strtotime($startDate) > strtotime($endDate)) {
            $this->jsonResponse(['success' => false, 'message' => 'Ngày bắt đầu không được lớn hơn ngày kết thúc!'], 422);
            return;
        }

        if ($description === '') {
            $description = ($discountType === 'percent')
                ? "Giảm {$discountValue}%" . ($maxDiscount ? ' (tối đa ' . number_format($maxDiscount, 0, ',', '.') . ' ₫)' : '')
                : 'Giảm ' . number_format($discountValue, 0, ',', '.') . ' ₫';
        }

        try {
            $existingByCode = $this->couponModel->findByCode($code);
            if ($existingByCode && (int) $existingByCode['id'] !== $id) {
                $this->jsonResponse(['success' => false, 'message' => 'Mã khuyến mãi "' . $code . '" đã tồn tại trong hệ thống!'], 422);
                return;
            }

            $saveData = [
                'code'             => $code,
                'description'      => $description,
                'discount_type'    => $discountType,
                'discount_value'   => $discountValue,
                'max_discount'     => $maxDiscount,
                'min_order_amount' => $minOrder,
                'max_uses'         => $maxUses,
                'start_date'       => $startDate,
                'end_date'         => $endDate,
                'is_active'        => $isActive ? 1 : 0,
            ];

            if ($id > 0) {
                $current = $this->couponModel->findById($id);
                if (!$current) {
                    $this->jsonResponse(['success' => false, 'message' => 'Không tìm thấy mã khuyến mãi cần sửa!'], 404);
                    return;
                }
                $this->couponModel->update($id, $saveData);
                $savedRow = $this->couponModel->findById($id);
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Cập nhật mã khuyến mãi "' . $code . '" thành công!',
                    'coupon'  => $this->formatCouponForClient($savedRow),
                ]);
                return;
            }

            $newId = $this->couponModel->create($saveData);
            $savedRow = $this->couponModel->findById($newId);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Tạo mã khuyến mãi "' . $code . '" thành công! Khách hàng có thể sử dụng ngay.',
                'coupon'  => $this->formatCouponForClient($savedRow),
            ]);
        } catch (Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Không thể lưu mã khuyến mãi vào cơ sở dữ liệu.'], 500);
        }
    }

    /**
     * Admin: Bật / Tắt trạng thái hoạt động của mã khuyến mãi
     */
    public function toggle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!is_admin_logged_in() || !admin_has_permission('coupons')) {
            $this->jsonResponse(['success' => false, 'message' => 'Bạn không có quyền Admin để bật/tắt mã khuyến mãi!'], 403);
            return;
        }

        $payload = $this->readPayload();
        if (!$this->verifyCsrfToken($payload, 'admin')) {
            $this->jsonResponse(['success' => false, 'message' => 'Phiên làm việc đã hết hạn.'], 403);
            return;
        }

        $id = (int) ($payload['id'] ?? 0);
        $current = $this->couponModel->findById($id);
        if (!$current) {
            $this->jsonResponse(['success' => false, 'message' => 'Không tìm thấy mã khuyến mãi!'], 404);
            return;
        }

        $newState = ((int) $current['is_active'] === 1) ? 0 : 1;
        $this->couponModel->toggleStatus($id, $newState);
        $updated = $this->couponModel->findById($id);

        $this->jsonResponse([
            'success' => true,
            'message' => $newState === 1
                ? 'Đã bật hoạt động mã "' . $current['code'] . '"!'
                : 'Đã tắt mã "' . $current['code'] . '"! Khách hàng sẽ không thể sử dụng.',
            'coupon'  => $this->formatCouponForClient($updated),
        ]);
    }

    /**
     * Admin: Xóa mã khuyến mãi an toàn (không ảnh hưởng lịch sử đơn hàng cũ trong bảng orders)
     */
    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!is_admin_logged_in() || !admin_has_permission('coupons')) {
            $this->jsonResponse(['success' => false, 'message' => 'Bạn không có quyền Admin để xóa mã khuyến mãi!'], 403);
            return;
        }

        $payload = $this->readPayload();
        if (!$this->verifyCsrfToken($payload, 'admin')) {
            $this->jsonResponse(['success' => false, 'message' => 'Phiên làm việc đã hết hạn.'], 403);
            return;
        }

        $id = (int) ($payload['id'] ?? 0);
        $current = $this->couponModel->findById($id);
        if (!$current) {
            $this->jsonResponse(['success' => false, 'message' => 'Không tìm thấy mã khuyến mãi cần xóa!'], 404);
            return;
        }

        $this->couponModel->delete($id);
        $this->jsonResponse([
            'success' => true,
            'message' => 'Đã xóa mã khuyến mãi "' . $current['code'] . '" an toàn!',
        ]);
    }

    /**
     * Khách hàng: Kiểm tra và áp dụng mã khuyến mãi trực tiếp từ MySQL (CHƯA trừ lượt dùng)
     */
    public function apply(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!is_customer_logged_in()) {
            $this->jsonResponse(['success' => false, 'message' => 'Vui lòng đăng nhập tài khoản khách hàng để sử dụng mã khuyến mãi!'], 401);
            return;
        }

        $payload = $this->readPayload();
        if (!$this->verifyCsrfToken($payload, 'customer')) {
            $this->jsonResponse(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang!'], 403);
            return;
        }

        $code        = strtoupper(trim((string) ($payload['code'] ?? '')));
        $subtotal    = filter_var($payload['subtotal'] ?? null, FILTER_VALIDATE_INT);
        $shippingFee = filter_var($payload['shippingFee'] ?? 0, FILTER_VALIDATE_INT);
        if ($subtotal === false || $subtotal <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Tổng tiền hàng không hợp lệ!'], 422);
            return;
        }
        if ($shippingFee === false || $shippingFee < 0) {
            $shippingFee = 0;
        }

        try {
            $check = $this->couponModel->validateAndCalculate($code, $subtotal, current_customer());
            if (!$check['valid']) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => $check['message'],
                ], 422);
                return;
            }

            $coupon = $check['coupon'];
            $discountAmount = (int) $check['discountAmount'];
            $finalTotal = max(0, $subtotal - $discountAmount) + $shippingFee;

            $this->jsonResponse([
                'success'        => true,
                'message'        => $check['message'],
                'coupon'         => [
                    'code'          => (string) $coupon['code'],
                    'description'   => (string) ($coupon['description'] ?? ''),
                    'discountType'  => (string) $coupon['discount_type'],
                    'discountValue' => (int) $coupon['discount_value'],
                    'maxDiscount'   => $coupon['max_discount'] !== null ? (int) $coupon['max_discount'] : null,
                    'minOrderAmount'=> (int) ($coupon['min_order_amount'] ?? 0),
                ],
                'subtotal'       => $subtotal,
                'shippingFee'    => $shippingFee,
                'discountAmount' => $discountAmount,
                'finalTotal'     => $finalTotal,
            ]);
        } catch (Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Không thể kiểm tra mã khuyến mãi lúc này.'], 500);
        }
    }
}
