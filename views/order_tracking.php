<?php
// ==========================================================================
// TRANG KIỂM TRA ĐƠN HÀNG (views/order_tracking.php)
// Dành cho sinh viên mới học PHP 1: Biến, Mảng, If/Else, Foreach, Form GET, PDO
// ==========================================================================

// 1. Kiểm tra đăng nhập phiên Khách hàng (chỉ khách hàng đã đăng nhập mới được xem đơn của mình)
if (!is_customer_logged_in()) {
    if (!headers_sent()) {
        header('Location: index.php?action=login&redirect=' . urlencode('index.php?action=order-tracking'));
        exit;
    }
    echo '<script>window.location.href = "index.php?action=login";</script>';
    exit;
}

// 2. Lấy thông tin Khách hàng đang đăng nhập từ Session độc lập
$nguoiDungHienTai = current_customer();
$userIdHienTai    = (int) ($nguoiDungHienTai['id'] ?? 0);

// 3. Nhận dữ liệu từ Form tra cứu (đã được HomeController::orderTracking chuẩn bị theo mô hình MVC)
$maDonHangCanTim = isset($maDonHangCanTim) ? $maDonHangCanTim : ltrim(trim((string) ($_GET['id'] ?? '')), '#');
$soDienThoai     = isset($soDienThoai) ? $soDienThoai : trim((string) ($_GET['phone'] ?? ''));

// 4. Mảng quy đổi 6 trạng thái đơn giản sang tiếng Việt
$danhSachTrangThai = [
    'pending'    => 'Chờ xác nhận',
    'confirmed'  => 'Đã xác nhận',
    'processing' => 'Đang chuẩn bị hàng',
    'shipping'   => 'Đang giao hàng',
    'completed'  => 'Đã giao thành công',
    'cancelled'  => 'Đã hủy',
];

// 5. Kết quả tra cứu từ Controller (OrderModel)
$donHangTuMySQL = $donHangTuMySQL ?? null;
$thongBaoLoi    = $thongBaoLoi ?? '';
$myDbOrders     = $myDbOrders ?? [];
?>

<div class="py-4" style="background-color: #f8fafc; min-height: 75vh;">
    <div class="container" style="max-width: 780px;">

        <!-- ========================================================= -->
        <!-- KHỐI 1: FORM KIỂM TRA ĐƠN HÀNG (NHỎ GỌN, DỄ NHÌN)        -->
        <!-- ========================================================= -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h4 class="fw-bold text-dark mb-1">
                            <i class="fa-solid fa-magnifying-glass text-primary me-2"></i> Kiểm Tra Đơn Hàng
                        </h4>
                        <p class="text-muted small mb-0">Nhập mã đơn hàng của bạn để xem thông tin và trạng thái giao hàng</p>
                    </div>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fa-solid fa-arrow-left me-1"></i> Trang chủ
                    </a>
                </div>

                <!-- Form GET gửi mã đơn hàng và số điện thoại -->
                <form method="GET" action="index.php" class="row g-2 align-items-end">
                    <input type="hidden" name="action" value="order-tracking">

                    <div class="col-12 col-md-5">
                        <label for="inputMaDon" class="form-label small fw-semibold mb-1">Mã đơn hàng <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control form-control-sm py-2"
                               id="inputMaDon"
                               name="id"
                               value="<?= e($maDonHangCanTim) ?>"
                               placeholder="Ví dụ: DH1234"
                               required>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="inputSoDienThoai" class="form-label small fw-semibold mb-1">Số điện thoại (nếu cần)</label>
                        <input type="text"
                               class="form-control form-control-sm py-2"
                               id="inputSoDienThoai"
                               name="phone"
                               value="<?= e($soDienThoai) ?>"
                               placeholder="Ví dụ: 0988123456">
                    </div>

                    <div class="col-12 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm py-2 fw-bold flex-grow-1">
                            <i class="fa-solid fa-search me-1"></i> Kiểm tra
                        </button>
                        <?php if ($maDonHangCanTim !== ''): ?>
                            <a href="index.php?action=order-tracking" class="btn btn-light btn-sm py-2 border" title="Xóa tìm kiếm">
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- KHỐI 2: HIỂN THỊ KẾT QUẢ TỪ PHP (NẾU CÓ TRONG MYSQL)      -->
        <!-- ========================================================= -->
        <?php if ($thongBaoLoi !== ''): ?>
            <div class="alert alert-danger small shadow-sm">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= e($thongBaoLoi) ?>
            </div>
        <?php elseif ($donHangTuMySQL !== null): ?>
            <?php
            $maTrangThai  = $donHangTuMySQL['status'] ?? 'pending';
            $tenTrangThai = $danhSachTrangThai[$maTrangThai] ?? 'Chờ xác nhận';
            $dsSanPhamDb  = json_decode((string) ($donHangTuMySQL['items'] ?? '[]'), true);
            if (!is_array($dsSanPhamDb)) {
                $dsSanPhamDb = [];
            }
            ?>
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-primary">Đơn hàng #<?= e($donHangTuMySQL['order_code']) ?></span>
                    <span class="badge bg-primary"><?= e($tenTrangThai) ?></span>
                </div>
                <div class="card-body p-4 small">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6"><strong>Người nhận:</strong> <?= e($donHangTuMySQL['customer_name']) ?></div>
                        <div class="col-12 col-sm-6"><strong>Số điện thoại:</strong> <?= e($donHangTuMySQL['phone']) ?></div>
                        <div class="col-12"><strong>Địa chỉ giao hàng:</strong> <?= e($donHangTuMySQL['address']) ?></div>
                        <div class="col-12 col-sm-6"><strong>Ngày đặt hàng:</strong> <?= e($donHangTuMySQL['created_at']) ?></div>
                        <div class="col-12 col-sm-6"><strong>Trạng thái:</strong> <span class="fw-bold text-primary"><?= e($tenTrangThai) ?></span></div>
                    </div>

                    <h6 class="fw-bold small border-top pt-3 mb-2">Danh sách sản phẩm</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-3">
                            <thead class="table-light">
                                <tr>
                                    <th>Tên sản phẩm</th>
                                    <th class="text-center">SL</th>
                                    <th class="text-end">Đơn giá</th>
                                    <th class="text-end">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dsSanPhamDb as $sp): ?>
                                    <?php
                                    $gia       = (int) ($sp['price'] ?? 0);
                                    $soLuong   = (int) ($sp['quantity'] ?? 1);
                                    $thanhTien = $gia * $soLuong;
                                    ?>
                                    <tr>
                                        <td><?= e($sp['name'] ?? 'Sản phẩm') ?></td>
                                        <td class="text-center"><?= $soLuong ?></td>
                                        <td class="text-end"><?= number_format($gia, 0, ',', '.') ?> ₫</td>
                                        <td class="text-end fw-bold"><?= number_format($thanhTien, 0, ',', '.') ?> ₫</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-end border-top pt-2">
                        <span class="me-2">Tổng tiền:</span>
                        <span class="fs-5 fw-bold text-danger"><?= number_format((int) ($donHangTuMySQL['total'] ?? 0), 0, ',', '.') ?> ₫</span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- ========================================================= -->
        <!-- KHỐI 3: KẾT QUẢ TRA CỨU / DANH SÁCH GỌN TỪ HỆ THỐNG       -->
        <!-- ========================================================= -->
        <?php if ($donHangTuMySQL === null && $thongBaoLoi === ''): ?>
            <div id="ketQuaKiemTraDonHang"></div>
            <div id="danhSachDonGanDay"></div>
        <?php endif; ?>

    </div>
</div>

<!-- ========================================================= -->
<!-- PHẦN JAVASCRIPT ĐƠN GIẢN ĐỒNG BỘ VỚI CHECKOUT & ADMIN     -->
<!-- ========================================================= -->
<script>
// Quy đổi trạng thái về đúng 6 trạng thái đơn giản theo yêu cầu
function layTenTrangThaiDonGian(status) {
    var bangTrangThai = {
        'pending': 'Chờ xác nhận',
        'confirmed': 'Đã xác nhận',
        'processing': 'Đang chuẩn bị hàng',
        'shipping': 'Đang giao hàng',
        'completed': 'Đã giao thành công',
        'cancelled': 'Đã hủy'
    };
    return bangTrangThai[status] || 'Chờ xác nhận';
}

// Chọn màu badge phù hợp cho từng trạng thái
function layMauTrangThai(status) {
    if (status === 'completed') return 'bg-success text-white';
    if (status === 'cancelled') return 'bg-danger text-white';
    if (status === 'shipping') return 'bg-warning text-dark';
    if (status === 'processing') return 'bg-primary text-white';
    if (status === 'confirmed') return 'bg-info text-dark';
    return 'bg-secondary text-white';
}

// Định dạng tiền VNĐ
function dinhDangTien(so) {
    return (Number(so) || 0).toLocaleString('vi-VN') + ' ₫';
}

// Chống XSS đơn giản khi in chuỗi ra HTML
function anToanHtml(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

// Lấy đơn hàng của riêng tài khoản đang đăng nhập (kết hợp MySQL + localStorage, ưu tiên trạng thái MySQL)
var MY_DB_ORDERS = <?= json_encode($myDbOrders, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]' ?>;

function layDanhSachDonCuaKhach() {
    var user = (typeof getCurrentUser === 'function') ? getCurrentUser() : null;
    if (!user || !user.id) return [];

    var allOrders = [];
    try {
        var raw = localStorage.getItem('techstore_orders_v2') || localStorage.getItem('techstore_orders');
        allOrders = raw ? JSON.parse(raw) : [];
        if (!Array.isArray(allOrders)) allOrders = [];
    } catch (e) {
        allOrders = [];
    }

    // Bảo mật: Chỉ lọc đúng đơn hàng thuộc userId của khách đang đăng nhập (Admin xem được tất cả)
    var localMine = user.role === 'admin'
        ? allOrders
        : allOrders.filter(function (don) {
            return Number(don.userId) === Number(user.id);
        });

    var mergedMap = new Map();
    localMine.forEach(function (don) {
        if (don && don.id) mergedMap.set(String(don.id), don);
    });
    (Array.isArray(MY_DB_ORDERS) ? MY_DB_ORDERS : []).forEach(function (dbDon) {
        if (!dbDon || !dbDon.id) return;
        var existing = mergedMap.get(String(dbDon.id));
        if (existing) {
            mergedMap.set(String(dbDon.id), Object.assign({}, existing, { status: dbDon.status }));
        } else {
            mergedMap.set(String(dbDon.id), dbDon);
        }
    });

    return Array.from(mergedMap.values());
}

// Hiển thị chi tiết 1 đơn hàng gọn gàng
function hienThiMotDonHang(don) {
    var tenTrangThai = layTenTrangThaiDonGian(don.status);
    var mauTrangThai = layMauTrangThai(don.status);

    var dsSanPhamHtml = '';
    if (don.items && don.items.length > 0) {
        don.items.forEach(function (sp) {
            var gia = Number(sp.price) || 0;
            var sl = Number(sp.quantity) || 1;
            var phienBan = (sp.color || sp.storage) ? ' (' + anToanHtml(sp.color || '') + ' - ' + anToanHtml(sp.storage || '') + ')' : '';
            dsSanPhamHtml += `
                <tr>
                    <td>${anToanHtml(sp.name)}${phienBan}</td>
                    <td class="text-center">${sl}</td>
                    <td class="text-end">${dinhDangTien(gia)}</td>
                    <td class="text-end fw-semibold">${dinhDangTien(gia * sl)}</td>
                </tr>
            `;
        });
    } else {
        dsSanPhamHtml = `<tr><td colspan="4" class="text-muted">${anToanHtml(don.productSummary || 'Không có chi tiết sản phẩm')}</td></tr>`;
    }

    return `
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="text-muted small">Mã đơn hàng:</span>
                    <strong class="text-primary fs-6 ms-1">#${anToanHtml(don.id)}</strong>
                </div>
                <span class="badge ${mauTrangThai} px-3 py-2">${anToanHtml(tenTrangThai)}</span>
            </div>
            <div class="card-body p-4 small">
                <div class="row g-2 mb-3">
                    <div class="col-12 col-sm-6"><strong>Tên người nhận:</strong> ${anToanHtml(don.customer)}</div>
                    <div class="col-12 col-sm-6"><strong>Số điện thoại:</strong> ${anToanHtml(don.phone)}</div>
                    <div class="col-12"><strong>Địa chỉ giao hàng:</strong> ${anToanHtml(don.address)}</div>
                    <div class="col-12 col-sm-6"><strong>Ngày đặt hàng:</strong> ${anToanHtml(don.date || ((don.orderDate || '') + ' ' + (don.orderTime || '')))}</div>
                    <div class="col-12 col-sm-6"><strong>Trạng thái đơn hàng:</strong> <span class="fw-bold text-primary">${anToanHtml(tenTrangThai)}</span></div>
                    ${don.statusUpdatedAt ? `<div class="col-12 col-sm-6"><strong>Cập nhật trạng thái lúc:</strong> <span class="text-muted">${anToanHtml(don.statusUpdatedAt)}</span></div>` : ''}
                    ${(don.status === 'completed' && don.actualDeliveryTime) ? `<div class="col-12 col-sm-6"><strong>Ngày giờ giao thực tế:</strong> <span class="text-success fw-bold">${anToanHtml(don.actualDeliveryTime)}</span></div>` : ''}
                </div>

                <h6 class="fw-bold small border-top pt-3 mb-2">Danh sách sản phẩm</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-3">
                        <thead class="table-light">
                            <tr>
                                <th>Sản phẩm</th>
                                <th class="text-center">SL</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-end">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${dsSanPhamHtml}
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center border-top pt-2">
                    <span class="text-muted">Phương thức: <b>${anToanHtml(don.paymentMethod || 'COD')}</b></span>
                    <div>
                        <span class="me-2">Tổng tiền:</span>
                        <span class="fs-5 fw-bold text-danger">${dinhDangTien(don.total)}</span>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Chạy khi trang tải xong
document.addEventListener('DOMContentLoaded', function () {
    var ketQuaBox = document.getElementById('ketQuaKiemTraDonHang');
    var ganDayBox = document.getElementById('danhSachDonGanDay');
    if (!ketQuaBox || !ganDayBox) return;

    var maTim = <?= json_encode($maDonHangCanTim, JSON_UNESCAPED_UNICODE) ?>;
    var sdtTim = <?= json_encode($soDienThoai, JSON_UNESCAPED_UNICODE) ?>;
    var donCuaToi = layDanhSachDonCuaKhach();

    // Nếu người dùng đã nhập mã đơn hàng để tra cứu
    if (maTim !== '') {
        var donTimThay = donCuaToi.find(function (don) {
            return String(don.id).toLowerCase() === String(maTim).toLowerCase();
        });

        if (!donTimThay) {
            ketQuaBox.innerHTML = `
                <div class="alert alert-warning small shadow-sm">
                    <i class="fa-solid fa-circle-exclamation me-1"></i>
                    Không tìm thấy đơn hàng <strong>#${anToanHtml(maTim)}</strong> trong tài khoản của bạn.
                </div>
            `;
        } else if (sdtTim !== '' && String(donTimThay.phone || '').trim() !== sdtTim) {
            ketQuaBox.innerHTML = `
                <div class="alert alert-danger small shadow-sm">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                    Số điện thoại xác minh không khớp với đơn hàng <strong>#${anToanHtml(maTim)}</strong>!
                </div>
            `;
        } else {
            ketQuaBox.innerHTML = hienThiMotDonHang(donTimThay);
        }
        return;
    }

    // Nếu chưa nhập mã đơn hàng: hiển thị danh sách gọn các đơn hàng của khách để bấm chọn nhanh
    if (donCuaToi.length === 0) {
        ganDayBox.innerHTML = `
            <div class="card border-0 shadow-sm rounded-3 p-4 text-center text-muted small">
                Bạn chưa có đơn hàng nào. Hãy mua sắm và đặt hàng để kiểm tra tại đây.
            </div>
        `;
        return;
    }

    var rowsHtml = '';
    donCuaToi.forEach(function (don) {
        var tenTrangThai = layTenTrangThaiDonGian(don.status);
        var mauTrangThai = layMauTrangThai(don.status);
        rowsHtml += `
            <tr>
                <td class="fw-bold text-primary">#${anToanHtml(don.id)}</td>
                <td>${anToanHtml(don.date || ((don.orderDate || '') + ' ' + (don.orderTime || '')))}</td>
                <td class="fw-bold text-danger">${dinhDangTien(don.total)}</td>
                <td><span class="badge ${mauTrangThai}">${anToanHtml(tenTrangThai)}</span></td>
                <td class="text-end">
                    <a href="index.php?action=order-tracking&id=${encodeURIComponent(don.id)}" class="btn btn-outline-primary btn-sm">
                        Xem chi tiết
                    </a>
                </td>
            </tr>
        `;
    });

    ganDayBox.innerHTML = `
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3 fw-bold small text-dark">
                Đơn hàng của bạn (${donCuaToi.length})
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Mã đơn</th>
                            <th>Ngày đặt</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rowsHtml}
                    </tbody>
                </table>
            </div>
        </div>
    `;
});
</script>
