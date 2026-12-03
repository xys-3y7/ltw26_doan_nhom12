<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin']);

$pdo = db();
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-6 days'));
$to   = $_GET['to'] ?? date('Y-m-d');

// 1. Tổng quan kỳ báo cáo
$sumStmt = $pdo->prepare(
    'SELECT
        COUNT(*) AS invoice_count,
        COALESCE(SUM(final_amount), 0) AS revenue,
        COALESCE(SUM(total_cost), 0) AS cost
     FROM invoices
     WHERE DATE(created_at) BETWEEN ? AND ?'
);
$sumStmt->execute([$from, $to]);
$sum = $sumStmt->fetch();
$grossProfit = (float)$sum['revenue'] - (float)$sum['cost'];
$margin = (float)$sum['revenue'] > 0 ? ($grossProfit / (float)$sum['revenue']) * 100 : 0;

// 2. Doanh thu & Lãi gộp theo ngày
$dailyStmt = $pdo->prepare(
    'SELECT
        DATE(created_at) AS sale_date,
        COUNT(*) AS invoice_count,
        SUM(final_amount) AS revenue,
        SUM(total_cost) AS cost,
        SUM(final_amount - total_cost) AS profit
     FROM invoices
     WHERE DATE(created_at) BETWEEN ? AND ?
     GROUP BY DATE(created_at)
     ORDER BY sale_date DESC'
);
$dailyStmt->execute([$from, $to]);
$dailyRows = $dailyStmt->fetchAll();

// 3. Doanh thu & Lãi gộp theo ca
$shiftStmt = $pdo->prepare(
    'SELECT
        s.id, s.opened_at, s.closed_at, s.status, s.cash_difference,
        c.code AS counter_code, c.name AS counter_name,
        u.full_name AS cashier_name,
        COUNT(i.id) AS invoice_count,
        COALESCE(SUM(i.final_amount), 0) AS revenue,
        COALESCE(SUM(i.total_cost), 0) AS cost,
        COALESCE(SUM(i.final_amount - i.total_cost), 0) AS profit
     FROM shifts s
     JOIN counters c ON c.id = s.counter_id
     JOIN users u ON u.id = s.cashier_id
     LEFT JOIN invoices i ON i.shift_id = s.id
     WHERE DATE(s.opened_at) BETWEEN ? AND ?
     GROUP BY s.id
     ORDER BY s.opened_at DESC'
);
$shiftStmt->execute([$from, $to]);
$shiftRows = $shiftStmt->fetchAll();

// 4. Top sản phẩm bán chạy
$topStmt = $pdo->prepare(
    'SELECT
        p.sku, p.name, p.unit,
        SUM(ii.qty) AS total_qty,
        SUM(ii.line_total) AS revenue,
        SUM(ii.line_cost) AS cost,
        SUM(ii.line_total - ii.line_cost) AS profit
     FROM invoice_items ii
     JOIN invoices i ON i.id = ii.invoice_id
     JOIN products p ON p.id = ii.product_id
     WHERE DATE(i.created_at) BETWEEN ? AND ?
     GROUP BY ii.product_id
     ORDER BY total_qty DESC
     LIMIT 15'
);
$topStmt->execute([$from, $to]);
$topProducts = $topStmt->fetchAll();

$pageTitle = 'Báo cáo Doanh thu & Lãi gộp';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Báo cáo Doanh thu &amp; Lãi gộp</h4>
        <small class="text-muted">Phân tích theo ngày, theo ca làm việc và mặt hàng bán chạy</small>
    </div>
    <form method="get" class="d-flex align-items-center gap-2">
        <label class="small text-muted">Từ:</label>
        <input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>">
        <label class="small text-muted">Đến:</label>
        <input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>">
        <button type="submit" class="btn btn-sm btn-primary">Xem báo cáo</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-stat bg-white p-3">
            <div class="text-muted small">Tổng doanh thu</div>
            <div class="fs-4 fw-bold text-primary"><?= format_vnd($sum['revenue']) ?></div>
            <div class="small text-muted"><?= (int)$sum['invoice_count'] ?> hóa đơn</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat bg-white p-3">
            <div class="text-muted small">Tổng giá vốn</div>
            <div class="fs-4 fw-bold text-secondary"><?= format_vnd($sum['cost']) ?></div>
            <div class="small text-muted">Theo giá vốn bình quân</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat bg-white p-3">
            <div class="text-muted small">Tổng lãi gộp</div>
            <div class="fs-4 fw-bold text-success"><?= format_vnd($grossProfit) ?></div>
            <div class="small text-muted">Doanh thu - Giá vốn</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat bg-white p-3">
            <div class="text-muted small">Tỷ suất lãi gộp</div>
            <div class="fs-4 fw-bold text-info"><?= number_format($margin, 1) ?>%</div>
            <div class="small text-muted">Trên tổng doanh thu</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card card-stat bg-white h-100">
            <div class="card-header bg-white fw-bold">Doanh thu &amp; Lãi gộp theo ngày</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Ngày</th>
                            <th class="text-end">HĐ</th>
                            <th class="text-end">Doanh thu</th>
                            <th class="text-end">Lãi gộp</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$dailyRows): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">Không có dữ liệu trong khoảng ngày này.</td></tr>
                    <?php else: ?>
                        <?php foreach ($dailyRows as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= date('d/m/Y', strtotime($r['sale_date'])) ?></td>
                            <td class="text-end"><?= (int)$r['invoice_count'] ?></td>
                            <td class="text-end fw-semibold"><?= format_vnd($r['revenue']) ?></td>
                            <td class="text-end text-success fw-semibold"><?= format_vnd($r['profit']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-stat bg-white h-100">
            <div class="card-header bg-white fw-bold">Doanh thu &amp; Lãi gộp theo ca</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Ca / Quầy</th>
                                <th>Thu ngân</th>
                                <th class="text-end">HĐ</th>
                                <th class="text-end">Doanh thu</th>
                                <th class="text-end">Lãi gộp</th>
                                <th class="text-end">Lệch tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$shiftRows): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">Không có ca nào trong khoảng ngày này.</td></tr>
                        <?php else: ?>
                            <?php foreach ($shiftRows as $s): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-secondary"><?= e($s['counter_code']) ?></span>
                                    <div class="text-muted"><?= date('H:i d/m', strtotime($s['opened_at'])) ?></div>
                                </td>
                                <td><?= e($s['cashier_name']) ?></td>
                                <td class="text-end"><?= (int)$s['invoice_count'] ?></td>
                                <td class="text-end fw-semibold"><?= format_vnd($s['revenue']) ?></td>
                                <td class="text-end text-success fw-semibold"><?= format_vnd($s['profit']) ?></td>
                                <td class="text-end">
                                    <?= $s['cash_difference'] !== null ? format_vnd($s['cash_difference']) : '<span class="badge bg-success">Mở</span>' ?>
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

    <div class="col-12">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold">Top sản phẩm bán chạy</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>SKU</th>
                            <th>Sản phẩm</th>
                            <th class="text-end">SL bán</th>
                            <th class="text-end">Doanh thu</th>
                            <th class="text-end">Giá vốn</th>
                            <th class="text-end">Lãi gộp</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$topProducts): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Chưa có dữ liệu bán hàng.</td></tr>
                    <?php else: ?>
                        <?php foreach ($topProducts as $tp): ?>
                        <tr>
                            <td><code><?= e($tp['sku']) ?></code></td>
                            <td class="fw-semibold"><?= e($tp['name']) ?></td>
                            <td class="text-end fw-bold"><?= (int)$tp['total_qty'] ?> <?= e($tp['unit']) ?></td>
                            <td class="text-end"><?= format_vnd($tp['revenue']) ?></td>
                            <td class="text-end text-muted"><?= format_vnd($tp['cost']) ?></td>
                            <td class="text-end text-success fw-bold"><?= format_vnd($tp['profit']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
