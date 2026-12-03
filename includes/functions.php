<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/lang.php';
lang_init();

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_vnd(float|int|string $amount): string
{
    return number_format((float)$amount, 0, ',', '.') . ' đ';
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get_all(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die(t('common.csrf_error'));
    }
}

function role_label(string $role): string
{
    return match ($role) {
        'admin'     => t('role.admin'),
        'cashier'   => t('role.cashier'),
        'warehouse' => t('role.warehouse'),
        default     => $role,
    };
}

function payment_label(string $method): string
{
    return match ($method) {
        'cash'     => t('payment.cash'),
        'transfer' => t('payment.transfer'),
        'card'     => t('payment.card'),
        default    => $method,
    };
}

/**
 * Tính giá vốn bình quân gia quyền khi nhập thêm hàng:
 * avg_new = (tồn_cũ * giá_vốn_cũ + sl_nhập * giá_nhập) / (tồn_cũ + sl_nhập)
 */
function calculate_weighted_avg_cost(int $oldQty, float $oldAvgCost, int $inQty, float $importPrice): float
{
    if ($inQty <= 0) {
        return $oldAvgCost;
    }
    if ($oldQty <= 0) {
        return round($importPrice, 2);
    }
    $totalValue = ($oldQty * $oldAvgCost) + ($inQty * $importPrice);
    $totalQty   = $oldQty + $inQty;
    return round($totalValue / $totalQty, 2);
}

/**
 * Sinh mã chứng từ duy nhất theo tiền tố (HD, PN, KK).
 */
function generate_doc_code(string $prefix): string
{
    return $prefix . date('ymdHis') . random_int(10, 99);
}
