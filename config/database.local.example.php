<?php
declare(strict_types=1);

/**
 * Salin file ini menjadi config/database.local.php (sudah di-ignore oleh Git)
 * lalu isi kredensial MySQL VPS atau Shared Hosting (cPanel) Anda.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'nama_database_hosting');
define('DB_USER', 'user_database_hosting');
define('DB_PASS', 'password_database_hosting');
