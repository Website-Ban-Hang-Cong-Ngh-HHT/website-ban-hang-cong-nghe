<?php

/**
 * Model quản lý đơn hàng (bảng `orders` trong MySQL)
 */
class OrderModel extends BaseModel
{
    protected $table = 'orders';

    public function tableExists(): bool
    {
        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'orders'");
            return $stmt !== false && $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table}
                (order_code, customer_name, phone, email, address, note, fulfillment_method, payment_method, total, items, status, created_at)
                VALUES (:code, :customer, :phone, :email, :address, :note, :method, :payment, :total, :items, :status, NOW())";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':code'     => $data['order_code'],
            ':customer' => $data['customer_name'],
            ':phone'    => $data['phone'],
            ':email'    => $data['email'] ?? '',
            ':address'  => $data['address'],
            ':note'     => $data['note'] ?? '',
            ':method'   => $data['fulfillment_method'] ?? 'delivery',
            ':payment'  => $data['payment_method'] ?? 'COD',
            ':total'    => (int) ($data['total'] ?? 0),
            ':items'    => $data['items'],
            ':status'   => $data['status'] ?? 'pending',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findByCode(string $orderCode): array|false
    {
        if (!$this->tableExists()) {
            return false;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE order_code = :code LIMIT 1");
        $stmt->execute([':code' => $orderCode]);

        return $stmt->fetch();
    }

    public function findByCustomer(string $email, string $phone): array
    {
        if (!$this->tableExists()) {
            return [];
        }

        $conditions = [];
        $params = [];

        if ($email !== '') {
            $conditions[] = 'LOWER(email) = :email';
            $params[':email'] = strtolower($email);
        }
        if ($phone !== '') {
            $conditions[] = 'phone = :phone';
            $params[':phone'] = $phone;
        }

        if (empty($conditions)) {
            return [];
        }

        $sql = "SELECT * FROM {$this->table} WHERE " . implode(' OR ', $conditions) . " ORDER BY id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function allOrders(): array
    {
        if (!$this->tableExists()) {
            return [];
        }

        $sql = "SELECT * FROM {$this->table} ORDER BY id DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function updateStatus(string $orderCode, string $newStatus): bool
    {
        if (!$this->tableExists()) {
            return false;
        }

        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET status = :status WHERE order_code = :code");
        return $stmt->execute([
            ':status' => $newStatus,
            ':code'   => $orderCode,
        ]);
    }

    /**
     * Lấy danh sách các năm có phát sinh đơn hàng trong CSDL MySQL (kèm năm hiện tại)
     */
    public function getAvailableYears(): array
    {
        $currentYear = (int) date('Y');
        $years = [$currentYear];

        if (!$this->tableExists()) {
            return $years;
        }

        $sql = "SELECT DISTINCT YEAR(created_at) AS y FROM {$this->table} WHERE created_at IS NOT NULL ORDER BY y DESC";
        $rows = $this->pdo->query($sql)->fetchAll();
        foreach ($rows as $row) {
            $y = (int) ($row['y'] ?? 0);
            if ($y >= 2000 && $y <= 2100 && !in_array($y, $years, true)) {
                $years[] = $y;
            }
        }

        rsort($years);
        return $years;
    }

    /**
     * Tính doanh thu thực tế từ danh sách sản phẩm đã bán trong 1 đơn hàng (SUM(price * quantity)).
     * Chỉ fallback sang cột `total` nếu đơn không có mảng `items` hợp lệ.
     */
    private function extractOrderItemMetrics(array $orderRow): array
    {
        $items = json_decode((string) ($orderRow['items'] ?? '[]'), true);
        if (!is_array($items)) {
            $items = [];
        }

        $productRevenue = 0;
        $productsSold   = 0;
        $normalizedItems = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $price = max(0, (int) round((float) ($item['price'] ?? 0)));
            $qty   = max(0, (int) ($item['quantity'] ?? 0));
            if ($qty <= 0) {
                continue;
            }
            $lineTotal = $price * $qty;
            $productRevenue += $lineTotal;
            $productsSold   += $qty;
            $normalizedItems[] = [
                'name'      => trim((string) ($item['name'] ?? 'Sản phẩm')),
                'sku'       => trim((string) ($item['sku'] ?? '')),
                'category'  => $this->detectProductCategory((string) ($item['name'] ?? ''), (string) ($item['sku'] ?? '')),
                'price'     => $price,
                'quantity'  => $qty,
                'lineTotal' => $lineTotal,
            ];
        }

        if ($productsSold === 0 && !empty($orderRow['total'])) {
            $productRevenue = max(0, (int) $orderRow['total']);
        }

        return [
            'revenue'      => $productRevenue,
            'productsSold' => $productsSold,
            'items'        => $normalizedItems,
        ];
    }

    private function detectProductCategory(string $name, string $sku): string
    {
        $text = mb_strtolower($name . ' ' . $sku, 'UTF-8');
        if (str_contains($text, 'iphone') || str_contains($text, 'samsung') || str_contains($text, 'galaxy') || str_contains($text, 'điện thoại') || str_starts_with($text, 'ip1') || str_starts_with($text, 's24')) {
            return 'phone';
        }
        if (str_contains($text, 'macbook') || str_contains($text, 'laptop') || str_contains($text, 'asus') || str_contains($text, 'dell') || str_contains($text, 'xps') || str_contains($text, 'rog')) {
            return 'laptop';
        }
        if (str_contains($text, 'ipad') || str_contains($text, 'tablet') || str_contains($text, 'máy tính bảng')) {
            return 'tablet';
        }
        if (str_contains($text, 'airpods') || str_contains($text, 'tai nghe') || str_contains($text, 'chuột') || str_contains($text, 'phím') || str_contains($text, 'logitech') || str_contains($text, 'phụ kiện')) {
            return 'accessory';
        }
        return 'other';
    }

    /**
     * Thống kê doanh thu chính xác trực tiếp từ MySQL theo:
     * - mode = 'day'   : 1 ngày cụ thể (YYYY-MM-DD)
     * - mode = 'range' : khoảng từ start_date đến end_date (fill đủ ngày = 0)
     * - mode = 'month' : từng ngày trong 1 tháng của 1 năm (fill đủ ngày = 0)
     * - mode = 'year'  : 12 tháng của 1 năm (fill đủ 12 tháng = 0)
     *
     * Quy tắc:
     * - Không tính đơn hàng có status = 'cancelled' hoặc 'failed'.
     * - Hỗ trợ status_scope = 'valid' (tất cả đơn hợp lệ trừ đã hủy/thất bại) hoặc 'completed' (chỉ đơn đã giao thành công).
     * - Không tính trùng đơn hàng (mỗi order_code xử lý đúng 1 lần).
     * - Múi giờ Việt Nam (GMT+7).
     */
    public function getRevenueStats(array $filters): array
    {
        $tz          = new DateTimeZone('Asia/Ho_Chi_Minh');
        $now         = new DateTimeImmutable('now', $tz);
        $mode        = (string) ($filters['mode'] ?? 'range');
        $statusScope = ((string) ($filters['status_scope'] ?? 'valid') === 'completed') ? 'completed' : 'valid';

        if (!in_array($mode, ['day', 'range', 'month', 'year'], true)) {
            $mode = 'range';
        }

        $buckets   = [];
        $startDate = '';
        $endDate   = '';
        $periodLabel = '';

        if ($mode === 'day') {
            $dateStr = trim((string) ($filters['date'] ?? $now->format('Y-m-d')));
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $dateStr, $tz);
            if (!$d || $d->format('Y-m-d') !== $dateStr) {
                $d = new DateTimeImmutable($now->format('Y-m-d'), $tz);
            }
            $startDate   = $d->format('Y-m-d');
            $endDate     = $startDate;
            $periodLabel = 'Ngày ' . $d->format('d/m/Y');
            $buckets[$startDate] = [
                'key'          => $startDate,
                'label'        => $d->format('d/m'),
                'fullLabel'    => $d->format('d/m/Y'),
                'revenue'      => 0,
                'orders'       => 0,
                'productsSold' => 0,
            ];
        } elseif ($mode === 'month') {
            $year  = (int) ($filters['year'] ?? $now->format('Y'));
            $month = (int) ($filters['month'] ?? $now->format('n'));
            if ($year < 2000 || $year > 2100) {
                $year = (int) $now->format('Y');
            }
            if ($month < 1 || $month > 12) {
                $month = (int) $now->format('n');
            }
            $firstDay = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month), $tz);
            $lastDay  = $firstDay->modify('last day of this month');
            $startDate   = $firstDay->format('Y-m-d');
            $endDate     = $lastDay->format('Y-m-d');
            $periodLabel = sprintf('Tháng %02d/%04d', $month, $year);

            for ($cur = $firstDay; $cur <= $lastDay; $cur = $cur->modify('+1 day')) {
                $k = $cur->format('Y-m-d');
                $buckets[$k] = [
                    'key'          => $k,
                    'label'        => $cur->format('d'),
                    'fullLabel'    => $cur->format('d/m/Y'),
                    'revenue'      => 0,
                    'orders'       => 0,
                    'productsSold' => 0,
                ];
            }
        } elseif ($mode === 'year') {
            $year = (int) ($filters['year'] ?? $now->format('Y'));
            if ($year < 2000 || $year > 2100) {
                $year = (int) $now->format('Y');
            }
            $startDate   = sprintf('%04d-01-01', $year);
            $endDate     = sprintf('%04d-12-31', $year);
            $periodLabel = sprintf('Năm %04d', $year);

            for ($m = 1; $m <= 12; $m++) {
                $k = sprintf('%04d-%02d', $year, $m);
                $buckets[$k] = [
                    'key'          => $k,
                    'label'        => 'T' . $m,
                    'fullLabel'    => sprintf('Tháng %02d/%04d', $m, $year),
                    'revenue'      => 0,
                    'orders'       => 0,
                    'productsSold' => 0,
                ];
            }
        } else {
            // mode = 'range'
            $defaultEnd   = $now->format('Y-m-d');
            $defaultStart = $now->modify('-6 days')->format('Y-m-d');
            $rawStart     = trim((string) ($filters['start_date'] ?? $defaultStart));
            $rawEnd       = trim((string) ($filters['end_date'] ?? $defaultEnd));

            $dStart = DateTimeImmutable::createFromFormat('!Y-m-d', $rawStart, $tz);
            $dEnd   = DateTimeImmutable::createFromFormat('!Y-m-d', $rawEnd, $tz);
            if (!$dStart || $dStart->format('Y-m-d') !== $rawStart) {
                $dStart = new DateTimeImmutable($defaultStart, $tz);
            }
            if (!$dEnd || $dEnd->format('Y-m-d') !== $rawEnd) {
                $dEnd = new DateTimeImmutable($defaultEnd, $tz);
            }
            if ($dStart > $dEnd) {
                throw new InvalidArgumentException('Ngày bắt đầu không được lớn hơn ngày kết thúc!');
            }
            $diffDays = (int) $dStart->diff($dEnd)->format('%a');
            if ($diffDays > 366) {
                throw new InvalidArgumentException('Khoảng thời gian thống kê tối đa 366 ngày!');
            }

            $startDate   = $dStart->format('Y-m-d');
            $endDate     = $dEnd->format('Y-m-d');
            $periodLabel = 'Từ ' . $dStart->format('d/m/Y') . ' đến ' . $dEnd->format('d/m/Y');

            for ($cur = $dStart; $cur <= $dEnd; $cur = $cur->modify('+1 day')) {
                $k = $cur->format('Y-m-d');
                $buckets[$k] = [
                    'key'          => $k,
                    'label'        => $cur->format('d/m'),
                    'fullLabel'    => $cur->format('d/m/Y'),
                    'revenue'      => 0,
                    'orders'       => 0,
                    'productsSold' => 0,
                ];
            }
        }

        $startDateTime = $startDate . ' 00:00:00';
        $endDateTime   = $endDate . ' 23:59:59';

        $totalRevenue      = 0;
        $totalOrders       = 0;
        $totalProductsSold = 0;
        $cancelledOrders   = 0;
        $allOrdersInPeriod = 0;
        $seenOrderIds      = [];
        $productAgg        = [];
        $categoryTotals    = [
            'phone'     => ['key' => 'phone', 'name' => 'Điện thoại di động', 'revenue' => 0, 'qty' => 0],
            'laptop'    => ['key' => 'laptop', 'name' => 'Laptop', 'revenue' => 0, 'qty' => 0],
            'tablet'    => ['key' => 'tablet', 'name' => 'Máy tính bảng', 'revenue' => 0, 'qty' => 0],
            'accessory' => ['key' => 'accessory', 'name' => 'Phụ kiện', 'revenue' => 0, 'qty' => 0],
            'other'     => ['key' => 'other', 'name' => 'Sản phẩm khác', 'revenue' => 0, 'qty' => 0],
        ];
        $ordersDetail = [];

        if ($this->tableExists()) {
            $sql = "SELECT id, order_code, customer_name, total, items, status, created_at
                    FROM {$this->table}
                    WHERE created_at >= :start_dt AND created_at <= :end_dt
                    ORDER BY created_at ASC, id ASC";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':start_dt' => $startDateTime,
                ':end_dt'   => $endDateTime,
            ]);
            $rows = $stmt->fetchAll();

            foreach ($rows as $row) {
                $orderIdKey = (string) ($row['order_code'] ?? $row['id']);
                // Chống tính trùng đơn hàng tuyệt đối
                if (isset($seenOrderIds[$orderIdKey])) {
                    continue;
                }
                $seenOrderIds[$orderIdKey] = true;
                $allOrdersInPeriod++;

                $status = strtolower(trim((string) ($row['status'] ?? 'pending')));
                if ($status === 'cancelled' || $status === 'failed') {
                    $cancelledOrders++;
                    continue;
                }
                if ($statusScope === 'completed' && $status !== 'completed') {
                    continue;
                }

                $createdAt = (string) ($row['created_at'] ?? '');
                $bucketKey = ($mode === 'year')
                    ? substr($createdAt, 0, 7)  // YYYY-MM
                    : substr($createdAt, 0, 10); // YYYY-MM-DD

                if (!isset($buckets[$bucketKey])) {
                    continue;
                }

                $metrics = $this->extractOrderItemMetrics($row);
                $orderRevenue = $metrics['revenue'];
                $orderQty     = $metrics['productsSold'];

                $buckets[$bucketKey]['revenue']      += $orderRevenue;
                $buckets[$bucketKey]['orders']       += 1;
                $buckets[$bucketKey]['productsSold'] += $orderQty;

                $totalRevenue      += $orderRevenue;
                $totalOrders       += 1;
                $totalProductsSold += $orderQty;

                foreach ($metrics['items'] as $it) {
                    $catKey = $it['category'];
                    if (!isset($categoryTotals[$catKey])) {
                        $catKey = 'other';
                    }
                    $categoryTotals[$catKey]['revenue'] += $it['lineTotal'];
                    $categoryTotals[$catKey]['qty']     += $it['quantity'];

                    $pKey = mb_strtolower($it['name'], 'UTF-8');
                    if (!isset($productAgg[$pKey])) {
                        $productAgg[$pKey] = [
                            'name'    => $it['name'],
                            'sold'    => 0,
                            'revenue' => 0,
                        ];
                    }
                    $productAgg[$pKey]['sold']    += $it['quantity'];
                    $productAgg[$pKey]['revenue'] += $it['lineTotal'];
                }

                $ordersDetail[] = [
                    'orderCode'    => $orderIdKey,
                    'customerName' => (string) ($row['customer_name'] ?? ''),
                    'createdAt'    => $createdAt,
                    'status'       => $status,
                    'productsSold' => $orderQty,
                    'revenue'      => $orderRevenue,
                ];
            }
        }

        // Top sản phẩm bán chạy thực tế trong kỳ
        usort($productAgg, static function (array $a, array $b): int {
            return $b['revenue'] <=> $a['revenue'] ?: $b['sold'] <=> $a['sold'];
        });
        $topProducts = array_slice(array_values($productAgg), 0, 5);

        // Tỷ trọng danh mục thực tế
        $categoryBreakdown = [];
        foreach ($categoryTotals as $cat) {
            if ($cat['key'] === 'other' && $cat['revenue'] === 0) {
                continue;
            }
            $pct = $totalRevenue > 0 ? round(($cat['revenue'] / $totalRevenue) * 100, 1) : 0;
            $categoryBreakdown[] = [
                'key'     => $cat['key'],
                'name'    => $cat['name'],
                'revenue' => $cat['revenue'],
                'qty'     => $cat['qty'],
                'percent' => $pct,
            ];
        }

        $avgOrderValue = $totalOrders > 0 ? (int) round($totalRevenue / $totalOrders) : 0;
        $cancelRate    = $allOrdersInPeriod > 0 ? round(($cancelledOrders / $allOrdersInPeriod) * 100, 1) : 0;

        return [
            'mode'              => $mode,
            'statusScope'       => $statusScope,
            'timezone'          => 'Asia/Ho_Chi_Minh (GMT+7)',
            'startDate'         => $startDate,
            'endDate'           => $endDate,
            'periodLabel'       => $periodLabel,
            'summary'           => [
                'totalRevenue'      => $totalRevenue,
                'totalOrders'       => $totalOrders,
                'totalProductsSold' => $totalProductsSold,
                'avgOrderValue'     => $avgOrderValue,
                'cancelledOrders'   => $cancelledOrders,
                'cancelRate'        => $cancelRate,
            ],
            'series'            => array_values($buckets),
            'topProducts'       => $topProducts,
            'categoryBreakdown' => $categoryBreakdown,
            'ordersDetail'      => $ordersDetail,
            'availableYears'    => $this->getAvailableYears(),
        ];
    }
}
