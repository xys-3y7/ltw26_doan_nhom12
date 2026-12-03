<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'cashier']);

$pdo = db();
$existing = get_open_shift_for_user($user['id']);
if ($existing) {
    flash_set('info', 'Bạn đang có ca mở tại ' . $existing['counter_name'] . '.');
    redirect('/pos/index.php');
}

// Danh sách quầy kèm trạng thái đang có ca mở hay không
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
        $error = 'Vui lòng chọn quầy bán hàng.';
    } else {
        try {
            $pdo->beginTransaction();

            // Kiểm tra quầy có đang bận không
            $chk = $pdo->prepare('SELECT id FROM shifts WHERE counter_id = ? AND status = "open" FOR UPDATE');
            $chk->execute([$counterId]);
            if ($chk->fetch()) {
                $pdo->rollBack();
                $error = 'Quầy này hiện đang có thu ngân khác mở ca. Vui lòng chọn quầy khác.';
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO shifts (counter_id, cashier_id, opening_cash, expected_cash, status)
                     VALUES (?, ?, ?, ?, "open")'
                );
                $ins->execute([$counterId, $user['id'], $openingCash, $openingCash]);
                $pdo->commit();

                flash_set('success', 'Mở ca thành công! Bạn có thể bắt đầu bán hàng.');
                redirect('/pos/index.php');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Lỗi mở ca: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Mở ca bán hàng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold fs-5">
                <i class="bi bi-unlock text-success"></i> Mở ca bán hàng
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Thu ngân</label>
                        <input type="text" class="form-control" value="<?= e($user['full_name']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Chọn quầy bán hàng <span class="text-danger">*</span></label>
                        <select name="counter_id" class="form-select" required>
                            <option value="">-- Chọn quầy --</option>
                            <?php foreach ($counters as $c): ?>
                                <?php $busy = !empty($c['open_shift_id']); ?>
                                <option value="<?= (int)$c['id'] ?>" <?= $busy ? 'disabled' : '' ?>>
                                    <?= e($c['code']) ?> - <?= e($c['name']) ?>
                                    <?= $busy ? ' (Đang mở bởi ' . e($c['current_cashier']) . ')' : ' (Sẵn sàng)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Nhiều quầy có thể mở ca và bán hàng song song cùng lúc.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Tiền mặt đầu ca (VNĐ)</label>
                        <input type="number" name="opening_cash" class="form-control" min="0" step="1000" value="500000" required>
                        <div class="form-text">Số tiền lẻ chuẩn bị sẵn trong ngăn kéo để thối khách.</div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="/shifts/index.php" class="btn btn-outline-secondary">Quay lại</a>
                        <button type="submit" class="btn btn-success px-4">
                            <i class="bi bi-check-circle"></i> Xác nhận mở ca
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
