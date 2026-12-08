<?php

/**
 * Giỏ hàng lưu trong PHP session.
 * Toàn bộ giá bán, tên sản phẩm, màu sắc và tồn kho đều được kiểm tra lại
 * từ MySQL (products + product_variants) trước khi ghi vào session.
 */
class CartModel
{
    private const SESSION_KEY = 'hhta_cart';

    public function __construct()
    {
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function items(): array
    {
        return array_values($_SESSION[self::SESSION_KEY]);
    }

    public function count(): int
    {
        $count = 0;
        foreach ($this->items() as $item) {
            $count += (int) ($item['quantity'] ?? 0);
        }

        return $count;
    }

    public function total(): int
    {
        $total = 0;
        foreach ($this->items() as $item) {
            $total += (int) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 0);
        }

        return $total;
    }

    /**
     * Thêm một biến thể vào giỏ. Nếu biến thể đã có thì cộng dồn số lượng.
     *
     * @return array{items:array,count:int,total:int,totalText:string,message:string}
     */
    public function add(int $productId, string $sku, int $quantity, ProductModel $products): array
    {
        $variant = $products->findVariantForCart($productId, $sku);

        if (!$variant) {
            throw new RuntimeException('Không tìm thấy phiên bản sản phẩm trong kho.');
        }

        $stock = (int) $variant['stock'];
        if ($stock <= 0) {
            throw new RuntimeException('Phiên bản "' . $variant['color'] . ' - ' . $variant['storage'] . '" đã tạm hết hàng.');
        }

        $quantity = max(1, $quantity);
        $key      = $productId . ':' . $variant['sku'];
        $current  = $_SESSION[self::SESSION_KEY][$key] ?? null;
        $newQty   = (int) ($current['quantity'] ?? 0) + $quantity;

        if ($newQty > $stock) {
            if ($current) {
                throw new RuntimeException('Bạn đã có ' . $current['quantity'] . ' sản phẩm trong giỏ. Kho chỉ còn ' . $stock . ' sản phẩm.');
            }
            $newQty = $stock;
        }

        $_SESSION[self::SESSION_KEY][$key] = [
            'key'           => $key,
            'id'            => (int) $variant['product_id'],
            'sku'           => (string) $variant['sku'],
            'name'          => (string) $variant['product_name'],
            'color'         => (string) $variant['color'],
            'storage'       => (string) $variant['storage'],
            'price'         => (int) $variant['price'],
            'originalPrice' => (int) $variant['original_price'],
            'image'         => (string) $variant['image'],
            'maxStock'      => $stock,
            'quantity'      => $newQty,
        ];

        $summary            = $this->summary();
        $summary['message'] = 'Đã thêm "' . $variant['product_name'] . ' (' . $variant['color'] . ' - ' . $variant['storage'] . ')" vào giỏ hàng.';

        return $summary;
    }

    /**
     * Cập nhật số lượng theo key của item trong giỏ.
     */
    public function update(string $key, int $quantity, ?ProductModel $products = null): array
    {
        if (!isset($_SESSION[self::SESSION_KEY][$key])) {
            throw new RuntimeException('Sản phẩm không có trong giỏ hàng.');
        }

        if ($quantity <= 0) {
            unset($_SESSION[self::SESSION_KEY][$key]);
            return $this->summary();
        }

        $item = $_SESSION[self::SESSION_KEY][$key];

        // Kiểm tra lại giá và tồn kho hiện tại trong MySQL trước khi cập nhật.
        if ($products) {
            $variant = $products->findVariantForCart((int) ($item['id'] ?? 0), (string) ($item['sku'] ?? ''));

            if (!$variant) {
                throw new RuntimeException('Sản phẩm này không còn được bán.');
            }

            if ((int) $variant['stock'] <= 0) {
                throw new RuntimeException('Sản phẩm này đã tạm hết hàng.');
            }

            $item['price']         = (int) $variant['price'];
            $item['originalPrice'] = (int) $variant['original_price'];
            $item['image']         = (string) $variant['image'];
            $item['maxStock']      = (int) $variant['stock'];
        }

        $item['quantity'] = min($quantity, max(1, (int) ($item['maxStock'] ?? $quantity)));
        $_SESSION[self::SESSION_KEY][$key] = $item;

        return $this->summary();
    }

    public function remove(string $key): array
    {
        unset($_SESSION[self::SESSION_KEY][$key]);
        return $this->summary();
    }

    public function clear(): array
    {
        $_SESSION[self::SESSION_KEY] = [];
        return $this->summary();
    }

    /**
     * @return array{items:array,count:int,total:int,totalText:string}
     */
    public function summary(): array
    {
        return [
            'items'     => $this->items(),
            'count'     => $this->count(),
            'total'     => $this->total(),
            'totalText' => format_vnd($this->total()),
        ];
    }
}
