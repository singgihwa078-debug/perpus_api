<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'perpus_api');
define('BASE_URL', '/perpus_api');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    die("<div style='font-family:sans-serif;padding:24px;background:#fef2f2;color:#991b1b;border:1px solid #f87171;border-radius:8px;margin:24px;'>
            <h3 style='margin-top:0;'>Koneksi Database Gagal</h3>
            <p>Pastikan Apache & MySQL di XAMPP aktif serta database <strong>perpus_api</strong> sudah di-import dari <code>database/database.sql</code>.</p>
            <small>Error: " . htmlspecialchars($e->getMessage()) . "</small>
         </div>");
}
