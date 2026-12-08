<?php
/** @var array $product */
/** @var string $selectedColor */
/** @var string $selectedStorage */
/** @var array|null $selectedVariant */
$id             = (int) ($product['id'] ?? 0);
$variants       = is_array($product['variants'] ?? null) ? $product['variants'] : [];
$colors         = is_array($product['colors'] ?? null) ? $product['colors'] : [];
$storages       = is_array($product['storages'] ?? null) ? $product['storages'] : [];
$currentPrice   = (int) ($selectedVariant['price'] ?? $product['price'] ?? 0);
$originalPrice  = (int) ($selectedVariant['originalPrice'] ?? 0);
$stock          = (int) ($selectedVariant['stock'] ?? 0);
$sku            = (string) ($selectedVariant['sku'] ?? '');
$displayImage   = (string) (($selectedVariant['image'] ?? '') ?: ($product['image'] ?? ''));
$discountPercent = ($originalPrice > $currentPrice && $originalPrice > 0)
    ? (int) round((($originalPrice - $currentPrice) / $originalPrice) * 100)
    : 0;
$nameForJs = json_encode((string) ($product['name'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="row g-4"
     data-product-detail
     data-product-id="<?= $id ?>"
     data-selected-color="<?= e($selectedColor) ?>"
     data-selected-storage="<?= e($selectedStorage) ?>">
    <div class="col-12 col-md-5 text-center">
        <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-center" style="min-height: 320px;">
            <img src="<?= e($displayImage) ?>"
                 alt="<?= e($product['name'] ?? '') ?>"
                 class="img-fluid rounded"
                 style="max-height: 300px; object-fit: contain; transition: all 0.3s ease;"
                 onerror='handleImageError(this, <?= $nameForJs ?>)'>
        </div>
        <div class="mt-2 text-muted small">
            <i class="fa-solid fa-camera me-1"></i> Ảnh phiên bản màu: <b><?= e($selectedColor) ?></b>
        </div>
    </div>

    <div class="col-12 col-md-7">
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-primary"><?= e($product['categoryName'] ?? 'Công nghệ') ?></span>
            <span class="badge bg-light text-dark border"><?= e(($product['brand'] ?? '') ?: 'Chính Hãng') ?></span>
        </div>

        <h4 class="fw-bold text-dark mb-1"><?= e($product['name'] ?? '') ?></h4>

        <div class="text-warning small mb-3">
            <i class="fa-solid fa-star"></i>
            <i class="fa-solid fa-star"></i>
            <i class="fa-solid fa-star"></i>
            <i class="fa-solid fa-star"></i>
            <i class="fa-solid fa-star-half-stroke"></i>
            <span class="text-muted ms-1">(<?= (int) ($product['reviews'] ?? 120) ?> đánh giá chính hãng)</span>
        </div>

        <div class="variant-details-card">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="variant-sku-tag">Mã SKU: <?= e($sku) ?></span>
                <?php if ($stock > 0): ?>
                    <span class="stock-status-badge stock-in-stock"><i class="fa-solid fa-circle-check"></i> Còn hàng (<?= $stock ?> sản phẩm sẵn có)</span>
                <?php else: ?>
                    <span class="stock-status-badge stock-out-of-stock"><i class="fa-solid fa-circle-xmark"></i> Tạm hết hàng</span>
                <?php endif; ?>
            </div>
            <div class="d-flex align-items-baseline gap-2 mt-2">
                <span class="h3 fw-bold text-danger mb-0"><?= e(format_vnd($currentPrice)) ?></span>
                <?php if ($originalPrice > 0): ?>
                    <span class="text-muted text-decoration-line-through small"><?= e(format_vnd($originalPrice)) ?></span>
                <?php endif; ?>
                <?php if ($discountPercent > 0): ?>
                    <span class="badge bg-danger">Tiết kiệm <?= $discountPercent ?>%</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($colors): ?>
            <div class="mb-3">
                <div class="variant-group-title">
                    <span>1. Chọn Màu sắc: <b class="text-primary"><?= e($selectedColor) ?></b></span>
                </div>
                <div class="variant-color-list">
                    <?php foreach ($colors as $color): ?>
                        <?php
                        $colorName = (string) ($color['name'] ?? '');
                        $colorUrl  = 'index.php?action=product&id=' . $id
                            . '&color=' . urlencode($colorName)
                            . '&storage=' . urlencode($selectedStorage);
                        ?>
                        <a class="variant-color-btn <?= $colorName === $selectedColor ? 'active' : '' ?>"
                           href="<?= e($colorUrl) ?>"
                           data-detail-color="<?= e($colorName) ?>">
                            <span class="variant-color-dot" style="background-color: <?= e($color['hex'] ?? '#ccc') ?>;"></span>
                            <span><?= e($colorName) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($storages): ?>
            <div class="mb-3">
                <div class="variant-group-title">
                    <span>2. Chọn Dung lượng / Cấu hình: <b class="text-primary"><?= e($selectedStorage) ?></b></span>
                </div>
                <div class="variant-storage-list">
                    <?php foreach ($storages as $storage): ?>
                        <?php
                        $testVariant = null;
                        foreach ($variants as $variant) {
                            if (($variant['color'] ?? '') === $selectedColor && ($variant['storage'] ?? '') === $storage) {
                                $testVariant = $variant;
                                break;
                            }
                        }
                        $isOutOfStock = !$testVariant || (int) ($testVariant['stock'] ?? 0) <= 0;
                        $storageUrl   = 'index.php?action=product&id=' . $id
                            . '&color=' . urlencode($selectedColor)
                            . '&storage=' . urlencode((string) $storage);
                        ?>
                        <a class="variant-storage-btn <?= (string) $storage === $selectedStorage ? 'active' : '' ?> <?= $isOutOfStock ? 'out-of-stock' : '' ?>"
                           href="<?= e($storageUrl) ?>"
                           data-detail-storage="<?= e((string) $storage) ?>"
                           title="<?= $isOutOfStock ? 'Phiên bản này tạm hết hàng' : '' ?>">
                            <span><?= e((string) $storage) ?></span>
                            <?php if ($isOutOfStock): ?>
                                <small class="text-danger fw-normal" style="font-size: 0.65rem;">Hết hàng</small>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <p class="text-secondary small mb-3"><?= e($product['description'] ?? '') ?></p>

        <div class="p-2 bg-light rounded-3 mb-3 small">
            <div class="row g-1">
                <div class="col-6"><i class="fa-solid fa-shield-check text-success me-1"></i>Bảo hành 12 tháng</div>
                <div class="col-6"><i class="fa-solid fa-truck-fast text-primary me-1"></i>Miễn phí vận chuyển</div>
                <div class="col-6"><i class="fa-solid fa-arrows-rotate text-info me-1"></i>Đổi mới trong 30 ngày</div>
                <div class="col-6"><i class="fa-solid fa-circle-check text-success me-1"></i>Hàng mới nguyên seal</div>
            </div>
        </div>

        <?php if ($stock > 0 && $selectedVariant): ?>
            <div class="d-flex gap-2">
                <button type="button"
                        class="btn btn-outline-primary py-2 px-3 fw-bold flex-grow-1"
                        data-cart-add
                        data-product-id="<?= $id ?>"
                        data-sku="<?= e($sku) ?>"
                        data-quantity="1">
                    <i class="fa-solid fa-cart-plus me-1"></i> Thêm vào giỏ
                </button>
                <button type="button"
                        class="btn btn-primary py-2 px-3 fw-bold flex-grow-1"
                        data-cart-add
                        data-buy-now
                        data-product-id="<?= $id ?>"
                        data-sku="<?= e($sku) ?>"
                        data-quantity="1">
                    <i class="fa-solid fa-bolt me-1"></i> Mua ngay
                </button>
            </div>
        <?php else: ?>
            <button type="button" class="btn btn-secondary w-100 py-2 fw-bold" disabled>
                <i class="fa-solid fa-ban me-1"></i> Phiên bản này tạm hết hàng - Vui lòng chọn màu hoặc dung lượng khác
            </button>
        <?php endif; ?>
    </div>
</div>
