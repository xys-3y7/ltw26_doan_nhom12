<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'warehouse']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $reason = trim($_POST['reason'] ?? 'Kiểm kho định kỳ');
    $note   = trim($_POST['note'] ?? '');
    $actualMap = $_POST['actual_qty'] ?? [];

    if (!is_array($actualMap) || count($actualMap) === 0) {
        flash_set('danger', 'Không có dữ liệu kiểm kho.');
        redirect('/warehouse/stocktake.php');
    }

    try {
        $pdo->beginTransaction();

        $adjCode = generate_doc_code('KK');
        $lockProd = $pdo->prepare('SELECT id, stock_qty, avg_cost FROM products WHERE id = ? FOR UPDATE');
        $diffs = [];

        foreach ($actualMap as $pidStr => $actualVal) {
            if ($actualVal === '' || $actualVal === null) {
                continue;
            }
            $pid = (int)$pidStr;
            $actualQty = max(0, (int)$actualVal);

            $lockProd->execute([$pid]);
            $prod = $lockProd->fetch();
            if (!$prod) {
                continue;
            }
            $sysQty = (int)$prod['stock_qty'];
            $diffQty = $actualQty - $sysQty;
            if ($diffQty === 0) {
                continue;
            }

            $diffs[] = [
                'product_id' => $pid,
                'system_qty' => $sysQty,
                'actual_qty' => $actualQty,
                'diff_qty'   => $diffQty,
                'unit_cost'  => (float)$prod['avg_cost'],
            ];
        }

        if (empty($diffs)) {
            $pdo->rollBack();
            flash_set('info', 'Không có sản phẩm nào chênh lệch so với tồn hệ thống.');
            redirect('/warehouse/stocktake.php');
        }

        $insAdj = $pdo->prepare('INSERT INTO stock_adjustments (adjustment_code, user_id, reason, note) VALUES (?, ?, ?, ?)');
        $insAdj->execute([$adjCode, $user['id'], $reason, $note]);
        $adjId = (int)$pdo->lastInsertId();

        $insItem = $pdo->prepare(
            'INSERT INTO stock_adjustment_items (adjustment_id, product_id, system_qty, actual_qty, diff_qty, unit_cost)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $updProd = $pdo->prepare('UPDATE products SET stock_qty = ? WHERE id = ?');
        $insMov  = $pdo->prepare(
            'INSERT INTO stock_movements (product_id, type, ref_code, qty_change, qty_after, unit_cost, avg_cost_after, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($diffs as $d) {
            $insItem->execute([$adjId, $d['product_id'], $d['system_qty'], $d['actual_qty'], $d['diff_qty'], $d['unit_cost']]);
            $updProd->execute([$d['actual_qty'], $d['product_id']]);
            $movType = $d['diff_qty'] > 0 ? 'adjust_in' : 'adjust_out';
            $insMov->execute([
                $d['product_id'],
                $movType,
                $adjCode,
                $d['diff_qty'],
                $d['actual_qty'],
                $d['unit_cost'],
                $d['unit_cost'],
                $user['id'],
            ]);
        }

        $pdo->commit();
        flash_set('success', 'Đã lưu phiếu kiểm kho ' . $adjCode . ' và cập nhật tồn kho cho ' . count($diffs) . ' sản phẩm.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('danger', 'Lỗi kiểm kho: ' . $e->getMessage());
    }
    redirect('/warehouse/stocktake.php');
}

$products = $pdo->query('SELECT id, sku, barcode, name, unit, stock_qty, avg_cost FROM products WHERE is_active = 1 ORDER BY name ASC')->fetchAll();
$adjustments = $pdo->query(
    'SELECT a.*, u.full_name AS user_name,
            (SELECT COUNT(*) FROM stock_adjustment_items i WHERE i.adjustment_id = a.id) AS item_count
     FROM stock_adjustments a
     JOIN users u ON u.id = a.user_id
     ORDER BY a.created_at DESC
     LIMIT 15'
)->fetchAll();

$pageTitle = 'Kiểm kho & Điều chỉnh tồn';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Kiểm kho &amp; Điều chỉnh tồn</h4>
        <small class="text-muted">Nhập số lượng thực tế kiểm đếm; hệ thống tự điều chỉnh các mặt hàng có chênh lệch</small>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold">Phiếu kiểm kho mới</div>
            <div class="card-body">
                <form method="post" onsubmit="return confirm('Xác nhận cập nhật tồn kho theo số lượng thực tế đã nhập?');">
                    <?= csrf_field() ?>
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Lý do kiểm kho</label>
                            <input type="text" name="reason" class="form-control form-control-sm" value="Kiểm kho cuối ngày" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Ghi chú</label>
                            <input type="text" name="note" class="form-control form-control-sm" placeholder="Ghi chú thêm nếu có hư hỏng, thất thoát...">
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 55vh; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle small">
                            <thead class="table-light">
                                <tr>
                                    <th>SKU</th>
                                    <th>Sản phẩm</th>
                                    <th class="text-end">Tồn hệ thống</th>
                                    <th class="text-end" style="width: 130px;">Tồn thực tế</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td><code><?= e($p['sku']) ?></code></td>
                                    <td><?= e($p['name']) ?></td>
                                    <td class="text-end fw-semibold"><?= (int)$p['stock_qty'] ?> <?= e($p['unit']) ?></td>
                                    <td class="text-end">
                                        <input type="number" name="actual_qty[<?= (int)$p['id'] ?>]"
                                               class="form-control form-control-sm text-end"
                                               min="0" placeholder="<?= (int)$p['stock_qty'] ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <button type="submit" class="btn btn-primary mt-3">
                        <i class="bi bi-clipboard-check"></i> Lưu kết quả kiểm kho
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold">Lịch sử kiểm kho</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Mã phiếu</th>
                            <th>Lý do</th>
                            <th class="text-end">Số SP lệch</th>
                            <th>Ngày</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$adjustments): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">Chưa có phiếu kiểm kho nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($adjustments as $a): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($a['adjustment_code']) ?></td>
                            <td><?= e($a['reason']) ?></td>
                            <td class="text-end"><?= (int)$a['item_count'] ?></td>
                            <td><?= date('H:i d/m', strtotime($a['created_at'])) ?></td>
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
