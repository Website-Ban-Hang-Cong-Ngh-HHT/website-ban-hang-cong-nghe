<?php
/** @var array $product */
$id             = (int) ($product['id'] ?? 0);
$name           = (string) ($product['name'] ?? '');
$image          = (string) ($product['image'] ?? '');
$variants       = is_array($product['variants'] ?? null) ? $product['variants'] : [];
$prices         = array_map(static fn (array $variant): int => (int) ($variant['price'] ?? 0), $variants);
$minPrice       = $prices ? min($prices) : (int) ($product['price'] ?? 0);
$maxPrice       = $prices ? max($prices) : $minPrice;
$defaultVariant = $variants[0] ?? null;
$originalPrice  = (int) ($defaultVariant['originalPrice'] ?? $product['originalPrice'] ?? 0);
$discountPercent = 0;

if ($defaultVariant && $originalPrice > $minPrice) {
    $discountPercent = (int) round((($originalPrice - $minPrice) / $originalPrice) * 100);
}

$colorsCount   = count($product['colors'] ?? []);
$storageCount  = count($product['storages'] ?? []);
$productUrl    = 'index.php?action=product&id=' . $id;
$nameForJs     = json_encode($name, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-4">
    <div class="product-card h-100">
        <div class="product-badge-group">
            <?php if (!empty($product['isFeatured'])): ?>
                <span class="badge-pill-custom badge-hot"><i class="fa-solid fa-fire me-1"></i>Hot</span>
            <?php endif; ?>
            <?php if (!empty($product['isNew'])): ?>
                <span class="badge-pill-custom badge-new"><i class="fa-solid fa-sparkles me-1"></i>Mới</span>
            <?php endif; ?>
            <?php if ($discountPercent > 0): ?>
                <span class="badge-pill-custom badge-sale">-<?= $discountPercent ?>%</span>
            <?php endif; ?>
        </div>

        <a href="<?= e($productUrl) ?>" class="product-thumb-link" onclick="showProductDetail(<?= $id ?>); return false;">
            <img src="<?= e($image) ?>"
                 alt="<?= e($name) ?>"
                 class="product-thumb"
                 loading="lazy"
                 onerror='handleImageError(this, <?= $nameForJs ?>)'>
        </a>

        <div class="product-info">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="product-category"><?= e($product['categoryName'] ?? 'Công nghệ') ?></span>
                <span class="badge bg-light text-secondary border small"><?= e($product['brand'] ?: 'Chính hãng') ?></span>
            </div>

            <h5 class="product-title" title="<?= e($name) ?>">
                <a href="<?= e($productUrl) ?>" onclick="showProductDetail(<?= $id ?>); return false;"><?= e($name) ?></a>
            </h5>

            <div class="product-variants-tag">
                <i class="fa-solid fa-palette text-primary"></i>
                <span><?= max(1, $colorsCount) ?> màu sắc • <?= max(1, $storageCount) ?> phiên bản</span>
            </div>

            <div class="product-rating">
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star-half-stroke"></i>
                <span>(<?= (int) ($product['reviews'] ?? 99) ?>)</span>
            </div>

            <div class="product-price-box">
                <span class="product-price">
                    <?php if ($minPrice !== $maxPrice && $maxPrice > 0): ?>
                        <small class="text-muted fw-normal" style="font-size: 0.8rem;">Từ </small>
                    <?php endif; ?>
                    <?= e(format_vnd($minPrice)) ?>
                </span>
                <?php if ($originalPrice > 0): ?>
                    <span class="product-old-price"><?= e(format_vnd($originalPrice)) ?></span>
                <?php endif; ?>
            </div>

            <div class="product-action-group">
                <button class="btn-detail flex-grow-1" type="button" onclick="showProductDetail(<?= $id ?>)">
                    <i class="fa-regular fa-eye me-1"></i> Xem chi tiết
                </button>
                <button class="btn-add-cart" type="button" onclick="showProductDetail(<?= $id ?>)" title="Chọn phiên bản & Đặt hàng">
                    <i class="fa-solid fa-cart-plus me-1"></i> Chọn mua
                </button>
            </div>
        </div>
    </div>
</div>
