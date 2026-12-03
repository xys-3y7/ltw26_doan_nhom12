<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'cashier']);

$pdo = db();
$shiftId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT s.*, c.code AS counter_code, c.name AS counter_name, u.full_name AS cashier_name
     FROM shifts s
     JOIN counters c ON c.id = s.counter_id
     JOIN users u ON u.id = s.cashier_id
     WHERE s.id = ?'
);
$stmt->execute([$shiftId]);
$shift = $stmt->fetch();

if (!$shift) {
    flash_set('danger', t('shift_close.not_found'));
    redirect('/shifts/index.php');
}

if ($user['role'] !== 'admin' && (int)$shift['cashier_id'] !== $user['id']) {
    http_response_code(403);
    die(t('shift_close.forbidden'));
}

$sumStmt = $pdo->prepare(
    'SELECT
        COUNT(*) AS invoice_count,
        COALESCE(SUM(final_amount), 0) AS total_revenue,
        COALESCE(SUM(total_cost), 0) AS total_cost,
        COALESCE(SUM(CASE WHEN payment_method = "cash" THEN final_amount ELSE 0 END), 0) AS cash_sales,
        COALESCE(SUM(CASE WHEN payment_method = "transfer" THEN final_amount ELSE 0 END), 0) AS transfer_sales,
        COALESCE(SUM(CASE WHEN payment_method = "card" THEN final_amount ELSE 0 END), 0) AS card_sales
     FROM invoices
     WHERE shift_id = ?'
);
$sumStmt->execute([$shiftId]);
$summary = $sumStmt->fetch();

$expectedCash = (float)$shift['opening_cash'] + (float)$summary['cash_sales'];
$grossProfit  = (float)$summary['total_revenue'] - (float)$summary['total_cost'];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $shift['status'] === 'open') {
    csrf_verify();
    $actualCash = max(0, (float)str_replace(['.', ',', ' '], '', $_POST['actual_cash'] ?? '0'));
    $note = trim($_POST['note'] ?? '');
    $diff = $actualCash - $expectedCash;

    $upd = $pdo->prepare(
        'UPDATE shifts
         SET closed_at = NOW(),
             expected_cash = ?,
             actual_cash = ?,
             cash_difference = ?,
             note = ?,
             status = "closed"
         WHERE id = ? AND status = "open"'
    );
    $upd->execute([$expectedCash, $actualCash, $diff, $note, $shiftId]);

    flash_set('success', t('shift_close.success'));
    redirect('/shifts/close.php?id=' . $shiftId);
}

$pageTitle = t('shift_close.title');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold fs-5">
                    <i class="bi bi-calculator text-primary"></i>
                    <?= $shift['status'] === 'open' ? te('shift_close.heading_open') : te('shift_close.heading_closed') ?>
                    — <?= e($shift['counter_code']) ?>
                </span>
                <span class="badge <?= $shift['status'] === 'open' ? 'bg-success' : 'bg-secondary' ?>">
                    <?= $shift['status'] === 'open' ? te('shifts.status_open') : te('shifts.status_closed') ?>
                </span>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-4 small">
                    <div class="col-md-4">
                        <div class="text-muted"><?= te('shift_close.counter') ?></div>
                        <div class="fw-semibold"><?= e($shift['counter_name']) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted"><?= te('dash.col_cashier') ?></div>
                        <div class="fw-semibold"><?= e($shift['cashier_name']) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted"><?= te('shift_close.opened_at') ?></div>
                        <div class="fw-semibold"><?= date('H:i d/m/Y', strtotime($shift['opened_at'])) ?></div>
                    </div>
                </div>

                <h6 class="fw-bold mb-2"><?= te('shift_close.summary_title', ['count' => (int)$summary['invoice_count']]) ?></h6>
                <table class="table table-bordered table-sm mb-4">
                    <tbody>
                        <tr>
                            <td><?= te('shift_close.opening_cash') ?></td>
                            <td class="text-end fw-semibold"><?= format_vnd($shift['opening_cash']) ?></td>
                        </tr>
                        <tr>
                            <td><?= te('shift_close.cash_sales') ?></td>
                            <td class="text-end text-primary fw-semibold"><?= format_vnd($summary['cash_sales']) ?></td>
                        </tr>
                        <tr>
                            <td><?= te('shift_close.transfer_sales') ?></td>
                            <td class="text-end"><?= format_vnd($summary['transfer_sales']) ?></td>
                        </tr>
                        <tr>
                            <td><?= te('shift_close.card_sales') ?></td>
                            <td class="text-end"><?= format_vnd($summary['card_sales']) ?></td>
                        </tr>
                        <tr class="table-light">
                            <td class="fw-bold"><?= te('shift_close.total_revenue') ?></td>
                            <td class="text-end fw-bold"><?= format_vnd($summary['total_revenue']) ?></td>
                        </tr>
                        <tr>
                            <td><?= te('shift_close.est_profit') ?></td>
                            <td class="text-end text-success fw-semibold"><?= format_vnd($grossProfit) ?></td>
                        </tr>
                        <tr class="table-warning">
                            <td class="fw-bold"><?= te('shift_close.expected_cash_row') ?></td>
                            <td class="text-end fw-bold fs-6"><?= format_vnd($expectedCash) ?></td>
                        </tr>
                    </tbody>
                </table>

                <?php if ($shift['status'] === 'open'): ?>
                    <form method="post" onsubmit="return confirm(<?= json_encode(t('shift_close.confirm_close')) ?>);">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><?= te('shift_close.actual_cash_label') ?> <span class="text-danger">*</span></label>
                            <input type="number" name="actual_cash" id="actualCashInput" class="form-control form-control-lg"
                                   min="0" step="1000" value="<?= (int)$expectedCash ?>" required>
                            <div class="mt-2 small" id="diffPreview"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><?= te('shift_close.note_label') ?></label>
                            <textarea name="note" class="form-control" rows="2" placeholder="<?= te('shift_close.note_placeholder') ?>"></textarea>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="/shifts/index.php" class="btn btn-outline-secondary"><?= te('common.back') ?></a>
                            <button type="submit" class="btn btn-warning px-4 fw-semibold">
                                <i class="bi bi-lock-fill"></i> <?= te('shift_close.submit') ?>
                            </button>
                        </div>
                    </form>
                    <script>
                        const expected = <?= json_encode($expectedCash) ?>;
                        const SHIFT_I18N = <?= json_encode([
                            'match' => t('shift_close.js_match'),
                            'over' => t('shift_close.js_over'),
                            'short' => t('shift_close.js_short'),
                        ], JSON_UNESCAPED_UNICODE) ?>;
                        const input = document.getElementById('actualCashInput');
                        const preview = document.getElementById('diffPreview');
                        function updateDiff() {
                            const actual = parseFloat(input.value || 0);
                            const diff = actual - expected;
                            if (Math.abs(diff) < 1) {
                                preview.innerHTML = `<span class="badge bg-success">${SHIFT_I18N.match}</span>`;
                            } else if (diff > 0) {
                                preview.innerHTML = `<span class="badge bg-info text-dark">${SHIFT_I18N.over}${diff.toLocaleString('vi-VN')} đ</span>`;
                            } else {
                                preview.innerHTML = `<span class="badge bg-danger">${SHIFT_I18N.short}${diff.toLocaleString('vi-VN')} đ</span>`;
                            }
                        }
                        input.addEventListener('input', updateDiff);
                        updateDiff();
                    </script>
                <?php else: ?>
                    <div class="alert alert-light border">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="small text-muted"><?= te('shifts.col_actual_cash') ?></div>
                                <div class="fw-bold"><?= format_vnd($shift['actual_cash']) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted"><?= te('shifts.col_diff') ?></div>
                                <div class="fw-bold <?= abs((float)$shift['cash_difference']) < 1 ? 'text-success' : 'text-danger' ?>">
                                    <?= format_vnd($shift['cash_difference']) ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted"><?= te('shift_close.closed_at') ?></div>
                                <div class="fw-bold"><?= date('H:i d/m/Y', strtotime($shift['closed_at'])) ?></div>
                            </div>
                        </div>
                        <?php if (!empty($shift['note'])): ?>
                            <div class="mt-2 small"><strong><?= te('common.note') ?>:</strong> <?= e($shift['note']) ?></div>
                        <?php endif; ?>
                    </div>
                    <a href="/shifts/index.php" class="btn btn-outline-secondary"><?= te('shift_close.back_list') ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
