<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'warehouse']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_category') {
    csrf_verify();
    $catName = trim($_POST['category_name'] ?? '');
    if ($catName !== '') {
        try {
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$catName]);
            flash_set('success', t('prod.cat_added', ['name' => $catName]));
        } catch (Throwable $e) {
            flash_set('danger', t('prod.cat_err', ['msg' => $e->getMessage()]));
        }
    }
    redirect('/warehouse/products.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_product') {
    csrf_verify();
    $id           = (int)($_POST['id'] ?? 0);
    $barcode      = trim($_POST['barcode'] ?? '');
    $sku          = trim($_POST['sku'] ?? '');
    $name         = trim($_POST['name'] ?? '');
    $categoryId   = (int)($_POST['category_id'] ?? 0) ?: null;
    $unit         = trim($_POST['unit'] ?? t('prod.default_unit'));
    $sellingPrice = max(0, (float)($_POST['selling_price'] ?? 0));
    $minStock     = max(0, (int)($_POST['min_stock'] ?? 5));
    $isActive     = isset($_POST['is_active']) ? 1 : 0;

    if ($barcode === '' || $sku === '' || $name === '') {
        flash_set('danger', t('prod.err_required'));
        redirect('/warehouse/products.php');
    }

    try {
        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE products
                 SET barcode = ?, sku = ?, name = ?, category_id = ?, unit = ?, selling_price = ?, min_stock = ?, is_active = ?
                 WHERE id = ?'
            );
            $stmt->execute([$barcode, $sku, $name, $categoryId, $unit, $sellingPrice, $minStock, $isActive, $id]);
            flash_set('success', t('prod.updated', ['name' => $name]));
        } else {
            $avgCost  = max(0, (float)($_POST['avg_cost'] ?? 0));
            $stockQty = max(0, (int)($_POST['stock_qty'] ?? 0));
            $stmt = $pdo->prepare(
                'INSERT INTO products (barcode, sku, name, category_id, unit, selling_price, avg_cost, stock_qty, min_stock, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$barcode, $sku, $name, $categoryId, $unit, $sellingPrice, $avgCost, $stockQty, $minStock, $isActive]);
            flash_set('success', t('prod.added', ['name' => $name]));
        }
    } catch (Throwable $e) {
        flash_set('danger', t('prod.save_err', ['msg' => $e->getMessage()]));
    }
    redirect('/warehouse/products.php');
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE p.barcode LIKE ? OR p.sku LIKE ? OR p.name LIKE ?';
    $params = ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%'];
}
$sql .= ' ORDER BY p.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();

$editProduct = null;
if (isset($_GET['edit'])) {
    $eStmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $eStmt->execute([(int)$_GET['edit']]);
    $editProduct = $eStmt->fetch() ?: null;
}

$pageTitle = t('prod.title');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0"><?= te('prod.title') ?></h4>
        <small class="text-muted"><?= te('prod.subheading') ?></small>
    </div>
    <form class="d-flex gap-2" method="get">
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q) ?>" placeholder="<?= te('prod.search_placeholder') ?>">
        <button class="btn btn-sm btn-outline-primary" type="submit"><?= te('common.search') ?></button>
    </form>
</div>

<div class="row g-3">
    <div class="col-xl-4">
        <div class="card card-stat bg-white mb-3">
            <div class="card-header bg-white fw-bold">
                <?= $editProduct ? te('prod.edit_heading', ['id' => (int)$editProduct['id']]) : te('prod.add_heading') ?>
            </div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save_product">
                    <input type="hidden" name="id" value="<?= (int)($editProduct['id'] ?? 0) ?>">

                    <div class="mb-2">
                        <label class="form-label small fw-semibold"><?= te('prod.barcode') ?> <span class="text-danger">*</span></label>
                        <input type="text" name="barcode" class="form-control form-control-sm" required value="<?= e($editProduct['barcode'] ?? '') ?>">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold"><?= te('prod.sku') ?> <span class="text-danger">*</span></label>
                            <input type="text" name="sku" class="form-control form-control-sm" required value="<?= e($editProduct['sku'] ?? '') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold"><?= te('prod.unit') ?></label>
                            <input type="text" name="unit" class="form-control form-control-sm" required value="<?= e($editProduct['unit'] ?? t('prod.default_unit')) ?>">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold"><?= te('prod.name') ?> <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" required value="<?= e($editProduct['name'] ?? '') ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold"><?= te('prod.category') ?></label>
                        <select name="category_id" class="form-select form-select-sm">
                            <option value="0"><?= te('prod.uncategorized') ?></option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= ((int)($editProduct['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>>
                                    <?= e($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold"><?= te('prod.selling_price') ?></label>
                            <input type="number" name="selling_price" class="form-control form-control-sm" min="0" step="500" required value="<?= (float)($editProduct['selling_price'] ?? 0) ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold"><?= te('prod.min_stock') ?></label>
                            <input type="number" name="min_stock" class="form-control form-control-sm" min="0" required value="<?= (int)($editProduct['min_stock'] ?? 5) ?>">
                        </div>
                    </div>
                    <?php if (!$editProduct): ?>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold"><?= te('prod.init_cost') ?></label>
                            <input type="number" name="avg_cost" class="form-control form-control-sm" min="0" step="100" value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold"><?= te('prod.init_stock') ?></label>
                            <input type="number" name="stock_qty" class="form-control form-control-sm" min="0" value="0">
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($editProduct) || (int)$editProduct['is_active'] === 1) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="isActive"><?= te('prod.is_active') ?></label>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                            <i class="bi bi-save"></i> <?= $editProduct ? te('prod.btn_update') : te('prod.btn_add') ?>
                        </button>
                        <?php if ($editProduct): ?>
                            <a href="/warehouse/products.php" class="btn btn-outline-secondary btn-sm"><?= te('common.cancel') ?></a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-stat bg-white">
            <div class="card-header bg-white fw-bold"><?= te('prod.quick_cat') ?></div>
            <div class="card-body">
                <form method="post" class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_category">
                    <input type="text" name="category_name" class="form-control form-control-sm" placeholder="<?= te('prod.cat_placeholder') ?>" required>
                    <button type="submit" class="btn btn-sm btn-outline-success"><?= te('common.add') ?></button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                <span class="fw-bold"><?= te('prod.list_heading') ?></span>
                <span class="badge bg-primary-subtle text-primary"><?= te('prod.items_count', ['count' => count($products)]) ?></span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>SKU / Barcode</th>
                                <th style="min-width: 230px;"><?= te('prod.name') ?></th>
                                <th><?= te('prod.category') ?></th>
                                <th class="text-end"><?= te('prod.col_avg_cost') ?></th>
                                <th class="text-end"><?= te('prod.col_selling_price') ?></th>
                                <th class="text-end"><?= te('prod.col_stock') ?></th>
                                <th class="text-center"><?= te('prod.col_tt') ?></th>
                                <th class="text-end"><?= te('common.edit') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$products): ?>
                            <tr><td colspan="8" class="text-center text-muted py-4"><?= te('prod.empty') ?></td></tr>
                        <?php else: ?>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td class="text-nowrap">
                                    <div class="fw-semibold text-dark small"><?= e($p['sku']) ?></div>
                                    <div class="code-sub"><?= e($p['barcode']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($p['name']) ?></div>
                                </td>
                                <td class="text-nowrap">
                                    <?php if ($p['category_name']): ?>
                                        <span class="badge rounded-pill bg-light text-secondary border fw-normal"><?= e($p['category_name']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-muted small num-tabular"><?= format_vnd($p['avg_cost']) ?></td>
                                <td class="text-end fw-semibold text-primary num-tabular"><?= format_vnd($p['selling_price']) ?></td>
                                <td class="text-end text-nowrap num-tabular">
                                    <span class="fw-bold <?= (int)$p['stock_qty'] <= (int)$p['min_stock'] ? 'text-danger' : 'text-success' ?>">
                                        <?= (int)$p['stock_qty'] ?>
                                    </span>
                                    <span class="text-muted small"><?= e($p['unit']) ?></span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <?= (int)$p['is_active'] === 1 ? '<span class="badge bg-success-subtle text-success">' . te('prod.status_selling') . '</span>' : '<span class="badge bg-secondary-subtle text-secondary">' . te('prod.status_hidden') . '</span>' ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="/warehouse/products.php?edit=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary" title="<?= te('prod.edit_tooltip') ?>">
                                        <i class="bi bi-pencil"></i>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
