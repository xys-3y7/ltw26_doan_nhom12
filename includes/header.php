<?php
declare(strict_types=1);

$user = current_user();
$activeShift = $user ? get_open_shift_for_user($user['id']) : null;
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$pageTitle = $pageTitle ?? t('brand.full_title');
$activeLang = current_lang();
$allLangs = supported_langs();
?>
<!DOCTYPE html>
<html lang="<?= e($activeLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= te('brand.name') ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Lao:wght@400;500;600;700&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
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
                    <div class="fw-bold text-white lh-1"><?= te('brand.name') ?></div>
                    <small class="text-white-50" style="font-size: 0.7rem;"><?= te('brand.subtitle') ?></small>
                </div>
            </a>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-title"><?= te('nav.overview') ?></div>
            <a class="sidebar-link <?= $currentPath === '/' || $currentPath === '/index.php' ? 'active' : '' ?>" href="/index.php">
                <i class="bi bi-speedometer2"></i><span><?= te('nav.dashboard') ?></span>
            </a>

            <?php if (has_role(['admin', 'cashier'])): ?>
            <div class="nav-section-title"><?= te('nav.pos_section') ?></div>
            <a class="sidebar-link <?= str_starts_with($currentPath, '/pos/') ? 'active' : '' ?>" href="/pos/index.php">
                <i class="bi bi-upc-scan"></i><span><?= te('nav.pos') ?></span>
            </a>
            <a class="sidebar-link <?= str_starts_with($currentPath, '/shifts/') ? 'active' : '' ?>" href="/shifts/index.php">
                <i class="bi bi-clock-history"></i><span><?= te('nav.shifts') ?></span>
            </a>
            <?php endif; ?>

            <?php if (has_role(['admin', 'warehouse'])): ?>
            <div class="nav-section-title"><?= te('nav.warehouse_section') ?></div>
            <a class="sidebar-link <?= $currentPath === '/warehouse/products.php' ? 'active' : '' ?>" href="/warehouse/products.php">
                <i class="bi bi-grid"></i><span><?= te('nav.products') ?></span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/warehouse/import.php' ? 'active' : '' ?>" href="/warehouse/import.php">
                <i class="bi bi-box-arrow-in-down"></i><span><?= te('nav.import') ?></span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/warehouse/stocktake.php' ? 'active' : '' ?>" href="/warehouse/stocktake.php">
                <i class="bi bi-clipboard-check"></i><span><?= te('nav.stocktake') ?></span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/warehouse/movements.php' ? 'active' : '' ?>" href="/warehouse/movements.php">
                <i class="bi bi-journal-text"></i><span><?= te('nav.movements') ?></span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/warehouse/suppliers.php' ? 'active' : '' ?>" href="/warehouse/suppliers.php">
                <i class="bi bi-truck"></i><span><?= te('nav.suppliers') ?></span>
            </a>
            <?php endif; ?>

            <?php if (has_role(['admin'])): ?>
            <div class="nav-section-title"><?= te('nav.admin_section') ?></div>
            <a class="sidebar-link <?= str_starts_with($currentPath, '/reports/') ? 'active' : '' ?>" href="/reports/index.php">
                <i class="bi bi-bar-chart-line"></i><span><?= te('nav.reports') ?></span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/admin/counters.php' ? 'active' : '' ?>" href="/admin/counters.php">
                <i class="bi bi-display"></i><span><?= te('nav.counters') ?></span>
            </a>
            <a class="sidebar-link <?= $currentPath === '/admin/users.php' ? 'active' : '' ?>" href="/admin/users.php">
                <i class="bi bi-people"></i><span><?= te('nav.users') ?></span>
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="small text-white-50"><?= te('brand.org') ?></div>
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
                        <?= te('nav.shift_open_badge', ['code' => $activeShift['counter_code']]) ?>
                    </a>
                <?php elseif (has_role(['admin', 'cashier'])): ?>
                    <a href="/shifts/open.php" class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle text-decoration-none py-2 px-3">
                        <i class="bi bi-exclamation-triangle me-1"></i> <?= te('nav.shift_none_badge') ?>
                    </a>
                <?php endif; ?>

                <div class="dropdown">
                    <button class="btn btn-light border btn-sm dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-label="<?= te('common.language') ?>">
                        <i class="bi bi-translate text-primary"></i>
                        <span class="fw-semibold"><?= e($allLangs[$activeLang]['short']) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <?php foreach ($allLangs as $code => $meta): ?>
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center gap-3 <?= $code === $activeLang ? 'active' : '' ?>"
                                   href="<?= e(lang_switch_url($code)) ?>">
                                    <span><?= e($meta['label']) ?></span>
                                    <span class="badge <?= $code === $activeLang ? 'bg-white text-primary' : 'bg-light text-secondary' ?>"><?= e($meta['short']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="dropdown">
                    <button class="btn btn-light border btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span class="d-none d-sm-inline"><?= e($user['full_name']) ?></span>
                        <span class="badge bg-primary-subtle text-primary"><?= e(role_label($user['role'])) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li><a class="dropdown-item text-danger" href="/logout.php"><i class="bi bi-box-arrow-right me-1"></i> <?= te('nav.logout') ?></a></li>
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
