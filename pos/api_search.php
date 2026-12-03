<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'cashier']);

header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');
$catId = (int)($_GET['category_id'] ?? 0);

$sql = 'SELECT p.id, p.barcode, p.sku, p.name, p.unit, p.selling_price, p.stock_qty, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = 1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (p.barcode = ? OR p.sku LIKE ? OR p.name LIKE ?)';
    $params[] = $q;
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

if ($catId > 0) {
    $sql .= ' AND p.category_id = ?';
    $params[] = $catId;
}

$sql .= ' ORDER BY p.name ASC LIMIT 60';

$stmt = db()->prepare($sql);
$stmt->execute($params);
echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
