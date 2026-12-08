<?php

/**
 * Đơn hàng được lưu trong MySQL.
 * Giá, tên sản phẩm và tồn kho được kiểm tra lại từ product_variants khi đặt hàng;
 * không tin tưởng giá do trình duyệt gửi lên.
 */
class OrderModel extends BaseModel
{
    protected $table = 'orders';

    /**
     * Tạo đơn hàng từ giỏ hàng PHP session và trừ tồn kho trong cùng transaction.
     *
     * @param array<string, mixed> $customer
     * @param array<int, array<string, mixed>> $cartItems
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function createFromCart(array $customer, array $cartItems, array $options): array
    {
        if (!$cartItems) {
            throw new RuntimeException('Giỏ hàng của bạn đang trống.');
        }

        $this->pdo->beginTransaction();

        try {
            $variantStmt = $this->pdo->prepare(
                'SELECT v.*, p.name AS product_name, p.image AS product_image
                 FROM product_variants v
                 INNER JOIN products p ON p.id = v.product_id
                 WHERE v.product_id = :product_id AND v.sku = :sku
                 LIMIT 1
                 FOR UPDATE'
            );
            $stockStmt = $this->pdo->prepare(
                'UPDATE product_variants SET stock = stock - :quantity
                 WHERE product_id = :product_id AND sku = :sku AND stock >= :quantity_check'
            );
            $productStockStmt = $this->pdo->prepare(
                'UPDATE products
                 SET stock = (SELECT COALESCE(SUM(stock), 0) FROM product_variants WHERE product_id = :product_id)
                 WHERE id = :product_id_update'
            );

            $subtotal = 0;
            $items    = [];
            $productIds = [];

            foreach ($cartItems as $cartItem) {
                $productId = (int) ($cartItem['id'] ?? 0);
                $sku       = trim((string) ($cartItem['sku'] ?? ''));
                $quantity  = (int) ($cartItem['quantity'] ?? 0);

                if ($productId <= 0 || $sku === '' || $quantity <= 0) {
                    throw new RuntimeException('Thông tin sản phẩm trong giỏ hàng không hợp lệ.');
                }

                $variantStmt->execute([
                    'product_id' => $productId,
                    'sku'        => $sku,
                ]);
                $variant = $variantStmt->fetch();

                if (!$variant) {
                    throw new RuntimeException('Không tìm thấy phiên bản sản phẩm trong kho.');
                }

                if ((int) $variant['stock'] < $quantity) {
                    throw new RuntimeException(
                        'Sản phẩm "' . $variant['product_name'] . ' (' . $variant['color'] . ' - ' . $variant['storage'] . ')" chỉ còn '
                        . (int) $variant['stock'] . ' sản phẩm.'
                    );
                }

                $price     = (int) $variant['price'];
                $lineTotal = $price * $quantity;
                $subtotal += $lineTotal;

                $items[] = [
                    'product_id' => $productId,
                    'sku'        => (string) $variant['sku'],
                    'name'       => (string) $variant['product_name'],
                    'color'      => (string) $variant['color'],
                    'storage'    => (string) $variant['storage'],
                    'price'      => $price,
                    'quantity'   => $quantity,
                    'lineTotal'  => $lineTotal,
                    'image'      => (string) (($variant['image'] ?? '') ?: ($variant['product_image'] ?? '')),
                ];

                $stockStmt->execute([
                    'quantity'       => $quantity,
                    'product_id'     => $productId,
                    'sku'            => $sku,
                    'quantity_check' => $quantity,
                ]);

                if ($stockStmt->rowCount() !== 1) {
                    throw new RuntimeException('Số lượng sản phẩm vượt quá tồn kho. Vui lòng cập nhật giỏ hàng.');
                }

                $productIds[$productId] = $productId;
            }

            foreach ($productIds as $productId) {
                $productStockStmt->execute([
                    'product_id'        => $productId,
                    'product_id_update' => $productId,
                ]);
            }

            $shippingFee = max(0, (int) ($options['shippingFee'] ?? 0));
            $discount    = max(0, (int) ($options['discount'] ?? 0));
            $discount    = min($discount, $subtotal + $shippingFee);
            $total       = max(0, $subtotal + $shippingFee - $discount);
            $orderCode   = 'DH' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));

            $insert = $this->pdo->prepare(
                'INSERT INTO orders
                    (order_code, user_id, customer_name, phone, email, address, note,
                     fulfillment_method, payment_method, shipping_method, shipping_fee, discount,
                     voucher, subtotal, total, items, status, created_at)
                 VALUES
                    (:order_code, :user_id, :customer_name, :phone, :email, :address, :note,
                     :fulfillment_method, :payment_method, :shipping_method, :shipping_fee, :discount,
                     :voucher, :subtotal, :total, :items, :status, NOW())'
            );
            $insert->execute([
                'order_code'         => $orderCode,
                'user_id'            => (int) ($customer['id'] ?? 0) ?: null,
                'customer_name'      => trim((string) ($customer['fullName'] ?? '')),
                'phone'              => trim((string) ($customer['phone'] ?? '')),
                'email'              => trim((string) ($customer['email'] ?? '')),
                'address'            => trim((string) ($customer['fullAddress'] ?? '')),
                'note'               => trim((string) ($customer['note'] ?? '')),
                'fulfillment_method' => (string) ($options['fulfillmentMethod'] ?? 'delivery'),
                'payment_method'     => (string) ($options['paymentMethod'] ?? 'COD'),
                'shipping_method'    => (string) ($options['shippingMethod'] ?? 'standard'),
                'shipping_fee'       => $shippingFee,
                'discount'           => $discount,
                'voucher'            => (string) ($options['voucher'] ?? ''),
                'subtotal'           => $subtotal,
                'total'              => $total,
                'items'              => json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'status'             => 'pending',
            ]);

            $this->pdo->commit();

            return [
                'orderId'     => $orderCode,
                'subtotal'    => $subtotal,
                'shippingFee' => $shippingFee,
                'discount'    => $discount,
                'total'       => $total,
                'totalText'   => format_vnd($total),
                'items'       => $items,
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
