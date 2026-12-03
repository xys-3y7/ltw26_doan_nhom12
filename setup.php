<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$localFile = __DIR__ . '/config/db_local.php';
$current = [
    'host'   => '127.0.0.1',
    'port'   => '3306',
    'dbname' => 'hsv_pos',
    'user'   => 'root',
    'pass'   => '',
];
if (is_file($localFile)) {
    $loaded = require $localFile;
    if (is_array($loaded)) {
        $current = array_merge($current, $loaded);
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $host   = trim($_POST['host'] ?? '127.0.0.1');
    $port   = trim($_POST['port'] ?? '3306');
    $dbname = trim($_POST['dbname'] ?? 'hsv_pos');
    $user   = trim($_POST['user'] ?? 'root');
    $pass   = $_POST['pass'] ?? '';
    $importSeed = isset($_POST['import_seed']);

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $export = "<?php\nreturn " . var_export([
            'host'   => $host,
            'port'   => $port,
            'dbname' => $dbname,
            'user'   => $user,
            'pass'   => $pass,
        ], true) . ";\n";
        file_put_contents($localFile, $export);

        if ($importSeed) {
            $schemaSql = file_get_contents(__DIR__ . '/database/schema.sql');
            $seedSql   = file_get_contents(__DIR__ . '/database/seed.sql');

            if ($dbname !== 'hsv_pos') {
                $schemaSql = str_replace('`hsv_pos`', '`' . str_replace('`', '', $dbname) . '`', $schemaSql);
                $seedSql   = str_replace('`hsv_pos`', '`' . str_replace('`', '', $dbname) . '`', $seedSql);
            }

            $pdo->exec($schemaSql);
            $pdo->exec($seedSql);
            $success = t('setup.success_seed');
        } else {
            $pdo->exec('USE `' . str_replace('`', '', $dbname) . '`');
            $success = t('setup.success_conn');
        }

        $current = compact('host', 'port', 'dbname', 'user', 'pass');
    } catch (Throwable $e) {
        $error = t('setup.err', ['msg' => $e->getMessage()]);
    }
}

$activeLang = current_lang();
$allLangs = supported_langs();
?>
<!DOCTYPE html>
<html lang="<?= e($activeLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= te('setup.title') ?> - <?= te('brand.name') ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="d-flex justify-content-end mb-2">
                <div class="btn-group btn-group-sm shadow-sm" role="group" aria-label="<?= te('common.language') ?>">
                    <?php foreach ($allLangs as $code => $meta): ?>
                        <a href="<?= e(lang_switch_url($code)) ?>"
                           class="btn <?= $code === $activeLang ? 'btn-primary' : 'btn-white bg-white border' ?>"
                           title="<?= e($meta['label']) ?>">
                            <?= e($meta['short']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <h4 class="fw-bold mb-1"><i class="bi bi-database-gear text-primary"></i> <?= te('setup.heading') ?></h4>
                    <p class="text-muted small mb-3"><?= te('setup.subheading') ?></p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger small py-2"><?= e($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success small py-2">
                            <?= e($success) ?>
                            <div class="mt-2">
                                <a href="/login.php" class="btn btn-sm btn-primary"><?= te('setup.go_login') ?></a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <?= csrf_field() ?>
                        <div class="row g-2 mb-2">
                            <div class="col-8">
                                <label class="form-label small fw-semibold"><?= te('setup.host') ?></label>
                                <input type="text" name="host" class="form-control form-control-sm" value="<?= e($current['host']) ?>" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold"><?= te('setup.port') ?></label>
                                <input type="text" name="port" class="form-control form-control-sm" value="<?= e($current['port']) ?>" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold"><?= te('setup.dbname') ?></label>
                            <input type="text" name="dbname" class="form-control form-control-sm" value="<?= e($current['dbname']) ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold"><?= te('setup.user') ?></label>
                            <input type="text" name="user" class="form-control form-control-sm" value="<?= e($current['user']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold"><?= te('setup.pass') ?></label>
                            <input type="password" name="pass" class="form-control form-control-sm" value="<?= e($current['pass']) ?>" placeholder="<?= te('setup.pass_placeholder') ?>">
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="import_seed" id="importSeed" checked>
                            <label class="form-check-label small" for="importSeed">
                                <?= te('setup.import_seed') ?>
                            </label>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="/login.php" class="btn btn-outline-secondary btn-sm"><?= te('setup.back_login') ?></a>
                            <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
                                <i class="bi bi-check-circle"></i> <?= te('setup.submit') ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
