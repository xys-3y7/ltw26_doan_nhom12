<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'warehouse']);

$pdo = db();
$productId = (int)($_GET['product_id'] ?? 0);
$type = $_GET['type'] ?? '';

$sql = 'SELECT m.*, p.sku, p.name AS product_name, p.unit, u.full_name AS user_name
        FROM stock_movements m
        JOIN products p ON p.id = m.product_id
        JOIN users u ON u.id = m.created_by
        WHERE 1=1';
$params = [];

if ($productId > 0) {
    $sql .= ' AND m.product_id = ?';
    $params[] = $productId;
}
if (in_array($type, ['import', 'sale', 'adjust_in', 'adjust_out'], true)) {
    $sql .= ' AND m.type = ?';
    $params[] = $type;
}
$sql .= ' ORDER BY m.created_at DESC, m.id DESC LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movements = $stmt->fetchAll();

$products = $pdo->query('SELECT id, sku, name FROM products ORDER BY name ASC')->fetchAll();

$pageTitle = t('mov.title');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0"><?= te('mov.heading') ?></h4>
        <small class="text-muted"><?= te('mov.subheading') ?></small>
    </div>
    <form method="get" class="d-flex gap-2">
        <select name="product_id" class="form-select form-select-sm">
            <option value="0"><?= te('mov.all_products') ?></option>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= $productId === (int)$p['id'] ? 'selected' : '' ?>>
                    [<?= e($p['sku']) ?>] <?= e($p['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="type" class="form-select form-select-sm">
            <option value=""><?= te('mov.all_types') ?></option>
            <option value="import" <?= $type === 'import' ? 'selected' : '' ?>><?= te('mov.type_import') ?></option>
            <option value="sale" <?= $type === 'sale' ? 'selected' : '' ?>><?= te('mov.type_sale') ?></option>
            <option value="adjust_in" <?= $type === 'adjust_in' ? 'selected' : '' ?>><?= te('mov.type_adjust_in') ?></option>
            <option value="adjust_out" <?= $type === 'adjust_out' ? 'selected' : '' ?>><?= te('mov.type_adjust_out') ?></option>
        </select>
        <button class="btn btn-sm btn-primary" type="submit"><?= te('common.filter') ?></button>
    </form>
</div>

<div class="card card-stat bg-white">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th><?= te('common.time') ?></th>
                        <th><?= te('mov.col_doc') ?></th>
                        <th><?= te('mov.col_type') ?></th>
                        <th><?= te('dash.col_product') ?></th>
                        <th class="text-end"><?= te('mov.col_change') ?></th>
                        <th class="text-end"><?= te('mov.col_after') ?></th>
                        <th class="text-end"><?= te('mov.col_unit_cost') ?></th>
                        <th class="text-end"><?= te('mov.col_avg_after') ?></th>
                        <th><?= te('mov.col_user') ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$movements): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4"><?= te('mov.empty') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($movements as $m): ?>
                    <?php
                        $badge = match ($m['type']) {
                            'import'     => '<span class="badge bg-success">' . te('mov.type_import') . '</span>',
                            'sale'       => '<span class="badge bg-primary">' . te('mov.type_sale') . '</span>',
                            'adjust_in'  => '<span class="badge bg-info text-dark">' . te('mov.badge_adjust_in') . '</span>',
                            'adjust_out' => '<span class="badge bg-warning text-dark">' . te('mov.badge_adjust_out') . '</span>',
                            default      => e($m['type']),
                        };
                    ?>
                    <tr>
                        <td><?= date('H:i d/m/Y', strtotime($m['created_at'])) ?></td>
                        <td class="fw-semibold"><?= e($m['ref_code']) ?></td>
                        <td><?= $badge ?></td>
                        <td><?= e($m['product_name']) ?></td>
                        <td class="text-end fw-bold <?= (int)$m['qty_change'] >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= (int)$m['qty_change'] > 0 ? '+' . (int)$m['qty_change'] : (int)$m['qty_change'] ?> <?= e($m['unit']) ?>
                        </td>
                        <td class="text-end fw-semibold"><?= (int)$m['qty_after'] ?></td>
                        <td class="text-end"><?= format_vnd($m['unit_cost']) ?></td>
                        <td class="text-end fw-semibold"><?= format_vnd($m['avg_cost_after']) ?></td>
                        <td><?= e($m['user_name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
