<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'warehouse']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $reason = trim($_POST['reason'] ?? t('stocktake.default_reason'));
    $note   = trim($_POST['note'] ?? '');
    $actualMap = $_POST['actual_qty'] ?? [];

    if (!is_array($actualMap) || count($actualMap) === 0) {
        flash_set('danger', t('stocktake.err_empty'));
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
            flash_set('info', t('stocktake.no_diff'));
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
        flash_set('success', t('stocktake.success', ['code' => $adjCode, 'count' => count($diffs)]));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('danger', t('stocktake.err', ['msg' => $e->getMessage()]));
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

$pageTitle = t('stocktake.title');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0"><?= te('stocktake.title') ?></h4>
        <small class="text-muted"><?= te('stocktake.subheading') ?></small>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('stocktake.new_heading') ?></div>
            <div class="card-body">
                <form method="post" onsubmit="return confirm(<?= json_encode(t('stocktake.confirm')) ?>);">
                    <?= csrf_field() ?>
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold"><?= te('stocktake.reason') ?></label>
                            <input type="text" name="reason" class="form-control form-control-sm" value="<?= te('stocktake.default_reason') ?>" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold"><?= te('common.note') ?></label>
                            <input type="text" name="note" class="form-control form-control-sm" placeholder="<?= te('stocktake.note_placeholder') ?>">
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 55vh; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle small">
                            <thead class="table-light">
                                <tr>
                                    <th>SKU</th>
                                    <th><?= te('dash.col_product') ?></th>
                                    <th class="text-end"><?= te('stocktake.col_sys_qty') ?></th>
                                    <th class="text-end" style="width: 130px;"><?= te('stocktake.col_actual_qty') ?></th>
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
                        <i class="bi bi-clipboard-check"></i> <?= te('stocktake.submit') ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('stocktake.history_heading') ?></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th><?= te('stocktake.col_code') ?></th>
                            <th><?= te('stocktake.col_reason') ?></th>
                            <th class="text-end"><?= te('stocktake.col_diff_count') ?></th>
                            <th><?= te('common.date') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$adjustments): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3"><?= te('stocktake.empty') ?></td></tr>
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
