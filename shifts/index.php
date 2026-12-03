<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'cashier']);

$pdo = db();
$activeShift = get_open_shift_for_user($user['id']);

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

$pageTitle = t('shifts.title');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0"><?= te('shifts.heading') ?></h4>
        <small class="text-muted"><?= te('shifts.subheading') ?></small>
    </div>
    <div>
        <?php if ($activeShift): ?>
            <a href="/pos/index.php" class="btn btn-primary me-1"><i class="bi bi-upc-scan"></i> <?= te('shifts.btn_sell') ?></a>
            <a href="/shifts/close.php?id=<?= (int)$activeShift['id'] ?>" class="btn btn-warning">
                <i class="bi bi-lock"></i> <?= te('shifts.btn_close_current', ['code' => $activeShift['counter_code']]) ?>
            </a>
        <?php else: ?>
            <a href="/shifts/open.php" class="btn btn-success"><i class="bi bi-unlock"></i> <?= te('shifts.btn_open_new') ?></a>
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
                        <th><?= te('dash.col_counter') ?></th>
                        <th><?= te('dash.col_cashier') ?></th>
                        <th><?= te('shifts.col_open_close') ?></th>
                        <th class="text-end"><?= te('shifts.col_opening_cash') ?></th>
                        <th class="text-end"><?= te('shifts.col_sales') ?></th>
                        <th class="text-end"><?= te('shifts.col_expected_cash') ?></th>
                        <th class="text-end"><?= te('shifts.col_actual_cash') ?></th>
                        <th class="text-end"><?= te('shifts.col_diff') ?></th>
                        <th><?= te('common.status') ?></th>
                        <th class="text-end"><?= te('common.actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$shifts): ?>
                    <tr><td colspan="11" class="text-center text-muted py-4"><?= te('shifts.no_data') ?></td></tr>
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
                            <div><?= te('shifts.opened_prefix') ?> <?= date('H:i d/m/Y', strtotime($s['opened_at'])) ?></div>
                            <?php if ($s['closed_at']): ?>
                                <div class="text-muted"><?= te('shifts.closed_prefix') ?> <?= date('H:i d/m/Y', strtotime($s['closed_at'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><?= format_vnd($s['opening_cash']) ?></td>
                        <td class="text-end">
                            <div class="fw-semibold"><?= format_vnd($s['total_sales']) ?></div>
                            <div class="text-muted"><?= (int)$s['invoice_count'] ?> <?= te('shifts.inv_short') ?></div>
                        </td>
                        <td class="text-end fw-semibold"><?= format_vnd($expectedCash) ?></td>
                        <td class="text-end">
                            <?= $s['actual_cash'] !== null ? format_vnd($s['actual_cash']) : '<span class="text-muted">—</span>' ?>
                        </td>
                        <td class="text-end">
                            <?php if ($diff === null): ?>
                                <span class="text-muted">—</span>
                            <?php elseif (abs($diff) < 1): ?>
                                <span class="badge bg-success"><?= te('shifts.diff_match') ?></span>
                            <?php elseif ($diff > 0): ?>
                                <span class="badge bg-info text-dark"><?= te('shifts.diff_over', ['amount' => format_vnd($diff)]) ?></span>
                            <?php else: ?>
                                <span class="badge bg-danger"><?= te('shifts.diff_short', ['amount' => format_vnd($diff)]) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($s['status'] === 'open'): ?>
                                <span class="badge bg-success"><?= te('shifts.status_open') ?></span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><?= te('shifts.status_closed') ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($s['status'] === 'open' && ($user['role'] === 'admin' || (int)$s['cashier_id'] === $user['id'])): ?>
                                <a href="/shifts/close.php?id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-warning"><?= te('shifts.btn_close') ?></a>
                            <?php else: ?>
                                <a href="/shifts/close.php?id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= te('common.details') ?></a>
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
