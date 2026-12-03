<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'warehouse']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $supplierId = (int)($_POST['supplier_id'] ?? 0) ?: null;
    $note = trim($_POST['note'] ?? '');
    $items = json_decode($_POST['items_json'] ?? '[]', true);

    if (!is_array($items) || count($items) === 0) {
        flash_set('danger', t('import.err_empty'));
        redirect('/warehouse/import.php');
    }

    try {
        $pdo->beginTransaction();

        $receiptCode = generate_doc_code('PN');
        $totalAmount = 0.0;
        $resolved = [];

        $lockProd = $pdo->prepare('SELECT id, name, stock_qty, avg_cost FROM products WHERE id = ? FOR UPDATE');

        foreach ($items as $it) {
            $pid = (int)($it['product_id'] ?? 0);
            $qty = (int)($it['qty'] ?? 0);
            $importPrice = max(0, (float)($it['import_price'] ?? 0));
            if ($pid <= 0 || $qty <= 0) {
                continue;
            }

            $lockProd->execute([$pid]);
            $prod = $lockProd->fetch();
            if (!$prod) {
                throw new RuntimeException(t('import.err_not_found'));
            }

            $oldQty = (int)$prod['stock_qty'];
            $oldAvg = (float)$prod['avg_cost'];
            $newAvg = calculate_weighted_avg_cost($oldQty, $oldAvg, $qty, $importPrice);
            $newQty = $oldQty + $qty;
            $lineTotal = $qty * $importPrice;
            $totalAmount += $lineTotal;

            $resolved[] = [
                'product_id'   => $pid,
                'qty'          => $qty,
                'import_price' => $importPrice,
                'line_total'   => $lineTotal,
                'new_qty'      => $newQty,
                'new_avg'      => $newAvg,
            ];
        }

        if (empty($resolved)) {
            throw new RuntimeException(t('import.err_no_lines'));
        }

        $insRec = $pdo->prepare(
            'INSERT INTO stock_receipts (receipt_code, supplier_id, user_id, total_amount, note)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insRec->execute([$receiptCode, $supplierId, $user['id'], $totalAmount, $note]);
        $receiptId = (int)$pdo->lastInsertId();

        $insItem = $pdo->prepare(
            'INSERT INTO stock_receipt_items (receipt_id, product_id, qty, import_price, line_total)
             VALUES (?, ?, ?, ?, ?)'
        );
        $updProd = $pdo->prepare('UPDATE products SET stock_qty = ?, avg_cost = ? WHERE id = ?');
        $insMov  = $pdo->prepare(
            'INSERT INTO stock_movements (product_id, type, ref_code, qty_change, qty_after, unit_cost, avg_cost_after, created_by)
             VALUES (?, "import", ?, ?, ?, ?, ?, ?)'
        );

        foreach ($resolved as $r) {
            $insItem->execute([$receiptId, $r['product_id'], $r['qty'], $r['import_price'], $r['line_total']]);
            $updProd->execute([$r['new_qty'], $r['new_avg'], $r['product_id']]);
            $insMov->execute([
                $r['product_id'],
                $receiptCode,
                $r['qty'],
                $r['new_qty'],
                $r['import_price'],
                $r['new_avg'],
                $user['id'],
            ]);
        }

        $pdo->commit();
        flash_set('success', t('import.success', ['code' => $receiptCode]));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('danger', t('import.err', ['msg' => $e->getMessage()]));
    }
    redirect('/warehouse/import.php');
}

$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY name ASC')->fetchAll();
$products  = $pdo->query('SELECT id, sku, barcode, name, unit, avg_cost, stock_qty FROM products WHERE is_active = 1 ORDER BY name ASC')->fetchAll();
$receipts  = $pdo->query(
    'SELECT r.*, s.name AS supplier_name, u.full_name AS user_name
     FROM stock_receipts r
     LEFT JOIN suppliers s ON s.id = r.supplier_id
     JOIN users u ON u.id = r.user_id
     ORDER BY r.created_at DESC
     LIMIT 20'
)->fetchAll();

$pageTitle = t('import.title');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0"><?= te('import.title') ?></h4>
        <small class="text-muted"><?= te('import.subheading') ?></small>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('import.form_heading') ?></div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold"><?= te('import.select_product') ?></label>
                        <select id="prodSelect" class="form-select form-select-sm">
                            <?php foreach ($products as $p): ?>
                                <option value="<?= (int)$p['id'] ?>"
                                        data-name="<?= e($p['name']) ?>"
                                        data-unit="<?= e($p['unit']) ?>"
                                        data-avg="<?= (float)$p['avg_cost'] ?>"
                                        data-stock="<?= (int)$p['stock_qty'] ?>">
                                    [<?= e($p['sku']) ?>] <?= e($p['name']) ?> (<?= te('pos.stock_label') ?> <?= (int)$p['stock_qty'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold"><?= te('import.qty') ?></label>
                        <input type="number" id="qtyInput" class="form-control form-control-sm" min="1" value="10">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><?= te('import.unit_price') ?></label>
                        <input type="number" id="priceInput" class="form-control form-control-sm" min="0" step="100" value="0">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" id="addRowBtn" class="btn btn-sm btn-success w-100">
                            <i class="bi bi-plus-lg"></i> <?= te('common.add') ?>
                        </button>
                    </div>
                </div>

                <form method="post" id="importForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="items_json" id="itemsJson">

                    <table class="table table-sm table-bordered mb-3 small">
                        <thead class="table-light">
                            <tr>
                                <th><?= te('dash.col_product') ?></th>
                                <th class="text-end"><?= te('import.qty') ?></th>
                                <th class="text-end"><?= te('import.col_import_price') ?></th>
                                <th class="text-end"><?= te('import.col_new_avg') ?></th>
                                <th class="text-end"><?= te('pos.col_amount') ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="importRows">
                            <tr><td colspan="6" class="text-center text-muted py-3"><?= te('import.no_lines') ?></td></tr>
                        </tbody>
                        <tfoot>
                            <tr class="table-light fw-bold">
                                <td colspan="4" class="text-end"><?= te('import.total_amount') ?></td>
                                <td class="text-end text-primary" id="totalImportDisplay">0 đ</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold"><?= te('import.supplier') ?></label>
                            <select name="supplier_id" class="form-select form-select-sm">
                                <option value="0"><?= te('import.supplier_none') ?></option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold"><?= te('common.note') ?></label>
                            <input type="text" name="note" class="form-control form-control-sm" placeholder="<?= te('import.note_placeholder') ?>">
                        </div>
                    </div>

                    <button type="submit" id="submitImportBtn" class="btn btn-primary w-100 fw-semibold" disabled>
                        <i class="bi bi-box-arrow-in-down"></i> <?= te('import.submit') ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('import.recent_heading') ?></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th><?= te('import.col_receipt_code') ?></th>
                                <th><?= te('import.supplier') ?></th>
                                <th class="text-end"><?= te('common.total') ?></th>
                                <th><?= te('common.date') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$receipts): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3"><?= te('import.no_receipts') ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($receipts as $r): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($r['receipt_code']) ?></td>
                                <td><?= e($r['supplier_name'] ?? t('import.supplier_retail')) ?></td>
                                <td class="text-end fw-semibold"><?= format_vnd($r['total_amount']) ?></td>
                                <td><?= date('H:i d/m', strtotime($r['created_at'])) ?></td>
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

<script>
const IMPORT_I18N = <?= json_encode([
    'qty_gt0' => t('import.js_qty_gt0'),
    'no_lines' => t('import.no_lines'),
], JSON_UNESCAPED_UNICODE) ?>;
const prodSelect = document.getElementById('prodSelect');
const qtyInput = document.getElementById('qtyInput');
const priceInput = document.getElementById('priceInput');
const importRows = document.getElementById('importRows');
const submitBtn = document.getElementById('submitImportBtn');
let lines = [];

function syncDefaultPrice() {
    const opt = prodSelect.options[prodSelect.selectedIndex];
    if (opt) {
        priceInput.value = Math.round(parseFloat(opt.dataset.avg || 0));
    }
}
prodSelect.addEventListener('change', syncDefaultPrice);
syncDefaultPrice();

document.getElementById('addRowBtn').addEventListener('click', function() {
    const opt = prodSelect.options[prodSelect.selectedIndex];
    if (!opt) return;
    const pid = parseInt(opt.value, 10);
    const qty = parseInt(qtyInput.value || 0, 10);
    const price = parseFloat(priceInput.value || 0);
    if (qty <= 0) { alert(IMPORT_I18N.qty_gt0); return; }

    const oldStock = parseInt(opt.dataset.stock || 0, 10);
    const oldAvg = parseFloat(opt.dataset.avg || 0);

    const existing = lines.find(l => l.product_id === pid);
    if (existing) {
        existing.qty += qty;
        existing.import_price = price;
    } else {
        lines.push({
            product_id: pid,
            name: opt.dataset.name,
            unit: opt.dataset.unit,
            old_stock: oldStock,
            old_avg: oldAvg,
            qty: qty,
            import_price: price
        });
    }
    renderLines();
});

function removeLine(idx) {
    lines.splice(idx, 1);
    renderLines();
}

function renderLines() {
    if (lines.length === 0) {
        importRows.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-3">${IMPORT_I18N.no_lines}</td></tr>`;
        document.getElementById('totalImportDisplay').textContent = '0 đ';
        document.getElementById('itemsJson').value = '[]';
        submitBtn.disabled = true;
        return;
    }

    let total = 0;
    importRows.innerHTML = lines.map((l, idx) => {
        const lineTotal = l.qty * l.import_price;
        total += lineTotal;
        const newAvg = l.old_stock <= 0
            ? l.import_price
            : ((l.old_stock * l.old_avg) + (l.qty * l.import_price)) / (l.old_stock + l.qty);
        return `
        <tr>
            <td>${l.name}</td>
            <td class="text-end">${l.qty} ${l.unit}</td>
            <td class="text-end">${Math.round(l.import_price).toLocaleString('vi-VN')} đ</td>
            <td class="text-end text-success fw-semibold">${Math.round(newAvg).toLocaleString('vi-VN')} đ</td>
            <td class="text-end fw-semibold">${Math.round(lineTotal).toLocaleString('vi-VN')} đ</td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeLine(${idx})">
                    <i class="bi bi-x-lg"></i>
                </button>
            </td>
        </tr>`;
    }).join('');

    document.getElementById('totalImportDisplay').textContent = Math.round(total).toLocaleString('vi-VN') + ' đ';
    document.getElementById('itemsJson').value = JSON.stringify(lines.map(l => ({
        product_id: l.product_id,
        qty: l.qty,
        import_price: l.import_price
    })));
    submitBtn.disabled = false;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
