<?php

/**
 * Model sản phẩm lấy dữ liệu từ MySQL:
 *   - products          : thông tin chung của sản phẩm
 *   - product_colors    : danh sách màu sắc
 *   - product_variants  : biến thể màu + dung lượng + SKU + giá + tồn kho
 *
 * File SQL import/backup: database/hhta_products.sql
 */
class ProductModel extends BaseModel
{
    protected $table = 'products';

    private const CATEGORY_NAMES = [
        'phone'     => 'Điện thoại',
        'laptop'    => 'Laptop',
        'tablet'    => 'Máy tính bảng',
        'accessory' => 'Phụ kiện',
    ];

    private const COLOR_HEX = [
        'đen'              => '#1f2937',
        'đen graphite'     => '#374151',
        'đen titan'        => '#111827',
        'đen không gian'   => '#1f2937',
        'trắng'            => '#ffffff',
        'xanh dương'       => '#38bdf8',
        'xanh'             => '#0ea5e9',
        'đỏ'               => '#ef4444',
        'vàng'             => '#facc15',
        'vàng titan'       => '#eab308',
        'hồng'             => '#f472b6',
        'xám'              => '#6b7280',
        'xám titan'        => '#6b7280',
        'xám không gian'   => '#4b5563',
        'xám pale gray'    => '#e2e8f0',
        'titan tự nhiên'   => '#9ca3af',
        'titan sa mạc'     => '#d97706',
        'eclipse gray'     => '#374151',
        'volt green'       => '#15803d',
        'bạc silver'       => '#e2e8f0',
        'bạc bạch kim'     => '#cbd5e1',
    ];

    /**
     * Lấy toàn bộ sản phẩm kèm màu sắc và biến thể (dùng cho render PHP và API quản trị).
     */
    public function allForApi(): array
    {
        $rows = $this->pdo
            ->query("SELECT * FROM {$this->table} ORDER BY id ASC")
            ->fetchAll();

        if (!$rows) {
            return [];
        }

        $ids      = array_map('intval', array_column($rows, 'id'));
        $colors   = $this->colorsByProduct($ids);
        $variants = $this->variantsByProduct($ids);

        return array_map(
            fn (array $row): array => $this->toApiArray(
                $row,
                $colors[(int) $row['id']] ?? [],
                $variants[(int) $row['id']] ?? []
            ),
            $rows
        );
    }

    /**
     * Lấy một sản phẩm đầy đủ (kèm màu sắc và biến thể) theo id.
     */
    public function findForApi(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $colors   = $this->colorsByProduct([$id])[$id] ?? [];
        $variants = $this->variantsByProduct([$id])[$id] ?? [];

        return $this->toApiArray($row, $colors, $variants);
    }

    /**
     * Lọc sản phẩm theo danh mục và từ khóa, dùng chung cho trang chủ và AJAX.
     */
    public function filterForApi(string $category = '', string $keyword = ''): array
    {
        $list     = $this->allForApi();
        $category = trim($category);
        $keyword  = trim($keyword);

        if ($category !== '' && $category !== 'all') {
            $list = array_values(array_filter($list, static function (array $product) use ($category): bool {
                if ($category === 'promo') {
                    return !empty($product['isPromo']);
                }

                return ($product['category'] ?? '') === $category;
            }));
        }

        if ($keyword !== '') {
            $needle = function_exists('mb_strtolower')
                ? mb_strtolower($keyword, 'UTF-8')
                : strtolower($keyword);

            $list = array_values(array_filter($list, static function (array $product) use ($needle): bool {
                $haystack = implode(' ', [
                    $product['name'] ?? '',
                    $product['brand'] ?? '',
                    $product['categoryName'] ?? '',
                    $product['description'] ?? '',
                ]);

                $haystack = function_exists('mb_strtolower')
                    ? mb_strtolower($haystack, 'UTF-8')
                    : strtolower($haystack);

                return function_exists('mb_strpos')
                    ? mb_strpos($haystack, $needle) !== false
                    : strpos($haystack, $needle) !== false;
            }));
        }

        return $list;
    }

    /**
     * Tiêu đề hiển thị cho khu vực lọc / tìm kiếm.
     */
    public function filterTitle(string $category, string $keyword, int $count): string
    {
        if ($keyword !== '') {
            return 'Kết quả tìm kiếm: "' . $keyword . '" (' . $count . ')';
        }

        $titles = [
            'phone'     => 'Điện thoại thông minh (iPhone, Samsung)',
            'laptop'    => 'Máy tính Laptop (MacBook, ASUS, Dell)',
            'tablet'    => 'Máy tính bảng iPad',
            'accessory' => 'Phụ kiện (AirPods, Chuột & Bàn phím)',
            'promo'     => 'Sản phẩm khuyến mãi giảm giá',
            'all'       => 'Tất cả sản phẩm công nghệ',
            ''          => 'Tất cả sản phẩm công nghệ',
        ];

        return ($titles[$category] ?? 'Sản phẩm theo danh mục') . ' (' . $count . ')';
    }

    /**
     * Tìm đúng biến thể mà khách chọn (màu + dung lượng) và trả về lựa chọn hợp lệ.
     *
     * @return array{color:string,storage:string,variant:?array}
     */
    public function resolveSelection(array $product, string $color, string $storage): array
    {
        $colors   = $product['colors'] ?? [];
        $storages = $product['storages'] ?? [];
        $variants = $product['variants'] ?? [];

        $colorNames = array_values(array_filter(array_map(
            static fn (array $item): string => (string) ($item['name'] ?? ''),
            $colors
        )));

        if ($color === '' || !in_array($color, $colorNames, true)) {
            $color = $colorNames[0] ?? ($variants[0]['color'] ?? 'Tiêu chuẩn');
        }

        $sameColor = array_values(array_filter(
            $variants,
            static fn (array $variant): bool => ($variant['color'] ?? '') === $color
        ));
        $candidates = $sameColor ?: $variants;

        $availableStorages = array_values(array_unique(array_column($candidates, 'storage')));
        if ($storage === '' || !in_array($storage, $availableStorages, true)) {
            $storage = $availableStorages[0] ?? ($storages[0] ?? 'Tiêu chuẩn');
        }

        $variant = null;
        foreach ($candidates as $item) {
            if (($item['storage'] ?? '') === $storage) {
                $variant = $item;
                break;
            }
        }
        $variant ??= $candidates[0] ?? null;

        return [
            'color'   => $color,
            'storage' => $storage,
            'variant' => $variant,
        ];
    }

    /**
     * Tìm một biến thể để thêm vào giỏ hàng (giá và tồn kho lấy từ MySQL).
     */
    public function findVariantForCart(int $productId, string $sku): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT v.*, p.name AS product_name, p.image AS product_image
             FROM product_variants v
             INNER JOIN products p ON p.id = v.product_id
             WHERE v.product_id = :product_id AND v.sku = :sku AND p.status = 1
             LIMIT 1"
        );
        $stmt->execute([
            'product_id' => $productId,
            'sku'        => $sku,
        ]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return [
            'product_id'     => (int) $row['product_id'],
            'product_name'   => (string) $row['product_name'],
            'sku'            => (string) $row['sku'],
            'color'          => (string) $row['color'],
            'storage'        => (string) $row['storage'],
            'price'          => (int) $row['price'],
            'original_price' => (int) $row['original_price'],
            'stock'          => (int) $row['stock'],
            'image'          => (string) (($row['image'] ?? '') ?: ($row['product_image'] ?? '')),
        ];
    }

    /**
     * Admin thêm/sửa/xóa xong -> JS gửi toàn bộ PRODUCTS về đây.
     * Ghi đồng thời vào products, product_colors và product_variants.
     */
    public function syncAll(array $products): int
    {
        $this->pdo->beginTransaction();

        try {
            // Xóa sản phẩm cũ; product_colors và product_variants tự xóa theo (ON DELETE CASCADE).
            $this->pdo->exec("DELETE FROM {$this->table}");

            $columns = 'name, brand, category, color, colors, description, image, price, original_price, stock, status, is_featured, is_new, is_promo, rating, reviews';
            $placeholders = ':name, :brand, :category, :color, :colors, :description, :image, :price, :original_price, :stock, :status, :is_featured, :is_new, :is_promo, :rating, :reviews';

            $stmtWithId = $this->pdo->prepare(
                "INSERT INTO {$this->table} (id, {$columns}) VALUES (:id, {$placeholders})"
            );
            $stmtAutoId = $this->pdo->prepare(
                "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})"
            );
            $stmtColor = $this->pdo->prepare(
                'INSERT INTO product_colors (product_id, name, hex, image, sort_order)
                 VALUES (:product_id, :name, :hex, :image, :sort_order)'
            );
            $stmtVariant = $this->pdo->prepare(
                'INSERT INTO product_variants (product_id, sku, color, storage, price, original_price, stock, image)
                 VALUES (:product_id, :sku, :color, :storage, :price, :original_price, :stock, :image)'
            );

            $saved = 0;

            foreach ($products as $product) {
                if (!is_array($product)) {
                    continue;
                }

                $name = trim((string) ($product['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $colors   = $this->normalizeColors($product);
                $variants = $this->normalizeVariants($product, $colors);
                $prices   = array_column($variants, 'price');
                $stocks   = array_column($variants, 'stock');
                $first    = $variants[0] ?? [];

                $params = [
                    'name'           => $name,
                    'brand'          => trim((string) ($product['brand'] ?? '')),
                    'category'       => (string) ($product['category'] ?? 'phone'),
                    'color'          => $colors[0]['name'] ?? 'Đen',
                    'colors'         => $this->encodeColors($colors),
                    'description'    => trim((string) ($product['description'] ?? '')),
                    'image'          => (string) ($product['image'] ?? ''),
                    'price'          => (int) ($prices ? min($prices) : ($product['price'] ?? 0)),
                    'original_price' => (int) ($first['originalPrice'] ?? ($product['originalPrice'] ?? 0)),
                    'stock'          => (int) ($stocks ? array_sum($stocks) : ($product['stock'] ?? 0)),
                    'status'         => ($product['status'] ?? 'active') === 'inactive' ? 0 : 1,
                    'is_featured'    => !empty($product['isFeatured']) ? 1 : 0,
                    'is_new'         => !empty($product['isNew']) ? 1 : 0,
                    'is_promo'       => !empty($product['isPromo']) ? 1 : 0,
                    'rating'         => (float) ($product['rating'] ?? 5.0),
                    'reviews'        => (int) ($product['reviews'] ?? 0),
                ];

                $id = (int) ($product['id'] ?? 0);

                if ($id > 0) {
                    $stmtWithId->execute(['id' => $id] + $params);
                } else {
                    $stmtAutoId->execute($params);
                    $id = (int) $this->pdo->lastInsertId();
                }

                foreach ($colors as $index => $color) {
                    $stmtColor->execute([
                        'product_id' => $id,
                        'name'       => $color['name'],
                        'hex'        => $color['hex'],
                        'image'      => $color['image'],
                        'sort_order' => $index,
                    ]);
                }

                foreach ($variants as $variant) {
                    $stmtVariant->execute([
                        'product_id'     => $id,
                        'sku'            => $variant['sku'],
                        'color'          => $variant['color'],
                        'storage'        => $variant['storage'],
                        'price'          => $variant['price'],
                        'original_price' => $variant['originalPrice'],
                        'stock'          => $variant['stock'],
                        'image'          => $variant['image'],
                    ]);
                }

                $saved++;
            }

            $this->pdo->commit();
            return $saved;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * CRUD PHP thuần: thêm 1 sản phẩm (kèm màu/biến thể mặc định).
     */
    public function createOne(array $data): int
    {
        $product = $this->normalizeProductInput($data);
        $this->pdo->beginTransaction();
        try {
            $id = $this->insertProductRow($product);
            $this->insertColorsAndVariants($id, $product);
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * CRUD PHP thuần: cập nhật 1 sản phẩm.
     */
    public function updateOne(int $id, array $data): bool
    {
        $existing = $this->findForApi($id);
        if (!$existing) {
            return false;
        }

        $product = $this->normalizeProductInput($data, $existing);
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE {$this->table}
                 SET name = :name, brand = :brand, category = :category, color = :color, colors = :colors,
                     description = :description, image = :image, price = :price, original_price = :original_price,
                     stock = :stock, status = :status, is_featured = :is_featured, is_new = :is_new,
                     is_promo = :is_promo, rating = :rating, reviews = :reviews
                 WHERE id = :id"
            );
            $stmt->execute($this->productParams($product) + ['id' => $id]);

            // Đồng bộ lại màu/biến thể theo dữ liệu form (đơn giản, an toàn).
            $this->pdo->prepare('DELETE FROM product_colors WHERE product_id = :id')->execute(['id' => $id]);
            $this->pdo->prepare('DELETE FROM product_variants WHERE product_id = :id')->execute(['id' => $id]);
            $this->insertColorsAndVariants($id, $product);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * CRUD PHP thuần: xóa 1 sản phẩm (cascade xóa màu/biến thể).
     */
    public function deleteOne(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    private function normalizeProductInput(array $data, array $existing = []): array
    {
        $name = trim((string) ($data['name'] ?? $existing['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('Tên sản phẩm không được để trống.');
        }

        $category = trim((string) ($data['category'] ?? $existing['category'] ?? 'phone'));
        $allowed  = array_keys(self::CATEGORY_NAMES);
        if (!in_array($category, $allowed, true)) {
            $category = 'phone';
        }

        $price         = max(0, (int) ($data['price'] ?? $existing['price'] ?? 0));
        $originalPrice = max(0, (int) ($data['original_price'] ?? $data['originalPrice'] ?? $existing['originalPrice'] ?? 0));
        $stock         = max(0, (int) ($data['stock'] ?? $existing['stock'] ?? 0));
        $image         = trim((string) ($data['image'] ?? $existing['image'] ?? ''));
        $brand         = trim((string) ($data['brand'] ?? $existing['brand'] ?? ''));
        $description   = trim((string) ($data['description'] ?? $existing['description'] ?? ''));
        $status        = (string) ($data['status'] ?? $existing['status'] ?? 'active');

        // Màu: nhận từ input "colors" (phân tách dấu phẩy) hoặc 1 màu đơn.
        $colorNames = $this->parseColorNames($data['colors'] ?? ($data['color'] ?? ($existing['color'] ?? 'Đen')));
        $colors = [];
        foreach ($colorNames as $cname) {
            $colors[] = ['name' => $cname, 'hex' => $this->colorHex($cname), 'image' => $image];
        }
        if (!$colors) {
            $colors[] = ['name' => 'Đen', 'hex' => $this->colorHex('Đen'), 'image' => $image];
        }

        // Dung lượng/cấu hình: nhận từ input "storages" (phân tách dấu phẩy).
        $storages = $this->parseList($data['storages'] ?? '');
        if (!$storages) {
            // giữ biến thể cũ nếu có, nếu không thì mặc định
            $storages = array_values(array_unique(array_column($existing['variants'] ?? [], 'storage')));
        }
        if (!$storages) {
            $storages = ['Tiêu chuẩn'];
        }

        $variants = [];
        foreach ($colors as $color) {
            foreach ($storages as $storage) {
                $variants[] = [
                    'sku'           => $this->makeSku($name, $color['name'], $storage),
                    'color'         => $color['name'],
                    'storage'       => $storage,
                    'price'         => $price,
                    'originalPrice' => $originalPrice,
                    'stock'         => $stock,
                    'image'         => $image,
                ];
            }
        }

        // Nếu sửa mà không nhập lại storages/colors, giữ nguyên biến thể cũ.
        $keepExistingVariants = empty($data['storages']) && empty($data['colors']) && !empty($existing['variants']);
        if ($keepExistingVariants) {
            $variants = [];
            foreach ($existing['variants'] as $v) {
                $variants[] = [
                    'sku'           => (string) ($v['sku'] ?? $this->makeSku($name, (string) ($v['color'] ?? 'Đen'), (string) ($v['storage'] ?? 'Tiêu chuẩn'))),
                    'color'         => (string) ($v['color'] ?? 'Đen'),
                    'storage'       => (string) ($v['storage'] ?? 'Tiêu chuẩn'),
                    'price'         => $price > 0 ? $price : (int) ($v['price'] ?? 0),
                    'originalPrice' => $originalPrice > 0 ? $originalPrice : (int) ($v['originalPrice'] ?? 0),
                    'stock'         => array_key_exists('stock', $data) ? $stock : (int) ($v['stock'] ?? 0),
                    'image'         => $image !== '' ? $image : (string) ($v['image'] ?? ''),
                ];
            }
            $colors = $existing['colors'] ?? $colors;
        }

        $prices = array_column($variants, 'price');
        $stocks = array_column($variants, 'stock');

        return [
            'name'           => $name,
            'brand'          => $brand,
            'category'       => $category,
            'color'          => $colors[0]['name'] ?? 'Đen',
            'colors'         => $colors,
            'description'    => $description,
            'image'          => $image,
            'price'          => $prices ? min($prices) : $price,
            'original_price' => $originalPrice,
            'stock'          => $stocks ? array_sum($stocks) : $stock,
            'status'         => $status === 'inactive' ? 'inactive' : 'active',
            'is_featured'    => (int) ($data['is_featured'] ?? $existing['isFeatured'] ?? 1),
            'is_new'         => (int) ($data['is_new'] ?? $existing['isNew'] ?? 0),
            'is_promo'       => (int) ($data['is_promo'] ?? $existing['isPromo'] ?? 0),
            'rating'         => (float) ($data['rating'] ?? $existing['rating'] ?? 5.0),
            'reviews'        => (int) ($data['reviews'] ?? $existing['reviews'] ?? 0),
            'variants'       => $variants,
        ];
    }

    private function productParams(array $product): array
    {
        return [
            'name'           => $product['name'],
            'brand'          => $product['brand'],
            'category'       => $product['category'],
            'color'          => $product['color'],
            'colors'         => $this->encodeColors($product['colors']),
            'description'    => $product['description'],
            'image'          => $product['image'],
            'price'          => $product['price'],
            'original_price' => $product['original_price'],
            'stock'          => $product['stock'],
            'status'         => $product['status'] === 'inactive' ? 0 : 1,
            'is_featured'    => !empty($product['is_featured']) ? 1 : 0,
            'is_new'         => !empty($product['is_new']) ? 1 : 0,
            'is_promo'       => !empty($product['is_promo']) ? 1 : 0,
            'rating'         => $product['rating'],
            'reviews'        => $product['reviews'],
        ];
    }

    private function insertProductRow(array $product): int
    {
        $columns = 'name, brand, category, color, colors, description, image, price, original_price, stock, status, is_featured, is_new, is_promo, rating, reviews';
        $placeholders = ':name, :brand, :category, :color, :colors, :description, :image, :price, :original_price, :stock, :status, :is_featured, :is_new, :is_promo, :rating, :reviews';
        $stmt = $this->pdo->prepare("INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})");
        $stmt->execute($this->productParams($product));
        return (int) $this->pdo->lastInsertId();
    }

    private function insertColorsAndVariants(int $productId, array $product): void
    {
        $stmtColor = $this->pdo->prepare(
            'INSERT INTO product_colors (product_id, name, hex, image, sort_order)
             VALUES (:product_id, :name, :hex, :image, :sort_order)'
        );
        foreach (($product['colors'] ?? []) as $index => $color) {
            $stmtColor->execute([
                'product_id' => $productId,
                'name'       => $color['name'],
                'hex'        => $color['hex'],
                'image'      => $color['image'],
                'sort_order' => $index,
            ]);
        }

        $stmtVariant = $this->pdo->prepare(
            'INSERT INTO product_variants (product_id, sku, color, storage, price, original_price, stock, image)
             VALUES (:product_id, :sku, :color, :storage, :price, :original_price, :stock, :image)'
        );
        foreach (($product['variants'] ?? []) as $variant) {
            $stmtVariant->execute([
                'product_id'     => $productId,
                'sku'            => $variant['sku'],
                'color'          => $variant['color'],
                'storage'        => $variant['storage'],
                'price'          => $variant['price'],
                'original_price' => $variant['originalPrice'],
                'stock'          => $variant['stock'],
                'image'          => $variant['image'],
            ]);
        }
    }

    private function parseColorNames($value): array
    {
        $items = is_array($value) ? $value : preg_split('/[,;\n]+/', (string) $value);
        $names = [];
        $seen = [];
        foreach ($items as $item) {
            $name = trim((string) $item);
            if ($name === '') continue;
            $key = $this->lower($name);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $names[] = $name;
        }
        return $names;
    }

    private function parseList($value): array
    {
        $items = is_array($value) ? $value : preg_split('/[,;\n]+/', (string) $value);
        $out = [];
        $seen = [];
        foreach ($items as $item) {
            $v = trim((string) $item);
            if ($v === '') continue;
            $key = $this->lower($v);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $out[] = $v;
        }
        return $out;
    }

    private function makeSku(string $name, string $color, string $storage): string
    {
        $base = strtoupper(substr(preg_replace('/[^A-Za-z0-9]+/', '', $this->ascii($name . $color . $storage)) ?: 'SP', 0, 10));
        return $base . '-' . strtoupper(substr(md5($name . '|' . $color . '|' . $storage . '|' . microtime(true)), 0, 6));
    }

    private function ascii(string $value): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        return $converted !== false ? $converted : $value;
    }

    /**
     * Lấy màu sắc của nhiều sản phẩm trong 1 câu query.
     */
    private function colorsByProduct(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT * FROM product_colors
             WHERE product_id IN ({$in})
             ORDER BY product_id ASC, sort_order ASC, id ASC"
        );
        $stmt->execute($productIds);

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $grouped[(int) $row['product_id']][] = [
                'name'  => $name,
                'hex'   => $this->validHex((string) ($row['hex'] ?? ''))
                    ? (string) $row['hex']
                    : $this->colorHex($name),
                'image' => (string) ($row['image'] ?? ''),
            ];
        }

        return $grouped;
    }

    /**
     * Lấy biến thể của nhiều sản phẩm trong 1 câu query.
     */
    private function variantsByProduct(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT * FROM product_variants
             WHERE product_id IN ({$in})
             ORDER BY product_id ASC, id ASC"
        );
        $stmt->execute($productIds);

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $grouped[(int) $row['product_id']][] = [
                'sku'           => (string) $row['sku'],
                'color'         => (string) $row['color'],
                'storage'       => (string) $row['storage'],
                'price'         => (int) $row['price'],
                'originalPrice' => (int) $row['original_price'],
                'stock'         => (int) $row['stock'],
                'image'         => (string) $row['image'],
            ];
        }

        return $grouped;
    }

    private function toApiArray(array $row, array $colors, array $variants): array
    {
        $id       = (int) $row['id'];
        $image    = (string) ($row['image'] ?? '');
        $category = (string) ($row['category'] ?? 'phone');

        if (!$colors) {
            $colors = $this->decodeColors($row['colors'] ?? null);
        }

        if (!$colors) {
            $fallback = trim((string) ($row['color'] ?? '')) ?: 'Đen';
            $colors = [[
                'name'  => $fallback,
                'hex'   => $this->colorHex($fallback),
                'image' => $image,
            ]];
        }

        foreach ($colors as &$item) {
            if (empty($item['image'])) {
                $item['image'] = $image;
            }
        }
        unset($item);

        $color = $colors[0]['name'] ?? 'Đen';

        if (!$variants) {
            $price         = (int) ($row['price'] ?? 0);
            $originalPrice = (int) ($row['original_price'] ?? 0);
            $stock         = (int) ($row['stock'] ?? 0);

            $variants = [[
                'sku'           => 'SP-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT),
                'color'         => $color,
                'storage'       => 'Tiêu chuẩn',
                'price'         => $price,
                'originalPrice' => $originalPrice ?: $price,
                'stock'         => $stock,
                'image'         => $image,
            ]];
        }

        $prices   = array_column($variants, 'price');
        $stocks   = array_column($variants, 'stock');
        $storages = array_values(array_unique(array_column($variants, 'storage')));
        $price    = $prices ? min($prices) : (int) ($row['price'] ?? 0);
        $stock    = array_sum($stocks);

        return [
            'id'            => $id,
            'name'          => (string) $row['name'],
            'brand'         => (string) ($row['brand'] ?? ''),
            'category'      => $category,
            'categoryName'  => self::CATEGORY_NAMES[$category] ?? 'Công nghệ',
            'color'         => $color,
            'image'         => $image,
            'description'   => (string) ($row['description'] ?? ''),
            'status'        => (int) ($row['status'] ?? 1) === 1 ? 'active' : 'inactive',
            'isFeatured'    => (int) ($row['is_featured'] ?? 1) === 1,
            'isNew'         => (int) ($row['is_new'] ?? 0) === 1,
            'isPromo'       => (int) ($row['is_promo'] ?? 0) === 1,
            'rating'        => (float) ($row['rating'] ?? 5.0),
            'reviews'       => (int) ($row['reviews'] ?? 0),
            'price'         => $price,
            'originalPrice' => (int) ($row['original_price'] ?? 0),
            'stock'         => $stock,
            'colors'        => $colors,
            'storages'      => $storages ?: ['Tiêu chuẩn'],
            'variants'      => $variants,
        ];
    }

    /**
     * Lấy màu đại diện từ dữ liệu JS gửi lên (ưu tiên product.color do form chọn).
     */
    private function pickColor(array $product): string
    {
        $color = trim((string) ($product['color'] ?? ''));
        if ($color !== '') {
            return $color;
        }

        $colors = $product['colors'] ?? [];
        if (is_array($colors)) {
            foreach ($colors as $item) {
                if (is_array($item)) {
                    $name = trim((string) ($item['name'] ?? ''));
                } else {
                    $name = trim((string) $item);
                }
                if ($name !== '') {
                    return $name;
                }
            }
        }

        $variants = $product['variants'] ?? [];
        if (is_array($variants)) {
            foreach ($variants as $variant) {
                if (is_array($variant)) {
                    $name = trim((string) ($variant['color'] ?? ''));
                    if ($name !== '') {
                        return $name;
                    }
                }
            }
        }

        return 'Đen';
    }

    /**
     * Chuẩn hóa nhiều màu từ dữ liệu JS thành [{name, hex, image}, ...].
     */
    private function normalizeColors(array $product): array
    {
        $raw    = $product['colors'] ?? [];
        $image  = (string) ($product['image'] ?? '');
        $colors = [];
        $seen   = [];

        if (is_array($raw)) {
            foreach ($raw as $item) {
                if (is_array($item)) {
                    $name  = trim((string) ($item['name'] ?? ''));
                    $hex   = trim((string) ($item['hex'] ?? ''));
                    $colorImage = trim((string) ($item['image'] ?? ''));
                } else {
                    $name  = trim((string) $item);
                    $hex   = '';
                    $colorImage = '';
                }

                if ($name === '') {
                    continue;
                }

                $key = $this->lower($name);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $colors[] = [
                    'name'  => $name,
                    'hex'   => $this->validHex($hex) ? $hex : $this->colorHex($name),
                    'image' => $colorImage !== '' ? $colorImage : $image,
                ];
            }
        }

        if (!$colors) {
            $fallback = $this->pickColor($product);
            $colors[] = [
                'name'  => $fallback,
                'hex'   => $this->colorHex($fallback),
                'image' => $image,
            ];
        }

        return $colors;
    }

    /**
     * Chuẩn hóa danh sách biến thể trước khi ghi MySQL.
     */
    private function normalizeVariants(array $product, array $colors): array
    {
        $defaultColor = $colors[0]['name'] ?? 'Đen';
        $defaultImage = (string) ($product['image'] ?? '');
        $raw          = $product['variants'] ?? [];
        $variants     = [];
        $seenCombo    = [];
        $seenSku      = [];

        if (is_array($raw)) {
            foreach ($raw as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $color   = trim((string) ($item['color'] ?? '')) ?: $defaultColor;
                $storage = trim((string) ($item['storage'] ?? '')) ?: 'Tiêu chuẩn';
                $combo   = $this->lower($color) . '|' . $this->lower($storage);

                if (isset($seenCombo[$combo])) {
                    continue;
                }
                $seenCombo[$combo] = true;

                $price         = (int) ($item['price'] ?? $product['price'] ?? 0);
                $originalPrice = (int) ($item['originalPrice'] ?? $item['original_price'] ?? $price);
                $stock         = max(0, (int) ($item['stock'] ?? 0));
                $image         = trim((string) ($item['image'] ?? '')) ?: $defaultImage;
                $sku           = trim((string) ($item['sku'] ?? ''));

                if ($sku === '') {
                    $sku = 'SP-' . strtoupper(substr(md5($this->lower((string) ($product['name'] ?? '')) . $combo), 0, 10));
                }

                $baseSku = $sku;
                $suffix  = 2;
                while (isset($seenSku[$sku])) {
                    $sku = $baseSku . '-' . $suffix;
                    $suffix++;
                }
                $seenSku[$sku] = true;

                $variants[] = [
                    'sku'           => $sku,
                    'color'         => $color,
                    'storage'       => $storage,
                    'price'         => $price,
                    'originalPrice' => $originalPrice,
                    'stock'         => $stock,
                    'image'         => $image,
                ];
            }
        }

        if (!$variants) {
            $price         = (int) ($product['price'] ?? 0);
            $originalPrice = (int) ($product['originalPrice'] ?? $price);
            $stock         = max(0, (int) ($product['stock'] ?? 0));

            $variants[] = [
                'sku'           => 'SP-' . strtoupper(substr(md5((string) ($product['name'] ?? '') . $defaultColor), 0, 10)),
                'color'         => $defaultColor,
                'storage'       => 'Tiêu chuẩn',
                'price'         => $price,
                'originalPrice' => $originalPrice,
                'stock'         => $stock,
                'image'         => $defaultImage,
            ];
        }

        return $variants;
    }

    private function encodeColors(array $colors): string
    {
        return json_encode($colors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
    }

    private function decodeColors($value): array
    {
        if (is_array($value)) {
            $decoded = $value;
        } else {
            $decoded = json_decode((string) ($value ?? ''), true);
        }

        if (!is_array($decoded)) {
            return [];
        }

        $colors = [];
        foreach ($decoded as $item) {
            if (is_array($item)) {
                $name  = trim((string) ($item['name'] ?? ''));
                $hex   = trim((string) ($item['hex'] ?? ''));
                $image = trim((string) ($item['image'] ?? ''));
            } else {
                $name  = trim((string) $item);
                $hex   = '';
                $image = '';
            }

            if ($name === '') {
                continue;
            }

            $colors[] = [
                'name'  => $name,
                'hex'   => $this->validHex($hex) ? $hex : $this->colorHex($name),
                'image' => $image,
            ];
        }

        return $colors;
    }

    private function validHex(string $hex): bool
    {
        return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $hex);
    }

    /**
     * Đổi tên màu sang mã hex để hiển thị chấm màu trên giao diện.
     */
    private function colorHex(string $name): string
    {
        return self::COLOR_HEX[$this->lower($name)] ?? '#64748b';
    }

    private function lower(string $value): string
    {
        return function_exists('mb_strtolower')
            ? mb_strtolower($value, 'UTF-8')
            : strtolower($value);
    }
}
