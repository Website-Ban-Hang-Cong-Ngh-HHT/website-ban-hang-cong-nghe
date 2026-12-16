<!-- ========================================================= -->
<!-- TRANG ĐĂNG NHẬP QUẢN TRỊ / NHÂN VIÊN (views/admin_login.php) -->
<!-- Phiên độc lập: cookie TECHSTORE_ADMIN_SESSID + $_SESSION['admin_auth'] -->
<!-- ========================================================= -->

<?php
$oldLogin = $old['login'] ?? '';

$flash        = flash_get('admin');
$alertType    = $flash['type'] ?? '';
$alertMessage = $flash['message'] ?? '';

$msgParam = $_GET['msg'] ?? '';

if (!empty($error)) {
    $alertType    = 'danger';
    $alertMessage = $error;
} elseif (!empty($msgParam) && empty($alertMessage)) {
    $alertType    = 'warning';
    $alertMessage = $msgParam;
}

if ($alertType === 'error') {
    $alertType = 'danger';
}
$alertIcon = $alertType === 'success'
    ? 'fa-circle-check'
    : ($alertType === 'warning' ? 'fa-circle-exclamation' : 'fa-triangle-exclamation');
?>

<div class="auth-wrapper" style="min-height: 100vh; background: linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #1d4ed8 100%);">
    <div class="auth-card shadow-lg border-0">
        <!-- Đầu thẻ Đăng nhập Quản trị -->
        <div class="auth-header" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); color: #fff;">
            <div class="mb-2">
                <i class="fa-solid fa-user-shield fa-3x text-warning"></i>
            </div>
            <h3 class="text-white mb-1">Cổng Đăng Nhập Quản Trị</h3>
            <p class="text-white-50 mb-0">Khu vực dành riêng cho Admin &amp; Nhân viên TECH STORE</p>
        </div>

        <!-- Thân thẻ Đăng nhập Quản trị -->
        <div class="auth-body">

            <!-- Ghi chú phiên độc lập -->
            <div class="demo-account-hint">
                <div class="d-flex align-items-center mb-1">
                    <i class="fa-solid fa-shield-halved me-2 text-primary"></i>
                    <strong>Phiên Quản trị Độc lập:</strong>
                </div>
                <div class="ms-4 small">
                    <div>• <b>Tài khoản Admin:</b> <code class="fw-bold text-dark">admin</code> / <code class="fw-bold text-dark">123456</code></div>
                    <div>• Phiên này hoạt động độc lập, không ảnh hưởng tab đăng nhập Khách hàng.</div>
                </div>
            </div>

            <!-- Khung hiển thị thông báo lỗi hoặc thành công -->
            <?php if ($alertMessage !== ''): ?>
                <div class="alert alert-<?= e($alertType ?: 'danger') ?> mb-3" role="alert">
                    <i class="fa-solid <?= e($alertIcon) ?> me-2"></i>
                    <?= e($alertMessage) ?>
                </div>
            <?php endif; ?>

            <!-- Form Đăng nhập Admin / Nhân viên -->
            <form id="adminLoginForm" method="post" action="index.php?action=admin-login">
                <?= csrf_field('admin') ?>

                <!-- Tên đăng nhập / Email -->
                <div class="mb-3">
                    <label for="adminLoginUsername" class="form-label fw-semibold">
                        <i class="fa-solid fa-user-tie me-1 text-primary"></i> Tài khoản Quản trị / Nhân viên
                    </label>
                    <input type="text"
                           class="form-control py-2"
                           id="adminLoginUsername"
                           name="login"
                           value="<?= e($oldLogin) ?>"
                           placeholder="Nhập tài khoản admin hoặc nhân viên..."
                           required
                           autofocus>
                </div>

                <!-- Mật khẩu -->
                <div class="mb-3">
                    <label for="adminLoginPassword" class="form-label fw-semibold">
                        <i class="fa-solid fa-lock me-1 text-primary"></i> Mật khẩu
                    </label>
                    <div class="input-group">
                        <input type="password"
                               class="form-control py-2"
                               id="adminLoginPassword"
                               name="password"
                               placeholder="Nhập mật khẩu quản trị..."
                               required>
                        <button class="btn btn-outline-secondary" type="button" id="btnToggleAdminPassword" onclick="toggleAdminPasswordVisibility()">
                            <i class="fa-regular fa-eye" id="toggleAdminPasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Điền nhanh tài khoản Admin demo -->
                <div class="d-flex justify-content-end align-items-center mb-4">
                    <a href="javascript:void(0)" class="small text-primary text-decoration-none" onclick="fillAdminDemoCredentials()">
                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Điền nhanh tài khoản Admin
                    </a>
                </div>

                <!-- Nút Đăng nhập Quản trị -->
                <button type="submit" class="btn btn-dark w-100 py-2 fw-bold shadow-sm mb-3">
                    <i class="fa-solid fa-right-to-bracket me-2"></i> Đăng Nhập Quản Trị
                </button>

                <!-- Chuyển sang khu vực Khách hàng (tab mới để không ảnh hưởng phiên) -->
                <div class="text-center pt-2 pb-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <a href="index.php" target="_blank" rel="noopener" class="small text-muted text-decoration-none">
                        <i class="fa-solid fa-store me-1"></i> Mở trang bán hàng
                    </a>
                    <a href="index.php?action=login" target="_blank" rel="noopener" class="small fw-semibold text-primary text-decoration-none">
                        <i class="fa-regular fa-user me-1"></i> Cổng đăng nhập Khách hàng
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleAdminPasswordVisibility() {
    const passInput = document.getElementById('adminLoginPassword');
    const passIcon = document.getElementById('toggleAdminPasswordIcon');
    if (!passInput || !passIcon) return;

    if (passInput.type === 'password') {
        passInput.type = 'text';
        passIcon.className = 'fa-regular fa-eye-slash';
    } else {
        passInput.type = 'password';
        passIcon.className = 'fa-regular fa-eye';
    }
}

function fillAdminDemoCredentials() {
    const userInp = document.getElementById('adminLoginUsername');
    const passInp = document.getElementById('adminLoginPassword');
    if (userInp) userInp.value = 'admin';
    if (passInp) passInp.value = '123456';
}
</script>
