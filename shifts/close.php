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
    flash_set('danger', 'Không tìm thấy ca làm việc.');
    redirect('/shifts/index.php');
}

if ($user['role'] !== 'admin' && (int)$shift['cashier_id'] !== $user['id']) {
    http_response_code(403);
    die('Bạn không có quyền xem hoặc chốt ca của thu ngân khác.');
}

// Tổng hợp doanh thu trong ca theo phương thức thanh toán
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

    flash_set('success', 'Đã chốt ca và lưu kết quả đối soát tiền.');
    redirect('/shifts/close.php?id=' . $shiftId);
}

$pageTitle = 'Chốt ca & Đối soát tiền';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold fs-5">
                    <i class="bi bi-calculator text-primary"></i>
                    <?= $shift['status'] === 'open' ? 'Chốt ca & Đối soát tiền' : 'Chi tiết ca đã chốt' ?>
                    — <?= e($shift['counter_code']) ?>
                </span>
                <span class="badge <?= $shift['status'] === 'open' ? 'bg-success' : 'bg-secondary' ?>">
                    <?= $shift['status'] === 'open' ? 'Đang mở' : 'Đã chốt' ?>
                </span>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-4 small">
                    <div class="col-md-4">
                        <div class="text-muted">Quầy bán</div>
                        <div class="fw-semibold"><?= e($shift['counter_name']) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Thu ngân</div>
                        <div class="fw-semibold"><?= e($shift['cashier_name']) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Thời gian mở ca</div>
                        <div class="fw-semibold"><?= date('H:i d/m/Y', strtotime($shift['opened_at'])) ?></div>
                    </div>
                </div>

                <h6 class="fw-bold mb-2">Tổng hợp doanh thu trong ca (<?= (int)$summary['invoice_count'] ?> hóa đơn)</h6>
                <table class="table table-bordered table-sm mb-4">
                    <tbody>
                        <tr>
                            <td>Tiền mặt đầu ca</td>
                            <td class="text-end fw-semibold"><?= format_vnd($shift['opening_cash']) ?></td>
                        </tr>
                        <tr>
                            <td>Doanh thu Tiền mặt</td>
                            <td class="text-end text-primary fw-semibold"><?= format_vnd($summary['cash_sales']) ?></td>
                        </tr>
                        <tr>
                            <td>Doanh thu Chuyển khoản</td>
                            <td class="text-end"><?= format_vnd($summary['transfer_sales']) ?></td>
                        </tr>
                        <tr>
                            <td>Doanh thu Thẻ / QR</td>
                            <td class="text-end"><?= format_vnd($summary['card_sales']) ?></td>
                        </tr>
                        <tr class="table-light">
                            <td class="fw-bold">Tổng doanh thu ca</td>
                            <td class="text-end fw-bold"><?= format_vnd($summary['total_revenue']) ?></td>
                        </tr>
                        <tr>
                            <td>Lãi gộp ước tính trong ca</td>
                            <td class="text-end text-success fw-semibold"><?= format_vnd($grossProfit) ?></td>
                        </tr>
                        <tr class="table-warning">
                            <td class="fw-bold">Tiền mặt lý thuyết phải có trong két (Đầu ca + Bán tiền mặt)</td>
                            <td class="text-end fw-bold fs-6"><?= format_vnd($expectedCash) ?></td>
                        </tr>
                    </tbody>
                </table>

                <?php if ($shift['status'] === 'open'): ?>
                    <form method="post" onsubmit="return confirm('Xác nhận chốt ca làm việc này?');">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tiền mặt thực kiểm trong két (VNĐ) <span class="text-danger">*</span></label>
                            <input type="number" name="actual_cash" id="actualCashInput" class="form-control form-control-lg"
                                   min="0" step="1000" value="<?= (int)$expectedCash ?>" required>
                            <div class="mt-2 small" id="diffPreview"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ghi chú đối soát (nếu có chênh lệch)</label>
                            <textarea name="note" class="form-control" rows="2" placeholder="Ví dụ: Đủ tiền, hoặc lý do thừa/thiếu..."></textarea>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="/shifts/index.php" class="btn btn-outline-secondary">Quay lại</a>
                            <button type="submit" class="btn btn-warning px-4 fw-semibold">
                                <i class="bi bi-lock-fill"></i> Xác nhận chốt ca
                            </button>
                        </div>
                    </form>
                    <script>
                        const expected = <?= json_encode($expectedCash) ?>;
                        const input = document.getElementById('actualCashInput');
                        const preview = document.getElementById('diffPreview');
                        function updateDiff() {
                            const actual = parseFloat(input.value || 0);
                            const diff = actual - expected;
                            if (Math.abs(diff) < 1) {
                                preview.innerHTML = '<span class="badge bg-success">Khớp tiền (Chênh lệch: 0 đ)</span>';
                            } else if (diff > 0) {
                                preview.innerHTML = '<span class="badge bg-info text-dark">Thừa: +' + diff.toLocaleString('vi-VN') + ' đ</span>';
                            } else {
                                preview.innerHTML = '<span class="badge bg-danger">Thiếu: ' + diff.toLocaleString('vi-VN') + ' đ</span>';
                            }
                        }
                        input.addEventListener('input', updateDiff);
                        updateDiff();
                    </script>
                <?php else: ?>
                    <div class="alert alert-light border">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="small text-muted">Thực kiểm</div>
                                <div class="fw-bold"><?= format_vnd($shift['actual_cash']) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted">Chênh lệch</div>
                                <div class="fw-bold <?= abs((float)$shift['cash_difference']) < 1 ? 'text-success' : 'text-danger' ?>">
                                    <?= format_vnd($shift['cash_difference']) ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted">Chốt lúc</div>
                                <div class="fw-bold"><?= date('H:i d/m/Y', strtotime($shift['closed_at'])) ?></div>
                            </div>
                        </div>
                        <?php if (!empty($shift['note'])): ?>
                            <div class="mt-2 small"><strong>Ghi chú:</strong> <?= e($shift['note']) ?></div>
                        <?php endif; ?>
                    </div>
                    <a href="/shifts/index.php" class="btn btn-outline-secondary">Quay lại danh sách ca</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
