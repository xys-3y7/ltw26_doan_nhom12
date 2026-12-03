<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'cashier']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pos/index.php');
}
csrf_verify();

$shift = get_open_shift_for_user($user['id']);
if (!$shift) {
    flash_set('warning', 'Bạn cần mở ca trước khi lập hóa đơn.');
    redirect('/shifts/open.php');
}

$itemsJson = $_POST['cart_json'] ?? '[]';
$items = json_decode($itemsJson, true);
if (!is_array($items) || count($items) === 0) {
    flash_set('danger', 'Giỏ hàng trống, không thể thanh toán.');
    redirect('/pos/index.php');
}

$discount = max(0, (float)($_POST['discount_amount'] ?? 0));
$paymentMethod = $_POST['payment_method'] ?? 'cash';
if (!in_array($paymentMethod, ['cash', 'transfer', 'card'], true)) {
    $paymentMethod = 'cash';
}
$amountReceived = max(0, (float)($_POST['amount_received'] ?? 0));

$pdo = db();
try {
    $pdo->beginTransaction();

    $totalAmount = 0.0;
    $totalCost   = 0.0;
    $resolvedItems = [];

    $lockStmt = $pdo->prepare('SELECT id, name, selling_price, avg_cost, stock_qty FROM products WHERE id = ? AND is_active = 1 FOR UPDATE');

    foreach ($items as $item) {
        $pid = (int)($item['id'] ?? 0);
        $qty = (int)($item['qty'] ?? 0);
        if ($pid <= 0 || $qty <= 0) {
            continue;
        }

        $lockStmt->execute([$pid]);
        $product = $lockStmt->fetch();
        if (!$product) {
            throw new RuntimeException('Sản phẩm ID ' . $pid . ' không tồn tại hoặc đã ngừng bán.');
        }
        if ((int)$product['stock_qty'] < $qty) {
            throw new RuntimeException('Sản phẩm "' . $product['name'] . '" chỉ còn ' . $product['stock_qty'] . ' trong kho.');
        }

        $unitPrice = (float)$product['selling_price'];
        $unitCost  = (float)$product['avg_cost'];
        $lineTotal = $unitPrice * $qty;
        $lineCost  = $unitCost * $qty;

        $totalAmount += $lineTotal;
        $totalCost   += $lineCost;

        $resolvedItems[] = [
            'product_id' => $pid,
            'qty'        => $qty,
            'unit_price' => $unitPrice,
            'unit_cost'  => $unitCost,
            'line_total' => $lineTotal,
            'line_cost'  => $lineCost,
            'new_stock'  => (int)$product['stock_qty'] - $qty,
        ];
    }

    if (empty($resolvedItems)) {
        throw new RuntimeException('Không có sản phẩm hợp lệ trong giỏ hàng.');
    }

    $discount = min($discount, $totalAmount);
    $finalAmount = $totalAmount - $discount;

    if ($paymentMethod !== 'cash') {
        $amountReceived = $finalAmount;
        $changeAmount = 0.0;
    } else {
        if ($amountReceived < $finalAmount) {
            $amountReceived = $finalAmount;
        }
        $changeAmount = $amountReceived - $finalAmount;
    }

    $invoiceCode = generate_doc_code('HD');

    $invStmt = $pdo->prepare(
        'INSERT INTO invoices (invoice_code, shift_id, counter_id, cashier_id, total_amount, discount_amount, final_amount, total_cost, payment_method, amount_received, change_amount)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $invStmt->execute([
        $invoiceCode,
        $shift['id'],
        $shift['counter_id'],
        $user['id'],
        $totalAmount,
        $discount,
        $finalAmount,
        $totalCost,
        $paymentMethod,
        $amountReceived,
        $changeAmount,
    ]);
    $invoiceId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        'INSERT INTO invoice_items (invoice_id, product_id, qty, unit_price, unit_cost, line_total, line_cost)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $updStock = $pdo->prepare('UPDATE products SET stock_qty = ? WHERE id = ?');
    $movStmt  = $pdo->prepare(
        'INSERT INTO stock_movements (product_id, type, ref_code, qty_change, qty_after, unit_cost, avg_cost_after, created_by)
         VALUES (?, "sale", ?, ?, ?, ?, ?, ?)'
    );

    foreach ($resolvedItems as $ri) {
        $itemStmt->execute([
            $invoiceId,
            $ri['product_id'],
            $ri['qty'],
            $ri['unit_price'],
            $ri['unit_cost'],
            $ri['line_total'],
            $ri['line_cost'],
        ]);
        $updStock->execute([$ri['new_stock'], $ri['product_id']]);
        $movStmt->execute([
            $ri['product_id'],
            $invoiceCode,
            -$ri['qty'],
            $ri['new_stock'],
            $ri['unit_cost'],
            $ri['unit_cost'],
            $user['id'],
        ]);
    }

    $pdo->commit();
    redirect('/pos/receipt.php?id=' . $invoiceId);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Thanh toán thất bại: ' . $e->getMessage());
    redirect('/pos/index.php');
}
