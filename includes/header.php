<?php
declare(strict_types=1);

$user = current_user();
$activeShift = $user ? get_open_shift_for_user($user['id']) : null;
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$pageTitle = $pageTitle ?? 'Quầy bán hàng Hội Sinh viên';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - HSV POS</title>
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body class="app-body">
<?php if ($user): ?>
<div class="app-shell">
    <!-- Sidebar -->
    <aside class="app-sidebar d-print-none" id="appSidebar">
        <div class="sidebar-brand">
            <a href="/index.php" class="text-decoration-none d-flex align-items-center gap-2">
                <span class="brand-icon"><i class="bi bi-shop-window"></i></span>
                <div>
                    <div class="fw-bold text-white lh-1">HSV POS</div>
                    <small class="text-white-50" style="font-size: 0.7rem;">Bán hàng &amp; Kho</small>
                </div>
            </a>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-title">Tổng quan</div>
            <a class="sidebar-link <?= $currentPath === '/' || $currentPath === '/index.php' ? 'active' : '' ?>" href="/index.php">
                <i class="bi bi-speedometer2"></i><span>Bảng điều khiển</span>
            </a>

            <?php if (has_role(['admin', 'cashier'])): ?>
            <div class="nav-section-title">Bán hàng tại quầy</div>
            <a class="sidebar-link <?= str_starts_with($currentPath, '/pos/') ? 'active' : '' ?>" href="/pos/index.php">
                <i class="bi bi-upc-scan"></i><span>Màn hình POS</span>
            </a>
            <a class="sidebar-link <?= str_starts_with($currentPath, '/shifts/') ? 'active' : '' ?>" href="/shifts/index.php">
                <i class="bi bi-clock-history"></i><span>Ca &amp; Đối soát tiền</span>
            </a>
            <?php endif; ?>

            <?php if (has_role(['admin', 'warehouse'])): ?>
            <div class="nav-section-title">Quản lý kho</div>
            <a class="sidebar-link <?= $currentPath === '/warehouse/products.php' ? 'active' : '' ?>" href="/warehouse/products.php">
                <i class="bi bi-grid"></i><span>Danh mục &amp; Sản phẩm</span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/warehouse/import.php' ? 'active' : '' ?>" href="/warehouse/import.php">
                <i class="bi bi-box-arrow-in-down"></i><span>Nhập kho (NCC)</span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/warehouse/stocktake.php' ? 'active' : '' ?>" href="/warehouse/stocktake.php">
                <i class="bi bi-clipboard-check"></i><span>Kiểm kho</span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/warehouse/movements.php' ? 'active' : '' ?>" href="/warehouse/movements.php">
                <i class="bi bi-journal-text"></i><span>Thẻ kho</span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/warehouse/suppliers.php' ? 'active' : '' ?>" href="/warehouse/suppliers.php">
                <i class="bi bi-truck"></i><span>Nhà cung cấp</span>
            </a>
            <?php endif; ?>

            <?php if (has_role(['admin'])): ?>
            <div class="nav-section-title">Quản trị &amp; Báo cáo</div>
            <a class="sidebar-link <?= str_starts_with($currentPath, '/reports/') ? 'active' : '' ?>" href="/reports/index.php">
                <i class="bi bi-bar-chart-line"></i><span>Doanh thu &amp; Lãi gộp</span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/admin/counters.php' ? 'active' : '' ?>" href="/admin/counters.php">
                <i class="bi bi-display"></i><span>Quầy bán hàng</span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/admin/users.php' ? 'active' : '' ?>" href="/admin/users.php">
                <i class="bi bi-people"></i><span>Nhân viên</span>
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="small text-white-50">Hội Sinh viên</div>
            <div class="small text-white fw-medium"><?= e($user['full_name']) ?></div>
        </div>
    </aside>

    <!-- Main area -->
    <div class="app-main">
        <header class="app-topbar d-print-none">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" onclick="document.getElementById('appSidebar').classList.toggle('show')">
                    <i class="bi bi-list"></i>
                </button>
                <span class="fw-semibold text-dark"><?= e($pageTitle) ?></span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <?php if ($activeShift): ?>
                    <a href="/shifts/close.php?id=<?= (int)$activeShift['id'] ?>" class="badge rounded-pill bg-success-subtle text-success border border-success-subtle text-decoration-none py-2 px-3">
                        <i class="bi bi-circle-fill small me-1"></i>
                        Ca đang mở: <?= e($activeShift['counter_code']) ?>
                    </a>
                <?php elseif (has_role(['admin', 'cashier'])): ?>
                    <a href="/shifts/open.php" class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle text-decoration-none py-2 px-3">
                        <i class="bi bi-exclamation-triangle me-1"></i> Chưa mở ca
                    </a>
                <?php endif; ?>

                <div class="dropdown">
                    <button class="btn btn-light border btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span class="d-none sm-inline d-sm-inline"><?= e($user['full_name']) ?></span>
                        <span class="badge bg-primary-subtle text-primary"><?= e(role_label($user['role'])) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li><a class="dropdown-item text-danger" href="/logout.php"><i class="bi bi-box-arrow-right me-1"></i> Đăng xuất</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="app-content">
            <?php foreach (flash_get_all() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show d-print-none shadow-sm border-0" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
<?php else: ?>
<main class="container-fluid py-3 px-4">
<?php endif; ?>
