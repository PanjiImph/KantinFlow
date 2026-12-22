<?php
/**
 * Helper Umum KantinFlow
 */

declare(strict_types=1);

/**
 * Escape HTML untuk mencegah XSS
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Buat URL lengkap dengan BASE_URL
 */
function url(string $path = ''): string
{
    if (!defined('BASE_URL')) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        define('BASE_URL', $protocol . '://' . $host);
    }
    $path = '/' . ltrim($path, '/');
    return (BASE_URL === '' ? '' : BASE_URL) . $path;
}

/**
 * Redirect aman - Cek headers_sent untuk mencegah "Headers already sent"
 */
function redirect(string $path): never
{
    // Hanya kirim header jika belum ada output sebelumnya
    if (!headers_sent()) {
        $target = str_starts_with($path, 'http') ? $path : url($path);
        header('Location: ' . $target);
    }
    exit;
}

/**
 * Cek apakah request menggunakan metode POST
 */
function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Set flash message untuk ditampilkan via Toast / Alert
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // success, danger, warning, info
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus flash message
 */
function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format angka menjadi mata uang Rupiah
 */
function formatRupiah(float|int|string $amount): string
{
    $num = (float)$amount;
    $prefix = $num < 0 ? '-Rp ' : 'Rp ';
    return $prefix . number_format(abs($num), 0, ',', '.');
}

/**
 * Format tanggal ke Bahasa Indonesia
 */
function formatTanggal(?string $datetime, bool $withTime = false): string
{
    if (empty($datetime)) {
        return '-';
    }
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    $d = date('d', $timestamp);
    $m = $bulan[(int)date('n', $timestamp)];
    $y = date('Y', $timestamp);

    $formatted = "$d $m $y";
    if ($withTime) {
        $formatted .= ', ' . date('H:i', $timestamp);
    }
    return $formatted;
}

/**
 * Format tanggal lengkap Indonesia (contoh: 02 Desember 2026)
 */
function formatTanggalLengkap(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    return date('d', $timestamp) . ' ' . $bulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
}

/**
 * Generator kode transaksi sistematis dan unik: PREFIX-YYYYMMDD-XXXX
 */
function generateTransactionCode(PDO $pdo, string $table, string $column, string $prefix): string
{
    $today = date('Ymd');
    $pattern = $prefix . '-' . $today . '-%';

    $allowedTables = ['sales', 'purchases'];
    $allowedCols   = ['sale_code', 'purchase_code'];
    if (!in_array($table, $allowedTables, true) || !in_array($column, $allowedCols, true)) {
        throw new InvalidArgumentException('Invalid table or column for code generation.');
    }

    $lockSuffix = $pdo->inTransaction() ? ' FOR UPDATE' : '';
    $stmt = $pdo->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE :pattern ORDER BY id DESC LIMIT 1{$lockSuffix}");
    $stmt->execute([':pattern' => $pattern]);
    $lastCode = $stmt->fetchColumn();

    $nextNumber = 1;
    if ($lastCode) {
        $parts = explode('-', $lastCode);
        $lastSeq = (int)end($parts);
        $nextNumber = $lastSeq + 1;
    }

    return sprintf('%s-%s-%04d', $prefix, $today, $nextNumber);
}

/**
 * Memanggil Stored Procedure dengan aman & membersihkan cursor
 */
function callProcedure(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    while ($stmt->nextRowset()) {
        // habiskan sisa resultset jika ada
    }
    $stmt->closeCursor();
    return $rows;
}

/**
 * Menentukan halaman aktif untuk highlight menu sidebar
 */
function isActiveMenu(string $segment): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return str_contains($uri, $segment) ? 'active' : '';
}

/**
 * Mengirim response JSON lalu exit
 */
function jsonResponse(array $data, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}