<?php
/** @var array $products */
if (empty($products)): ?>
    <div class="col-12 text-center py-5">
        <i class="fa-regular fa-face-frown fa-3x text-muted mb-3"></i>
        <h5>Không tìm thấy sản phẩm phù hợp</h5>
        <p class="text-muted mb-0">Gợi ý từ khóa: "iPhone 15", "Samsung", "MacBook", "Dell", "Chuột"...</p>
    </div>
<?php else: ?>
    <?php foreach ($products as $product): ?>
        <?php require PATH_VIEW . 'partials/product_card.php'; ?>
    <?php endforeach; ?>
<?php endif; ?>
