<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'cashier']);

$pdo = db();
$existing = get_open_shift_for_user($user['id']);
if ($existing) {
    flash_set('info', t('shift_open.already_open', ['counter' => $existing['counter_name']]));
    redirect('/pos/index.php');
}

$counters = $pdo->query(
    'SELECT c.*,
            s.id AS open_shift_id,
            u.full_name AS current_cashier
     FROM counters c
     LEFT JOIN shifts s ON s.counter_id = c.id AND s.status = "open"
     LEFT JOIN users u ON u.id = s.cashier_id
     WHERE c.is_active = 1
     ORDER BY c.code ASC'
)->fetchAll();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $counterId = (int)($_POST['counter_id'] ?? 0);
    $openingCash = max(0, (float)str_replace(['.', ',', ' '], '', $_POST['opening_cash'] ?? '0'));

    if ($counterId <= 0) {
        $error = t('shift_open.err_select_counter');
    } else {
        try {
            $pdo->beginTransaction();

            $chk = $pdo->prepare('SELECT id FROM shifts WHERE counter_id = ? AND status = "open" FOR UPDATE');
            $chk->execute([$counterId]);
            if ($chk->fetch()) {
                $pdo->rollBack();
                $error = t('shift_open.err_busy');
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO shifts (counter_id, cashier_id, opening_cash, expected_cash, status)
                     VALUES (?, ?, ?, ?, "open")'
                );
                $ins->execute([$counterId, $user['id'], $openingCash, $openingCash]);
                $pdo->commit();

                flash_set('success', t('shift_open.success'));
                redirect('/pos/index.php');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = t('shift_open.err', ['msg' => $e->getMessage()]);
        }
    }
}

$pageTitle = t('shift_open.title');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold fs-5">
                <i class="bi bi-unlock text-success"></i> <?= te('shift_open.title') ?>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold"><?= te('dash.col_cashier') ?></label>
                        <input type="text" class="form-control" value="<?= e($user['full_name']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold"><?= te('shift_open.select_counter') ?> <span class="text-danger">*</span></label>
                        <select name="counter_id" class="form-select" required>
                            <option value=""><?= te('shift_open.select_placeholder') ?></option>
                            <?php foreach ($counters as $c): ?>
                                <?php $busy = !empty($c['open_shift_id']); ?>
                                <option value="<?= (int)$c['id'] ?>" <?= $busy ? 'disabled' : '' ?>>
                                    <?= e($c['code']) ?> - <?= e($c['name']) ?>
                                    <?= $busy ? e(t('shift_open.busy_by', ['name' => $c['current_cashier']])) : e(t('shift_open.ready')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text"><?= te('shift_open.parallel_hint') ?></div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold"><?= te('shift_open.opening_cash') ?></label>
                        <input type="number" name="opening_cash" class="form-control" min="0" step="1000" value="500000" required>
                        <div class="form-text"><?= te('shift_open.opening_cash_hint') ?></div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="/shifts/index.php" class="btn btn-outline-secondary"><?= te('common.back') ?></a>
                        <button type="submit" class="btn btn-success px-4">
                            <i class="bi bi-check-circle"></i> <?= te('shift_open.submit') ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
