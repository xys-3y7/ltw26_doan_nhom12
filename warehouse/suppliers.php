<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'warehouse']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === '') {
        flash_set('danger', 'Vui lòng nhập tên nhà cung cấp.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO suppliers (name, phone, address) VALUES (?, ?, ?)');
        $stmt->execute([$name, $phone, $address]);
        flash_set('success', 'Đã thêm nhà cung cấp "' . $name . '".');
    }
    redirect('/warehouse/suppliers.php');
}

$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY id DESC')->fetchAll();

$pageTitle = 'Nhà cung cấp';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold">Thêm nhà cung cấp</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Tên nhà cung cấp <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Địa chỉ</label>
                        <textarea name="address" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Lưu nhà cung cấp</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold">Danh sách nhà cung cấp</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Tên nhà cung cấp</th>
                            <th>Điện thoại</th>
                            <th>Địa chỉ</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($suppliers as $s): ?>
                        <tr>
                            <td><?= (int)$s['id'] ?></td>
                            <td class="fw-semibold"><?= e($s['name']) ?></td>
                            <td><?= e($s['phone']) ?></td>
                            <td><?= e($s['address']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
