<?php

/**
 * API sản phẩm: trả dữ liệu cho JavaScript và nhận lưu thêm/sửa/xóa từ Admin.
 */
class ProductController
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

    private ProductModel $model;

    public function __construct()
    {
        $this->model = new ProductModel();
    }

    /**
     * GET index.php?action=products-json
     */
    public function json(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        try {
            $this->send([
                'success'  => true,
                'products' => $this->model->allForApi(),
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            $this->send([
                'success' => false,
                'message' => 'Không đọc được dữ liệu sản phẩm: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * POST index.php?action=products-sync
     * Body: {"products": [...]} - toàn bộ danh sách PRODUCTS sau khi Admin thao tác.
     */
    public function sync(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        if (!is_logged_in() || !is_admin()) {
            http_response_code(403);
            $this->send(['success' => false, 'message' => 'Bạn không có quyền lưu sản phẩm!']);
            return;
        }

        $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
            http_response_code(403);
            $this->send(['success' => false, 'message' => 'Phiên làm việc đã hết hạn, vui lòng đăng nhập lại!']);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        $products = is_array($payload) ? ($payload['products'] ?? null) : null;

        if (!is_array($products)) {
            http_response_code(400);
            $this->send(['success' => false, 'message' => 'Dữ liệu gửi lên không hợp lệ!']);
            return;
        }

        try {
            $saved = $this->model->syncAll($products);
            $this->send([
                'success' => true,
                'saved'   => $saved,
                'message' => 'Đã lưu ' . $saved . ' sản phẩm vào MySQL.',
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            $this->send([
                'success' => false,
                'message' => 'Lưu vào MySQL thất bại: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * CRUD PHP thuần (form POST): thêm sản phẩm.
     */
    public function create(): void
    {
        $this->guardAdminPost();
        try {
            $id = $this->model->createOne($_POST);
            flash_set('success', 'Đã thêm sản phẩm #' . $id . ' vào MySQL.');
        } catch (Throwable $e) {
            flash_set('error', 'Thêm sản phẩm thất bại: ' . $e->getMessage());
        }
        redirect('index.php?action=admin#tab-products');
    }

    /**
     * CRUD PHP thuần (form POST): cập nhật sản phẩm.
     */
    public function update(): void
    {
        $this->guardAdminPost();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            if ($id <= 0 || !$this->model->updateOne($id, $_POST)) {
                flash_set('error', 'Không tìm thấy sản phẩm cần sửa.');
            } else {
                flash_set('success', 'Đã cập nhật sản phẩm #' . $id . '.');
            }
        } catch (Throwable $e) {
            flash_set('error', 'Cập nhật sản phẩm thất bại: ' . $e->getMessage());
        }
        redirect('index.php?action=admin#tab-products');
    }

    /**
     * CRUD PHP thuần (form POST): xóa sản phẩm.
     */
    public function delete(): void
    {
        $this->guardAdminPost();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            if ($id <= 0 || !$this->model->deleteOne($id)) {
                flash_set('error', 'Không tìm thấy sản phẩm cần xóa.');
            } else {
                flash_set('success', 'Đã xóa sản phẩm #' . $id . ' khỏi MySQL.');
            }
        } catch (Throwable $e) {
            flash_set('error', 'Xóa sản phẩm thất bại: ' . $e->getMessage());
        }
        redirect('index.php?action=admin#tab-products');
    }

    private function guardAdminPost(): void
    {
        if (!is_logged_in() || !is_admin()) {
            flash_set('error', 'Bạn không có quyền thực hiện thao tác này.');
            redirect('index.php');
            exit;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            redirect('index.php?action=admin');
            exit;
        }
        $token = (string) ($_POST['_csrf'] ?? '');
        if (empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
            flash_set('error', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
            redirect('index.php?action=admin');
            exit;
        }
    }

    private function send(array $data): void
    {
        echo json_encode($data, self::JSON_FLAGS) ?: '{}';
    }
}
