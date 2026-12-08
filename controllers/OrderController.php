<?php

/**
 * Đặt hàng bằng PHP:
 * - Đọc giỏ hàng từ PHP session.
 * - Kiểm tra lại giá và tồn kho trong MySQL.
 * - Lưu đơn hàng + trừ tồn kho trong cùng transaction.
 */
class OrderController
{
    public function placeOrder(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->send(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }

        if (!is_logged_in()) {
            $this->send(['success' => false, 'message' => 'Vui lòng đăng nhập để đặt hàng.'], 401);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        $payload = is_array($payload) ? $payload : [];

        $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_csrf'] ?? ''));
        if (empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
            $this->send(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'], 419);
            return;
        }

        $customer = $payload['customer'] ?? [];
        $requiredCustomerFields = ['fullName', 'phone', 'fullAddress'];
        $validCustomer = is_array($customer);

        foreach ($requiredCustomerFields as $field) {
            $validCustomer = $validCustomer && trim((string) ($customer[$field] ?? '')) !== '';
        }

        if (!$validCustomer) {
            $this->send(['success' => false, 'message' => 'Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ nhận hàng.'], 422);
            return;
        }

        $cart = new CartModel();
        if ($cart->count() <= 0) {
            $this->send(['success' => false, 'message' => 'Giỏ hàng của bạn đang trống.'], 422);
            return;
        }

        $user = current_user();
        $customer['id']    = (int) ($user['id'] ?? 0);
        $customer['email'] = trim((string) ($customer['email'] ?? ($user['email'] ?? '')));
        $customer['note']  = trim((string) ($customer['note'] ?? ''));

        $fulfillmentMethod = (string) ($payload['fulfillmentMethod'] ?? 'delivery');
        if (!in_array($fulfillmentMethod, ['delivery', 'pickup'], true)) {
            $fulfillmentMethod = 'delivery';
        }

        try {
            $order = (new OrderModel())->createFromCart($customer, $cart->items(), [
                'fulfillmentMethod' => $fulfillmentMethod,
                'paymentMethod'     => (string) ($payload['paymentMethod'] ?? 'COD'),
                'shippingMethod'    => (string) ($payload['shippingMethod'] ?? 'standard'),
                'shippingFee'       => (int) ($payload['shippingFee'] ?? 0),
                'discount'          => (int) ($payload['discount'] ?? 0),
                'voucher'           => (string) ($payload['voucher'] ?? ''),
            ]);

            // Đơn hàng đã lưu thành công -> xóa giỏ hàng trong session.
            $cart->clear();

            $this->send([
                'success' => true,
                'message' => 'Đặt hàng thành công.',
                'order'   => $order,
            ]);
        } catch (RuntimeException $exception) {
            $this->send(['success' => false, 'message' => $exception->getMessage()], 422);
        } catch (Throwable $exception) {
            $this->send(['success' => false, 'message' => 'Không thể lưu đơn hàng. Vui lòng thử lại sau.'], 500);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function send(array $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
