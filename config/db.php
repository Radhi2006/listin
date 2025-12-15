<?php
declare(strict_types=1);

/**
 * config/db.php (InfinityFree-ready)
 * Isi kredensial sesuai menu: Control Panel -> MySQL Databases
 */

$APP_DEBUG = false; // ubah true kalau mau lihat detail error (sementara saja)

// === Kredensial InfinityFree (WAJIB kamu isi) ===
$DB_HOST = "sql112.infinityfree.com";        // contoh: sql208.epizy.com
$DB_NAME = "if0_40686863_db_listin";     // contoh: epiz_12345678_listin
$DB_USER = "if0_40686863";            // contoh: epiz_12345678
$DB_PASS = "uaUHjBz7KcDTy";     // password dari InfinityFree

// (Opsional) support env var kalau kamu pakai
$DB_HOST = getenv('LISTIN_DB_HOST') ?: $DB_HOST;
$DB_NAME = getenv('LISTIN_DB_NAME') ?: $DB_NAME;
$DB_USER = getenv('LISTIN_DB_USER') ?: $DB_USER;
$DB_PASS = getenv('LISTIN_DB_PASS') ?: $DB_PASS;

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (Throwable $e) {
    http_response_code(500);
    echo $APP_DEBUG
        ? ("DB connection failed: " . htmlspecialchars($e->getMessage()))
        : "DB connection failed.";
    exit;
}

/**
 * Timezone (WIB) — di shared hosting kadang bisa gagal.
 * Jadi dibuat aman: kalau error, app tetap jalan.
 */
try {
    $pdo->exec("SET time_zone = '+07:00'");
} catch (Throwable $e) {
    // ignore
}

// Ensure users table exists
$pdo->exec("
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_plain VARCHAR(255) NOT NULL,
  db_table VARCHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");
