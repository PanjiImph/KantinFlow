<?php
/**
 * Konfigurasi Aplikasi & Koneksi Database PDO (KantinFlow)
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (!defined('APP_NAME')) {
    define('APP_NAME', 'KantinFlow');
}
if (!defined('APP_TAGLINE')) {
    define('APP_TAGLINE', 'Sistem Informasi Penjualan & Stok Kantin Kampus');
}

// Auto-detect BASE_URL agar berjalan baik di XAMPP (localhost/kantinflow) maupun php -S
if (!defined('BASE_URL')) {
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');
    $basePath = '';
    if ($docRoot !== '' && $appRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
        $basePath = substr($appRoot, strlen($docRoot));
    }
    $basePath = rtrim($basePath, '/');
    define('BASE_URL', $basePath);
}

// Konfigurasi Database MySQL / MariaDB
define('DB_HOST', getenv('KANTINFLOW_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('KANTINFLOW_DB_PORT') ?: '3306');
define('DB_NAME', getenv('KANTINFLOW_DB_NAME') ?: 'kantinflow_db');
define('DB_USER', getenv('KANTINFLOW_DB_USER') ?: 'root');
define('DB_PASS', getenv('KANTINFLOW_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Mengembalikan instance PDO tunggal (Singleton)
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        // Pastikan timezone sesi MySQL selaras
        $pdo->exec("SET time_zone = '+07:00'");
        return $pdo;
    } catch (PDOException $e) {
        error_log('[KantinFlow DB Error] ' . $e->getMessage());
        http_response_code(500);
        die('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Koneksi Database Gagal</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
            . '<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">'
            . '<div class="card shadow-sm border-0 p-4" style="max-width:480px">'
            . '<h5 class="text-danger fw-bold mb-2">Koneksi Database Bermasalah</h5>'
            . '<p class="text-muted mb-3">Aplikasi tidak dapat terhubung ke database <code>kantinflow_db</code>. Pastikan layanan MySQL di XAMPP aktif dan database sudah diimpor.</p>'
            . '<a href="" class="btn btn-success btn-sm">Muat Ulang</a>'
            . '</div></body></html>');
    }
}
