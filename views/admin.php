<?php
// KIỂM TRA BẢO MẬT: Bắt buộc có phiên Quản trị / Nhân viên (TECHSTORE_ADMIN_SESSID + $_SESSION['admin_auth'])
if (!is_admin_logged_in()) {
    if (!headers_sent()) {
        header('Location: index.php?action=admin-login');
        exit;
    }
    echo '<script>window.location.href = "index.php?action=admin-login";</script>';
    exit;
}

$adminSessionUser = current_admin();
$adminRole        = (string) ($adminSessionUser['role'] ?? 'staff');
$isSuperAdmin     = ($adminRole === 'admin');
$adminRoleLabel   = $isSuperAdmin ? 'ADMIN' : 'NHÂN VIÊN';
$adminAvatarText  = $isSuperAdmin ? 'AD' : 'NV';
$adminFlash       = flash_get('admin');
?>
<!-- ========================================================================== -->
<!-- TECH STORE - GIAO DIỆN QUẢN TRỊ ADMIN CHUYÊN NGHIỆP (ADMIN DASHBOARD)      -->
<!-- Bố cục chuẩn E-commerce: Sidebar cố định bên trái, Header Admin, 10 Tabs   -->
<!-- ========================================================================== -->

<div class="admin-layout-wrapper">

    <!-- Lớp phủ mờ trên màn hình Mobile khi mở Sidebar -->
    <div class="admin-backdrop" id="adminBackdrop" onclick="toggleAdminSidebar()"></div>

    <!-- ========================================================= -->
    <!-- 1. THANH MENU BÊN TRÁI (SIDEBAR CỐ ĐỊNH)                  -->
    <!-- ========================================================= -->
    <aside class="admin-sidebar" id="adminSidebar">
        <!-- Logo thương hiệu Admin -->
        <div class="admin-sidebar-header">
            <a href="index.php?action=admin" class="admin-sidebar-brand">
                <div class="admin-brand-icon">
                    <i class="fa-solid fa-microchip"></i>
                </div>
                <div>
                    <div>TECH<span class="text-primary">STORE</span></div>
                    <div style="font-size: 0.65rem; color: #94a3b8; font-weight: 600; letter-spacing: 1px;">ADMIN PORTAL</div>
                </div>
            </a>
            <button class="btn btn-sm text-white d-lg-none p-0" onclick="toggleAdminSidebar()">
                <i class="fa-solid fa-xmark fs-5"></i>
            </button>
        </div>

        <!-- Danh sách các mục điều hướng (10 mục theo yêu cầu) -->
        <div class="admin-sidebar-menu">
            <div class="admin-menu-heading">Bảng Điều Khiển</div>
            <a class="admin-nav-item active" onclick="switchAdminTab('dashboard')" id="nav-dashboard">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Tổng quan Dashboard</span>
            </a>

            <div class="admin-menu-heading">Quản Lý Kinh Doanh</div>
            <a class="admin-nav-item" onclick="switchAdminTab('products')" id="nav-products">
                <i class="fa-solid fa-boxes-stacked"></i>
                <span>Quản lý sản phẩm</span>
                <span class="badge bg-primary admin-nav-badge" id="sidebarProductCount">16</span>
            </a>
            <a class="admin-nav-item" onclick="switchAdminTab('categories')" id="nav-categories">
                <i class="fa-solid fa-shapes"></i>
                <span>Quản lý danh mục</span>
            </a>
            <a class="admin-nav-item" onclick="switchAdminTab('orders')" id="nav-orders">
                <i class="fa-solid fa-cart-shopping"></i>
                <span>Quản lý đơn hàng</span>
                <span class="badge bg-warning text-dark admin-nav-badge">Mới</span>
            </a>
            <a class="admin-nav-item" onclick="switchAdminTab('customers')" id="nav-customers">
                <i class="fa-solid fa-users"></i>
                <span>Quản lý khách hàng</span>
            </a>
            <?php if (admin_has_permission('accounts')): ?>
            <a class="admin-nav-item" onclick="switchAdminTab('accounts')" id="nav-accounts">
                <i class="fa-solid fa-user-shield"></i>
                <span>Quản lý tài khoản</span>
            </a>
            <?php endif; ?>

            <div class="admin-menu-heading">Tiếp Thị &amp; Chăm Sóc</div>
            <?php if (admin_has_permission('coupons')): ?>
            <a class="admin-nav-item" onclick="switchAdminTab('coupons')" id="nav-coupons">
                <i class="fa-solid fa-ticket"></i>
                <span>Quản lý mã giảm giá</span>
            </a>
            <?php endif; ?>
            <a class="admin-nav-item" onclick="switchAdminTab('comments')" id="nav-comments">
                <i class="fa-solid fa-comments"></i>
                <span>Quản lý bình luận</span>
            </a>
            <?php if (admin_has_permission('analytics')): ?>
            <a class="admin-nav-item" onclick="switchAdminTab('analytics')" id="nav-analytics">
                <i class="fa-solid fa-chart-line"></i>
                <span>Doanh thu &amp; Thống kê</span>
            </a>
            <?php endif; ?>

            <?php if (admin_has_permission('settings')): ?>
            <div class="admin-menu-heading">Cấu Hình</div>
            <a class="admin-nav-item" onclick="switchAdminTab('settings')" id="nav-settings">
                <i class="fa-solid fa-sliders"></i>
                <span>Cài đặt hệ thống</span>
            </a>
            <?php endif; ?>
        </div>

        <!-- Chân Sidebar: Nút Đăng xuất riêng khu vực Quản trị -->
        <div class="admin-sidebar-footer">
            <button class="admin-logout-btn" onclick="handleLogout('admin')">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                <span>Đăng xuất Quản trị</span>
            </button>
        </div>
    </aside>

    <!-- ========================================================= -->
    <!-- 2. VÙNG NỘI DUNG CHÍNH (MAIN CONTENT AREA)                -->
    <!-- ========================================================= -->
    <div class="admin-main-area">

        <!-- HEADER ADMIN TRÊN CÙNG (TOPBAR) -->
        <header class="admin-topbar">
            <!-- Nút bật menu trên điện thoại & Ô tìm kiếm -->
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" onclick="toggleAdminSidebar()">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="admin-search-box d-none d-sm-block">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" class="admin-search-input" id="adminGlobalSearch" placeholder="Tìm kiếm dữ liệu admin..." oninput="handleAdminGlobalSearch(this.value)">
                </div>
            </div>

            <!-- Các hành động góc phải Header Admin -->
            <div class="admin-topbar-actions">
                <!-- Nút Xem Website bán hàng (mở tab mới, độc lập phiên Khách hàng) -->
                <a href="index.php" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-store me-1"></i>
                    <span class="d-none d-md-inline">Xem Website</span>
                </a>

                <!-- Chuông thông báo -->
                <div class="dropdown">
                    <div class="admin-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" title="Thông báo hệ thống">
                        <i class="fa-regular fa-bell"></i>
                        <span class="notify-dot"></span>
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 py-2" style="width: 280px;">
                        <li><h6 class="dropdown-header text-uppercase fw-bold">Thông Báo Hệ Thống</h6></li>
                        <li><a class="dropdown-item py-2 small" href="javascript:void(0)" onclick="switchAdminTab('orders')"><i class="fa-solid fa-circle-check text-success me-2"></i>Xem danh sách đơn hàng mới</a></li>
                        <li><a class="dropdown-item py-2 small" href="javascript:void(0)" onclick="switchAdminTab('customers')"><i class="fa-solid fa-user-plus text-primary me-2"></i>Quản lý khách hàng đăng ký</a></li>
                        <li><a class="dropdown-item py-2 small" href="javascript:void(0)" onclick="switchAdminTab('products')"><i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>Kiểm tra tồn kho sản phẩm</a></li>
                    </ul>
                </div>

                <!-- Hồ sơ Quản trị / Nhân viên (Avatar + Tên + Badge) -->
                <div class="dropdown">
                    <div class="admin-profile-pill" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="admin-avatar"><?= e($adminAvatarText) ?></div>
                        <div class="d-none d-md-block text-start">
                            <div class="fw-bold small text-dark leading-none" id="topbarAdminName"><?= e($adminSessionUser['full_name'] ?? 'Admin') ?></div>
                            <span class="admin-badge" style="font-size: 0.65rem; padding: 1px 6px;"><?= e($adminRoleLabel) ?></span>
                        </div>
                        <i class="fa-solid fa-chevron-down small text-muted ms-1"></i>
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 py-2">
                        <li><h6 class="dropdown-header text-uppercase">Tài khoản <?= e($adminRoleLabel) ?></h6></li>
                        <?php if (admin_has_permission('accounts')): ?>
                        <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="switchAdminTab('accounts')"><i class="fa-solid fa-user-gear text-primary me-2"></i>Hồ sơ Quản trị</a></li>
                        <?php endif; ?>
                        <?php if (admin_has_permission('settings')): ?>
                        <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="switchAdminTab('settings')"><i class="fa-solid fa-sliders text-secondary me-2"></i>Cài đặt hệ thống</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><button class="dropdown-item py-2 text-danger" onclick="handleLogout('admin')"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Đăng xuất Quản trị</button></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- THÂN NỘI DUNG (CHỨA CÁC TABS) -->
        <main class="admin-content-container">
            <?php if ($adminFlash && !empty($adminFlash['message'])): ?>
                <div class="alert alert-<?= e(($adminFlash['type'] ?? 'info') === 'error' ? 'danger' : ($adminFlash['type'] ?? 'info')) ?> alert-dismissible fade show shadow-sm mb-3" role="alert">
                    <i class="fa-solid fa-circle-info me-2"></i>
                    <?= e($adminFlash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            <?php endif; ?>

            <!-- ===================================================== -->
            <!-- TAB 1: TỔNG QUAN DASHBOARD                            -->
            <!-- ===================================================== -->
            <div class="admin-tab-pane active" id="tab-dashboard">
                <!-- Tiêu đề trang Dashboard -->
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4">
                    <div>
                        <h4 class="fw-bold text-dark mb-1">
                            <i class="fa-solid fa-chart-pie text-primary me-2"></i>Tổng Quan Hoạt Động Cửa Hàng
                        </h4>
                        <p class="text-muted small mb-0">Theo dõi doanh thu, đơn hàng và sản phẩm theo thời gian thực</p>
                    </div>
                    <div class="mt-2 mt-sm-0">
                        <span class="badge bg-light text-dark border p-2">
                            <i class="fa-regular fa-calendar-days text-primary me-1"></i> Hôm nay: <b id="dashboardTodayDate">--/--/----</b>
                        </span>
                    </div>
                </div>

                <!-- 4 Thẻ KPI Doanh Thu, Đơn Hàng, Sản Phẩm, Khách Hàng -->
                <div class="row g-3 mb-4">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="admin-kpi-card">
                            <div class="admin-kpi-icon" style="background: rgba(13, 110, 253, 0.1); color: #0d6efd;">
                                <i class="fa-solid fa-sack-dollar"></i>
                            </div>
                            <div class="admin-kpi-info">
                                <h4 id="kpiRevenueTotal">0 ₫</h4>
                                <p>Tổng Doanh Thu (Đơn hợp lệ)</p>
                                <span class="admin-kpi-trend text-success"><i class="fa-solid fa-arrow-trend-up"></i> Cập nhật theo thời gian thực</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="admin-kpi-card">
                            <div class="admin-kpi-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                                <i class="fa-solid fa-receipt"></i>
                            </div>
                            <div class="admin-kpi-info">
                                <h4 id="kpiOrderCount">0 Đơn</h4>
                                <p>Tổng Đơn Hàng</p>
                                <span class="admin-kpi-trend text-success"><i class="fa-solid fa-arrow-trend-up"></i> Đồng bộ MySQL &amp; Hệ thống</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="admin-kpi-card">
                            <div class="admin-kpi-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                                <i class="fa-solid fa-boxes-stacked"></i>
                            </div>
                            <div class="admin-kpi-info">
                                <h4 id="kpiProductCount">16</h4>
                                <p>Sản Phẩm Trong Kho</p>
                                <span class="admin-kpi-trend text-primary"><i class="fa-solid fa-check"></i> Đang kinh doanh tốt</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="admin-kpi-card">
                            <div class="admin-kpi-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                                <i class="fa-solid fa-users"></i>
                            </div>
                            <div class="admin-kpi-info">
                                <h4 id="kpiCustomerCount">89</h4>
                                <p>Khách Hàng Thành Viên</p>
                                <span class="admin-kpi-trend text-success"><i class="fa-solid fa-user-plus"></i> +15 đăng ký mới</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Biểu đồ doanh thu & Thống kê trạng thái đơn hàng -->
                <div class="row g-4 mb-4">
                    <!-- Cột trái: Biểu đồ doanh thu thực tế từ MySQL (theo Ngày / Khoảng ngày / Tháng / Năm) -->
                    <div class="col-12 col-xl-8">
                        <div class="admin-chart-box h-100">
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                                <div>
                                    <h5 class="fw-bold mb-1 text-dark">
                                        <i class="fa-solid fa-chart-simple text-primary me-2"></i>Biểu Đồ Thống Kê Doanh Thu (MySQL)
                                    </h5>
                                    <p class="text-muted small mb-0" id="revenueChartSubtitle">Dữ liệu thực tế từ cơ sở dữ liệu • Múi giờ Việt Nam (GMT+7)</p>
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" onclick="applyRevenuePreset('today')">Hôm nay</button>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" onclick="applyRevenuePreset('7days')">7 ngày</button>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" onclick="applyRevenuePreset('thisMonth')">Tháng này</button>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" onclick="applyRevenuePreset('thisYear')">Năm nay</button>
                                </div>
                            </div>

                            <!-- Bộ lọc thời gian linh hoạt: 1 ngày / Khoảng ngày / Tháng / Năm -->
                            <div class="revenue-filter-bar bg-light border rounded-3 p-2 p-md-3 mb-3">
                                <div class="row g-2 align-items-end">
                                    <div class="col-6 col-md-3">
                                        <label for="revFilterMode" class="form-label small fw-semibold mb-1">Kiểu thống kê</label>
                                        <select id="revFilterMode" class="form-select form-select-sm" onchange="onRevenueModeChange()">
                                            <option value="range" selected>Khoảng ngày</option>
                                            <option value="day">Theo 1 ngày</option>
                                            <option value="month">Theo tháng</option>
                                            <option value="year">Theo năm</option>
                                        </select>
                                    </div>

                                    <!-- Mode: Theo 1 ngày -->
                                    <div class="col-6 col-md-4 d-none" id="revWrapDay">
                                        <label for="revSingleDate" class="form-label small fw-semibold mb-1">Chọn ngày</label>
                                        <input type="date" id="revSingleDate" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>" onchange="fetchAdminRevenueStats()">
                                    </div>

                                    <!-- Mode: Khoảng thời gian -->
                                    <div class="col-6 col-md-3" id="revWrapRangeStart">
                                        <label for="revStartDate" class="form-label small fw-semibold mb-1">Từ ngày</label>
                                        <input type="date" id="revStartDate" class="form-control form-control-sm" value="<?= e(date('Y-m-d', strtotime('-6 days'))) ?>" onchange="fetchAdminRevenueStats()">
                                    </div>
                                    <div class="col-6 col-md-3" id="revWrapRangeEnd">
                                        <label for="revEndDate" class="form-label small fw-semibold mb-1">Đến ngày</label>
                                        <input type="date" id="revEndDate" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>" onchange="fetchAdminRevenueStats()">
                                    </div>

                                    <!-- Mode: Tháng & Năm -->
                                    <div class="col-6 col-md-2 d-none" id="revWrapMonth">
                                        <label for="revMonthSelect" class="form-label small fw-semibold mb-1">Tháng</label>
                                        <select id="revMonthSelect" class="form-select form-select-sm" onchange="fetchAdminRevenueStats()">
                                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                                <option value="<?= $m ?>" <?= ((int) date('n') === $m) ? 'selected' : '' ?>>Tháng <?= $m ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-2 d-none" id="revWrapYear">
                                        <label for="revYearSelect" class="form-label small fw-semibold mb-1">Năm</label>
                                        <select id="revYearSelect" class="form-select form-select-sm" onchange="fetchAdminRevenueStats()">
                                            <?php $curY = (int) date('Y'); ?>
                                            <option value="<?= $curY ?>" selected><?= $curY ?></option>
                                            <option value="<?= $curY - 1 ?>"><?= $curY - 1 ?></option>
                                        </select>
                                    </div>

                                    <!-- Quy tắc trạng thái tính doanh thu -->
                                    <div class="col-12 col-md-3">
                                        <label for="revStatusScope" class="form-label small fw-semibold mb-1">Đơn tính doanh thu</label>
                                        <select id="revStatusScope" class="form-select form-select-sm" onchange="fetchAdminRevenueStats()">
                                            <option value="valid" selected>Đơn hợp lệ (trừ Đã hủy)</option>
                                            <option value="completed">Chỉ đơn Đã giao thành công</option>
                                        </select>
                                    </div>
                                </div>
                                <div id="revenueFilterError" class="alert alert-danger py-1 px-2 small mt-2 mb-0 d-none" role="alert"></div>
                            </div>

                            <!-- 3 chỉ số tổng hợp của kỳ đang chọn -->
                            <div class="row g-2 mb-3">
                                <div class="col-12 col-sm-4">
                                    <div class="revenue-stat-pill">
                                        <span class="small text-muted d-block">Tổng doanh thu kỳ lọc</span>
                                        <strong class="fs-6 text-danger" id="revSummaryRevenue">0 ₫</strong>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <div class="revenue-stat-pill">
                                        <span class="small text-muted d-block">Số đơn hợp lệ</span>
                                        <strong class="fs-6 text-primary" id="revSummaryOrders">0 đơn</strong>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <div class="revenue-stat-pill">
                                        <span class="small text-muted d-block">Sản phẩm đã bán</span>
                                        <strong class="fs-6 text-success" id="revSummaryProducts">0 sản phẩm</strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Biểu đồ cột động theo dữ liệu thực tế MySQL -->
                            <div class="revenue-chart-scroll">
                                <div class="chart-bars-wrapper revenue-bars-dynamic" id="revenueChartBars">
                                    <div class="text-center text-muted small w-100 py-5">Đang tải dữ liệu doanh thu từ MySQL...</div>
                                </div>
                            </div>

                            <!-- Bảng đối chiếu doanh thu chi tiết từng mốc thời gian -->
                            <div class="mt-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-bold text-dark"><i class="fa-solid fa-table-list text-primary me-1"></i>Chi tiết doanh thu từng mốc (<span id="revPeriodBadge">--</span>)</span>
                                    <span class="small text-muted" id="revSeriesCountBadge">0 mốc</span>
                                </div>
                                <div class="table-responsive border rounded" style="max-height: 200px; overflow-y: auto;">
                                    <table class="table table-sm table-hover align-middle mb-0 small">
                                        <thead class="table-light sticky-top">
                                            <tr>
                                                <th>Thời gian</th>
                                                <th class="text-center">Số đơn</th>
                                                <th class="text-center">SL sản phẩm</th>
                                                <th class="text-end">Doanh thu</th>
                                            </tr>
                                        </thead>
                                        <tbody id="revenueBreakdownTableBody">
                                            <tr><td colspan="4" class="text-center text-muted py-3">Đang tải...</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cột phải: Thống kê trạng thái đơn hàng & Top bán chạy thực tế -->
                    <div class="col-12 col-xl-4">
                        <div class="admin-chart-box h-100">
                            <h5 class="fw-bold mb-3 text-dark">
                                <i class="fa-solid fa-pie-chart text-success me-2"></i>Trạng Thái Đơn Hàng
                            </h5>

                            <!-- Các tiến trình trạng thái đơn (tính tự động theo đơn thực tế) -->
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small fw-bold mb-1">
                                    <span id="statCompletedLabel">Đã giao thành công (0%)</span>
                                    <span class="text-success" id="statCompletedCount">0 đơn</span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-success" id="statCompletedBar" style="width: 0%"></div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between small fw-bold mb-1">
                                    <span id="statShippingLabel">Đang giao / xử lý (0%)</span>
                                    <span class="text-primary" id="statShippingCount">0 đơn</span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-primary" id="statShippingBar" style="width: 0%"></div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="d-flex justify-content-between small fw-bold mb-1">
                                    <span id="statPendingLabel">Chờ xác nhận (0%)</span>
                                    <span class="text-warning" id="statPendingCount">0 đơn</span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-warning" id="statPendingBar" style="width: 0%"></div>
                                </div>
                            </div>

                            <hr>

                            <!-- Top sản phẩm bán chạy thực tế theo kỳ đang lọc -->
                            <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-fire text-danger me-2"></i>Top Bán Chạy (Theo Kỳ Lọc)</h6>
                            <div id="dashboardTopProductsList">
                                <div class="text-muted small py-2">Chưa có dữ liệu sản phẩm bán ra trong kỳ này.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Danh sách đơn hàng mới nhất -->
                <div class="admin-card-table mb-4">
                    <div class="admin-card-header">
                        <h5 class="admin-card-title">
                            <i class="fa-solid fa-clock-rotate-left text-primary"></i> Đơn Hàng Mới Nhất
                        </h5>
                        <button class="btn btn-outline-primary btn-sm" onclick="switchAdminTab('orders')">
                            Xem tất cả đơn hàng <i class="fa-solid fa-angle-right ms-1"></i>
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Mã Đơn</th>
                                    <th>Khách Hàng</th>
                                    <th>Vận Chuyển</th>
                                    <th>Sản Phẩm Đặt Mua</th>
                                    <th>Ngày Đặt</th>
                                    <th>Dự Kiến Giao</th>
                                    <th>Tổng Tiền</th>
                                    <th>Trạng Thái</th>
                                    <th class="text-end">Chi Tiết</th>
                                </tr>
                            </thead>
                            <tbody id="dashboardRecentOrdersBody">
                                <!-- JavaScript render tự động -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 2: QUẢN LÝ SẢN PHẨM & BIẾN THỂ                     -->
            <!-- ===================================================== -->
            <div class="admin-tab-pane" id="tab-products">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4">
                    <div>
                        <h4 class="fw-bold text-dark mb-1">
                            <i class="fa-solid fa-boxes-stacked text-primary me-2"></i>Quản Lý Sản Phẩm & Biến Thể
                        </h4>
                        <p class="text-muted small mb-0">Quản lý tập trung từng dòng sản phẩm với các biến thể Màu sắc, Dung lượng, SKU, Giá và Tồn kho</p>
                    </div>
                    <div class="mt-2 mt-sm-0">
                        <button class="btn btn-primary btn-sm px-3 fw-bold" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('addProductModal')).show();">
                            <i class="fa-solid fa-plus me-1"></i> Thêm Sản Phẩm Mới
                        </button>
                    </div>
                </div>

                <!-- Thanh tìm kiếm & Bộ lọc sản phẩm -->
                <div class="bg-white p-3 rounded-3 border mb-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div class="d-flex gap-2 flex-grow-1" style="max-width: 480px;">
                        <input type="text" class="form-control form-control-sm" id="adminProductFilterSearch" placeholder="Tìm theo tên sản phẩm, thương hiệu..." oninput="filterAdminProducts()">
                        <select class="form-select form-select-sm" style="max-width: 160px;" id="adminProductFilterCategory" onchange="filterAdminProducts()">
                            <option value="all">Tất cả danh mục</option>
                            <option value="phone">Điện thoại</option>
                            <option value="laptop">Laptop</option>
                            <option value="tablet">Máy tính bảng</option>
                            <option value="accessory">Phụ kiện</option>
                        </select>
                    </div>
                    <div class="text-muted small">
                        Hiển thị: <b id="adminProductFilterCount">0</b> sản phẩm
                    </div>
                </div>

                <!-- Bảng danh sách sản phẩm (Mỗi model 1 dòng duy nhất) -->
                <div class="admin-card-table">
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">ID</th>
                                    <th style="width: 65px;">Ảnh</th>
                                    <th>Tên Sản Phẩm</th>
                                    <th>Danh Mục</th>
                                    <th>Khoảng Giá</th>
                                    <th>Tổng Tồn Kho</th>
                                    <th>Phiên Bản (Variants)</th>
                                    <th>Trạng Thái</th>
                                    <th class="text-end" style="width: 220px;">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody id="adminProductTableBody">
                                <!-- Đổ dữ liệu từ JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 3: QUẢN LÝ DANH MỤC                                -->
            <!-- ===================================================== -->
            <div class="admin-tab-pane" id="tab-categories">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-shapes text-primary me-2"></i>Quản Lý Danh Mục</h4>
                        <p class="text-muted small mb-0">Phân loại các dòng sản phẩm công nghệ của cửa hàng</p>
                    </div>
                    <button class="btn btn-primary btn-sm fw-bold" onclick="adminAddCategory()">
                        <i class="fa-solid fa-plus me-1"></i> Thêm Danh Mục
                    </button>
                </div>

                <div class="admin-card-table">
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Mã Danh Mục</th>
                                    <th>Tên Danh Mục</th>
                                    <th>Biểu Tượng</th>
                                    <th>Số Sản Phẩm</th>
                                    <th>Trạng Thái</th>
                                    <th class="text-end">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody id="adminCategoriesTableBody">
                                <!-- Đổ dữ liệu danh mục động từ JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 4: QUẢN LÝ ĐƠN HÀNG                                -->
            <!-- ===================================================== -->
            <div class="admin-tab-pane" id="tab-orders">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-cart-shopping text-primary me-2"></i>Quản Lý Đơn Hàng</h4>
                        <p class="text-muted small mb-0">Theo dõi trạng thái giao dịch và xử lý đơn hàng của khách hàng</p>
                    </div>
                    <span class="badge bg-primary px-3 py-2" id="adminOrdersTotalBadge">Tổng số: 0 đơn hàng</span>
                </div>

                <div class="admin-card-table">
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Mã Đơn</th>
                                    <th>Khách Hàng</th>
                                    <th>SĐT Liên Hệ</th>
                                    <th>Vận Chuyển</th>
                                    <th>Sản Phẩm</th>
                                    <th>Ngày Đặt</th>
                                    <th>Dự Kiến Giao</th>
                                    <th>Giao Thực Tế</th>
                                    <th>Tổng Tiền</th>
                                    <th>Trạng Thái Đơn Hàng</th>
                                    <th class="text-end">Thao Tác Cập Nhật</th>
                                </tr>
                            </thead>
                            <tbody id="adminAllOrdersTableBody">
                                <!-- Đổ dữ liệu đơn hàng chi tiết từ JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 5: QUẢN LÝ KHÁCH HÀNG                              -->
            <!-- ===================================================== -->
            <div class="admin-tab-pane" id="tab-customers">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-users text-primary me-2"></i>Quản Lý Khách Hàng</h4>
                        <p class="text-muted small mb-0">Danh sách khách hàng đã đăng ký tài khoản tại TECH STORE</p>
                    </div>
                </div>

                <div class="admin-card-table">
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tên Khách Hàng</th>
                                    <th>Tên Đăng Nhập</th>
                                    <th>Email</th>
                                    <th>Số Điện Thoại</th>
                                    <th>Ngày Đăng Ký</th>
                                    <th>Vai Trò</th>
                                    <th>Trạng Thái</th>
                                </tr>
                            </thead>
                            <tbody id="adminCustomersTableBody">
                                <!-- Đổ dữ liệu từ bảng users (MySQL) -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 6: QUẢN LÝ TÀI KHOẢN & PHÂN QUYỀN                 -->
            <!-- ===================================================== -->
            <div class="admin-tab-pane" id="tab-accounts">
                <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-user-shield text-primary me-2"></i>Hồ Sơ Tài Khoản & Phân Quyền</h4>
                <p class="text-muted small mb-4">Quản lý phiên đăng nhập và các vai trò phân quyền người dùng</p>

                <div class="row g-4">
                    <div class="col-12 col-md-5">
                        <div class="card border-0 shadow-sm rounded-3 p-4 text-center">
                            <div class="d-inline-flex align-items-center justify-content-center bg-light text-primary rounded-circle border border-3 border-primary shadow-sm mb-3 mx-auto" style="width: 80px; height: 80px; font-size: 2.2rem;">
                                <i class="fa-solid fa-user-gear"></i>
                            </div>
                            <h5 class="fw-bold mb-1" id="accountsAdminFullName">Quản trị viên (Admin)</h5>
                            <span class="badge bg-warning text-dark px-3 py-1 fw-bold mb-3">Administrator (Toàn quyền)</span>
                            <div class="bg-light p-3 rounded-3 small text-start">
                                <div class="py-1"><b>Tài khoản:</b> <code id="accountsAdminUser">admin</code></div>
                                <div class="py-1"><b>Trạng thái:</b> <span class="text-success fw-bold"><i class="fa-solid fa-circle-dot me-1"></i>Online</span></div>
                                <div class="py-1"><b>Lưu trữ:</b> MySQL (bảng <code>users</code>)</div>
                            </div>
                            <button class="btn btn-danger w-100 mt-3 fw-bold" onclick="handleLogout()">
                                <i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Đăng Xuất
                            </button>
                        </div>
                    </div>

                    <div class="col-12 col-md-7">
                        <div class="card border-0 shadow-sm rounded-3 p-4">
                            <h5 class="fw-bold mb-3 text-dark">Bảng Phân Quyền Hệ Thống</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Vai trò (Role)</th>
                                            <th>Quyền hạn</th>
                                            <th>Truy cập Admin</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><span class="badge bg-warning text-dark">admin</span></td>
                                            <td>Xem Dashboard, Sửa sản phẩm, Đơn hàng, Khách hàng, Cài đặt</td>
                                            <td><span class="text-success fw-bold"><i class="fa-solid fa-check"></i> Có quyền</span></td>
                                        </tr>
                                        <tr>
                                            <td><span class="badge bg-info text-dark">customer</span></td>
                                            <td>Xem hàng, Đặt mua, Giỏ hàng, Đánh giá sản phẩm</td>
                                            <td><span class="text-danger fw-bold"><i class="fa-solid fa-xmark"></i> Bị chặn</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 7: QUẢN LÝ MÃ KHUYẾN MÃI (LƯU TRỰC TIẾP MYSQL)    -->
            <!-- ===================================================== -->
            <div class="admin-tab-pane" id="tab-coupons">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
                    <div>
                        <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-ticket text-primary me-2"></i>Quản Lý Mã Khuyến Mãi</h4>
                        <p class="text-muted small mb-0">Tạo và quản lý mã giảm giá lưu trực tiếp trong MySQL — khách hàng sử dụng ngay khi lưu</p>
                    </div>
                    <button class="btn btn-primary btn-sm fw-bold px-3" onclick="openCouponFormModal()">
                        <i class="fa-solid fa-plus me-1"></i> Tạo Mã Khuyến Mãi Mới
                    </button>
                </div>

                <div class="admin-card-table">
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Mã Khuyến Mãi</th>
                                    <th>Mô Tả</th>
                                    <th>Loại &amp; Mức Giảm</th>
                                    <th>Đơn Tối Thiểu</th>
                                    <th>Lượt Sử Dụng</th>
                                    <th>Thời Gian Hiệu Lực</th>
                                    <th>Trạng Thái</th>
                                    <th class="text-end">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody id="adminCouponsTableBody">
                                <tr><td colspan="8" class="text-center py-4 text-muted">Đang tải danh sách mã khuyến mãi từ MySQL...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 8: QUẢN LÝ BÌNH LUẬN & ĐÁNH GIÁ                    -->
            <!-- ===================================================== -->
            <div class="admin-tab-pane" id="tab-comments">
                <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-comments text-primary me-2"></i>Quản Lý Bình Luận & Đánh Giá</h4>
                <p class="text-muted small mb-4">Kiểm duyệt đánh giá của khách hàng đối với các sản phẩm công nghệ</p>

                <div class="admin-card-table">
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Khách Hàng</th>
                                    <th>Sản Phẩm</th>
                                    <th>Đánh Giá</th>
                                    <th>Nội Dung</th>
                                    <th>Thời Gian</th>
                                    <th>Trạng Thái</th>
                                    <th class="text-end">Kiểm Duyệt</th>
                                </tr>
                            </thead>
                            <tbody id="adminCommentsTableBody">
                                <!-- Đổ dữ liệu bình luận động từ JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 9: DOANH THU & THỐNG KÊ CHI TIẾT                  -->
            <!-- ===================================================== -->
            <div class="admin-tab-pane" id="tab-analytics">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
                    <div>
                        <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-chart-line text-primary me-2"></i>Báo Cáo Doanh Thu &amp; Thống Kê</h4>
                        <p class="text-muted small mb-0">Chi tiết cơ cấu doanh số bán hàng thực tế từ cơ sở dữ liệu MySQL</p>
                    </div>
                    <span class="badge bg-primary px-3 py-2" id="analyticsPeriodBadge">Đang tải kỳ thống kê...</span>
                </div>

                <div class="row g-4">
                    <div class="col-12 col-md-6">
                        <div class="admin-chart-box h-100">
                            <h5 class="fw-bold text-dark mb-3">Tỷ Trọng Doanh Thu Theo Danh Mục</h5>
                            <div id="analyticsCategoryBreakdown">
                                <div class="text-muted small py-3">Đang tải dữ liệu từ MySQL...</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="admin-chart-box h-100">
                            <h5 class="fw-bold text-dark mb-3">Tóm Tắt Tài Chính Theo Kỳ Lọc</h5>
                            <ul class="list-group list-group-flush small" id="analyticsFinanceSummary">
                                <li class="list-group-item d-flex justify-content-between py-2">
                                    <span>Tổng doanh thu sản phẩm:</span>
                                    <strong class="text-primary" id="analyticsGrossRevenue">0 ₫</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between py-2">
                                    <span>Tổng số đơn hàng hợp lệ:</span>
                                    <strong id="analyticsValidOrders">0 đơn</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between py-2">
                                    <span>Tổng số sản phẩm đã bán:</span>
                                    <strong id="analyticsSoldUnits">0 thiết bị</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between py-2">
                                    <span>Giá trị trung bình mỗi đơn:</span>
                                    <strong id="analyticsAvgOrder">0 ₫</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between py-2">
                                    <span>Đơn hàng đã hủy (không tính doanh thu):</span>
                                    <strong class="text-danger" id="analyticsCancelRate">0 đơn (0%)</strong>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 10: CÀI ĐẶT HỆ THỐNG                               -->
            <!-- ===================================================== -->
            <div class="admin-tab-pane" id="tab-settings">
                <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-sliders text-primary me-2"></i>Cài Đặt Hệ Thống</h4>
                <p class="text-muted small mb-4">Cấu hình thông tin cửa hàng TECH STORE</p>

                <div class="card border-0 shadow-sm rounded-3 p-4" style="max-width: 680px;">
                    <form id="adminSettingsForm" onsubmit="saveAdminSystemSettings(event);">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Tên Cửa Hàng</label>
                            <input type="text" class="form-control" id="settingStoreName" value="TECH STORE - Thế Giới Công Nghệ Chính Hãng" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Số Hotline</label>
                                <input type="text" class="form-control" id="settingHotline" value="1800 6868" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Email Liên Hệ</label>
                                <input type="email" class="form-control" id="settingEmail" value="contact@techstore.vn" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Địa Chỉ Showroom Trụ Sở</label>
                            <input type="text" class="form-control" id="settingAddress" value="Tòa nhà FPT Polytechnic, Phố Trịnh Văn Bô, Nam Từ Liêm, Hà Nội" required>
                        </div>
                        <button type="submit" class="btn btn-primary px-4 fw-bold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Cấu Hình
                        </button>
                    </form>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 1: CHỈNH SỬA THÔNG TIN CHUNG SẢN PHẨM               -->
<!-- ========================================================= -->
<div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="editProductModalLabel">
                    <i class="fa-solid fa-pen-to-square me-2"></i> Chỉnh Sửa Thông Tin Chung Sản Phẩm
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body p-4">
                <div id="editProductAlert" class="alert alert-danger py-2 small mb-3" style="display: none;" role="alert"></div>

                <form id="editProductForm" onsubmit="event.preventDefault(); saveProductChanges();">
                    <input type="hidden" id="editProductId">

                    <div class="row g-3">
                        <!-- 1. Tên sản phẩm -->
                        <div class="col-12 col-md-6">
                            <label for="editProductName" class="form-label fw-semibold small">
                                Tên sản phẩm <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="editProductName" required placeholder="Ví dụ: iPhone 15">
                        </div>

                        <!-- 2. Danh mục sản phẩm -->
                        <div class="col-12 col-md-3">
                            <label for="editProductCategory" class="form-label fw-semibold small">
                                Danh mục <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="editProductCategory">
                                <option value="phone">Điện thoại</option>
                                <option value="laptop">Laptop</option>
                                <option value="tablet">Máy tính bảng</option>
                                <option value="accessory">Phụ kiện</option>
                            </select>
                        </div>

                        <!-- 3. Thương hiệu -->
                        <div class="col-12 col-md-3">
                            <label for="editProductBrand" class="form-label fw-semibold small">
                                Thương hiệu <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="editProductBrand" required placeholder="Apple, Samsung...">
                        </div>

                        <!-- 4. Giá tham chiếu -->
                        <div class="col-12 col-md-4">
                            <label for="editProductPrice" class="form-label fw-semibold small">
                                Giá khởi điểm (VNĐ)
                            </label>
                            <input type="number" class="form-control" id="editProductPrice" readonly style="background-color: #f1f5f9;">
                            <div class="form-text small">Tự động lấy theo phiên bản thấp nhất.</div>
                        </div>

                        <!-- 5. Tổng tồn kho -->
                        <div class="col-12 col-md-4">
                            <label for="editProductStock" class="form-label fw-semibold small">
                                Tổng tồn kho (Các phiên bản)
                            </label>
                            <input type="number" class="form-control" id="editProductStock" readonly style="background-color: #f1f5f9;">
                            <div class="form-text small">Quản lý số lượng tại mục "Biến thể".</div>
                        </div>

                        <!-- 6. Trạng thái kinh doanh -->
                        <div class="col-12 col-md-4">
                            <label for="editProductStatus" class="form-label fw-semibold small">
                                Trạng thái kinh doanh <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="editProductStatus">
                                <option value="active">Đang kinh doanh</option>
                                <option value="inactive">Tạm ngừng kinh doanh</option>
                            </select>
                        </div>

                        <!-- 7. Hình ảnh sản phẩm (URL) -->
                        <div class="col-12">
                            <label for="editProductImage" class="form-label fw-semibold small">
                                Đường dẫn hình ảnh đại diện chính (URL)
                            </label>
                            <div class="input-group">
                                <input type="url" class="form-control" id="editProductImage" placeholder="https://images.unsplash.com/..." oninput="previewEditImage()">
                                <button class="btn btn-outline-secondary" type="button" onclick="previewEditImage()">Xem trước</button>
                            </div>
                        </div>

                        <!-- Xem trước ảnh -->
                        <div class="col-12 text-center py-2 bg-light rounded">
                            <span class="small text-muted d-block mb-1">Ảnh đại diện xem trước:</span>
                            <img id="editProductImagePreview" src="" alt="Xem trước" class="rounded border p-1" style="max-height: 110px; max-width: 160px; object-fit: contain;">
                        </div>

                        <!-- 8. Mô tả sản phẩm -->
                        <div class="col-12">
                            <label for="editProductDescription" class="form-label fw-semibold small">
                                Mô tả sản phẩm
                            </label>
                            <textarea class="form-control" id="editProductDescription" rows="3" placeholder="Nhập mô tả tóm tắt tính năng sản phẩm..."></textarea>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">
                    <i class="fa-solid fa-xmark me-1"></i> Hủy
                </button>
                <button type="button" class="btn btn-primary px-4 fw-bold" onclick="saveProductChanges()">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Lưu thay đổi
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 2: QUẢN LÝ BIẾN THỂ SẢN PHẨM (VARIANTS MANAGER)     -->
<!-- ========================================================= -->
<div class="modal fade" id="variantsManagerModal" tabindex="-1" aria-labelledby="variantsManagerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="variantsManagerModalLabel">
                    <i class="fa-solid fa-layer-group text-primary me-2"></i> Quản Lý Biến Thể (Màu sắc, Dung lượng, Giá & Kho): <span id="variantModalProductName" class="text-warning">...</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body p-4">
                <div class="alert alert-info py-2 small mb-3">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Mỗi phiên bản là một tổ hợp <b>Màu sắc</b> và <b>Dung lượng</b> với mã SKU, giá bán và tồn kho riêng biệt. Khách hàng khi chọn mua sẽ thấy giá và tình trạng hàng tương ứng.
                </div>

                <!-- Bảng danh sách các biến thể hiện tại -->
                <div class="table-responsive mb-4 border rounded">
                    <table class="table table-variants align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Mã SKU</th>
                                <th>Màu Sắc</th>
                                <th>Dung Lượng</th>
                                <th>Giá Bán (₫)</th>
                                <th>Giá Gốc (₫)</th>
                                <th>Tồn Kho</th>
                                <th class="text-end" style="width: 70px;">Xóa</th>
                            </tr>
                        </thead>
                        <tbody id="adminVariantsTableBody">
                            <!-- Đổ dữ liệu từ JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- Khối Thêm phiên bản mới -->
                <div class="card border-0 bg-light p-3 rounded-3">
                    <h6 class="fw-bold text-dark mb-2">
                        <i class="fa-solid fa-plus-circle text-success me-1"></i> Thêm Phiên Bản Mới Cho Sản Phẩm Này
                    </h6>
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Màu sắc</label>
                            <input type="text" class="form-control form-control-sm" id="newVariantColor" placeholder="VD: Titan Sa Mạc">
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Dung lượng</label>
                            <input type="text" class="form-control form-control-sm" id="newVariantStorage" placeholder="VD: 512GB">
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Mã SKU</label>
                            <input type="text" class="form-control form-control-sm font-monospace" id="newVariantSku" placeholder="Tự sinh nếu trống">
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Giá bán (₫)</label>
                            <input type="number" class="form-control form-control-sm" id="newVariantPrice" placeholder="VD: 20000000" step="50000">
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Tồn kho</label>
                            <input type="number" class="form-control form-control-sm" id="newVariantStock" value="15" min="0">
                        </div>
                        <div class="col-12 col-md-2">
                            <button type="button" class="btn btn-success btn-sm w-100 fw-bold" onclick="addNewVariantToProduct()">
                                <i class="fa-solid fa-plus me-1"></i> Thêm Bản
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light py-2 justify-content-between">
                <span class="small text-muted"><i class="fa-regular fa-lightbulb me-1"></i> Nhấn "Lưu Toàn Bộ Biến Thể" sau khi chỉnh sửa Giá và Tồn kho.</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-primary px-4 fw-bold" onclick="saveAllVariantsChanges()">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Toàn Bộ Biến Thể
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 3: THÊM SẢN PHẨM MỚI KÈM CÁC BIẾN THỂ                -->
<!-- ========================================================= -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="addProductModalLabel">
                    <i class="fa-solid fa-plus me-2"></i> Thêm Sản Phẩm Mới & Tạo Biến Thể Tự Động
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body p-4">
                <form id="addProductForm" onsubmit="handleAddProductWithVariants(event);">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Tên sản phẩm <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="addProductName" required placeholder="Ví dụ: iPhone 15, MacBook Air M3...">
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label fw-semibold small">Danh mục <span class="text-danger">*</span></label>
                            <select class="form-select" id="addProductCategory">
                                <option value="phone">Điện thoại</option>
                                <option value="laptop">Laptop</option>
                                <option value="tablet">Máy tính bảng</option>
                                <option value="accessory">Phụ kiện</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label fw-semibold small">Thương hiệu <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="addProductBrand" required placeholder="Apple, Samsung, ASUS...">
                        </div>

                        <!-- Danh sách Màu sắc -->
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Danh sách Màu sắc (cách nhau bởi dấu phẩy) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="addProductColors" required value="Đen, Xanh dương, Hồng, Vàng">
                            <div class="form-text small">Hệ thống sẽ tạo phiên bản riêng cho từng màu.</div>
                        </div>

                        <!-- Danh sách Dung lượng -->
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Danh sách Dung lượng / Cấu hình (cách nhau bởi dấu phẩy) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="addProductStorages" required value="128GB, 256GB, 512GB">
                            <div class="form-text small">Hệ thống sẽ tạo tổ hợp [Màu x Dung lượng].</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Giá bán khởi điểm (VNĐ) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="addProductBasePrice" required min="100000" step="50000" value="18000000">
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Tồn kho mặc định mỗi phiên bản <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="addProductBaseStock" required min="0" value="15">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small">Đường dẫn hình ảnh sản phẩm (URL)</label>
                            <input type="url" class="form-control" id="addProductImage" placeholder="https://images.unsplash.com/photo-1695048133142-1a20484d2569?w=600&auto=format&fit=crop&q=80">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small">Mô tả sản phẩm</label>
                            <textarea class="form-control" id="addProductDescription" rows="2" placeholder="Nhập mô tả sản phẩm công nghệ..."></textarea>
                        </div>
                    </div>

                    <div class="modal-footer bg-light px-0 pb-0 mt-4">
                        <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-success px-4 fw-bold">
                            <i class="fa-solid fa-plus me-1"></i> Tạo Sản Phẩm & Biến Thể
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 4: CHI TIẾT ĐƠN HÀNG & QUẢN LÝ VẬN CHUYỂN (ADMIN)   -->
<!-- ========================================================= -->
<div class="modal fade" id="adminOrderDetailModal" tabindex="-1" aria-labelledby="adminOrderDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="adminOrderDetailModalLabel">
                    <i class="fa-solid fa-truck-fast me-2"></i> Chi Tiết Đơn Hàng & Quản Lý Vận Chuyển: <span id="adminModalOrderId" class="text-warning">...</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body p-4" id="adminOrderDetailModalBody">
                <!-- Nội dung chi tiết đơn hàng do JavaScript render vào -->
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 5: TẠO / CHỈNH SỬA MÃ KHUYẾN MÃI (MYSQL)            -->
<!-- ========================================================= -->
<div class="modal fade" id="couponFormModal" tabindex="-1" aria-labelledby="couponFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="couponFormModalLabel">
                    <i class="fa-solid fa-ticket me-2"></i> Tạo Mã Khuyến Mãi Mới
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <form id="adminCouponForm" onsubmit="submitAdminCouponForm(event)">
                <div class="modal-body p-4">
                    <input type="hidden" id="couponEditId" value="0">
                    <div id="couponFormAlert" class="alert alert-danger py-2 small mb-3 d-none" role="alert"></div>

                    <div class="row g-3">
                        <div class="col-12 col-md-5">
                            <label for="couponCodeInput" class="form-label small fw-semibold">Tên mã khuyến mãi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace text-uppercase" id="couponCodeInput" placeholder="VD: SALE10, GIAM500K" minlength="3" maxlength="50" required oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9_-]/g, '')">
                            <div class="form-text small">Chữ in hoa không dấu, số, dấu - hoặc _.</div>
                        </div>

                        <div class="col-12 col-md-7">
                            <label for="couponDescInput" class="form-label small fw-semibold">Mô tả khuyến mãi</label>
                            <input type="text" class="form-control" id="couponDescInput" placeholder="VD: Giảm 10% đơn từ 5 triệu dịp lễ..." maxlength="255">
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="couponTypeSelect" class="form-label small fw-semibold">Loại giảm giá <span class="text-danger">*</span></label>
                            <select class="form-select" id="couponTypeSelect" onchange="toggleCouponTypeFields()">
                                <option value="fixed">Giảm số tiền cố định (VNĐ)</option>
                                <option value="percent">Giảm theo phần trăm (%)</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="couponValueInput" class="form-label small fw-semibold" id="couponValueLabel">Giá trị giảm (VNĐ) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="couponValueInput" min="1" required placeholder="VD: 500000">
                        </div>

                        <div class="col-12 col-md-4 d-none" id="couponMaxDiscountWrap">
                            <label for="couponMaxDiscountInput" class="form-label small fw-semibold">Giảm tối đa (VNĐ)</label>
                            <input type="number" class="form-control" id="couponMaxDiscountInput" min="1" placeholder="Để trống = không giới hạn">
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="couponMinOrderInput" class="form-label small fw-semibold">Đơn hàng tối thiểu (VNĐ)</label>
                            <input type="number" class="form-control" id="couponMinOrderInput" min="0" value="0">
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="couponMaxUsesInput" class="form-label small fw-semibold">Số lượt sử dụng tối đa</label>
                            <input type="number" class="form-control" id="couponMaxUsesInput" min="1" placeholder="Để trống = không giới hạn">
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="couponActiveSelect" class="form-label small fw-semibold">Trạng thái <span class="text-danger">*</span></label>
                            <select class="form-select" id="couponActiveSelect">
                                <option value="1" selected>Đang hoạt động (dùng ngay)</option>
                                <option value="0">Ngừng hoạt động</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="couponStartDateInput" class="form-label small fw-semibold">Ngày giờ bắt đầu <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="couponStartDateInput" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="couponEndDateInput" class="form-label small fw-semibold">Ngày giờ kết thúc <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="couponEndDateInput" required>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold" id="btnSaveCoupon">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Mã Khuyến Mãi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Danh sách khách hàng & đơn hàng thật từ MySQL (do HomeController truyền sang) -->
<script>
    window.ADMIN_CUSTOMERS = <?= json_encode(
        $customers ?? [],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?: '[]' ?>;
    window.ADMIN_ORDERS = <?= json_encode(
        $dbOrders ?? [],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?: '[]' ?>;
</script>

<!-- ========================================================= -->
<!-- SCRIPT ĐIỀU KHIỂN RIÊNG CHO TRANG ADMIN                    -->
<!-- ========================================================= -->
<script>
// Helper chống XSS cho toàn bộ bảng/modal trong trang Admin
function adminEsc(value) {
    if (typeof escapeHtml === 'function') return escapeHtml(value);
    return String(value ?? '').replace(/[&<>"']/g, ch => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[ch]);
}

// Hợp nhất đơn hàng từ MySQL (window.ADMIN_ORDERS) và localStorage (ưu tiên trạng thái từ MySQL)
function getMergedAdminOrders() {
    const localOrders = typeof getStoredOrders === 'function' ? getStoredOrders() : [];
    const dbOrders = Array.isArray(window.ADMIN_ORDERS) ? window.ADMIN_ORDERS : [];
    const map = new Map();

    dbOrders.forEach(o => {
        if (o && o.id) map.set(String(o.id), { ...o });
    });
    localOrders.forEach(o => {
        if (!o || !o.id) return;
        const key = String(o.id);
        if (map.has(key)) {
            const dbItem = map.get(key);
            // Giữ metadata vận chuyển/lịch sử từ localStorage nhưng ưu tiên trạng thái thật trong MySQL
            map.set(key, { ...o, status: dbItem.status, statusText: dbItem.statusText, source: 'mysql' });
        } else {
            map.set(key, { ...o });
        }
    });

    return Array.from(map.values());
}

function saveAdminOrderUpdate(updatedOrder) {
    const localOrders = typeof getStoredOrders === 'function' ? getStoredOrders() : [];
    const idx = localOrders.findIndex(o => String(o.id) === String(updatedOrder.id));
    if (idx > -1) {
        localOrders[idx] = updatedOrder;
    } else {
        localOrders.unshift(updatedOrder);
    }
    if (typeof saveStoredOrders === 'function') {
        saveStoredOrders(localOrders);
    }
    if (Array.isArray(window.ADMIN_ORDERS)) {
        const dbIdx = window.ADMIN_ORDERS.findIndex(o => String(o.id) === String(updatedOrder.id));
        if (dbIdx > -1) {
            window.ADMIN_ORDERS[dbIdx].status = updatedOrder.status;
            window.ADMIN_ORDERS[dbIdx].statusText = updatedOrder.statusText;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    // 1. Kiểm tra lại phiên Quản trị / Nhân viên (nếu chưa đăng nhập chuyển về Cổng đăng nhập Quản trị)
    const user = typeof getCurrentUser === 'function' ? getCurrentUser() : null;
    const laQuanTri = (typeof kiemTraQuyenAdmin === 'function')
        ? kiemTraQuyenAdmin()
        : (user && (user.role === 'admin' || user.role === 'staff'));
    if (!laQuanTri) {
        window.location.href = 'index.php?action=admin-login&msg=' + encodeURIComponent('Vui lòng đăng nhập tài khoản Admin hoặc Nhân viên để truy cập trang quản trị!');
        return;
    }

    // 2. Cập nhật ngày tháng và tên tài khoản Quản trị / Nhân viên lên giao diện
    const topName = document.getElementById('topbarAdminName');
    const accName = document.getElementById('accountsAdminFullName');
    const accUser = document.getElementById('accountsAdminUser');
    const todayEl = document.getElementById('dashboardTodayDate');

    if (topName) topName.innerText = user.fullName || 'Admin';
    if (accName) accName.innerText = user.fullName || 'Quản trị viên (Admin)';
    if (accUser) accUser.innerText = user.username || 'admin';
    if (todayEl) todayEl.innerText = new Date().toLocaleDateString('vi-VN');

    // 3. Khởi tạo dữ liệu theo đúng quyền được cấp của tài khoản (Admin hoặc Nhân viên)
    const coQuyen = (perm) => (typeof coQuyenQuanTri === 'function') ? coQuyenQuanTri(perm) : (user.role === 'admin');
    renderAdminProductTable();
    renderAdminCategoriesData();
    renderAdminOrdersData();
    renderAdminCustomersData();
    renderAdminCommentsData();
    if (coQuyen('coupons')) {
        renderAdminCouponsData();
    }
    if (coQuyen('settings')) {
        loadAdminSystemSettings();
    }
    if (coQuyen('analytics')) {
        onRevenueModeChange();
    }
});

// Hàm chuyển đổi các Tab trên Sidebar (có kiểm tra phân quyền Admin / Nhân viên)
function switchAdminTab(tabName) {
    if (typeof coQuyenQuanTri === 'function' && !coQuyenQuanTri(tabName)) {
        if (typeof showToast === 'function') {
            showToast('Tài khoản Nhân viên không được phân quyền truy cập mục này!', 'error');
        } else {
            alert('Tài khoản Nhân viên không được phân quyền truy cập mục này!');
        }
        return;
    }

    const panes = document.querySelectorAll('.admin-tab-pane');
    panes.forEach(pane => pane.classList.remove('active'));

    const navItems = document.querySelectorAll('.admin-nav-item');
    navItems.forEach(item => item.classList.remove('active'));

    const targetPane = document.getElementById('tab-' + tabName);
    const targetNav = document.getElementById('nav-' + tabName);

    if (targetPane) targetPane.classList.add('active');
    if (targetNav) targetNav.classList.add('active');

    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('adminBackdrop');
    if (sidebar) sidebar.classList.remove('sidebar-open');
    if (backdrop) backdrop.classList.remove('show');
}

// Bật/tắt Sidebar trên màn hình điện thoại
function toggleAdminSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('adminBackdrop');
    if (sidebar) sidebar.classList.toggle('sidebar-open');
    if (backdrop) backdrop.classList.toggle('show');
}

// Hàm render bảng sản phẩm (1 dòng duy nhất cho mỗi dòng model sản phẩm)
function renderAdminProductTable(filterList) {
    const tableBody = document.getElementById('adminProductTableBody');
    if (!tableBody || typeof PRODUCTS === 'undefined') return;

    const list = filterList || PRODUCTS;

    const kpiCount = document.getElementById('kpiProductCount');
    const filterCount = document.getElementById('adminProductFilterCount');
    const sideCount = document.getElementById('sidebarProductCount');

    if (kpiCount) kpiCount.innerText = PRODUCTS.length;
    if (filterCount) filterCount.innerText = list.length;
    if (sideCount) sideCount.innerText = PRODUCTS.length;

    if (list.length === 0) {
        tableBody.innerHTML = `<tr><td colspan="9" class="text-center py-4 text-muted">Không tìm thấy sản phẩm nào phù hợp!</td></tr>`;
        return;
    }

    tableBody.innerHTML = list.map(product => {
        const minPrice = getProductMinPrice(product);
        const maxPrice = getProductMaxPrice(product);
        const totalStock = getProductTotalStock(product);
        const variantCount = product.variants ? product.variants.length : 0;

        let priceText = '';
        if (minPrice === maxPrice || maxPrice === 0) {
            priceText = formatCurrency(minPrice);
        } else {
            priceText = `<div class="fw-bold text-danger">${formatCurrency(minPrice)}</div><small class="text-muted">đến ${formatCurrency(maxPrice)}</small>`;
        }

        const statusBadge = (product.status === 'inactive') 
            ? '<span class="badge bg-secondary">Tạm ngừng</span>' 
            : '<span class="badge bg-success">Đang bán</span>';

        const safeProdName = adminEsc(product.name);
        const safeBrand = adminEsc(product.brand || 'Chính hãng');
        const safeCatName = adminEsc(product.categoryName);
        const safeImage = adminEsc(product.image);
        const jsSafeProdName = String(product.name || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");

        return `
            <tr>
                <td class="ps-3 fw-bold text-muted">#${Number(product.id)}</td>
                <td>
                    <img src="${safeImage}" 
                         alt="${safeProdName}" 
                         class="rounded border p-1" 
                         style="width: 48px; height: 48px; object-fit: contain;"
                         onerror="handleImageError(this, '${jsSafeProdName}')">
                </td>
                <td>
                    <div class="fw-bold text-dark">${safeProdName}</div>
                    <span class="badge bg-light text-secondary border small">${safeBrand}</span>
                </td>
                <td><span class="badge bg-light text-dark border">${safeCatName}</span></td>
                <td>${priceText}</td>
                <td>
                    <span class="badge ${totalStock > 0 ? 'bg-light text-dark border' : 'bg-danger'} fw-bold">
                        ${totalStock > 0 ? totalStock + ' máy' : 'Hết hàng'}
                    </span>
                </td>
                <td>
                    <!-- Nút xem và quản lý các biến thể của sản phẩm -->
                    <button class="btn btn-sm btn-outline-info fw-semibold py-1 px-2" onclick="openVariantsManagerModal(${Number(product.id)})" title="Xem chi tiết các phiên bản">
                        <i class="fa-solid fa-layer-group me-1"></i> ${variantCount} phiên bản
                    </button>
                </td>
                <td>${statusBadge}</td>
                <td class="text-end pe-3 text-nowrap">
                    <!-- Nút xem chi tiết và thử chọn phiên bản -->
                    <button class="btn btn-outline-secondary btn-sm me-1" onclick="showProductDetail(${Number(product.id)})" title="Xem trước giao diện chọn mua">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                    <!-- Nút Quản lý Biến thể -->
                    <button class="btn btn-info btn-sm text-white me-1 fw-semibold" onclick="openVariantsManagerModal(${Number(product.id)})" title="Quản lý biến thể (Màu, Dung lượng, Giá, Kho)">
                        <i class="fa-solid fa-sliders me-1"></i> Biến thể
                    </button>
                    <!-- Nút SỬA thông tin chung -->
                    <button class="btn btn-primary btn-sm me-1 fw-semibold" onclick="openEditProductModal(${Number(product.id)})" title="Sửa thông tin sản phẩm">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Sửa
                    </button>
                    <!-- Nút XÓA -->
                    <button class="btn btn-outline-danger btn-sm" onclick="deleteProduct(${Number(product.id)})" title="Xóa">
                        <i class="fa-regular fa-trash-can"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

// Tìm kiếm & Lọc sản phẩm trong trang Quản lý sản phẩm
function filterAdminProducts() {
    const keyword = (document.getElementById('adminProductFilterSearch')?.value || '').trim().toLowerCase();
    const category = document.getElementById('adminProductFilterCategory')?.value || 'all';

    let result = PRODUCTS;

    if (category !== 'all') {
        result = result.filter(p => p.category === category);
    }

    if (keyword) {
        result = result.filter(p => 
            (p.name || '').toLowerCase().includes(keyword) || 
            (p.brand && p.brand.toLowerCase().includes(keyword)) ||
            (p.description || '').toLowerCase().includes(keyword)
        );
    }

    renderAdminProductTable(result);
}

// Tìm kiếm toàn cục từ Topbar Header
function handleAdminGlobalSearch(val) {
    switchAdminTab('products');
    const input = document.getElementById('adminProductFilterSearch');
    if (input) {
        input.value = val;
        filterAdminProducts();
    }
}

// Hàm chuyển chuỗi dd/mm/yyyy sang yyyy-mm-dd cho thẻ input date
function chuyenSangYMD(dmyString) {
    if (!dmyString) {
        const d = new Date();
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }
    const parts = dmyString.split('/');
    if (parts.length === 3) {
        return `${parts[2]}-${parts[1].padStart(2, '0')}-${parts[0].padStart(2, '0')}`;
    }
    return dmyString;
}

// Hàm chuyển chuỗi yyyy-mm-dd sang dd/mm/yyyy
function chuyenSangDMY(ymdString) {
    if (!ymdString) return '';
    const parts = ymdString.split('-');
    if (parts.length === 3) {
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }
    return ymdString;
}

// Render dữ liệu Đơn hàng (Đồng bộ MySQL + localStorage & cập nhật KPI Dashboard theo thời gian thực)
function renderAdminOrdersData() {
    const orders = getMergedAdminOrders();

    // Cập nhật badge số đơn (KPI Doanh thu & Tổng đơn lấy trực tiếp từ MySQL qua fetchAdminRevenueStats)
    const ordersBadgeEl = document.getElementById('adminOrdersTotalBadge');
    if (ordersBadgeEl) ordersBadgeEl.innerText = `Tổng số: ${orders.length} đơn hàng`;

    const totalCount = orders.length || 1;
    const completedCnt = orders.filter(o => o.status === 'completed').length;
    const inProgressCnt = orders.filter(o => ['confirmed', 'processing', 'shipping'].includes(o.status)).length;
    const pendingCnt = orders.filter(o => o.status === 'pending').length;
    const completedPct = Math.round((completedCnt / totalCount) * 100);
    const inProgressPct = Math.round((inProgressCnt / totalCount) * 100);
    const pendingPct = Math.round((pendingCnt / totalCount) * 100);

    const setStat = (lblId, cntId, barId, label, pct, cnt) => {
        const l = document.getElementById(lblId);
        const c = document.getElementById(cntId);
        const b = document.getElementById(barId);
        if (l) l.innerText = `${label} (${pct}%)`;
        if (c) c.innerText = `${cnt} đơn`;
        if (b) b.style.width = `${pct}%`;
    };
    setStat('statCompletedLabel', 'statCompletedCount', 'statCompletedBar', 'Đã giao thành công', completedPct, completedCnt);
    setStat('statShippingLabel', 'statShippingCount', 'statShippingBar', 'Đang giao / xử lý', inProgressPct, inProgressCnt);
    setStat('statPendingLabel', 'statPendingCount', 'statPendingBar', 'Chờ xác nhận', pendingPct, pendingCnt);

    // Helper tạo badge trạng thái dễ phân biệt
    function taoBadgeTrangThai(status, text) {
        let badgeClass = 'bg-warning text-dark';
        let label = text || status;
        if (status === 'pending') {
            badgeClass = 'bg-warning text-dark';
            label = 'Chờ xác nhận';
        } else if (status === 'confirmed') {
            badgeClass = 'bg-info text-dark';
            label = 'Đã xác nhận';
        } else if (status === 'processing') {
            badgeClass = 'bg-primary text-white';
            label = 'Đang chuẩn bị hàng';
        } else if (status === 'shipping') {
            badgeClass = 'bg-warning-subtle text-warning-emphasis border border-warning fw-bold';
            label = 'Đang giao hàng';
        } else if (status === 'completed') {
            badgeClass = 'bg-success text-white';
            label = 'Đã giao thành công';
        } else if (status === 'cancelled') {
            badgeClass = 'bg-danger text-white';
            label = 'Đã hủy';
        }
        return `<span class="badge ${badgeClass}">${adminEsc(label)}</span>`;
    }

    // Helper tạo badge vận chuyển
    function taoBadgeVanChuyen(method) {
        if (method === 'express') {
            return `<span class="badge bg-warning text-dark border"><i class="fa-solid fa-bolt me-1"></i>Hỏa tốc</span>`;
        }
        return `<span class="badge bg-info text-dark border"><i class="fa-solid fa-truck me-1"></i>Giao thường</span>`;
    }

    // 1. Render đơn hàng mới nhất trên Dashboard
    const recentBody = document.getElementById('dashboardRecentOrdersBody');
    if (recentBody) {
        recentBody.innerHTML = orders.slice(0, 5).map(order => {
            const shipBadge = taoBadgeVanChuyen(order.shippingMethod);
            const statusBadge = taoBadgeTrangThai(order.status, order.statusText);
            const estDelivery = order.estimatedDeliveryDate 
                ? `<span class="small fw-semibold text-dark">${adminEsc(order.estimatedDeliveryDate)}</span><br><span class="badge bg-light text-muted border">${adminEsc(order.estimatedDeliveryTime || 'Trong ngày')}</span>` 
                : '<span class="small text-muted">Trong ngày</span>';
            const jsOrderId = String(order.id || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");

            return `
                <tr>
                    <td class="fw-bold text-primary">#${adminEsc(order.id)}</td>
                    <td class="fw-bold">${adminEsc(order.customer)}</td>
                    <td>${shipBadge}</td>
                    <td class="small text-truncate" style="max-width: 200px;" title="${adminEsc(order.productSummary)}">${adminEsc(order.productSummary)}</td>
                    <td class="small text-muted">${adminEsc(order.date || ((order.orderDate || '') + ' ' + (order.orderTime || '')))}</td>
                    <td>${estDelivery}</td>
                    <td class="fw-bold text-danger">${formatCurrency(order.total)}</td>
                    <td>${statusBadge}</td>
                    <td class="text-end">
                        <button class="btn btn-primary btn-sm py-1 px-2" onclick="openAdminOrderDetailModal('${jsOrderId}')" title="Xem chi tiết & Vận chuyển">
                            <i class="fa-solid fa-eye me-1"></i> Xem
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    // 2. Render bảng quản lý tất cả đơn hàng (Tab đơn hàng)
    const allBody = document.getElementById('adminAllOrdersTableBody');
    if (allBody) {
        allBody.innerHTML = orders.map(order => {
            const shipBadge = taoBadgeVanChuyen(order.shippingMethod);
            const statusBadge = taoBadgeTrangThai(order.status, order.statusText);
            const estDelivery = order.estimatedDeliveryDate 
                ? `<span class="small fw-semibold text-dark">${adminEsc(order.estimatedDeliveryDate)}</span><br><span class="badge bg-light text-muted border">${adminEsc(order.estimatedDeliveryTime || 'Trong ngày')}</span>` 
                : '<span class="small text-muted">Trong ngày</span>';

            const actualDelivery = order.actualDeliveryTime 
                ? `<span class="small text-success fw-bold"><i class="fa-solid fa-circle-check me-1"></i>${adminEsc(order.actualDeliveryTime)}</span>` 
                : '<span class="small text-muted">Chưa giao</span>';

            const cancelReasonHint = (order.status === 'cancelled' && order.cancelReason) 
                ? `<br><span class="text-danger small fst-italic" title="${adminEsc(order.cancelReason)}">Lý do: ${adminEsc(order.cancelReason)}</span>` 
                : '';

            const updatedHint = order.statusUpdatedAt
                ? `<br><span class="text-muted" style="font-size: 0.72rem;">Cập nhật: ${adminEsc(order.statusUpdatedAt)}</span>`
                : '';

            const jsOrderId = String(order.id || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");

            // Nút thao tác cập nhật trạng thái tuần tự 1 chiều trực tiếp trên bảng
            const nextStatusLabelMap = {
                pending: 'Đã xác nhận',
                confirmed: 'Đang chuẩn bị hàng',
                processing: 'Đang giao hàng',
                shipping: 'Đã giao thành công'
            };

            let actionUpdateHtml = '';
            if (order.status === 'completed') {
                actionUpdateHtml = `
                    <span class="badge bg-success-subtle text-success border border-success px-2 py-1 me-1">
                        <i class="fa-solid fa-lock me-1"></i>Đã hoàn tất
                    </span>
                `;
            } else if (order.status === 'cancelled') {
                actionUpdateHtml = `
                    <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-1 me-1">
                        <i class="fa-solid fa-ban me-1"></i>Đã hủy
                    </span>
                `;
            } else if (nextStatusLabelMap[order.status]) {
                actionUpdateHtml = `
                    <button type="button" class="btn btn-success btn-sm me-1 fw-semibold text-nowrap"
                            onclick="adminChuyenTrangThaiTiepTheo('${jsOrderId}')"
                            title="Chuyển sang trạng thái kế tiếp: ${nextStatusLabelMap[order.status]}">
                        <i class="fa-solid fa-arrow-right me-1"></i>Cập nhật trạng thái
                    </button>
                `;
            }

            return `
                <tr>
                    <td class="fw-bold text-primary">#${adminEsc(order.id)}</td>
                    <td class="fw-bold">${adminEsc(order.customer)}</td>
                    <td>${adminEsc(order.phone)}</td>
                    <td>${shipBadge}</td>
                    <td class="small text-truncate" style="max-width: 190px;" title="${adminEsc(order.productSummary)}">${adminEsc(order.productSummary)}</td>
                    <td class="small text-muted">${adminEsc(order.date || ((order.orderDate || '') + ' ' + (order.orderTime || '')))}</td>
                    <td>${estDelivery}</td>
                    <td>${actualDelivery}</td>
                    <td class="fw-bold text-danger text-nowrap">${formatCurrency(order.total)}</td>
                    <td>${statusBadge}${updatedHint}${cancelReasonHint}</td>
                    <td class="text-end text-nowrap">
                        ${actionUpdateHtml}
                        <button class="btn btn-outline-primary btn-sm fw-semibold" onclick="openAdminOrderDetailModal('${jsOrderId}')" title="Xem chi tiết, hủy đơn & đổi giờ giao">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }
}

// Mở Modal xem chi tiết đơn hàng & quản lý vận chuyển (ADMIN ONLY)
function openAdminOrderDetailModal(orderId) {
    if (typeof kiemTraQuyenAdmin === 'function' && !kiemTraQuyenAdmin()) {
        alert('Cảnh báo: Bạn không có quyền truy cập chức năng này! Chức năng chỉ dành cho Admin.');
        return;
    }

    const orders = getMergedAdminOrders();
    const order = orders.find(o => String(o.id) === String(orderId));
    if (!order) {
        alert('Không tìm thấy đơn hàng #' + orderId);
        return;
    }

    const titleEl = document.getElementById('adminModalOrderId');
    if (titleEl) titleEl.innerText = '#' + order.id;

    const bodyEl = document.getElementById('adminOrderDetailModalBody');
    if (!bodyEl) return;

    const isExpress = (order.shippingMethod === 'express');
    const shipBadge = isExpress 
        ? '<span class="badge bg-warning text-dark border px-2 py-1"><i class="fa-solid fa-bolt me-1"></i> Giao hỏa tốc (50.000 ₫)</span>' 
        : '<span class="badge bg-info text-dark border px-2 py-1"><i class="fa-solid fa-truck me-1"></i> Giao thường (30.000 ₫)</span>';

    const jsOrderId = String(order.id || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");

    // Bảng sản phẩm chi tiết
    const itemsHtml = (order.items && order.items.length > 0) ? order.items.map(item => {
        const product = (typeof PRODUCTS !== 'undefined' ? PRODUCTS : []).find(p => p.name === item.name || (p.variants || []).some(v => v.sku === item.sku));
        const variant = product && (product.variants || []).find(v => v.sku === item.sku);
        const image = item.image || (variant && variant.image) || (product && product.image) || '';
        const variantText = (item.color || item.storage) ? `(${adminEsc(item.color || '')} - ${adminEsc(item.storage || '')})` : '';

        return `
            <tr>
                <td style="width: 50px;">
                    <img src="${adminEsc(image)}" alt="${adminEsc(item.name)}" class="rounded border p-1" style="width: 44px; height: 44px; object-fit: contain;" onerror="this.style.display='none'">
                </td>
                <td>
                    <div class="fw-bold text-dark small">${adminEsc(item.name)}</div>
                    <div class="text-muted small">${variantText}</div>
                </td>
                <td class="text-center small">x${Number(item.quantity) || 1}</td>
                <td class="text-end small">${formatCurrency(item.price || 0)}</td>
                <td class="text-end small fw-bold text-danger">${formatCurrency((item.price || 0) * (item.quantity || 1))}</td>
            </tr>
        `;
    }).join('') : `<tr><td colspan="5" class="text-center py-2 text-muted">${adminEsc(order.productSummary || 'Không có chi tiết')}</td></tr>`;

    // Phần Form cập nhật thời gian giao hàng
    let deliveryUpdateFormHtml = '';
    if (order.status === 'completed' || order.status === 'cancelled') {
        const lockReason = order.status === 'completed'
            ? '<strong>Đơn hàng đã giao thành công.</strong> Không cho phép chỉnh sửa thời gian giao của đơn hàng đã hoàn tất.'
            : '<strong>Đơn hàng đã bị hủy.</strong> Không cho phép chỉnh sửa thời gian giao của đơn hàng đã hủy.';
        deliveryUpdateFormHtml = `
            <div class="alert alert-secondary py-3 small mb-0 rounded-3">
                <i class="fa-solid fa-lock me-2 text-secondary fs-5 align-middle"></i>
                ${lockReason}
            </div>
        `;
    } else {
        const currentDateValue = chuyenSangYMD(order.estimatedDeliveryDate);
        const currentTimeValue = order.estimatedDeliveryTime || 'Trước 18:00';

        deliveryUpdateFormHtml = `
            <div class="card border border-warning bg-light p-3 rounded-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fa-solid fa-pen-to-square text-warning me-1"></i> Cập Nhật Thời Gian Giao Hàng & Lý Do Thay Đổi
                    </h6>
                    <span class="badge bg-warning text-dark small">Dành cho Quản trị viên</span>
                </div>
                <p class="text-muted small mb-3">
                    Khi cửa hàng dời lịch giao hàng hoặc điều phối lại, hãy cập nhật ngày giờ và bắt buộc nhập lý do để khách hàng được thông báo minh bạch.
                </p>

                <div class="row g-2 align-items-end mb-2">
                    <div class="col-12 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Ngày giao mới <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="adminNewDeliveryDate" value="${adminEsc(currentDateValue)}" required>
                    </div>
                    <div class="col-12 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Khung giờ giao mới <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="adminNewDeliveryTime" value="${adminEsc(currentTimeValue)}" placeholder="Ví dụ: Trước 18:00 hoặc 15:30" required>
                    </div>
                    <div class="col-12 col-sm-4">
                        <button type="button" class="btn btn-warning btn-sm w-100 fw-bold py-1" onclick="adminLuuThoiGianGiao('${jsOrderId}')">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thời Gian Giao Mới
                        </button>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Lý do thay đổi thời gian giao <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-sm" id="adminDeliveryReason" rows="2" placeholder="Ví dụ: Khách hẹn dời lại sau giờ làm, thời tiết mưa lớn, điều phối tuyến xe..." required></textarea>
                    </div>
                </div>
            </div>
        `;
    }

    // Bảng lịch sử thay đổi thời gian giao hàng
    let deliveryHistoryHtml = '';
    if (order.deliveryHistory && Array.isArray(order.deliveryHistory) && order.deliveryHistory.length > 0) {
        deliveryHistoryHtml = `
            <div class="mt-4">
                <h6 class="fw-bold text-dark mb-2">
                    <i class="fa-solid fa-clock-rotate-left text-primary me-1"></i> Lịch Sử Thay Đổi Thời Gian Giao Hàng (${order.deliveryHistory.length} lần)
                </h6>
                <div class="table-responsive border rounded bg-white">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Thời Gian Cũ</th>
                                <th>Thời Gian Mới</th>
                                <th>Lý Do Thay Đổi</th>
                                <th>Thời Điểm Cập Nhật</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${order.deliveryHistory.map((h, idx) => `
                                <tr>
                                    <td class="fw-bold text-muted">${idx + 1}</td>
                                    <td><span class="text-secondary">${adminEsc(h.oldDate || '')} (${adminEsc(h.oldTime || '')})</span></td>
                                    <td><strong class="text-danger">${adminEsc(h.newDate || '')} (${adminEsc(h.newTime || '')})</strong></td>
                                    <td><span class="fw-semibold text-dark">${adminEsc(h.reason || 'Điều chỉnh lịch giao')}</span></td>
                                    <td class="text-muted">${adminEsc(h.changedAt || '')}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
    }

    let cancelAlertHtml = '';
    if (order.status === 'cancelled') {
        cancelAlertHtml = `
            <div class="col-12">
                <div class="alert alert-danger py-2 px-3 small mb-0 rounded-3">
                    <i class="fa-solid fa-ban me-1 text-danger fs-6 align-middle"></i>
                    <strong>ĐƠN HÀNG ĐÃ BỊ HỦY</strong>
                    ${order.cancelReason ? `<div class="mt-1"><strong>Lý do hủy:</strong> ${adminEsc(order.cancelReason)}</div>` : ''}
                    ${order.cancelledAt ? `<div class="text-muted"><strong>Thời điểm hủy:</strong> ${adminEsc(order.cancelledAt)}</div>` : ''}
                </div>
            </div>
        `;
    }

    bodyEl.innerHTML = `
        <div class="row g-4">
            ${cancelAlertHtml}
            <!-- Cột trái: Thông tin nhận hàng & Vận chuyển -->
            <div class="col-12 col-lg-6">
                <div class="card border-0 bg-light p-3 rounded-3 h-100">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        <i class="fa-solid fa-user text-primary me-1"></i> Thông Tin Khách Hàng & Giao Hàng
                    </h6>
                    <div class="row g-2 small">
                        <div class="col-4 text-muted">Họ và tên:</div>
                        <div class="col-8 fw-bold text-dark">${adminEsc(order.customer || '---')}</div>

                        <div class="col-4 text-muted">Số điện thoại:</div>
                        <div class="col-8 text-primary font-monospace fw-bold">${adminEsc(order.phone || '---')}</div>

                        <div class="col-4 text-muted">Địa chỉ nhận hàng:</div>
                        <div class="col-8 text-dark">${adminEsc(order.address || '---')}</div>

                        <div class="col-4 text-muted">Phương thức TT:</div>
                        <div class="col-8 text-dark">${adminEsc(order.paymentMethod || 'COD')}</div>

                        <div class="col-4 text-muted">Ghi chú của khách:</div>
                        <div class="col-8 fst-italic">${adminEsc(order.note || 'Không có ghi chú')}</div>
                    </div>

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">
                        <i class="fa-solid fa-truck-fast text-success me-1"></i> Cấu Hình Vận Chuyển Của Đơn
                    </h6>
                    <div class="row g-2 small">
                        <div class="col-5 text-muted">Hình thức vận chuyển:</div>
                        <div class="col-7">${shipBadge}</div>

                        <div class="col-5 text-muted">Thời điểm đặt hàng:</div>
                        <div class="col-7 text-dark fw-bold">${adminEsc(order.orderDate || '')} ${adminEsc(order.orderTime || '')}</div>

                        <div class="col-5 text-muted">Thời gian giao dự kiến:</div>
                        <div class="col-7 text-danger fw-bold fs-6">${adminEsc(order.estimatedDeliveryDate || 'Trong ngày')} (${adminEsc(order.estimatedDeliveryTime || 'Trước 18:00')})</div>

                        <div class="col-5 text-muted">Phí vận chuyển:</div>
                        <div class="col-7 fw-bold text-dark">${formatCurrency(order.shippingFee ?? 30000)}</div>

                        <div class="col-5 text-muted">Thời gian giao thực tế:</div>
                        <div class="col-7">${order.actualDeliveryTime ? `<b class="text-success"><i class="fa-solid fa-circle-check me-1"></i>${adminEsc(order.actualDeliveryTime)}</b>` : '<span class="text-muted fst-italic">Chưa hoàn tất giao hàng</span>'}</div>
                    </div>
                </div>
            </div>

            <!-- Cột phải: Chi tiết đơn hàng & Cập nhật trạng thái -->
            <div class="col-12 col-lg-6">
                <div class="card border-0 bg-light p-3 rounded-3 h-100">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        <i class="fa-solid fa-box text-primary me-1"></i> Danh Sách Sản Phẩm Trong Đơn
                    </h6>
                    <div class="table-responsive border rounded bg-white mb-3" style="max-height: 200px; overflow-y: auto;">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th colspan="2">Sản phẩm</th>
                                    <th class="text-center">SL</th>
                                    <th class="text-end">Đơn giá</th>
                                    <th class="text-end">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${itemsHtml}
                            </tbody>
                        </table>
                    </div>

                    <div class="bg-white p-3 rounded border small mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Phí vận chuyển:</span>
                            <span class="fw-bold text-dark">${formatCurrency(order.shippingFee ?? 30000)}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Giảm giá:</span>
                            <span class="text-success fw-bold">- ${formatCurrency(order.discount || 0)}</span>
                        </div>
                        <div class="d-flex justify-content-between border-top pt-2">
                            <span class="fw-bold fs-6 text-dark">Tổng thanh toán:</span>
                            <span class="fw-bold fs-5 text-danger">${formatCurrency(order.total || 0)}</span>
                        </div>
                    </div>

                    <!-- Khu vực cập nhật trạng thái đơn hàng (Chỉ đi 1 chiều, không nhảy cóc, không quay ngược) -->
                    <div class="p-3 bg-white border rounded">
                        <label class="form-label small fw-bold mb-1">Cập nhật trạng thái đơn hàng:</label>
                        ${(() => {
                            const isLocked = (order.status === 'completed' || order.status === 'cancelled');
                            const allStatuses = [
                                { val: 'pending', label: '1. Chờ xác nhận' },
                                { val: 'confirmed', label: '2. Đã xác nhận' },
                                { val: 'processing', label: '3. Đang chuẩn bị hàng' },
                                { val: 'shipping', label: '4. Đang giao hàng' },
                                { val: 'completed', label: '5. Đã giao thành công' },
                                { val: 'cancelled', label: 'Đã hủy đơn' }
                            ];
                            const optionsHtml = allStatuses.map(st => {
                                const isCurrent = (order.status === st.val);
                                const check = kiemTraChuyenTrangThaiAdmin(order.status, st.val);
                                const isDisabled = (!isCurrent && !check.hopLe);
                                return `<option value="${st.val}" ${isCurrent ? 'selected' : ''} ${isDisabled ? 'disabled' : ''}>${st.label}${isDisabled && !isLocked ? ' (Không hợp lệ)' : ''}</option>`;
                            }).join('');

                            if (isLocked) {
                                const lockText = order.status === 'completed'
                                    ? 'Đơn hàng đã giao thành công — Trạng thái đã được khóa vĩnh viễn.'
                                    : 'Đơn hàng đã hủy — Không thể khôi phục hoặc chuyển sang trạng thái khác.';
                                return `
                                    <div class="d-flex gap-2">
                                        <select class="form-select form-select-sm bg-light" id="adminModalOrderStatus" disabled>
                                            ${optionsHtml}
                                        </select>
                                        <button type="button" class="btn btn-secondary btn-sm fw-bold px-3 text-nowrap" disabled>
                                            <i class="fa-solid fa-lock me-1"></i> Đã khóa
                                        </button>
                                    </div>
                                    <div class="alert alert-secondary py-2 px-2 small mt-2 mb-0">
                                        <i class="fa-solid fa-lock me-1"></i> ${lockText}
                                    </div>
                                `;
                            }

                            return `
                                <div class="d-flex gap-2">
                                    <select class="form-select form-select-sm" id="adminModalOrderStatus">
                                        ${optionsHtml}
                                    </select>
                                    <button type="button" class="btn btn-primary btn-sm fw-bold px-3 text-nowrap" onclick="adminCapNhatTrangThaiDonHang('${jsOrderId}')">
                                        Cập nhật
                                    </button>
                                </div>
                                <div class="form-text small mt-1">
                                    Chỉ được chuyển tuần tự từng bước (1 → 2 → 3 → 4 → 5). Chỉ được hủy khi ở bước 1 hoặc 2.
                                </div>
                            `;
                        })()}
                    </div>
                </div>
            </div>

            <!-- Khối cập nhật thời gian giao hàng & Lịch sử -->
            <div class="col-12">
                ${deliveryUpdateFormHtml}
                ${deliveryHistoryHtml}
            </div>
        </div>
    `;

    // Mở modal Bootstrap an toàn (tránh nhân đôi backdrop khi cập nhật ngay trong modal)
    const modalEl = document.getElementById('adminOrderDetailModal');
    if (modalEl && window.bootstrap) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        if (!modalEl.classList.contains('show')) {
            modal.show();
        }
    }
}

// Admin lưu thay đổi thời gian giao hàng kèm lý do bắt buộc (ADMIN ONLY)
function adminLuuThoiGianGiao(orderId) {
    if (typeof kiemTraQuyenAdmin === 'function' && !kiemTraQuyenAdmin()) {
        alert('Cảnh báo: Bạn không có quyền thay đổi thời gian giao hàng! Chức năng chỉ dành cho Admin.');
        return;
    }

    const orders = getMergedAdminOrders();
    const order = orders.find(o => String(o.id) === String(orderId));
    if (!order) return;

    // Không cho phép chỉnh sửa nếu đơn đã hoàn thành hoặc đã hủy
    if (order.status === 'completed' || order.status === 'cancelled') {
        alert('Đơn hàng đã hoàn thành hoặc đã hủy, không thể thay đổi thời gian giao!');
        return;
    }

    const dateInput = document.getElementById('adminNewDeliveryDate');
    const timeInput = document.getElementById('adminNewDeliveryTime');
    const reasonInput = document.getElementById('adminDeliveryReason');

    if (!dateInput || !timeInput || !reasonInput) return;

    const rawDate = dateInput.value.trim();
    const newTime = timeInput.value.trim();
    const reason = reasonInput.value.trim();

    if (!rawDate) {
        alert('Vui lòng chọn Ngày giao mới!');
        dateInput.focus();
        return;
    }

    if (!newTime) {
        alert('Vui lòng nhập Khung giờ giao mới!');
        timeInput.focus();
        return;
    }

    if (!reason) {
        alert('Vui lòng nhập Lý do thay đổi thời gian giao hàng (bắt buộc)!');
        reasonInput.focus();
        return;
    }

    const newDateVN = chuyenSangDMY(rawDate);
    const oldDateVN = order.estimatedDeliveryDate || 'Chưa thiết lập';
    const oldTimeVN = order.estimatedDeliveryTime || 'Chưa thiết lập';

    // Khởi tạo mảng deliveryHistory nếu chưa có
    if (!order.deliveryHistory || !Array.isArray(order.deliveryHistory)) {
        order.deliveryHistory = [];
    }

    const now = new Date();
    const changedAtText = now.toLocaleDateString('vi-VN') + ' ' + now.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });

    // Ghi lại lịch sử thay đổi
    order.deliveryHistory.push({
        oldDate: oldDateVN,
        oldTime: oldTimeVN,
        newDate: newDateVN,
        newTime: newTime,
        reason: reason,
        changedAt: changedAtText
    });

    // Cập nhật thông tin giao mới vào đơn hàng
    order.estimatedDeliveryDate = newDateVN;
    order.estimatedDeliveryTime = newTime;

    saveAdminOrderUpdate(order);

    showToast(`Đã cập nhật thời gian giao hàng cho đơn #${order.id} thành "${newDateVN} (${newTime})"!`, 'success');

    // Render lại Modal và Bảng quản lý
    openAdminOrderDetailModal(order.id);
    renderAdminOrdersData();
}

// Kiểm tra quy tắc chuyển trạng thái đơn hàng 1 chiều (không nhảy cóc, không quay ngược)
function kiemTraChuyenTrangThaiAdmin(trangThaiCu, trangThaiMoi) {
    const tenTrangThai = {
        pending: 'Chờ xác nhận',
        confirmed: 'Đã xác nhận',
        processing: 'Đang chuẩn bị hàng',
        shipping: 'Đang giao hàng',
        completed: 'Đã giao thành công',
        cancelled: 'Đã hủy'
    };

    if (!tenTrangThai[trangThaiCu] || !tenTrangThai[trangThaiMoi]) {
        return { hopLe: false, thongBao: 'Trạng thái đơn hàng không hợp lệ!' };
    }

    if (trangThaiCu === trangThaiMoi) {
        return { hopLe: false, thongBao: `Đơn hàng hiện đã ở trạng thái "${tenTrangThai[trangThaiCu]}".` };
    }

    if (trangThaiCu === 'completed') {
        return { hopLe: false, thongBao: 'Đơn hàng đã giao thành công, trạng thái đã được khóa vĩnh viễn!' };
    }

    if (trangThaiCu === 'cancelled') {
        return { hopLe: false, thongBao: 'Đơn hàng đã hủy, không được phép khôi phục hoặc chuyển sang trạng thái khác!' };
    }

    // Chỉ được chuyển sang bước kế tiếp; chỉ được hủy khi ở pending hoặc confirmed
    const cacBuocChoPhep = {
        pending: ['confirmed', 'cancelled'],
        confirmed: ['processing', 'cancelled'],
        processing: ['shipping'],
        shipping: ['completed']
    };

    const danhSachHopLe = cacBuocChoPhep[trangThaiCu] || [];
    if (!danhSachHopLe.includes(trangThaiMoi)) {
        if (trangThaiMoi === 'cancelled') {
            return { hopLe: false, thongBao: 'Chỉ được phép hủy đơn hàng khi đang ở trạng thái "Chờ xác nhận" hoặc "Đã xác nhận"!' };
        }
        const thuTu = { pending: 1, confirmed: 2, processing: 3, shipping: 4, completed: 5 };
        if (thuTu[trangThaiMoi] && thuTu[trangThaiCu] && thuTu[trangThaiMoi] < thuTu[trangThaiCu]) {
            return { hopLe: false, thongBao: `Không được phép quay ngược từ "${tenTrangThai[trangThaiCu]}" về "${tenTrangThai[trangThaiMoi]}"!` };
        }
        return { hopLe: false, thongBao: `Không được nhảy cóc trạng thái! Từ "${tenTrangThai[trangThaiCu]}" chỉ có thể chuyển sang bước kế tiếp hợp lệ.` };
    }

    return { hopLe: true, thongBao: 'Hợp lệ' };
}

// Admin cập nhật trạng thái đơn hàng (ADMIN ONLY - Kiểm tra cả Front-End & PHP Back-End)
function adminCapNhatTrangThaiDonHang(orderId) {
    if (typeof kiemTraQuyenAdmin === 'function' && !kiemTraQuyenAdmin()) {
        alert('Cảnh báo: Bạn không có quyền cập nhật trạng thái đơn hàng! Chức năng chỉ dành cho Admin.');
        return;
    }

    const orders = getMergedAdminOrders();
    const order = orders.find(o => String(o.id) === String(orderId));
    if (!order) return;

    const selectEl = document.getElementById('adminModalOrderStatus');
    if (!selectEl) return;

    const oldStatus = order.status || 'pending';
    const newStatus = selectEl.value;

    // 1. Kiểm tra điều kiện chuyển trạng thái phía Front-End
    const kiemTra = kiemTraChuyenTrangThaiAdmin(oldStatus, newStatus);
    if (!kiemTra.hopLe) {
        alert(kiemTra.thongBao);
        return;
    }

    // Nếu chuyển sang Đã hủy, hỏi xác nhận và cho phép nhập lý do hủy
    let lyDoHuy = '';
    if (newStatus === 'cancelled') {
        if (!confirm(`Bạn có chắc chắn muốn hủy đơn hàng #${order.id}?`)) {
            return;
        }
        lyDoHuy = prompt('Nhập lý do hủy đơn hàng (nếu có):', 'Admin hủy đơn theo yêu cầu') || 'Admin hủy đơn';
    }

    const statusMap = {
        pending: 'Chờ xác nhận',
        confirmed: 'Đã xác nhận',
        processing: 'Đang chuẩn bị hàng',
        shipping: 'Đang giao hàng',
        completed: 'Đã giao thành công',
        cancelled: 'Đã hủy'
    };

    const luuTrangThaiSauKhiXacThuc = () => {
        const now = new Date();
        const timeText = now.toLocaleDateString('vi-VN') + ' ' + now.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });

        order.status = newStatus;
        order.statusText = statusMap[newStatus] || newStatus;
        order.statusUpdatedAt = timeText;

        if (newStatus === 'completed' && !order.actualDeliveryTime) {
            order.actualDeliveryTime = timeText;
        }

        if (newStatus === 'cancelled') {
            order.cancelReason = lyDoHuy;
            order.cancelledAt = timeText;
            if (typeof restoreOrderStock === 'function') restoreOrderStock(order);
        }

        saveAdminOrderUpdate(order);
        showToast(`Đã cập nhật trạng thái đơn hàng #${order.id} sang "${order.statusText}"!`, 'success');

        openAdminOrderDetailModal(order.id);
        renderAdminOrdersData();
        renderAdminProductTable();
        if (typeof fetchAdminRevenueStats === 'function') fetchAdminRevenueStats();
    };

    // 2. Gửi yêu cầu lên PHP Back-End để kiểm tra bảo mật phía máy chủ
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    fetch('index.php?action=update-order-status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            orderId: String(order.id),
            currentStatus: oldStatus,
            newStatus: newStatus,
            _csrf: csrfToken
        })
    })
    .then(res => res.json().then(data => ({ ok: res.ok, data })))
    .then(result => {
        if (!result.ok || !result.data.success) {
            alert(result.data.message || 'Chuyển trạng thái không hợp lệ!');
            return;
        }
        luuTrangThaiSauKhiXacThuc();
    })
    .catch(() => {
        // Trường hợp chạy ngoại tuyến không có máy chủ PHP, vẫn đã được kiểm tra chặt ở bước 1
        luuTrangThaiSauKhiXacThuc();
    });
}

// Nút bấm nhanh trên bảng: chuyển đơn hàng sang đúng trạng thái kế tiếp (1 chiều)
function adminChuyenTrangThaiTiepTheo(orderId) {
    if (typeof kiemTraQuyenAdmin === 'function' && !kiemTraQuyenAdmin()) {
        alert('Cảnh báo: Bạn không có quyền cập nhật trạng thái đơn hàng! Chức năng chỉ dành cho Admin.');
        return;
    }

    const orders = getMergedAdminOrders();
    const order = orders.find(o => String(o.id) === String(orderId));
    if (!order) return;

    const oldStatus = order.status || 'pending';
    const nextMap = {
        pending: 'confirmed',
        confirmed: 'processing',
        processing: 'shipping',
        shipping: 'completed'
    };

    const nextStatus = nextMap[oldStatus];
    if (!nextStatus) {
        alert('Đơn hàng đã hoàn tất hoặc đã hủy, không thể cập nhật tiếp!');
        return;
    }

    // Kiểm tra điều kiện chuyển trạng thái phía Front-End
    const kiemTra = kiemTraChuyenTrangThaiAdmin(oldStatus, nextStatus);
    if (!kiemTra.hopLe) {
        alert(kiemTra.thongBao);
        return;
    }

    const statusMap = {
        pending: 'Chờ xác nhận',
        confirmed: 'Đã xác nhận',
        processing: 'Đang chuẩn bị hàng',
        shipping: 'Đang giao hàng',
        completed: 'Đã giao thành công',
        cancelled: 'Đã hủy'
    };

    if (!confirm(`Xác nhận chuyển đơn #${order.id} sang trạng thái "${statusMap[nextStatus]}"?`)) {
        return;
    }

    const luuTrangThaiTiepTheo = () => {
        const now = new Date();
        const timeText = now.toLocaleDateString('vi-VN') + ' ' + now.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });

        order.status = nextStatus;
        order.statusText = statusMap[nextStatus];
        order.statusUpdatedAt = timeText;

        if (nextStatus === 'completed' && !order.actualDeliveryTime) {
            order.actualDeliveryTime = timeText;
        }

        saveAdminOrderUpdate(order);
        showToast(`Đã cập nhật đơn #${order.id} sang "${order.statusText}"!`, 'success');
        renderAdminOrdersData();
        if (typeof fetchAdminRevenueStats === 'function') fetchAdminRevenueStats();
    };

    // Gửi POST lên PHP Back-End để kiểm tra điều kiện phía máy chủ
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    fetch('index.php?action=update-order-status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            orderId: String(order.id),
            currentStatus: oldStatus,
            newStatus: nextStatus,
            _csrf: csrfToken
        })
    })
    .then(res => res.json().then(data => ({ ok: res.ok, data })))
    .then(result => {
        if (!result.ok || !result.data.success) {
            alert(result.data.message || 'Chuyển trạng thái không hợp lệ!');
            return;
        }
        luuTrangThaiTiepTheo();
    })
    .catch(() => {
        luuTrangThaiTiepTheo();
    });
}

// Render khách hàng (escape toàn bộ dữ liệu chống Stored XSS)
function renderAdminCustomersData() {
    const tableBody = document.getElementById('adminCustomersTableBody');
    if (!tableBody) return;

    const dbCustomers = Array.isArray(window.ADMIN_CUSTOMERS) ? window.ADMIN_CUSTOMERS : [];
    const registeredUsers = dbCustomers.length
        ? dbCustomers
        : (typeof getRegisteredUsers === 'function' ? getRegisteredUsers() : []);

    const defaultCustomers = [
        { fullName: "Nguyễn Văn An", username: "nguyenvana", email: "nguyenvana@gmail.com", phone: "0988123456", createdAt: "2026-11-10T08:30:00Z" },
        { fullName: "Trần Thị Bích", username: "tranbich", email: "tranbich@gmail.com", phone: "0912345678", createdAt: "2026-11-12T10:15:00Z" },
        { fullName: "Lê Hoàng Nam", username: "hoangnam", email: "hoangnam@gmail.com", phone: "0977889900", createdAt: "2026-11-14T14:45:00Z" }
    ];

    const allCustomers = [...registeredUsers, ...defaultCustomers];

    const kpiCustomer = document.getElementById('kpiCustomerCount');
    if (kpiCustomer) kpiCustomer.innerText = allCustomers.length;

    tableBody.innerHTML = allCustomers.map(c => {
        const rawDate = String(c.createdAt || '').replace(' ', 'T');
        const dateObj = rawDate ? new Date(rawDate) : new Date();
        const dateLabel = isNaN(dateObj.getTime()) ? String(c.createdAt || '') : dateObj.toLocaleDateString('vi-VN');
        return `
            <tr>
                <td class="fw-bold">${adminEsc(c.fullName)}</td>
                <td><code>${adminEsc(c.username)}</code></td>
                <td>${adminEsc(c.email)}</td>
                <td>${adminEsc(c.phone)}</td>
                <td class="small text-muted">${adminEsc(dateLabel)}</td>
                <td><span class="badge bg-info text-dark">Khách hàng</span></td>
                <td><span class="badge bg-success">Hoạt động</span></td>
            </tr>
        `;
    }).join('');
}

// =========================================================
// TAB 3: QUẢN LÝ DANH MỤC (ĐỘNG THEO PRODUCTS + LƯU LOCALSTORAGE)
// =========================================================
const DEFAULT_ADMIN_CATEGORIES = [
    { key: 'phone', name: 'Điện thoại di động', icon: 'fa-mobile-screen-button', active: true },
    { key: 'laptop', name: 'Máy tính Laptop', icon: 'fa-laptop', active: true },
    { key: 'tablet', name: 'Máy tính bảng (iPad)', icon: 'fa-tablet-screen-button', active: true },
    { key: 'accessory', name: 'Phụ kiện & Âm thanh', icon: 'fa-headphones', active: true }
];

function getAdminCategories() {
    try {
        const raw = localStorage.getItem('techstore_categories');
        if (raw) {
            const parsed = JSON.parse(raw);
            if (Array.isArray(parsed) && parsed.length > 0) return parsed;
        }
    } catch (e) {}
    localStorage.setItem('techstore_categories', JSON.stringify(DEFAULT_ADMIN_CATEGORIES));
    return DEFAULT_ADMIN_CATEGORIES.map(c => ({ ...c }));
}

function renderAdminCategoriesData() {
    const tbody = document.getElementById('adminCategoriesTableBody');
    if (!tbody) return;
    const cats = getAdminCategories();
    const list = Array.isArray(PRODUCTS) ? PRODUCTS : [];
    tbody.innerHTML = cats.map((c, idx) => {
        const count = list.filter(p => p.category === c.key).length;
        return `
            <tr>
                <td><code>${adminEsc(c.key)}</code></td>
                <td class="fw-bold">${adminEsc(c.name)}</td>
                <td><i class="fa-solid ${adminEsc(c.icon || 'fa-shapes')} text-primary fs-5"></i></td>
                <td><span class="badge bg-light text-dark border fw-bold">${count} sản phẩm</span></td>
                <td><span class="badge ${c.active !== false ? 'bg-success' : 'bg-secondary'}">${c.active !== false ? 'Đang hoạt động' : 'Tạm ẩn'}</span></td>
                <td class="text-end text-nowrap">
                    <button class="btn btn-outline-primary btn-sm me-1" onclick="adminEditCategory(${idx})" title="Sửa tên danh mục"><i class="fa-solid fa-pen-to-square"></i></button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="adminToggleCategory(${idx})" title="Bật/tắt trạng thái"><i class="fa-solid fa-power-off"></i></button>
                </td>
            </tr>
        `;
    }).join('');
}

function adminAddCategory() {
    const key = (prompt('Nhập mã danh mục (chữ thường không dấu, vd: smartwatch):') || '').trim().toLowerCase().replace(/[^a-z0-9_-]/g, '');
    if (!key) return;
    const name = (prompt('Nhập tên hiển thị danh mục (vd: Đồng hồ thông minh):') || '').trim();
    if (!name) return;
    const cats = getAdminCategories();
    if (cats.some(c => c.key === key)) {
        alert('Mã danh mục này đã tồn tại!');
        return;
    }
    cats.push({ key, name, icon: 'fa-microchip', active: true });
    localStorage.setItem('techstore_categories', JSON.stringify(cats));
    renderAdminCategoriesData();
    showToast(`Đã thêm danh mục "${name}" thành công!`, 'success');
}

function adminEditCategory(idx) {
    const cats = getAdminCategories();
    if (!cats[idx]) return;
    const newName = (prompt('Cập nhật tên danh mục:', cats[idx].name) || '').trim();
    if (!newName) return;
    cats[idx].name = newName;
    localStorage.setItem('techstore_categories', JSON.stringify(cats));
    renderAdminCategoriesData();
    showToast(`Đã cập nhật danh mục thành "${newName}"!`, 'success');
}

function adminToggleCategory(idx) {
    const cats = getAdminCategories();
    if (!cats[idx]) return;
    cats[idx].active = cats[idx].active === false ? true : false;
    localStorage.setItem('techstore_categories', JSON.stringify(cats));
    renderAdminCategoriesData();
    showToast('Đã cập nhật trạng thái danh mục!', 'info');
}

// =========================================================
// TAB 7: QUẢN LÝ MÃ KHUYẾN MÃI (100% DỮ LIỆU THỰC TỪ MYSQL)
// =========================================================
let ADMIN_COUPONS_CACHE = [];

function getAdminCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

async function renderAdminCouponsData() {
    const tbody = document.getElementById('adminCouponsTableBody');
    if (!tbody) return;

    try {
        const res = await fetch('index.php?action=admin-coupons', {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            cache: 'no-store'
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Không thể tải danh sách mã khuyến mãi.');
        }

        ADMIN_COUPONS_CACHE = Array.isArray(data.coupons) ? data.coupons : [];

        if (ADMIN_COUPONS_CACHE.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Chưa có mã khuyến mãi nào trong cơ sở dữ liệu. Nhấn <b>Tạo Mã Khuyến Mãi Mới</b> để bắt đầu!</td></tr>';
            return;
        }

        const stateBadgeMap = {
            active: 'bg-success',
            inactive: 'bg-secondary',
            scheduled: 'bg-info text-dark',
            expired: 'bg-danger',
            exhausted: 'bg-warning text-dark'
        };

        tbody.innerHTML = ADMIN_COUPONS_CACHE.map(c => {
            const discountBadge = c.discountType === 'percent'
                ? `<span class="badge bg-danger">Giảm ${Number(c.discountValue)}%</span>${c.maxDiscount ? `<div class="text-muted" style="font-size:0.72rem;">Tối đa ${formatCurrency(c.maxDiscount)}</div>` : ''}`
                : `<span class="badge bg-danger">Giảm ${formatCurrency(c.discountValue)}</span>`;

            const usageText = c.maxUses !== null
                ? `<b>${Number(c.usedCount)}</b> / ${Number(c.maxUses)}`
                : `<b>${Number(c.usedCount)}</b> / Không giới hạn`;

            const badgeClass = stateBadgeMap[c.effectiveState] || 'bg-secondary';

            return `
                <tr>
                    <td><code class="fw-bold fs-6 text-primary">${adminEsc(c.code)}</code></td>
                    <td class="small">${adminEsc(c.description)}</td>
                    <td>${discountBadge}</td>
                    <td class="small text-nowrap">${formatCurrency(c.minOrderAmount || 0)}</td>
                    <td class="small text-nowrap">${usageText}</td>
                    <td class="small text-muted text-nowrap">
                        <div>Từ: ${adminEsc(c.startDateLabel)}</div>
                        <div>Đến: ${adminEsc(c.endDateLabel)}</div>
                    </td>
                    <td><span class="badge ${badgeClass}">${adminEsc(c.effectiveLabel)}</span></td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-outline-primary btn-sm me-1" onclick="openCouponFormModal(${Number(c.id)})" title="Chỉnh sửa mã"><i class="fa-solid fa-pen-to-square"></i></button>
                        <button class="btn ${c.isActive ? 'btn-outline-warning' : 'btn-outline-success'} btn-sm me-1" onclick="adminToggleCoupon(${Number(c.id)})" title="${c.isActive ? 'Tắt mã khuyến mãi' : 'Bật hoạt động mã'}"><i class="fa-solid fa-power-off"></i></button>
                        <button class="btn btn-outline-danger btn-sm" onclick="adminDeleteCoupon(${Number(c.id)})" title="Xóa mã"><i class="fa-regular fa-trash-can"></i></button>
                    </td>
                </tr>
            `;
        }).join('');
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">${adminEsc(err.message || 'Lỗi tải dữ liệu mã khuyến mãi!')}</td></tr>`;
    }
}

function formatDateTimeLocalInput(dateObj) {
    const pad = n => String(n).padStart(2, '0');
    return `${dateObj.getFullYear()}-${pad(dateObj.getMonth() + 1)}-${pad(dateObj.getDate())}T${pad(dateObj.getHours())}:${pad(dateObj.getMinutes())}`;
}

function toggleCouponTypeFields() {
    const type = document.getElementById('couponTypeSelect')?.value || 'fixed';
    const valLabel = document.getElementById('couponValueLabel');
    const valInput = document.getElementById('couponValueInput');
    const maxWrap = document.getElementById('couponMaxDiscountWrap');

    if (type === 'percent') {
        if (valLabel) valLabel.innerHTML = 'Phần trăm giảm (%) <span class="text-danger">*</span>';
        if (valInput) { valInput.max = '100'; valInput.placeholder = 'VD: 10 (từ 1 đến 100)'; }
        if (maxWrap) maxWrap.classList.remove('d-none');
    } else {
        if (valLabel) valLabel.innerHTML = 'Giá trị giảm (VNĐ) <span class="text-danger">*</span>';
        if (valInput) { valInput.removeAttribute('max'); valInput.placeholder = 'VD: 500000'; }
        if (maxWrap) maxWrap.classList.add('d-none');
    }
}

function openCouponFormModal(couponId = 0) {
    const alertBox = document.getElementById('couponFormAlert');
    if (alertBox) { alertBox.classList.add('d-none'); alertBox.innerText = ''; }

    const titleEl = document.getElementById('couponFormModalLabel');
    const existing = couponId ? ADMIN_COUPONS_CACHE.find(c => Number(c.id) === Number(couponId)) : null;

    if (existing) {
        if (titleEl) titleEl.innerHTML = `<i class="fa-solid fa-pen-to-square me-2"></i> Chỉnh Sửa Mã: ${adminEsc(existing.code)}`;
        document.getElementById('couponEditId').value = String(existing.id);
        document.getElementById('couponCodeInput').value = existing.code;
        document.getElementById('couponDescInput').value = existing.description || '';
        document.getElementById('couponTypeSelect').value = existing.discountType || 'fixed';
        document.getElementById('couponValueInput').value = existing.discountValue || '';
        document.getElementById('couponMaxDiscountInput').value = existing.maxDiscount !== null ? existing.maxDiscount : '';
        document.getElementById('couponMinOrderInput').value = existing.minOrderAmount || 0;
        document.getElementById('couponMaxUsesInput').value = existing.maxUses !== null ? existing.maxUses : '';
        document.getElementById('couponStartDateInput').value = existing.startDateInput || '';
        document.getElementById('couponEndDateInput').value = existing.endDateInput || '';
        document.getElementById('couponActiveSelect').value = existing.isActive ? '1' : '0';
    } else {
        if (titleEl) titleEl.innerHTML = `<i class="fa-solid fa-ticket me-2"></i> Tạo Mã Khuyến Mãi Mới`;
        const now = new Date();
        const startDefault = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 0, 0);
        const endDefault = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 30, 23, 59);

        document.getElementById('couponEditId').value = '0';
        document.getElementById('couponCodeInput').value = '';
        document.getElementById('couponDescInput').value = '';
        document.getElementById('couponTypeSelect').value = 'fixed';
        document.getElementById('couponValueInput').value = '';
        document.getElementById('couponMaxDiscountInput').value = '';
        document.getElementById('couponMinOrderInput').value = '0';
        document.getElementById('couponMaxUsesInput').value = '';
        document.getElementById('couponStartDateInput').value = formatDateTimeLocalInput(startDefault);
        document.getElementById('couponEndDateInput').value = formatDateTimeLocalInput(endDefault);
        document.getElementById('couponActiveSelect').value = '1';
    }

    toggleCouponTypeFields();
    const modalEl = document.getElementById('couponFormModal');
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

async function submitAdminCouponForm(event) {
    if (event) event.preventDefault();
    const alertBox = document.getElementById('couponFormAlert');
    const saveBtn = document.getElementById('btnSaveCoupon');
    if (alertBox) { alertBox.classList.add('d-none'); alertBox.innerText = ''; }

    const payload = {
        _csrf: getAdminCsrfToken(),
        id: parseInt(document.getElementById('couponEditId').value || '0', 10),
        code: (document.getElementById('couponCodeInput').value || '').trim().toUpperCase(),
        description: (document.getElementById('couponDescInput').value || '').trim(),
        discountType: document.getElementById('couponTypeSelect').value,
        discountValue: document.getElementById('couponValueInput').value,
        maxDiscount: document.getElementById('couponMaxDiscountInput').value,
        minOrderAmount: document.getElementById('couponMinOrderInput').value || '0',
        maxUses: document.getElementById('couponMaxUsesInput').value,
        startDate: document.getElementById('couponStartDateInput').value,
        endDate: document.getElementById('couponEndDateInput').value,
        isActive: parseInt(document.getElementById('couponActiveSelect').value || '1', 10)
    };

    if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Đang lưu...';
    }

    try {
        const res = await fetch('index.php?action=admin-coupon-save', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Không thể lưu mã khuyến mãi!');
        }

        const modalEl = document.getElementById('couponFormModal');
        if (modalEl && window.bootstrap) {
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
        }

        showToast(data.message || 'Lưu mã khuyến mãi thành công!', 'success');
        await renderAdminCouponsData();
    } catch (err) {
        if (alertBox) {
            alertBox.innerText = err.message || 'Có lỗi xảy ra khi lưu mã khuyến mãi.';
            alertBox.classList.remove('d-none');
        }
    } finally {
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="fa-solid fa-floppy-disk me-1"></i> Lưu Mã Khuyến Mãi';
        }
    }
}

async function adminToggleCoupon(couponId) {
    try {
        const res = await fetch('index.php?action=admin-coupon-toggle', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ _csrf: getAdminCsrfToken(), id: couponId })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            alert(data.message || 'Không thể đổi trạng thái mã khuyến mãi!');
            return;
        }
        showToast(data.message || 'Đã cập nhật trạng thái mã khuyến mãi!', 'info');
        await renderAdminCouponsData();
    } catch (err) {
        alert('Lỗi kết nối máy chủ!');
    }
}

async function adminDeleteCoupon(couponId) {
    const existing = ADMIN_COUPONS_CACHE.find(c => Number(c.id) === Number(couponId));
    const label = existing ? existing.code : ('#' + couponId);
    if (!confirm(`Bạn có chắc chắn muốn xóa mã khuyến mãi "${label}"? (Lịch sử các đơn hàng cũ đã dùng mã này vẫn được giữ nguyên an toàn)`)) {
        return;
    }

    try {
        const res = await fetch('index.php?action=admin-coupon-delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ _csrf: getAdminCsrfToken(), id: couponId })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            alert(data.message || 'Không thể xóa mã khuyến mãi!');
            return;
        }
        showToast(data.message || 'Đã xóa mã khuyến mãi!', 'info');
        await renderAdminCouponsData();
    } catch (err) {
        alert('Lỗi kết nối máy chủ!');
    }
}

// =========================================================
// TAB 8: QUẢN LÝ BÌNH LUẬN & ĐÁNH GIÁ (ĐỒNG BỘ STOREFRONT)
// =========================================================
function renderAdminCommentsData() {
    const tbody = document.getElementById('adminCommentsTableBody');
    if (!tbody || typeof getStoredComments !== 'function') return;
    const comments = getStoredComments();
    if (comments.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Chưa có bình luận nào.</td></tr>';
        return;
    }
    tbody.innerHTML = comments.map((cm, idx) => {
        const rating = Math.min(5, Math.max(1, Number(cm.rating) || 5));
        const stars = '<i class="fa-solid fa-star"></i>'.repeat(rating);
        const isHidden = cm.status === 'hidden';
        return `
            <tr>
                <td class="fw-bold">${adminEsc(cm.author)}</td>
                <td>${adminEsc(cm.productName)}</td>
                <td><span class="text-warning">${stars}</span></td>
                <td class="small">${adminEsc(cm.content)}</td>
                <td class="small text-muted">${adminEsc(cm.createdAt || '')}</td>
                <td><span class="badge ${isHidden ? 'bg-secondary' : 'bg-success'}">${isHidden ? 'Đã ẩn' : 'Đã duyệt'}</span></td>
                <td class="text-end text-nowrap">
                    <button class="btn btn-outline-warning btn-sm me-1" onclick="adminToggleComment(${idx})" title="${isHidden ? 'Hiện lại bình luận' : 'Ẩn bình luận'}">
                        <i class="fa-solid ${isHidden ? 'fa-eye' : 'fa-eye-slash'}"></i>
                    </button>
                    <button class="btn btn-outline-danger btn-sm" onclick="adminDeleteComment(${idx})" title="Xóa bình luận">
                        <i class="fa-regular fa-trash-can"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

function adminToggleComment(idx) {
    const comments = getStoredComments();
    if (!comments[idx]) return;
    comments[idx].status = comments[idx].status === 'hidden' ? 'approved' : 'hidden';
    saveStoredComments(comments);
    renderAdminCommentsData();
    showToast(comments[idx].status === 'hidden' ? 'Đã ẩn bình luận!' : 'Đã duyệt hiển thị bình luận!', 'info');
}

function adminDeleteComment(idx) {
    const comments = getStoredComments();
    if (!comments[idx]) return;
    if (!confirm('Bạn có chắc muốn xóa bình luận này?')) return;
    comments.splice(idx, 1);
    saveStoredComments(comments);
    renderAdminCommentsData();
    showToast('Đã xóa bình luận!', 'info');
}

// =========================================================
// TAB 10: CÀI ĐẶT HỆ THỐNG (LƯU & NẠP TỪ LOCALSTORAGE)
// =========================================================
function loadAdminSystemSettings() {
    try {
        const raw = localStorage.getItem('techstore_settings');
        if (!raw) return;
        const s = JSON.parse(raw);
        if (s.storeName && document.getElementById('settingStoreName')) document.getElementById('settingStoreName').value = s.storeName;
        if (s.hotline && document.getElementById('settingHotline')) document.getElementById('settingHotline').value = s.hotline;
        if (s.email && document.getElementById('settingEmail')) document.getElementById('settingEmail').value = s.email;
        if (s.address && document.getElementById('settingAddress')) document.getElementById('settingAddress').value = s.address;
    } catch (e) {}
}

function saveAdminSystemSettings(event) {
    if (event) event.preventDefault();
    const settings = {
        storeName: (document.getElementById('settingStoreName')?.value || '').trim(),
        hotline: (document.getElementById('settingHotline')?.value || '').trim(),
        email: (document.getElementById('settingEmail')?.value || '').trim(),
        address: (document.getElementById('settingAddress')?.value || '').trim()
    };
    localStorage.setItem('techstore_settings', JSON.stringify(settings));
    showToast('Đã lưu cấu hình hệ thống thành công!', 'success');
}

// =========================================================
// BIỂU ĐỒ THỐNG KÊ DOANH THU THỰC TẾ TỪ MYSQL (GMT+7)
// =========================================================
function formatCompactRevenue(amount) {
    const val = Number(amount) || 0;
    if (val === 0) return '0đ';
    if (val >= 1000000000) return (val / 1000000000).toFixed(2).replace(/\.00$/, '') + 'tỷ';
    if (val >= 1000000) return (val / 1000000).toFixed(1).replace(/\.0$/, '') + 'tr';
    if (val >= 1000) return Math.round(val / 1000) + 'k';
    return val + 'đ';
}

function getTodayYMDVN() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function getOffsetYMDVN(daysDelta) {
    const d = new Date();
    d.setDate(d.getDate() + daysDelta);
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}

function onRevenueModeChange() {
    const mode = document.getElementById('revFilterMode')?.value || 'range';
    const show = (id, visible) => {
        const el = document.getElementById(id);
        if (el) el.classList.toggle('d-none', !visible);
    };

    show('revWrapDay', mode === 'day');
    show('revWrapRangeStart', mode === 'range');
    show('revWrapRangeEnd', mode === 'range');
    show('revWrapMonth', mode === 'month');
    show('revWrapYear', mode === 'month' || mode === 'year');

    fetchAdminRevenueStats();
}

function applyRevenuePreset(preset) {
    const modeEl = document.getElementById('revFilterMode');
    const singleEl = document.getElementById('revSingleDate');
    const startEl = document.getElementById('revStartDate');
    const endEl = document.getElementById('revEndDate');
    const monthEl = document.getElementById('revMonthSelect');
    const yearEl = document.getElementById('revYearSelect');
    const now = new Date();

    if (preset === 'today') {
        if (modeEl) modeEl.value = 'day';
        if (singleEl) singleEl.value = getTodayYMDVN();
    } else if (preset === '7days') {
        if (modeEl) modeEl.value = 'range';
        if (startEl) startEl.value = getOffsetYMDVN(-6);
        if (endEl) endEl.value = getTodayYMDVN();
    } else if (preset === 'thisMonth') {
        if (modeEl) modeEl.value = 'month';
        if (monthEl) monthEl.value = String(now.getMonth() + 1);
        if (yearEl) yearEl.value = String(now.getFullYear());
    } else if (preset === 'thisYear') {
        if (modeEl) modeEl.value = 'year';
        if (yearEl) yearEl.value = String(now.getFullYear());
    }
    onRevenueModeChange();
}

async function fetchAdminRevenueStats() {
    const mode = document.getElementById('revFilterMode')?.value || 'range';
    const dateVal = document.getElementById('revSingleDate')?.value || '';
    const startVal = document.getElementById('revStartDate')?.value || '';
    const endVal = document.getElementById('revEndDate')?.value || '';
    const monthVal = document.getElementById('revMonthSelect')?.value || String(new Date().getMonth() + 1);
    const yearVal = document.getElementById('revYearSelect')?.value || String(new Date().getFullYear());
    const statusScope = document.getElementById('revStatusScope')?.value || 'valid';
    const errEl = document.getElementById('revenueFilterError');

    if (errEl) {
        errEl.classList.add('d-none');
        errEl.innerText = '';
    }

    if (mode === 'range' && startVal && endVal && startVal > endVal) {
        if (errEl) {
            errEl.innerText = 'Ngày bắt đầu không được lớn hơn ngày kết thúc!';
            errEl.classList.remove('d-none');
        }
        return;
    }

    const params = new URLSearchParams({
        action: 'admin-revenue-stats',
        mode,
        status_scope: statusScope
    });
    if (mode === 'day') {
        params.set('date', dateVal);
    } else if (mode === 'range') {
        params.set('start_date', startVal);
        params.set('end_date', endVal);
    } else if (mode === 'month') {
        params.set('month', monthVal);
        params.set('year', yearVal);
    } else if (mode === 'year') {
        params.set('year', yearVal);
    }

    try {
        const res = await fetch('index.php?' + params.toString(), {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            cache: 'no-store'
        });
        const payload = await res.json();
        if (!res.ok || !payload.success) {
            throw new Error(payload.message || 'Không thể tải thống kê doanh thu.');
        }
        renderAdminRevenueDashboard(payload.data);
    } catch (err) {
        if (errEl) {
            errEl.innerText = err.message || 'Lỗi kết nối máy chủ khi tải dữ liệu doanh thu.';
            errEl.classList.remove('d-none');
        }
    }
}

function renderAdminRevenueDashboard(data) {
    if (!data) return;
    const summary = data.summary || {};
    const series = Array.isArray(data.series) ? data.series : [];

    // 1. Đồng bộ danh sách năm khả dụng từ MySQL
    const yearSelect = document.getElementById('revYearSelect');
    if (yearSelect && Array.isArray(data.availableYears) && data.availableYears.length > 0) {
        const prevVal = yearSelect.value;
        yearSelect.innerHTML = data.availableYears.map(y => `<option value="${Number(y)}">${Number(y)}</option>`).join('');
        if (data.availableYears.map(String).includes(String(prevVal))) {
            yearSelect.value = prevVal;
        }
    }

    // 2. Cập nhật chỉ số tổng hợp của kỳ lọc & thẻ KPI Dashboard (100% từ MySQL)
    const revTotal = Number(summary.totalRevenue) || 0;
    const ordTotal = Number(summary.totalOrders) || 0;
    const prodTotal = Number(summary.totalProductsSold) || 0;

    const setTxt = (id, text) => {
        const el = document.getElementById(id);
        if (el) el.innerText = text;
    };

    setTxt('revenueChartSubtitle', `${data.periodLabel || ''} • Nguồn: MySQL (${data.timezone || 'GMT+7'})`);
    setTxt('revPeriodBadge', data.periodLabel || '');
    setTxt('revSeriesCountBadge', `${series.length} mốc thời gian`);
    setTxt('revSummaryRevenue', formatCurrency(revTotal));
    setTxt('revSummaryOrders', `${ordTotal} đơn`);
    setTxt('revSummaryProducts', `${prodTotal} sản phẩm`);

    // Cập nhật thẻ KPI trên cùng theo đúng dữ liệu doanh thu thực tế của kỳ đang xem
    setTxt('kpiRevenueTotal', formatCurrency(revTotal));
    setTxt('kpiOrderCount', `${ordTotal} Đơn`);

    // 3. Vẽ biểu đồ cột chính xác theo từng ngày / tháng
    const barsEl = document.getElementById('revenueChartBars');
    if (barsEl) {
        const maxRev = series.reduce((m, item) => Math.max(m, Number(item.revenue) || 0), 0);
        if (series.length === 0) {
            barsEl.innerHTML = '<div class="text-center text-muted small w-100 py-5">Không có mốc thời gian để hiển thị.</div>';
        } else {
            barsEl.innerHTML = series.map(point => {
                const rev = Number(point.revenue) || 0;
                const ord = Number(point.orders) || 0;
                const qty = Number(point.productsSold) || 0;
                const heightPct = (maxRev > 0 && rev > 0) ? Math.max(8, Math.round((rev / maxRev) * 100)) : 0;
                const isZero = rev === 0;
                const tooltipText = `${point.fullLabel}: ${formatCurrency(rev)} (${ord} đơn, ${qty} SP)`;
                return `
                    <div class="chart-bar-item revenue-bar-col" title="${adminEsc(tooltipText)}">
                        <span class="revenue-bar-value ${isZero ? 'text-muted' : 'text-primary fw-bold'}">${adminEsc(formatCompactRevenue(rev))}</span>
                        <div class="revenue-bar-track">
                            <div class="chart-bar-fill ${isZero ? 'revenue-bar-zero' : ''}" style="height: ${isZero ? '3px' : heightPct + '%'};">
                                <span class="chart-tooltip">${adminEsc(tooltipText)}</span>
                            </div>
                        </div>
                        <span class="chart-label">${adminEsc(point.label)}</span>
                    </div>
                `;
            }).join('');
        }
    }

    // 4. Bảng chi tiết đối chiếu từng ngày/tháng
    const tableBody = document.getElementById('revenueBreakdownTableBody');
    if (tableBody) {
        if (series.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">Không có dữ liệu.</td></tr>';
        } else {
            tableBody.innerHTML = series.map(point => {
                const rev = Number(point.revenue) || 0;
                return `
                    <tr class="${rev > 0 ? '' : 'text-muted'}">
                        <td class="fw-semibold">${adminEsc(point.fullLabel)}</td>
                        <td class="text-center">${Number(point.orders) || 0}</td>
                        <td class="text-center">${Number(point.productsSold) || 0}</td>
                        <td class="text-end fw-bold ${rev > 0 ? 'text-danger' : 'text-muted'}">${formatCurrency(rev)}</td>
                    </tr>
                `;
            }).join('');
        }
    }

    // 5. Cập nhật Top Bán Chạy thực tế trên Dashboard
    const topEl = document.getElementById('dashboardTopProductsList');
    if (topEl) {
        const topList = Array.isArray(data.topProducts) ? data.topProducts : [];
        if (topList.length === 0) {
            topEl.innerHTML = '<div class="text-muted small py-2">Chưa có sản phẩm bán ra trong khoảng thời gian đã chọn.</div>';
        } else {
            const rankColors = ['bg-danger', 'bg-warning text-dark', 'bg-info text-dark', 'bg-primary', 'bg-secondary'];
            topEl.innerHTML = topList.map((p, idx) => `
                <div class="d-flex align-items-center gap-3 ${idx < topList.length - 1 ? 'mb-2 pb-2 border-bottom' : ''}">
                    <span class="badge ${rankColors[idx] || 'bg-secondary'} rounded-circle" style="width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center;">${idx + 1}</span>
                    <div class="flex-grow-1 small min-w-0">
                        <div class="fw-bold text-dark text-truncate" title="${adminEsc(p.name)}">${adminEsc(p.name)}</div>
                        <span class="text-muted">Đã bán ${Number(p.sold) || 0} sản phẩm</span>
                    </div>
                    <span class="fw-bold text-primary small text-nowrap">${formatCurrency(p.revenue || 0)}</span>
                </div>
            `).join('');
        }
    }

    // 6. Đồng bộ Tab 9: Báo Cáo Doanh Thu & Thống Kê Chi Tiết (không còn số liệu giả)
    setTxt('analyticsPeriodBadge', data.periodLabel || '');
    setTxt('analyticsGrossRevenue', formatCurrency(revTotal));
    setTxt('analyticsValidOrders', `${ordTotal} đơn`);
    setTxt('analyticsSoldUnits', `${prodTotal} thiết bị`);
    setTxt('analyticsAvgOrder', formatCurrency(summary.avgOrderValue || 0));
    setTxt('analyticsCancelRate', `${Number(summary.cancelledOrders) || 0} đơn (${Number(summary.cancelRate) || 0}%)`);

    const catEl = document.getElementById('analyticsCategoryBreakdown');
    if (catEl) {
        const cats = Array.isArray(data.categoryBreakdown) ? data.categoryBreakdown : [];
        const barColors = { phone: 'bg-primary', laptop: 'bg-info', tablet: 'bg-warning', accessory: 'bg-success', other: 'bg-secondary' };
        catEl.innerHTML = cats.map((cat, idx) => `
            <div class="${idx < cats.length - 1 ? 'mb-3' : ''}">
                <div class="d-flex justify-content-between small fw-bold mb-1">
                    <span>${adminEsc(cat.name)} (${Number(cat.qty) || 0} SP)</span>
                    <span>${Number(cat.percent) || 0}% (${formatCurrency(cat.revenue || 0)})</span>
                </div>
                <div class="progress" style="height: 10px;">
                    <div class="progress-bar ${barColors[cat.key] || 'bg-primary'}" style="width: ${Math.min(100, Number(cat.percent) || 0)}%"></div>
                </div>
            </div>
        `).join('');
    }
}
</script>
