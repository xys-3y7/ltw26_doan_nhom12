<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'cashier']);

$id = (int)($_GET['id'] ?? 0);
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT i.*, c.code AS counter_code, c.name AS counter_name, u.full_name AS cashier_name
     FROM invoices i
     JOIN counters c ON c.id = i.counter_id
     JOIN users u ON u.id = i.cashier_id
     WHERE i.id = ?'
);
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    flash_set('danger', 'Không tìm thấy hóa đơn.');
    redirect('/pos/index.php');
}

$itemsStmt = $pdo->prepare(
    'SELECT ii.*, p.name AS product_name, p.unit
     FROM invoice_items ii
     JOIN products p ON p.id = ii.product_id
     WHERE ii.invoice_id = ?'
);
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Phiếu thanh toán ' . $invoice['invoice_code'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-print-none text-center mb-3">
    <button onclick="window.print()" class="btn btn-primary">
        <i class="bi bi-printer"></i> In phiếu thanh toán
    </button>
    <a href="/pos/index.php" class="btn btn-success ms-2">
        <i class="bi bi-plus-circle"></i> Bán đơn mới
    </a>
    <a href="/index.php" class="btn btn-outline-secondary ms-2">Về trang chủ</a>
</div>

<div class="receipt-box">
    <div class="text-center mb-2">
        <div class="fw-bold fs-6">QUẦY BÁN HÀNG HỘI SINH VIÊN</div>
        <div><?= e($invoice['counter_name']) ?> (<?= e($invoice['counter_code']) ?>)</div>
        <div>--------------------------------</div>
        <div class="fw-bold">PHIẾU THANH TOÁN</div>
    </div>

    <div class="mb-2">
        <div>Số HĐ: <strong><?= e($invoice['invoice_code']) ?></strong></div>
        <div>Ngày: <?= date('d/m/Y H:i:s', strtotime($invoice['created_at'])) ?></div>
        <div>Thu ngân: <?= e($invoice['cashier_name']) ?></div>
    </div>

    <div>--------------------------------</div>
    <table class="w-100 mb-2" style="border-collapse: collapse;">
        <thead>
            <tr>
                <th class="text-start">Tên hàng</th>
                <th class="text-center">SL</th>
                <th class="text-end">T.Tiền</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td colspan="3" class="pt-1"><?= e($it['product_name']) ?></td>
            </tr>
            <tr>
                <td class="ps-2 text-muted"><?= number_format((float)$it['unit_price'], 0, ',', '.') ?> x</td>
                <td class="text-center"><?= (int)$it['qty'] ?> <?= e($it['unit']) ?></td>
                <td class="text-end"><?= number_format((float)$it['line_total'], 0, ',', '.') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div>--------------------------------</div>

    <div class="d-flex justify-content-between">
        <span>Tạm tính:</span>
        <span><?= format_vnd($invoice['total_amount']) ?></span>
    </div>
    <?php if ((float)$invoice['discount_amount'] > 0): ?>
    <div class="d-flex justify-content-between">
        <span>Giảm giá:</span>
        <span>-<?= format_vnd($invoice['discount_amount']) ?></span>
    </div>
    <?php endif; ?>
    <div class="d-flex justify-content-between fw-bold fs-6 mt-1">
        <span>TỔNG CỘNG:</span>
        <span><?= format_vnd($invoice['final_amount']) ?></span>
    </div>
    <div class="d-flex justify-content-between mt-1">
        <span>Thanh toán (<?= e(payment_label($invoice['payment_method'])) ?>):</span>
        <span><?= format_vnd($invoice['amount_received']) ?></span>
    </div>
    <?php if ($invoice['payment_method'] === 'cash'): ?>
    <div class="d-flex justify-content-between">
        <span>Tiền thối lại:</span>
        <span><?= format_vnd($invoice['change_amount']) ?></span>
    </div>
    <?php endif; ?>

    <div class="text-center mt-3">
        <div>--------------------------------</div>
        <div>Cảm ơn bạn đã ủng hộ Hội Sinh viên!</div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
