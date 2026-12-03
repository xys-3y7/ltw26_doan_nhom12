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
        flash_set('danger', t('usr.err_required'));
    } else {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$username, $hash, $fullName, $role]);
            flash_set('success', t('usr.added', ['name' => $username]));
        } catch (Throwable $e) {
            flash_set('danger', t('usr.err_dup', ['msg' => $e->getMessage()]));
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

$pageTitle = t('usr.title');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('usr.add_heading') ?></div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold"><?= te('usr.username') ?> <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold"><?= te('usr.full_name') ?> <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold"><?= te('usr.role') ?></label>
                        <select name="role" class="form-select form-select-sm">
                            <option value="cashier"><?= te('role.cashier') ?></option>
                            <option value="warehouse"><?= te('role.warehouse') ?></option>
                            <option value="admin"><?= te('role.admin') ?></option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold"><?= te('usr.password') ?> <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100"><?= te('usr.submit') ?></button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('usr.list_heading') ?></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th><?= te('usr.full_name') ?></th>
                            <th><?= te('usr.role') ?></th>
                            <th><?= te('common.status') ?></th>
                            <th class="text-end"><?= te('common.actions') ?></th>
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
                                <?= (int)$u['is_active'] === 1 ? '<span class="badge bg-success">' . te('common.active') . '</span>' : '<span class="badge bg-danger">' . te('common.locked') . '</span>' ?>
                            </td>
                            <td class="text-end">
                                <?php if ((int)$u['id'] !== $currentUser['id']): ?>
                                    <a href="/admin/users.php?toggle=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                        <?= (int)$u['is_active'] === 1 ? te('common.lock') : te('common.unlock') ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted"><?= te('usr.current_session') ?></span>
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
