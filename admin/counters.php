<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $code     = strtoupper(trim($_POST['code'] ?? ''));
    $name     = trim($_POST['name'] ?? '');
    $location = trim($_POST['location'] ?? '');

    if ($code === '' || $name === '') {
        flash_set('danger', 'Vui lòng nhập Mã quầy và Tên quầy.');
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO counters (code, name, location) VALUES (?, ?, ?)');
            $stmt->execute([$code, $name, $location]);
            flash_set('success', 'Đã thêm quầy "' . $name . '".');
        } catch (Throwable $e) {
            flash_set('danger', 'Mã quầy bị trùng hoặc lỗi: ' . $e->getMessage());
        }
    }
    redirect('/admin/counters.php');
}

if (isset($_GET['toggle'])) {
    $cid = (int)$_GET['toggle'];
    $pdo->prepare('UPDATE counters SET is_active = 1 - is_active WHERE id = ?')->execute([$cid]);
    redirect('/admin/counters.php');
}

$counters = $pdo->query('SELECT * FROM counters ORDER BY code ASC')->fetchAll();

$pageTitle = 'Quản lý quầy bán hàng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold">Thêm quầy bán hàng</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Mã quầy <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control form-control-sm" placeholder="VD: Q04" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Tên quầy <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="VD: Quầy 04 - Sân bóng" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Vị trí</label>
                        <input type="text" name="location" class="form-control form-control-sm" placeholder="Mô tả vị trí...">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Thêm quầy</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold">Danh sách quầy bán hàng</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Mã</th>
                            <th>Tên quầy</th>
                            <th>Vị trí</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($counters as $c): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= e($c['code']) ?></span></td>
                            <td class="fw-semibold"><?= e($c['name']) ?></td>
                            <td><?= e($c['location']) ?></td>
                            <td>
                                <?= (int)$c['is_active'] === 1 ? '<span class="badge bg-success">Hoạt động</span>' : '<span class="badge bg-danger">Tạm ngưng</span>' ?>
                            </td>
                            <td class="text-end">
                                <a href="/admin/counters.php?toggle=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                    <?= (int)$c['is_active'] === 1 ? 'Khóa' : 'Mở' ?>
                                </a>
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
