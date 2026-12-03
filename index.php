<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$pdo = db();

// Thống kê hôm nay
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

// Các quầy đang mở ca
$openShifts = $pdo->query(
    'SELECT s.*, c.code AS counter_code, c.name AS counter_name, u.full_name AS cashier_name,
            COALESCE((SELECT SUM(i.final_amount) FROM invoices i WHERE i.shift_id = s.id), 0) AS shift_revenue
     FROM shifts s
     JOIN counters c ON c.id = s.counter_id
     JOIN users u ON u.id = s.cashier_id
     WHERE s.status = "open"
     ORDER BY s.opened_at DESC'
)->fetchAll();

// Sản phẩm sắp hết hàng
$lowStock = $pdo->query(
    'SELECT id, sku, barcode, name, unit, stock_qty, min_stock
     FROM products
     WHERE is_active = 1 AND stock_qty <= min_stock
     ORDER BY stock_qty ASC
     LIMIT 10'
)->fetchAll();

// Hóa đơn gần nhất
$recentInvoices = $pdo->query(
    'SELECT i.*, c.code AS counter_code, u.full_name AS cashier_name
     FROM invoices i
     JOIN counters c ON c.id = i.counter_id
     JOIN users u ON u.id = i.cashier_id
     ORDER BY i.created_at DESC
     LIMIT 8'
)->fetchAll();

$pageTitle = 'Tổng quan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Bảng điều khiển</h4>
        <small class="text-muted">Xin chào, <?= e($user['full_name']) ?> — <?= date('d/m/Y') ?></small>
    </div>
    <div class="d-flex gap-2">
        <?php if (has_role(['admin', 'cashier'])): ?>
            <a href="/pos/index.php" class="btn btn-primary">
                <i class="bi bi-upc-scan"></i> Vào màn hình Bán hàng
            </a>
        <?php endif; ?>
        <?php if (has_role(['admin', 'warehouse'])): ?>
            <a href="/warehouse/import.php" class="btn btn-outline-success">
                <i class="bi bi-box-arrow-in-down"></i> Nhập kho
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat bg-white p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium">Doanh thu hôm nay</div>
                    <div class="fs-4 fw-bold text-primary num-tabular mt-1"><?= format_vnd($today['revenue']) ?></div>
                    <div class="small text-muted mt-1"><?= (int)$today['invoice_count'] ?> hóa đơn</div>
                </div>
                <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-cash-stack"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat bg-white p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium">Giá vốn hôm nay</div>
                    <div class="fs-4 fw-bold text-secondary num-tabular mt-1"><?= format_vnd($today['cost']) ?></div>
                    <div class="small text-muted mt-1">Theo giá vốn bình quân</div>
                </div>
                <span class="stat-icon bg-secondary-subtle text-secondary"><i class="bi bi-box-seam"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat bg-white p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium">Lãi gộp hôm nay</div>
                    <div class="fs-4 fw-bold text-success num-tabular mt-1"><?= format_vnd($todayGrossProfit) ?></div>
                    <div class="small text-muted mt-1">
                        Biên lãi: <?= (float)$today['revenue'] > 0 ? number_format(($todayGrossProfit / (float)$today['revenue']) * 100, 1) : '0.0' ?>%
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
                    <div class="text-muted small fw-medium">Quầy đang mở ca</div>
                    <div class="fs-4 fw-bold text-info num-tabular mt-1"><?= count($openShifts) ?> quầy</div>
                    <div class="small text-muted mt-1">Hoạt động song song</div>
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
                <span><i class="bi bi-display text-primary"></i> Quầy đang mở ca</span>
                <?php if (has_role(['admin', 'cashier'])): ?>
                    <a href="/shifts/index.php" class="btn btn-sm btn-outline-primary">Quản lý ca</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Quầy</th>
                                <th>Thu ngân</th>
                                <th>Mở lúc</th>
                                <th class="text-end">Doanh thu ca</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$openShifts): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Hiện chưa có quầy nào mở ca.</td></tr>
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
                <span><i class="bi bi-exclamation-triangle text-warning"></i> Cảnh báo tồn kho thấp</span>
                <?php if (has_role(['admin', 'warehouse'])): ?>
                    <a href="/warehouse/import.php" class="btn btn-sm btn-outline-success">Nhập thêm</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Mã</th>
                                <th>Sản phẩm</th>
                                <th class="text-end">Tồn hiện tại</th>
                                <th class="text-end">Tối thiểu</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$lowStock): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Tồn kho ổn định.</td></tr>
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
                <i class="bi bi-receipt text-primary"></i> Hóa đơn gần đây
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Mã HĐ</th>
                                <th>Quầy</th>
                                <th>Thu ngân</th>
                                <th>Thanh toán</th>
                                <th class="text-end">Tổng tiền</th>
                                <th>Thời gian</th>
                                <th class="text-end">Phiếu</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$recentInvoices): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">Chưa có hóa đơn nào.</td></tr>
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
                                        <i class="bi bi-printer"></i> In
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
