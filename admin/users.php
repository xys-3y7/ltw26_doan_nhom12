<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$currentUser = require_role(['admin']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $role     = $_POST['role'] ?? 'cashier';
    $password = $_POST['password'] ?? '';

    if (!in_array($role, ['admin', 'cashier', 'warehouse'], true)) {
        $role = 'cashier';
    }

    if ($username === '' || $fullName === '' || $password === '') {
        flash_set('danger', 'Vui lòng nhập đầy đủ thông tin nhân viên.');
    } else {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$username, $hash, $fullName, $role]);
            flash_set('success', 'Đã tạo tài khoản "' . $username . '".');
        } catch (Throwable $e) {
            flash_set('danger', 'Tên đăng nhập đã tồn tại hoặc lỗi: ' . $e->getMessage());
        }
    }
    redirect('/admin/users.php');
}

if (isset($_GET['toggle'])) {
    $uid = (int)$_GET['toggle'];
    if ($uid !== $currentUser['id']) {
        $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?')->execute([$uid]);
    }
    redirect('/admin/users.php');
}

$users = $pdo->query('SELECT id, username, full_name, role, is_active, created_at FROM users ORDER BY id ASC')->fetchAll();

$pageTitle = 'Quản lý nhân viên';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold">Thêm nhân viên mới</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Tên đăng nhập <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Vai trò</label>
                        <select name="role" class="form-select form-select-sm">
                            <option value="cashier">Thu ngân</option>
                            <option value="warehouse">Thủ kho</option>
                            <option value="admin">Quản lý</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Tạo tài khoản</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold">Danh sách nhân viên</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Họ tên</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= (int)$u['id'] ?></td>
                            <td class="fw-semibold"><code><?= e($u['username']) ?></code></td>
                            <td><?= e($u['full_name']) ?></td>
                            <td><?= e(role_label($u['role'])) ?></td>
                            <td>
                                <?= (int)$u['is_active'] === 1 ? '<span class="badge bg-success">Hoạt động</span>' : '<span class="badge bg-danger">Đã khóa</span>' ?>
                            </td>
                            <td class="text-end">
                                <?php if ((int)$u['id'] !== $currentUser['id']): ?>
                                    <a href="/admin/users.php?toggle=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                        <?= (int)$u['is_active'] === 1 ? 'Khóa' : 'Mở' ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Đang đăng nhập</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
