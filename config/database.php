<?php
declare(strict_types=1);

/**
 * Cấu hình kết nối MySQL (PDO).
 * Có thể tạo file config/db_local.php để ghi đè thông tin kết nối trên máy cục bộ.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => getenv('DB_PORT') ?: '3306',
        'dbname'  => getenv('DB_NAME') ?: 'hsv_pos',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ];

    $localFile = __DIR__ . '/db_local.php';
    if (is_file($localFile)) {
        $override = require $localFile;
        if (is_array($override)) {
            $config = array_merge($config, $override);
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['dbname'],
        $config['charset']
    );

    $pdo = new PDO($dsn, $config['user'], $config['pass'], [
        PDO::ATTR_ERRMODE                  => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE       => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES         => false,
        PDO::MYSQL_ATTR_INIT_COMMAND       => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
    ]);

    return $pdo;
}
