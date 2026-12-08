/**
 * HHT Storefront - lớp JavaScript mỏng.
 * Toàn bộ dữ liệu sản phẩm, giá, tồn kho và giỏ hàng do PHP/MySQL xử lý.
 * File này chỉ:
 *   - gửi request AJAX tới các endpoint PHP;
 *   - gắn HTML do PHP trả về vào giao diện;
 *   - mở/đóng modal Bootstrap.
 */

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function showToast(message, type = 'success') {
    const toastEl = document.getElementById('notificationToast');
    if (!toastEl) {
        alert(message);
        return;
    }

    const toastBody = document.getElementById('toastMessage');
    const toastHeader = document.getElementById('toastHeaderTitle');
    const toastIcon = document.getElementById('toastIcon');

    if (toastBody) toastBody.innerText = message;
    if (toastHeader) {
        toastHeader.innerText = type === 'success' ? 'Thành công' : (type === 'error' ? 'Thông báo lỗi' : 'Thông báo');
    }
    if (toastIcon) {
        toastIcon.className = type === 'success'
            ? 'fa-solid fa-circle-check text-success me-2'
            : 'fa-solid fa-circle-exclamation text-danger me-2';
    }

    if (window.bootstrap?.Toast) {
        bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3500 }).show();
    } else {
        alert(message);
    }
}

function handleImageError(imgElement, productName) {
    const safeName = productName ? encodeURIComponent(productName) : 'HHT';
    imgElement.onerror = null;
    imgElement.src = `data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300" viewBox="0 0 400 300"><rect width="400" height="300" fill="%23f1f5f9"/><text x="50%" y="45%" dominant-baseline="middle" text-anchor="middle" fill="%230d6efd" font-family="sans-serif" font-weight="bold" font-size="20">HHT</text><text x="50%" y="60%" dominant-baseline="middle" text-anchor="middle" fill="%2364748b" font-family="sans-serif" font-size="14">${safeName}</text></svg>`;
}

async function requestJson(action, options = {}) {
    let url = `index.php?action=${encodeURIComponent(action)}`;
    if (options.query) {
        url += '&' + new URLSearchParams(options.query).toString();
    }

    const method = options.method || 'GET';
    const headers = {
        'Accept': 'application/json',
        'X-CSRF-Token': getCsrfToken()
    };

    const init = {
        method,
        credentials: 'same-origin',
        headers
    };

    if (options.body !== undefined) {
        headers['Content-Type'] = 'application/json';
        init.body = JSON.stringify(options.body);
    }

    const response = await fetch(url, init);
    let data = {};

    try {
        data = await response.json();
    } catch (error) {
        data = {};
    }

    if (!response.ok || data.success === false) {
        if (response.status === 401 && data.login_url) {
            window.location.href = data.login_url;
        }

        const requestError = new Error(data.message || 'Không thể xử lý yêu cầu. Vui lòng thử lại.');
        requestError.status = response.status;
        throw requestError;
    }

    return data;
}

function updateCartUI(data) {
    window.HHT_CART = data;

    const badge = document.getElementById('cartBadgeCount');
    if (badge) {
        const count = Number(data.count || 0);
        badge.innerText = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }

    const container = document.getElementById('cartItemsContainer');
    if (container && typeof data.html === 'string') {
        container.innerHTML = data.html;
    }

    const totalPrice = document.getElementById('cartTotalPrice');
    if (totalPrice) {
        totalPrice.innerText = data.totalText || '0 ₫';
    }

    const footer = document.getElementById('cartActionFooter');
    if (footer) {
        footer.style.display = Number(data.count || 0) > 0 ? 'flex' : 'none';
    }
}

function openBootstrapModal(element) {
    if (!element || !window.bootstrap) return;
    bootstrap.Modal.getOrCreateInstance(element).show();
}

function hideBootstrapModal(element) {
    if (!element || !window.bootstrap) return;
    bootstrap.Modal.getOrCreateInstance(element).hide();
}

function redirectToLogin(message) {
    const redirect = encodeURIComponent(window.location.href);
    const msg = encodeURIComponent(message || 'Vui lòng đăng nhập để tiếp tục.');
    window.location.href = `index.php?action=login&redirect=${redirect}&msg=${msg}`;
}

async function showProductDetail(productId, color = '', storage = '') {
    const modalBody = document.getElementById('productDetailModalBody');
    if (!modalBody) {
        window.location.href = `index.php?action=product&id=${encodeURIComponent(productId)}`;
        return;
    }

    modalBody.innerHTML = `
        <div class="text-center py-5 text-muted">
            <div class="spinner-border text-primary mb-3" role="status"></div>
            <div>Đang tải thông tin sản phẩm...</div>
        </div>`;

    const params = new URLSearchParams({ id: productId });
    if (color) params.set('color', color);
    if (storage) params.set('storage', storage);

    try {
        const response = await fetch(`index.php?action=product-detail-html&${params.toString()}`, {
            credentials: 'same-origin',
            headers: { 'Accept': 'text/html' }
        });

        if (!response.ok) {
            throw new Error('Không thể tải thông tin sản phẩm.');
        }

        modalBody.innerHTML = await response.text();
        openBootstrapModal(document.getElementById('productDetailModal'));
    } catch (error) {
        modalBody.innerHTML = `<div class="alert alert-warning mb-0">${error.message}</div>`;
    }
}

async function selectVariantColor(colorName) {
    const detail = document.querySelector('[data-product-detail]');
    if (!detail) return;
    await showProductDetail(detail.dataset.productId, colorName, detail.dataset.selectedStorage || '');
}

async function selectVariantStorage(storageName) {
    const detail = document.querySelector('[data-product-detail]');
    if (!detail) return;
    await showProductDetail(detail.dataset.productId, detail.dataset.selectedColor || '', storageName);
}

async function addToCart(productId, sku, quantity = 1) {
    if (!window.CURRENT_USER) {
        redirectToLogin('Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng!');
        return null;
    }

    try {
        const data = await requestJson('cart-add', {
            method: 'POST',
            body: {
                product_id: Number(productId),
                sku,
                quantity: Number(quantity) || 1
            }
        });

        updateCartUI(data);
        showToast(data.message || 'Đã thêm sản phẩm vào giỏ hàng.', 'success');
        return data;
    } catch (error) {
        if (error.status !== 401) {
            showToast(error.message, 'error');
        }
        return null;
    }
}

async function addToCartVariant(productId, sku) {
    return addToCart(productId, sku, 1);
}

async function buyNowVariant(productId, sku) {
    const data = await addToCart(productId, sku, 1);
    if (!data) return;

    hideBootstrapModal(document.getElementById('productDetailModal'));
    await moModalGioHang();
}

async function moModalGioHang() {
    if (!window.CURRENT_USER) {
        redirectToLogin('Vui lòng đăng nhập để xem giỏ hàng của bạn!');
        return;
    }

    const modalEl = document.getElementById('cartModal');
    if (!modalEl) return;

    try {
        const data = await requestJson('cart-html');
        updateCartUI(data);
        openBootstrapModal(modalEl);
    } catch (error) {
        if (error.status !== 401) {
            showToast(error.message, 'error');
        }
    }
}

async function clearCart() {
    if (!window.CURRENT_USER) {
        redirectToLogin('Vui lòng đăng nhập để xem giỏ hàng của bạn!');
        return;
    }

    if (!confirm('Bạn có chắc chắn muốn làm trống toàn bộ giỏ hàng?')) {
        return;
    }

    try {
        const data = await requestJson('cart-clear', { method: 'POST', body: {} });
        updateCartUI(data);
        showToast('Giỏ hàng đã được làm trống.', 'info');
    } catch (error) {
        if (error.status !== 401) {
            showToast(error.message, 'error');
        }
    }
}

function goToCheckout() {
    if (!window.CURRENT_USER) {
        redirectToLogin('Vui lòng đăng nhập để thanh toán đơn hàng!');
        return;
    }

    window.location.href = 'index.php?action=checkout';
}

async function updateCartQuantity(key, quantity) {
    try {
        const data = await requestJson('cart-update', {
            method: 'POST',
            body: { key, quantity }
        });
        updateCartUI(data);
    } catch (error) {
        if (error.status !== 401) {
            showToast(error.message, 'error');
        }
    }
}

async function removeCartItem(key) {
    try {
        const data = await requestJson('cart-remove', {
            method: 'POST',
            body: { key }
        });
        updateCartUI(data);
        showToast('Đã xóa phiên bản khỏi giỏ hàng.', 'info');
    } catch (error) {
        if (error.status !== 401) {
            showToast(error.message, 'error');
        }
    }
}

async function changeCartQuantity(key, delta) {
    const item = document.querySelector(`[data-cart-item="${CSS.escape(key)}"]`);
    const currentQuantity = Number(item?.dataset.quantity || 1);
    await updateCartQuantity(key, currentQuantity + Number(delta));
}

async function filterCategory(categoryKey) {
    const section = document.getElementById('categoryFilterSection');
    const title = document.getElementById('filteredCategoryTitle');
    const container = document.getElementById('filteredProductsContainer');

    if (!section || !title || !container) {
        window.location.href = categoryKey === 'all'
            ? 'index.php'
            : `index.php?category=${encodeURIComponent(categoryKey)}`;
        return;
    }

    try {
        const data = await requestJson('products-filter', {
            query: { category: categoryKey }
        });

        title.innerHTML = '';
        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-layer-group text-primary me-2';
        title.appendChild(icon);
        title.appendChild(document.createTextNode(data.title));

        container.innerHTML = data.html;
        section.style.display = 'block';
        section.scrollIntoView({ behavior: 'smooth' });

        const url = categoryKey === 'all' ? 'index.php' : `index.php?category=${encodeURIComponent(categoryKey)}`;
        window.history.replaceState(null, '', url);
    } catch (error) {
        window.location.href = categoryKey === 'all'
            ? 'index.php'
            : `index.php?category=${encodeURIComponent(categoryKey)}`;
    }
}

async function handleSearch(event) {
    if (event) event.preventDefault();

    const input = document.getElementById('searchInput');
    const keyword = input ? input.value.trim() : '';

    if (!document.getElementById('categoryFilterSection')) {
        window.location.href = keyword ? `index.php?q=${encodeURIComponent(keyword)}` : 'index.php';
        return;
    }

    if (keyword === '') {
        document.getElementById('categoryFilterSection').style.display = 'none';
        window.history.replaceState(null, '', 'index.php');
        return;
    }

    try {
        const data = await requestJson('products-filter', {
            query: { q: keyword }
        });

        const section = document.getElementById('categoryFilterSection');
        const title = document.getElementById('filteredCategoryTitle');
        const container = document.getElementById('filteredProductsContainer');

        title.innerHTML = '';
        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-magnifying-glass text-primary me-2';
        title.appendChild(icon);
        title.appendChild(document.createTextNode(data.title));

        container.innerHTML = data.html;
        section.style.display = 'block';
        section.scrollIntoView({ behavior: 'smooth' });
        window.history.replaceState(null, '', `index.php?q=${encodeURIComponent(keyword)}`);
    } catch (error) {
        window.location.href = `index.php?q=${encodeURIComponent(keyword)}`;
    }
}

function handleLogout() {
    if (!confirm('Bạn có chắc chắn muốn đăng xuất tài khoản?')) {
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'index.php?action=logout';
    form.style.display = 'none';

    const tokenInput = document.createElement('input');
    tokenInput.type = 'hidden';
    tokenInput.name = '_csrf';
    tokenInput.value = getCsrfToken();
    form.appendChild(tokenInput);

    document.body.appendChild(form);
    form.submit();
}

function xemLichSuDonHang() {
    if (!window.CURRENT_USER) {
        redirectToLogin('Vui lòng đăng nhập để xem lịch sử đơn hàng!');
        return;
    }

    window.location.href = 'index.php?action=order-tracking';
}

function quanLyThongTinTaiKhoan() {
    const user = window.CURRENT_USER || {};
    showToast(`${user.fullName || user.username || 'Khách'} - ${user.email || 'Chưa có email'}`, 'info');
}

function quanLyYeuThich() {
    showToast('Danh sách yêu thích sẽ được cập nhật ở phiên bản tiếp theo.', 'info');
}

document.addEventListener('click', async function (event) {
    const addButton = event.target.closest('[data-cart-add]');
    if (addButton) {
        event.preventDefault();
        const data = await addToCart(
            addButton.dataset.productId,
            addButton.dataset.sku,
            Number(addButton.dataset.quantity || 1)
        );

        if (data && addButton.hasAttribute('data-buy-now')) {
            hideBootstrapModal(document.getElementById('productDetailModal'));
            await moModalGioHang();
        }
        return;
    }

    const colorLink = event.target.closest('[data-detail-color]');
    if (colorLink) {
        event.preventDefault();
        await selectVariantColor(colorLink.dataset.detailColor);
        return;
    }

    const storageLink = event.target.closest('[data-detail-storage]');
    if (storageLink) {
        event.preventDefault();
        await selectVariantStorage(storageLink.dataset.detailStorage);
        return;
    }

    const cartAction = event.target.closest('[data-cart-action]');
    if (cartAction) {
        event.preventDefault();
        const key = cartAction.dataset.key;
        const action = cartAction.dataset.cartAction;

        if (action === 'remove') {
            await removeCartItem(key);
        } else {
            await changeCartQuantity(key, action === 'increase' ? 1 : -1);
        }
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const searchForm = document.getElementById('searchForm');
    if (searchForm && document.getElementById('categoryFilterSection')) {
        searchForm.addEventListener('submit', handleSearch);
    }
});
