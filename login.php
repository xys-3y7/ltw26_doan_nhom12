<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = t('login.err_empty');
    } else {
        try {
            if (login_attempt($username, $password)) {
                flash_set('success', t('login.success'));
                redirect('/index.php');
            } else {
                $error = t('login.err_invalid');
            }
        } catch (Throwable $e) {
            $error = t('login.err_db', ['msg' => $e->getMessage()]);
        }
    }
}

$pageTitle = t('login.title');
require_once __DIR__ . '/includes/header.php';
$activeLang = current_lang();
$allLangs = supported_langs();
?>

<div class="row justify-content-center align-items-center" style="min-height: 85vh;">
    <div class="col-md-5 col-lg-4">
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
                <div class="text-center mb-4">
                    <div class="display-5 text-primary mb-2"><i class="bi bi-shop-window"></i></div>
                    <h4 class="fw-bold mb-1"><?= te('login.heading') ?></h4>
                    <p class="text-muted small mb-0"><?= te('login.subheading') ?></p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 small">
                        <?= e($error) ?>
                        <?php if (str_contains($error, 'MySQL')): ?>
                            <div class="mt-2">
                                <a href="/setup.php" class="btn btn-sm btn-warning fw-semibold">
                                    <i class="bi bi-database-gear"></i> <?= te('login.open_setup') ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="post" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold"><?= te('login.username') ?></label>
                        <input type="text" name="username" class="form-control" required autofocus placeholder="<?= te('login.username_placeholder') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold"><?= te('login.password') ?></label>
                        <input type="password" name="password" class="form-control" required placeholder="<?= te('login.password_placeholder') ?>">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right"></i> <?= te('login.submit') ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
