<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Konfigurasi Database MySQL
 * Untuk VPS / Shared Hosting, buat file config/database.local.php (di-ignore Git)
 * dari config/database.local.example.php, atau atur via Environment Variable.
 */
if (is_file(__DIR__ . '/database.local.php')) {
    require_once __DIR__ . '/database.local.php';
}

if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '3306');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'arenabook');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Koneksi Database Gagal</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;padding:2rem;}';
        echo '.box{max-width:600px;margin:2rem auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.5rem;}';
        echo 'code{background:#f1f5f9;padding:.15rem .35rem;border-radius:4px;}</style></head><body>';
        echo '<div class="box"><h2>Koneksi Database Gagal</h2>';
        echo '<p>Pastikan server MySQL aktif, database <code>' . e(DB_NAME) . '</code> sudah dibuat, dan file <code>database/arenabook.sql</code> sudah di-import.</p>';
        echo '<p>Sesuaikan konfigurasi di <code>config/database.php</code>.</p></div></body></html>';
        exit;
    }
}
