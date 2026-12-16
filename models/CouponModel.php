<?php

/**
 * Model quản lý mã khuyến mãi (bảng `coupons` trong MySQL)
 * Đồng bộ múi giờ GMT+7 từ BaseModel.
 */
class CouponModel extends BaseModel
{
    protected $table = 'coupons';

    public function tableExists(): bool
    {
        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'coupons'");
            return $stmt !== false && $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function all(): array
    {
        if (!$this->tableExists()) {
            return [];
        }

        $sql = "SELECT * FROM {$this->table} ORDER BY id DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function findById(int $id): array|false
    {
        if (!$this->tableExists()) {
            return false;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);

        return $stmt->fetch();
    }

    public function findByCode(string $code): array|false
    {
        if (!$this->tableExists()) {
            return false;
        }

        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return false;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE UPPER(code) = :code LIMIT 1");
        $stmt->execute([':code' => $normalized]);

        return $stmt->fetch();
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table}
                (code, description, discount_type, discount_value, max_discount, min_order_amount, max_uses, used_count, start_date, end_date, is_active)
                VALUES
                (:code, :description, :discount_type, :discount_value, :max_discount, :min_order_amount, :max_uses, 0, :start_date, :end_date, :is_active)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':code'             => $data['code'],
            ':description'      => $data['description'],
            ':discount_type'    => $data['discount_type'],
            ':discount_value'   => (int) $data['discount_value'],
            ':max_discount'     => $data['max_discount'] !== null ? (int) $data['max_discount'] : null,
            ':min_order_amount' => (int) $data['min_order_amount'],
            ':max_uses'         => $data['max_uses'] !== null ? (int) $data['max_uses'] : null,
            ':start_date'       => $data['start_date'],
            ':end_date'         => $data['end_date'],
            ':is_active'        => (int) ($data['is_active'] ? 1 : 0),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE {$this->table}
                SET code = :code,
                    description = :description,
                    discount_type = :discount_type,
                    discount_value = :discount_value,
                    max_discount = :max_discount,
                    min_order_amount = :min_order_amount,
                    max_uses = :max_uses,
                    start_date = :start_date,
                    end_date = :end_date,
                    is_active = :is_active
                WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id'               => $id,
            ':code'             => $data['code'],
            ':description'      => $data['description'],
            ':discount_type'    => $data['discount_type'],
            ':discount_value'   => (int) $data['discount_value'],
            ':max_discount'     => $data['max_discount'] !== null ? (int) $data['max_discount'] : null,
            ':min_order_amount' => (int) $data['min_order_amount'],
            ':max_uses'         => $data['max_uses'] !== null ? (int) $data['max_uses'] : null,
            ':start_date'       => $data['start_date'],
            ':end_date'         => $data['end_date'],
            ':is_active'        => (int) ($data['is_active'] ? 1 : 0),
        ]);
    }

    public function toggleStatus(int $id, int $isActive): bool
    {
        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET is_active = :active WHERE id = :id");
        return $stmt->execute([
            ':active' => $isActive ? 1 : 0,
            ':id'     => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Kiểm tra toàn diện điều kiện sử dụng mã khuyến mãi và tính số tiền giảm chính xác phía PHP.
     * KHÔNG trừ lượt sử dụng tại đây.
     */
    public function validateAndCalculate(string $code, int $subtotal, ?array $user = null): array
    {
        if (!$user || (int) ($user['id'] ?? 0) <= 0) {
            return ['valid' => false, 'message' => 'Vui lòng đăng nhập tài khoản để sử dụng mã khuyến mãi!'];
        }

        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return ['valid' => false, 'message' => 'Vui lòng nhập mã khuyến mãi!'];
        }

        if ($subtotal <= 0) {
            return ['valid' => false, 'message' => 'Giá trị đơn hàng không hợp lệ để áp dụng mã khuyến mãi!'];
        }

        $coupon = $this->findByCode($normalized);
        if (!$coupon) {
            return ['valid' => false, 'message' => 'Mã khuyến mãi "' . $normalized . '" không tồn tại!'];
        }

        if ((int) ($coupon['is_active'] ?? 0) !== 1) {
            return ['valid' => false, 'message' => 'Mã khuyến mãi "' . $coupon['code'] . '" hiện đang ngừng hoạt động!'];
        }

        $tz  = new DateTimeZone('Asia/Ho_Chi_Minh');
        $now = new DateTimeImmutable('now', $tz);

        $startDt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $coupon['start_date'], $tz);
        $endDt   = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $coupon['end_date'], $tz);

        if ($startDt && $now < $startDt) {
            return [
                'valid'   => false,
                'message' => 'Mã khuyến mãi "' . $coupon['code'] . '" chưa đến thời gian áp dụng (bắt đầu từ ' . $startDt->format('d/m/Y H:i') . ')!',
            ];
        }

        if ($endDt && $now > $endDt) {
            return [
                'valid'   => false,
                'message' => 'Mã khuyến mãi "' . $coupon['code'] . '" đã hết hạn sử dụng (hết hạn lúc ' . $endDt->format('d/m/Y H:i') . ')!',
            ];
        }

        $maxUses   = $coupon['max_uses'] !== null ? (int) $coupon['max_uses'] : null;
        $usedCount = (int) ($coupon['used_count'] ?? 0);
        if ($maxUses !== null && $usedCount >= $maxUses) {
            return [
                'valid'   => false,
                'message' => 'Mã khuyến mãi "' . $coupon['code'] . '" đã hết lượt sử dụng (' . $usedCount . '/' . $maxUses . ')!',
            ];
        }

        $minOrder = (int) ($coupon['min_order_amount'] ?? 0);
        if ($minOrder > 0 && $subtotal < $minOrder) {
            return [
                'valid'   => false,
                'message' => 'Đơn hàng cần tối thiểu ' . number_format($minOrder, 0, ',', '.') . ' ₫ để áp dụng mã "' . $coupon['code'] . '"!',
            ];
        }

        // Tính số tiền giảm chính xác theo loại mã (percent hoặc fixed)
        $discountType  = (string) ($coupon['discount_type'] ?? 'fixed');
        $discountValue = (int) ($coupon['discount_value'] ?? 0);
        $maxDiscount   = $coupon['max_discount'] !== null ? (int) $coupon['max_discount'] : null;

        if ($discountType === 'percent') {
            $pct = min(100, max(0, $discountValue));
            $discountAmount = (int) round($subtotal * ($pct / 100));
            if ($maxDiscount !== null && $maxDiscount > 0 && $discountAmount > $maxDiscount) {
                $discountAmount = $maxDiscount;
            }
        } else {
            $discountAmount = max(0, $discountValue);
        }

        // Không bao giờ giảm vượt quá tổng tiền hàng
        if ($discountAmount > $subtotal) {
            $discountAmount = $subtotal;
        }

        return [
            'valid'          => true,
            'message'        => 'Áp dụng mã khuyến mãi "' . $coupon['code'] . '" thành công!',
            'coupon'         => $coupon,
            'discountAmount' => $discountAmount,
            'finalSubtotal'  => max(0, $subtotal - $discountAmount),
        ];
    }

    /**
     * Trừ (tăng used_count) lượt sử dụng một cách nguyên tử (atomic) tại thời điểm tạo đơn hàng
     * để tránh trường hợp nhiều khách cùng đặt vượt quá max_uses.
     */
    public function consumeUsageAtomically(int $couponId): bool
    {
        $sql = "UPDATE {$this->table}
                SET used_count = used_count + 1
                WHERE id = :id
                  AND is_active = 1
                  AND NOW() >= start_date
                  AND NOW() <= end_date
                  AND (max_uses IS NULL OR used_count < max_uses)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $couponId]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Hoàn lại 1 lượt sử dụng nếu quá trình lưu đơn hàng gặp sự cố sau khi đã trừ lượt.
     */
    public function releaseUsage(int $couponId): void
    {
        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET used_count = GREATEST(0, used_count - 1) WHERE id = :id");
        $stmt->execute([':id' => $couponId]);
    }
}
