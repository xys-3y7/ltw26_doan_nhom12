<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập tên đăng nhập và mật khẩu.';
    } else {
        try {
            if (login_attempt($username, $password)) {
                flash_set('success', 'Đăng nhập thành công!');
                redirect('/index.php');
            } else {
                $error = 'Sai tên đăng nhập hoặc mật khẩu (hoặc tài khoản bị khóa).';
            }
        } catch (Throwable $e) {
            $error = 'Không thể kết nối CSDL MySQL (' . $e->getMessage() . '). Vui lòng vào trang Cấu hình CSDL để thiết lập.';
        }
    }
}

$pageTitle = 'Đăng nhập';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center align-items-center" style="min-height: 85vh;">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="display-5 text-primary mb-2"><i class="bi bi-shop-window"></i></div>
                    <h4 class="fw-bold mb-1">Quầy Bán Hàng Hội Sinh Viên</h4>
                    <p class="text-muted small mb-0">Hệ thống Bán tại quầy (POS) &amp; Quản lý Kho</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 small">
                        <?= e($error) ?>
                        <?php if (str_contains($error, 'CSDL')): ?>
                            <div class="mt-2">
                                <a href="/setup.php" class="btn btn-sm btn-warning fw-semibold">
                                    <i class="bi bi-database-gear"></i> Mở trang Cấu hình &amp; Cài đặt CSDL
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="post" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên đăng nhập</label>
                        <input type="text" name="username" class="form-control" required autofocus placeholder="Nhập username...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mật khẩu</label>
                        <input type="password" name="password" class="form-control" required placeholder="Nhập mật khẩu...">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
