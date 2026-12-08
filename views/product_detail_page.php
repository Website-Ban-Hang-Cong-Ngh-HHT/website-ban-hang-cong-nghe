<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Trang chủ</a></li>
            <li class="breadcrumb-item"><a href="index.php?category=<?= e($product['category'] ?? '') ?>" class="text-decoration-none"><?= e($product['categoryName'] ?? 'Sản phẩm') ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($product['name'] ?? '') ?></li>
        </ol>
    </nav>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <?php require PATH_VIEW . 'partials/product_detail.php'; ?>
        </div>
    </div>
</div>
