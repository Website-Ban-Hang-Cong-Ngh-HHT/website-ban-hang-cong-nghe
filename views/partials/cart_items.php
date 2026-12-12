<?php
/** @var array $cartItems */
if (empty($cartItems)): ?>
    <div class="text-center py-5">
        <i class="fa-solid fa-cart-shopping fa-3x text-muted mb-3 opacity-50"></i>
        <h6 class="text-muted fw-bold">Giỏ hàng của bạn đang trống!</h6>
        <p class="small text-muted mb-3">Hãy chọn các sản phẩm công nghệ với phiên bản màu và dung lượng yêu thích nhé.</p>
        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-dismiss="modal">Tiếp tục xem sản phẩm</button>
    </div>
<?php else: ?>
    <?php foreach ($cartItems as $item): ?>
        <?php
        $key         = (string) ($item['key'] ?? '');
        $quantity    = (int) ($item['quantity'] ?? 1);
        $price       = (int) ($item['price'] ?? 0);
        $itemTotal   = $price * $quantity;
        $nameForJs   = json_encode((string) ($item['name'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        ?>
        <div class="cart-line d-flex align-items-center justify-content-between p-2 border-bottom"
             data-cart-item="<?= e($key) ?>"
             data-quantity="<?= $quantity ?>">
            <img src="<?= e($item['image'] ?? '') ?>"
                 alt="<?= e($item['name'] ?? '') ?>"
                 class="rounded me-3"
                 style="width: 55px; height: 55px; object-fit: contain;"
                 onerror='handleImageError(this, <?= $nameForJs ?>)'>
            <div class="flex-grow-1 me-2">
                <h6 class="mb-1 text-truncate" style="max-width: 210px;" title="<?= e($item['name'] ?? '') ?>"><?= e($item['name'] ?? '') ?></h6>
                <div class="d-flex flex-wrap gap-1 mb-1">
                    <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">Màu: <?= e($item['color'] ?? '') ?></span>
                    <span class="badge bg-light text-dark border" style="font-size: 0.7rem;"><?= e($item['storage'] ?? '') ?></span>
                    <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size: 0.65rem;"><?= e($item['sku'] ?? '') ?></span>
                </div>
                <div class="text-danger small fw-bold"><?= e(format_vnd($price)) ?></div>
            </div>
            <div class="d-flex align-items-center gap-1 me-3">
                <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0" data-cart-action="decrease" data-key="<?= e($key) ?>" title="Giảm số lượng">-</button>
                <span class="px-2 fw-bold small"><?= $quantity ?></span>
                <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0" data-cart-action="increase" data-key="<?= e($key) ?>" title="Tăng số lượng">+</button>
            </div>
            <div class="text-end">
                <div class="fw-bold small text-primary mb-1"><?= e(format_vnd($itemTotal)) ?></div>
                <button type="button" class="btn btn-sm text-danger p-0 border-0" data-cart-action="remove" data-key="<?= e($key) ?>" title="Xóa">
                    <i class="fa-regular fa-trash-can"></i>
                </button>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
