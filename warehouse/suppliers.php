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
        flash_set('danger', t('sup.err_name'));
    } else {
        $stmt = $pdo->prepare('INSERT INTO suppliers (name, phone, address) VALUES (?, ?, ?)');
        $stmt->execute([$name, $phone, $address]);
        flash_set('success', t('sup.added', ['name' => $name]));
    }
    redirect('/warehouse/suppliers.php');
}

$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY id DESC')->fetchAll();

$pageTitle = t('sup.title');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('sup.add_heading') ?></div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold"><?= te('sup.name') ?> <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold"><?= te('sup.phone') ?></label>
                        <input type="text" name="phone" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold"><?= te('sup.address') ?></label>
                        <textarea name="address" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100"><?= te('sup.submit') ?></button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('sup.list_heading') ?></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th><?= te('sup.name') ?></th>
                            <th><?= te('sup.phone_short') ?></th>
                            <th><?= te('sup.address') ?></th>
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
