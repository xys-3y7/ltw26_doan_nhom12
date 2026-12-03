<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'cashier']);

$pdo = db();
$activeShift = get_open_shift_for_user($user['id']);

// Lấy danh sách ca (Admin xem tất cả, thu ngân xem của mình + các ca đang mở)
if ($user['role'] === 'admin') {
    $shifts = $pdo->query(
        'SELECT s.*, c.code AS counter_code, c.name AS counter_name, u.full_name AS cashier_name,
                COALESCE((SELECT SUM(i.final_amount) FROM invoices i WHERE i.shift_id = s.id), 0) AS total_sales,
                COALESCE((SELECT SUM(i.final_amount) FROM invoices i WHERE i.shift_id = s.id AND i.payment_method = "cash"), 0) AS cash_sales,
                COALESCE((SELECT COUNT(*) FROM invoices i WHERE i.shift_id = s.id), 0) AS invoice_count
         FROM shifts s
         JOIN counters c ON c.id = s.counter_id
         JOIN users u ON u.id = s.cashier_id
         ORDER BY s.status ASC, s.opened_at DESC
         LIMIT 50'
    )->fetchAll();
} else {
    $stmt = $pdo->prepare(
        'SELECT s.*, c.code AS counter_code, c.name AS counter_name, u.full_name AS cashier_name,
                COALESCE((SELECT SUM(i.final_amount) FROM invoices i WHERE i.shift_id = s.id), 0) AS total_sales,
                COALESCE((SELECT SUM(i.final_amount) FROM invoices i WHERE i.shift_id = s.id AND i.payment_method = "cash"), 0) AS cash_sales,
                COALESCE((SELECT COUNT(*) FROM invoices i WHERE i.shift_id = s.id), 0) AS invoice_count
         FROM shifts s
         JOIN counters c ON c.id = s.counter_id
         JOIN users u ON u.id = s.cashier_id
         WHERE s.cashier_id = ?
         ORDER BY s.status ASC, s.opened_at DESC
         LIMIT 30'
    );
    $stmt->execute([$user['id']]);
    $shifts = $stmt->fetchAll();
}

$pageTitle = 'Quản lý ca & Đối soát tiền';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Ca làm việc &amp; Đối soát tiền</h4>
        <small class="text-muted">Mở ca theo quầy, theo dõi doanh thu ca và chốt ca đối soát tiền mặt</small>
    </div>
    <div>
        <?php if ($activeShift): ?>
            <a href="/pos/index.php" class="btn btn-primary me-1"><i class="bi bi-upc-scan"></i> Bán hàng</a>
            <a href="/shifts/close.php?id=<?= (int)$activeShift['id'] ?>" class="btn btn-warning">
                <i class="bi bi-lock"></i> Chốt ca hiện tại (<?= e($activeShift['counter_code']) ?>)
            </a>
        <?php else: ?>
            <a href="/shifts/open.php" class="btn btn-success"><i class="bi bi-unlock"></i> Mở ca mới</a>
        <?php endif; ?>
    </div>
</div>

<div class="card card-stat bg-white">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Quầy</th>
                        <th>Thu ngân</th>
                        <th>Mở ca - Chốt ca</th>
                        <th class="text-end">Tiền đầu ca</th>
                        <th class="text-end">Doanh thu (HĐ)</th>
                        <th class="text-end">Tiền mặt lý thuyết</th>
                        <th class="text-end">Thực kiểm</th>
                        <th class="text-end">Chênh lệch</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$shifts): ?>
                    <tr><td colspan="11" class="text-center text-muted py-4">Chưa có dữ liệu ca làm việc.</td></tr>
                <?php else: ?>
                    <?php foreach ($shifts as $s): ?>
                    <?php
                        $expectedCash = $s['status'] === 'open'
                            ? ((float)$s['opening_cash'] + (float)$s['cash_sales'])
                            : (float)$s['expected_cash'];
                        $diff = $s['cash_difference'] !== null ? (float)$s['cash_difference'] : null;
                    ?>
                    <tr>
                        <td><?= (int)$s['id'] ?></td>
                        <td><span class="badge bg-secondary"><?= e($s['counter_code']) ?></span> <?= e($s['counter_name']) ?></td>
                        <td><?= e($s['cashier_name']) ?></td>
                        <td>
                            <div>Mở: <?= date('H:i d/m/Y', strtotime($s['opened_at'])) ?></div>
                            <?php if ($s['closed_at']): ?>
                                <div class="text-muted">Chốt: <?= date('H:i d/m/Y', strtotime($s['closed_at'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><?= format_vnd($s['opening_cash']) ?></td>
                        <td class="text-end">
                            <div class="fw-semibold"><?= format_vnd($s['total_sales']) ?></div>
                            <div class="text-muted"><?= (int)$s['invoice_count'] ?> HĐ</div>
                        </td>
                        <td class="text-end fw-semibold"><?= format_vnd($expectedCash) ?></td>
                        <td class="text-end">
                            <?= $s['actual_cash'] !== null ? format_vnd($s['actual_cash']) : '<span class="text-muted">—</span>' ?>
                        </td>
                        <td class="text-end">
                            <?php if ($diff === null): ?>
                                <span class="text-muted">—</span>
                            <?php elseif (abs($diff) < 1): ?>
                                <span class="badge bg-success">Khớp (0 đ)</span>
                            <?php elseif ($diff > 0): ?>
                                <span class="badge bg-info text-dark">Thừa +<?= format_vnd($diff) ?></span>
                            <?php else: ?>
                                <span class="badge bg-danger">Thiếu <?= format_vnd($diff) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($s['status'] === 'open'): ?>
                                <span class="badge bg-success">Đang mở</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Đã chốt</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($s['status'] === 'open' && ($user['role'] === 'admin' || (int)$s['cashier_id'] === $user['id'])): ?>
                                <a href="/shifts/close.php?id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-warning">Chốt ca</a>
                            <?php else: ?>
                                <a href="/shifts/close.php?id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-secondary">Chi tiết</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
