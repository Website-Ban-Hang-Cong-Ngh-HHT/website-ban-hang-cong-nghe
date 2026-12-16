<?php

class OrderController
{
    public function placeOrder(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Dữ liệu gửi lên không hợp lệ.']);
            return;
        }

        if (!is_logged_in()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để đặt hàng.']);
            return;
        }

        $token = $payload['_csrf'] ?? '';
        if (!is_string($token) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.']);
            return;
        }

        $items    = $payload['items'] ?? null;
        $customer = $payload['customer'] ?? [];
        $method   = $payload['fulfillmentMethod'] ?? 'delivery';

        $requiredCustomerFields = ['fullName', 'phone', 'fullAddress'];
        $validCustomer = is_array($customer);
        foreach ($requiredCustomerFields as $field) {
            $validCustomer = $validCustomer && trim((string) ($customer[$field] ?? '')) !== '';
        }

        if (!is_array($items) || empty($items) || !$validCustomer || !in_array($method, ['delivery', 'pickup'], true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Thông tin đơn hàng không hợp lệ.']);
            return;
        }

        $phone = trim((string) ($customer['phone'] ?? ''));
        if (!preg_match('/^0\d{9}$/', $phone)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Số điện thoại nhận hàng phải gồm 10 chữ số và bắt đầu bằng số 0.']);
            return;
        }

        $subtotal = 0;
        foreach ($items as $item) {
            if (!is_array($item)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Danh sách sản phẩm không hợp lệ.']);
                return;
            }
            $qty   = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            $stock = filter_var($item['maxStock'] ?? null, FILTER_VALIDATE_INT);
            $price = filter_var($item['price'] ?? null, FILTER_VALIDATE_INT);
            if ($qty === false || $stock === false || $price === false || $price <= 0 || $qty < 1 || $stock < 0 || $qty > $stock) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Số lượng hoặc đơn giá sản phẩm không hợp lệ / vượt quá tồn kho. Vui lòng cập nhật giỏ hàng.']);
                return;
            }
            $subtotal += $price * $qty;
        }

        $shippingFee = filter_var($payload['shippingFee'] ?? 0, FILTER_VALIDATE_INT);
        if ($shippingFee === false || $shippingFee < 0) {
            $shippingFee = 0;
        }

        // BẢO MẬT: Tuyệt đối KHÔNG tin giá trị `discount` gửi từ trình duyệt/JavaScript.
        // Luôn kiểm tra và tính lại mức giảm trực tiếp từ bảng `coupons` trong MySQL phía PHP!
        $couponCode       = strtoupper(trim((string) ($payload['couponCode'] ?? '')));
        $discount         = 0;
        $appliedCouponId  = null;
        $couponModel      = null;

        if ($couponCode !== '') {
            $couponModel = new CouponModel();
            if (!$couponModel->tableExists()) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Hệ thống mã khuyến mãi chưa được khởi tạo trong cơ sở dữ liệu.']);
                return;
            }

            $check = $couponModel->validateAndCalculate($couponCode, $subtotal, current_user());
            if (!$check['valid']) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => $check['message']]);
                return;
            }

            $discount        = (int) $check['discountAmount'];
            $appliedCouponId = (int) $check['coupon']['id'];
            $couponCode      = (string) $check['coupon']['code'];
        }

        // Giảm giá chỉ áp lên tổng tiền hàng (không bao giờ âm và không làm sai phí vận chuyển)
        $discountedSubtotal = max(0, $subtotal - $discount);
        $total              = $discountedSubtotal + $shippingFee;

        $rawPayment = trim((string) ($payload['paymentMethod'] ?? 'COD'));
        $paymentMethod = in_array($rawPayment, ['COD', 'BANK', 'Chuyển khoản ngân hàng', 'Thanh toán khi nhận hàng (COD)'], true)
            ? $rawPayment
            : 'COD';

        $authUser = current_user();
        $email = trim((string) ($customer['email'] ?? ''));
        if ($email === '' && !empty($authUser['email'])) {
            $email = (string) $authUser['email'];
        }

        $consumedCoupon = false;
        try {
            $orderModel = new OrderModel();
            if (!$orderModel->tableExists()) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Bảng đơn hàng chưa được khởi tạo trong cơ sở dữ liệu.']);
                return;
            }

            // Trừ lượt sử dụng nguyên tử (atomic) đúng lúc xác nhận tạo đơn hàng, chống vượt quá giới hạn khi nhiều khách đặt cùng lúc
            if ($appliedCouponId !== null && $couponModel !== null) {
                $consumedCoupon = $couponModel->consumeUsageAtomically($appliedCouponId);
                if (!$consumedCoupon) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'message' => 'Mã khuyến mãi "' . $couponCode . '" vừa hết lượt sử dụng hoặc đã bị tạm ngưng!']);
                    return;
                }
            }

            $orderNote = trim((string) ($customer['note'] ?? ''));
            if ($couponCode !== '' && $discount > 0) {
                $couponTag = '[Mã KM: ' . $couponCode . ' - Giảm ' . number_format($discount, 0, ',', '.') . ' ₫]';
                $orderNote = $orderNote !== '' ? ($orderNote . ' ' . $couponTag) : $couponTag;
            }

            $orderId = 'DH' . strtoupper(bin2hex(random_bytes(4)));
            $orderModel->create([
                'order_code'         => $orderId,
                'customer_name'      => trim((string) ($customer['fullName'] ?? '')),
                'phone'              => $phone,
                'email'              => $email,
                'address'            => trim((string) ($customer['fullAddress'] ?? '')),
                'note'               => $orderNote,
                'fulfillment_method' => $method,
                'payment_method'     => $paymentMethod,
                'total'              => $total,
                'items'              => json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'status'             => 'pending',
            ]);

            echo json_encode([
                'success'     => true,
                'orderId'     => $orderId,
                'subtotal'    => $subtotal,
                'discount'    => $discount,
                'shippingFee' => $shippingFee,
                'total'       => $total,
                'couponCode'  => $couponCode,
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $exception) {
            if ($consumedCoupon && $appliedCouponId !== null && $couponModel !== null) {
                try {
                    $couponModel->releaseUsage($appliedCouponId);
                } catch (Throwable $ignore) {
                }
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Không thể lưu đơn hàng. Vui lòng thử lại sau.']);
        }
    }

    /**
     * Cập nhật trạng thái đơn hàng dành cho Admin (Kiểm tra chặt chẽ phía máy chủ PHP)
     */
    public function updateStatus(): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
            return;
        }

        // 1. Kiểm tra đăng nhập & quyền Admin
        if (!is_logged_in() || !is_admin()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền Admin để cập nhật trạng thái đơn hàng!']);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        // 2. Kiểm tra CSRF token
        $token = $payload['_csrf'] ?? '';
        if (!is_string($token) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.']);
            return;
        }

        $orderId       = trim((string) ($payload['orderId'] ?? ''));
        $currentStatus = trim((string) ($payload['currentStatus'] ?? ''));
        $newStatus     = trim((string) ($payload['newStatus'] ?? ''));

        if ($orderId === '' || $newStatus === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Thiếu mã đơn hàng hoặc trạng thái mới!']);
            return;
        }

        // 3. Nếu bảng orders tồn tại trong MySQL, lấy trạng thái thật từ DB để kiểm tra và cập nhật
        try {
            $orderModel = new OrderModel();
            if ($orderModel->tableExists()) {
                $row = $orderModel->findByCode($orderId);

                if ($row) {
                    $dbStatus = (string) ($row['status'] ?? 'pending');
                    $ketQua = kiem_tra_chuyen_trang_thai_don_hang($dbStatus, $newStatus);
                    if (!$ketQua['hopLe']) {
                        http_response_code(422);
                        echo json_encode(['success' => false, 'message' => $ketQua['thongBao']]);
                        return;
                    }

                    $orderModel->updateStatus($orderId, $newStatus);

                    echo json_encode([
                        'success'   => true,
                        'newStatus' => $newStatus,
                        'message'   => 'Cập nhật trạng thái đơn hàng thành công!'
                    ]);
                    return;
                }
            }
        } catch (Throwable $e) {
            // Tiếp tục kiểm tra logic chuyển trạng thái nếu dự án lưu đơn ở localStorage
        }

        // 4. Kiểm tra điều kiện chuyển trạng thái bằng hàm PHP cơ bản
        $ketQua = kiem_tra_chuyen_trang_thai_don_hang($currentStatus, $newStatus);
        if (!$ketQua['hopLe']) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $ketQua['thongBao']]);
            return;
        }

        echo json_encode([
            'success'   => true,
            'newStatus' => $newStatus,
            'message'   => 'Cập nhật trạng thái đơn hàng hợp lệ!'
        ]);
    }

    /**
     * Khách hàng hủy đơn hàng của chính mình (chỉ khi ở trạng thái pending hoặc confirmed)
     */
    public function cancelOrder(): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
            return;
        }

        if (!is_logged_in()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để hủy đơn hàng!']);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $token = $payload['_csrf'] ?? '';
        if (!is_string($token) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.']);
            return;
        }

        $orderId = trim((string) ($payload['orderId'] ?? ''));
        if ($orderId === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Thiếu mã đơn hàng cần hủy!']);
            return;
        }

        try {
            $orderModel = new OrderModel();
            if ($orderModel->tableExists()) {
                $row = $orderModel->findByCode($orderId);
                if ($row) {
                    $user = current_user();
                    $emailDb   = strtolower(trim((string) ($row['email'] ?? '')));
                    $emailUser = strtolower(trim((string) ($user['email'] ?? '')));
                    $phoneDb   = trim((string) ($row['phone'] ?? ''));
                    $phoneUser = trim((string) ($user['phone'] ?? ''));

                    $isOwner = is_admin()
                        || ($emailDb !== '' && $emailUser !== '' && $emailDb === $emailUser)
                        || ($phoneDb !== '' && $phoneUser !== '' && $phoneDb === $phoneUser);

                    if (!$isOwner) {
                        http_response_code(403);
                        echo json_encode(['success' => false, 'message' => 'Bạn không có quyền hủy đơn hàng này!']);
                        return;
                    }

                    $dbStatus = (string) ($row['status'] ?? 'pending');
                    $ketQua = kiem_tra_chuyen_trang_thai_don_hang($dbStatus, 'cancelled');
                    if (!$ketQua['hopLe']) {
                        http_response_code(422);
                        echo json_encode(['success' => false, 'message' => $ketQua['thongBao']]);
                        return;
                    }

                    $orderModel->updateStatus($orderId, 'cancelled');
                    echo json_encode(['success' => true, 'message' => 'Đã hủy đơn hàng thành công!']);
                    return;
                }
            }
        } catch (Throwable $e) {
            // Tiếp tục cho phép hủy nếu đơn chỉ tồn tại ở localStorage
        }

        echo json_encode(['success' => true, 'message' => 'Đã ghi nhận yêu cầu hủy đơn hàng.']);
    }

    /**
     * Lấy danh sách đơn hàng thực tế từ MySQL của khách hàng đang đăng nhập (phục vụ Lịch sử đơn hàng)
     */
    public function myOrders(): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        }

        if (!is_logged_in()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'orders' => [], 'message' => 'Vui lòng đăng nhập để xem lịch sử đơn hàng.']);
            return;
        }

        $user = current_user();
        if (($user['role'] ?? '') === 'admin') {
            echo json_encode(['success' => true, 'orders' => []]);
            return;
        }

        $statusLabels = [
            'pending'    => 'Chờ xác nhận',
            'confirmed'  => 'Đã xác nhận',
            'processing' => 'Đang chuẩn bị hàng',
            'shipping'   => 'Đang giao hàng',
            'completed'  => 'Đã giao thành công',
            'cancelled'  => 'Đã hủy',
        ];

        $resultOrders = [];
        try {
            $orderModel = new OrderModel();
            if ($orderModel->tableExists()) {
                $email = trim((string) ($user['email'] ?? ''));
                $phone = trim((string) ($user['phone'] ?? ''));
                $rows  = $orderModel->findByCustomer($email, $phone);

                foreach ($rows as $row) {
                    $items = json_decode((string) ($row['items'] ?? '[]'), true);
                    if (!is_array($items)) {
                        $items = [];
                    }
                    $st = (string) ($row['status'] ?? 'pending');
                    $ts = !empty($row['created_at']) ? strtotime((string) $row['created_at']) : time();
                    $summaryParts = [];
                    foreach ($items as $it) {
                        $summaryParts[] = ($it['name'] ?? 'Sản phẩm') . ' x ' . ((int) ($it['quantity'] ?? 1));
                    }

                    $resultOrders[] = [
                        'id'             => (string) ($row['order_code'] ?? ''),
                        'userId'         => (int) ($user['id'] ?? 0),
                        'customer'       => (string) ($row['customer_name'] ?? ''),
                        'phone'          => (string) ($row['phone'] ?? ''),
                        'email'          => (string) ($row['email'] ?? ''),
                        'address'        => (string) ($row['address'] ?? ''),
                        'note'           => (string) ($row['note'] ?? ''),
                        'paymentMethod'  => (string) ($row['payment_method'] ?: 'COD'),
                        'total'          => (int) ($row['total'] ?? 0),
                        'date'           => date('d/m/Y H:i', $ts),
                        'orderDate'      => date('d/m/Y', $ts),
                        'orderTime'      => date('H:i', $ts),
                        'status'         => $st,
                        'statusText'     => $statusLabels[$st] ?? $st,
                        'productSummary' => implode(', ', $summaryParts),
                        'items'          => $items,
                        'source'         => 'mysql',
                    ];
                }
            }
        } catch (Throwable $e) {
            $resultOrders = [];
        }

        echo json_encode([
            'success' => true,
            'orders'  => $resultOrders,
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * API Thống kê doanh thu trực tiếp từ MySQL cho Admin (chỉ dành cho Admin)
     * Hỗ trợ lọc theo: 1 ngày (day), khoảng ngày (range), tháng/năm (month), năm (year)
     */
    public function revenueStats(): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        }

        if (!is_logged_in() || !is_admin()) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Bạn không có quyền Admin để xem báo cáo doanh thu!',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $orderModel = new OrderModel();
            $stats = $orderModel->getRevenueStats([
                'mode'         => $_GET['mode'] ?? 'range',
                'date'         => $_GET['date'] ?? '',
                'start_date'   => $_GET['start_date'] ?? '',
                'end_date'     => $_GET['end_date'] ?? '',
                'month'        => $_GET['month'] ?? date('n'),
                'year'         => $_GET['year'] ?? date('Y'),
                'status_scope' => $_GET['status_scope'] ?? 'valid',
            ]);

            echo json_encode([
                'success' => true,
                'data'    => $stats,
            ], JSON_UNESCAPED_UNICODE);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Không thể thống kê doanh thu lúc này. Vui lòng thử lại sau.',
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}
