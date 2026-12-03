<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$pdo = db();

$todayStmt = $pdo->query(
    'SELECT
        COUNT(*) AS invoice_count,
        COALESCE(SUM(final_amount), 0) AS revenue,
        COALESCE(SUM(total_cost), 0) AS cost
     FROM invoices
     WHERE DATE(created_at) = CURDATE()'
);
$today = $todayStmt->fetch();
$todayGrossProfit = (float)$today['revenue'] - (float)$today['cost'];

$openShifts = $pdo->query(
    'SELECT s.*, c.code AS counter_code, c.name AS counter_name, u.full_name AS cashier_name,
            COALESCE((SELECT SUM(i.final_amount) FROM invoices i WHERE i.shift_id = s.id), 0) AS shift_revenue
     FROM shifts s
     JOIN counters c ON c.id = s.counter_id
     JOIN users u ON u.id = s.cashier_id
     WHERE s.status = "open"
     ORDER BY s.opened_at DESC'
)->fetchAll();

$lowStock = $pdo->query(
    'SELECT id, sku, barcode, name, unit, stock_qty, min_stock
     FROM products
     WHERE is_active = 1 AND stock_qty <= min_stock
     ORDER BY stock_qty ASC
     LIMIT 10'
)->fetchAll();

$recentInvoices = $pdo->query(
    'SELECT i.*, c.code AS counter_code, u.full_name AS cashier_name
     FROM invoices i
     JOIN counters c ON c.id = i.counter_id
     JOIN users u ON u.id = i.cashier_id
     ORDER BY i.created_at DESC
     LIMIT 8'
)->fetchAll();

$pageTitle = t('dash.title');
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0"><?= te('dash.heading') ?></h4>
        <small class="text-muted"><?= te('dash.greeting', ['name' => $user['full_name'], 'date' => date('d/m/Y')]) ?></small>
    </div>
    <div class="d-flex gap-2">
        <?php if (has_role(['admin', 'cashier'])): ?>
            <a href="/pos/index.php" class="btn btn-primary">
                <i class="bi bi-upc-scan"></i> <?= te('dash.btn_pos') ?>
            </a>
        <?php endif; ?>
        <?php if (has_role(['admin', 'warehouse'])): ?>
            <a href="/warehouse/import.php" class="btn btn-outline-success">
                <i class="bi bi-box-arrow-in-down"></i> <?= te('dash.btn_import') ?>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat bg-white p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium"><?= te('dash.today_revenue') ?></div>
                    <div class="fs-4 fw-bold text-primary num-tabular mt-1"><?= format_vnd($today['revenue']) ?></div>
                    <div class="small text-muted mt-1"><?= te('dash.invoices_count', ['count' => (int)$today['invoice_count']]) ?></div>
                </div>
                <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-cash-stack"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat bg-white p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium"><?= te('dash.today_cost') ?></div>
                    <div class="fs-4 fw-bold text-secondary num-tabular mt-1"><?= format_vnd($today['cost']) ?></div>
                    <div class="small text-muted mt-1"><?= te('dash.avg_cost_note') ?></div>
                </div>
                <span class="stat-icon bg-secondary-subtle text-secondary"><i class="bi bi-box-seam"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat bg-white p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium"><?= te('dash.today_profit') ?></div>
                    <div class="fs-4 fw-bold text-success num-tabular mt-1"><?= format_vnd($todayGrossProfit) ?></div>
                    <div class="small text-muted mt-1">
                        <?= te('dash.margin', ['pct' => (float)$today['revenue'] > 0 ? number_format(($todayGrossProfit / (float)$today['revenue']) * 100, 1) : '0.0']) ?>
                    </div>
                </div>
                <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-graph-up-arrow"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat bg-white p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium"><?= te('dash.open_counters') ?></div>
                    <div class="fs-4 fw-bold text-info num-tabular mt-1"><?= te('dash.counters_unit', ['count' => count($openShifts)]) ?></div>
                    <div class="small text-muted mt-1"><?= te('dash.parallel_note') ?></div>
                </div>
                <span class="stat-icon bg-info-subtle text-info"><i class="bi bi-display"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-stat bg-white h-100">
            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-display text-primary"></i> <?= te('dash.open_counters') ?></span>
                <?php if (has_role(['admin', 'cashier'])): ?>
                    <a href="/shifts/index.php" class="btn btn-sm btn-outline-primary"><?= te('dash.manage_shifts') ?></a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th><?= te('dash.col_counter') ?></th>
                                <th><?= te('dash.col_cashier') ?></th>
                                <th><?= te('dash.col_opened_at') ?></th>
                                <th class="text-end"><?= te('dash.col_shift_revenue') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$openShifts): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3"><?= te('dash.no_open_shifts') ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($openShifts as $s): ?>
                            <tr>
                                <td><span class="badge bg-success"><?= e($s['counter_code']) ?></span> <?= e($s['counter_name']) ?></td>
                                <td><?= e($s['cashier_name']) ?></td>
                                <td><?= date('H:i d/m', strtotime($s['opened_at'])) ?></td>
                                <td class="text-end fw-semibold"><?= format_vnd($s['shift_revenue']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-stat bg-white h-100">
            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-triangle text-warning"></i> <?= te('dash.low_stock_title') ?></span>
                <?php if (has_role(['admin', 'warehouse'])): ?>
                    <a href="/warehouse/import.php" class="btn btn-sm btn-outline-success"><?= te('dash.import_more') ?></a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th><?= te('dash.col_code') ?></th>
                                <th><?= te('dash.col_product') ?></th>
                                <th class="text-end"><?= te('dash.col_current_stock') ?></th>
                                <th class="text-end"><?= te('dash.col_min_stock') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$lowStock): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3"><?= te('dash.stock_ok') ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($lowStock as $p): ?>
                            <tr>
                                <td><code><?= e($p['sku']) ?></code></td>
                                <td><?= e($p['name']) ?></td>
                                <td class="text-end fw-bold text-danger"><?= (int)$p['stock_qty'] ?> <?= e($p['unit']) ?></td>
                                <td class="text-end text-muted"><?= (int)$p['min_stock'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-receipt text-primary"></i> <?= te('dash.recent_invoices') ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th><?= te('dash.col_invoice_code') ?></th>
                                <th><?= te('dash.col_counter') ?></th>
                                <th><?= te('dash.col_cashier') ?></th>
                                <th><?= te('dash.col_payment') ?></th>
                                <th class="text-end"><?= te('common.total') ?></th>
                                <th><?= te('common.time') ?></th>
                                <th class="text-end"><?= te('dash.col_receipt') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$recentInvoices): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3"><?= te('dash.no_invoices') ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($recentInvoices as $inv): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($inv['invoice_code']) ?></td>
                                <td><span class="badge bg-secondary"><?= e($inv['counter_code']) ?></span></td>
                                <td><?= e($inv['cashier_name']) ?></td>
                                <td><?= e(payment_label($inv['payment_method'])) ?></td>
                                <td class="text-end fw-bold"><?= format_vnd($inv['final_amount']) ?></td>
                                <td><?= date('H:i d/m/Y', strtotime($inv['created_at'])) ?></td>
                                <td class="text-end">
                                    <a href="/pos/receipt.php?id=<?= (int)$inv['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-printer"></i> <?= te('common.print') ?>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
