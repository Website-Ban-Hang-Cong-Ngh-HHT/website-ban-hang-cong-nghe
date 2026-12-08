<?php

/**
 * Các endpoint PHP phục vụ giao diện cửa hàng.
 * JavaScript chỉ gửi request và thay HTML do PHP trả về; không tự tính giá,
 * không tự lưu giỏ hàng và không tự quyết định tồn kho.
 */
class StoreController
{
    private ProductModel $products;
    private CartModel $cart;

    public function __construct()
    {
        $this->products = new ProductModel();
        $this->cart     = new CartModel();
    }

    /**
     * Trả HTML chi tiết sản phẩm cho modal (đổi màu / dung lượng cũng gọi lại endpoint này).
     */
    public function productDetailHtml(): void
    {
        $id      = (int) ($_GET['id'] ?? 0);
        $product = $this->products->findForApi($id);

        if (!$product) {
            http_response_code(404);
            header('Content-Type: text/html; charset=UTF-8');
            echo '<div class="alert alert-warning mb-0">Không tìm thấy sản phẩm.</div>';
            return;
        }

        $selection = $this->products->resolveSelection(
            $product,
            trim((string) ($_GET['color'] ?? '')),
            trim((string) ($_GET['storage'] ?? ''))
        );

        header('Content-Type: text/html; charset=UTF-8');
        echo $this->renderPartial('product_detail.php', [
            'product'         => $product,
            'selectedColor'   => $selection['color'],
            'selectedStorage' => $selection['storage'],
            'selectedVariant' => $selection['variant'],
        ]);
    }

    /**
     * Trả HTML lưới sản phẩm cho tìm kiếm / lọc danh mục.
     */
    public function filterHtml(): void
    {
        $category = trim((string) ($_GET['category'] ?? ''));
        $keyword  = trim((string) ($_GET['q'] ?? ''));
        $products = $this->products->filterForApi($category, $keyword);

        $this->respondJson([
            'success' => true,
            'count'   => count($products),
            'title'   => $this->products->filterTitle($category, $keyword, count($products)),
            'html'    => $this->renderPartial('product_grid.php', ['products' => $products]),
        ]);
    }

    /**
     * Trả HTML + tổng tiền giỏ hàng trong session.
     */
    public function cartHtml(): void
    {
        if (!$this->requireLogin()) {
            return;
        }

        $this->respondJson($this->cartPayload($this->cart->summary()));
    }

    public function cartAdd(): void
    {
        if (!$this->requirePost() || !$this->requireCsrf() || !$this->requireLogin()) {
            return;
        }

        $data       = $this->payload();
        $productId  = (int) ($data['product_id'] ?? 0);
        $sku        = trim((string) ($data['sku'] ?? ''));
        $quantity   = max(1, (int) ($data['quantity'] ?? 1));

        try {
            $summary = $this->cart->add($productId, $sku, $quantity, $this->products);
            $this->respondJson($this->cartPayload($summary));
        } catch (RuntimeException $e) {
            $this->respondJson(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function cartUpdate(): void
    {
        if (!$this->requirePost() || !$this->requireCsrf() || !$this->requireLogin()) {
            return;
        }

        $data     = $this->payload();
        $key      = trim((string) ($data['key'] ?? ''));
        $quantity = (int) ($data['quantity'] ?? 0);

        try {
            $summary = $this->cart->update($key, $quantity, $this->products);
            $this->respondJson($this->cartPayload($summary));
        } catch (RuntimeException $e) {
            $this->respondJson(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function cartRemove(): void
    {
        if (!$this->requirePost() || !$this->requireCsrf() || !$this->requireLogin()) {
            return;
        }

        $data = $this->payload();
        $key  = trim((string) ($data['key'] ?? ''));

        $this->respondJson($this->cartPayload($this->cart->remove($key)));
    }

    public function cartClear(): void
    {
        if (!$this->requirePost() || !$this->requireCsrf() || !$this->requireLogin()) {
            return;
        }

        $this->respondJson($this->cartPayload($this->cart->clear()));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderPartial(string $file, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require PATH_VIEW . 'partials/' . $file;
        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function cartPayload(array $data): array
    {
        $data['success'] = true;
        $data['html']    = $this->renderPartial('cart_items.php', [
            'cartItems' => $data['items'] ?? [],
        ]);

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function respondJson(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $raw  = file_get_contents('php://input');
        $data = json_decode((string) $raw, true);

        return is_array($data) ? $data : $_POST;
    }

    private function requirePost(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return true;
        }

        $this->respondJson(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
        return false;
    }

    private function requireCsrf(): bool
    {
        if (csrf_verify()) {
            return true;
        }

        $this->respondJson(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'], 419);
        return false;
    }

    private function requireLogin(): bool
    {
        if (is_logged_in()) {
            return true;
        }

        $this->respondJson([
            'success'   => false,
            'message'   => 'Vui lòng đăng nhập để sử dụng giỏ hàng.',
            'login_url' => 'index.php?action=login&redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? 'index.php'),
        ], 401);

        return false;
    }
}
