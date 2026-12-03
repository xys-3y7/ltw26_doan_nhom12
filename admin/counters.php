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
        flash_set('danger', t('cnt.err_required'));
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO counters (code, name, location) VALUES (?, ?, ?)');
            $stmt->execute([$code, $name, $location]);
            flash_set('success', t('cnt.added', ['name' => $name]));
        } catch (Throwable $e) {
            flash_set('danger', t('cnt.err_dup', ['msg' => $e->getMessage()]));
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

$pageTitle = t('cnt.title');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('cnt.add_heading') ?></div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold"><?= te('cnt.code') ?> <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control form-control-sm" placeholder="<?= te('cnt.code_placeholder') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold"><?= te('cnt.name') ?> <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="<?= te('cnt.name_placeholder') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold"><?= te('cnt.location') ?></label>
                        <input type="text" name="location" class="form-control form-control-sm" placeholder="<?= te('cnt.location_placeholder') ?>">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100"><?= te('cnt.submit') ?></button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('cnt.list_heading') ?></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th><?= te('dash.col_code') ?></th>
                            <th><?= te('cnt.name') ?></th>
                            <th><?= te('cnt.location') ?></th>
                            <th><?= te('common.status') ?></th>
                            <th class="text-end"><?= te('common.actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($counters as $c): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= e($c['code']) ?></span></td>
                            <td class="fw-semibold"><?= e($c['name']) ?></td>
                            <td><?= e($c['location']) ?></td>
                            <td>
                                <?= (int)$c['is_active'] === 1 ? '<span class="badge bg-success">' . te('common.active') . '</span>' : '<span class="badge bg-danger">' . te('common.inactive') . '</span>' ?>
                            </td>
                            <td class="text-end">
                                <a href="/admin/counters.php?toggle=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                    <?= (int)$c['is_active'] === 1 ? te('common.lock') : te('common.unlock') ?>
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
