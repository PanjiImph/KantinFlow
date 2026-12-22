<?php
// Enable error display for debugging (HAPUS di produksi setelah selesai debug)
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Load .env file variables if not already set
if (!defined('DOTENV_LOADED')) {
    $dotenvPath = __DIR__ . '/../.env';
    if (file_exists($dotenvPath)) {
        $envContent = @file_get_contents($dotenvPath);
        if ($envContent !== false) {
            foreach (explode("\n", $envContent) as $line) {
                $line = trim($line);
                if ($line !== '' && $line[0] !== '#' && strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    // Remove surrounding quotes
                    if (strlen($value) >= 2 && $value[0] === '"' && $value[strlen($value)-1] === '"') {
                        $value = substr($value, 1, -1);
                    }
                    if (!isset($_ENV[$key])) {
                        $_ENV[$key] = $value;
                    }
                }
            }
        }
        define('DOTENV_LOADED', true);
    }
}

$databaseUrl = $_ENV['DATABASE_URL']
    ?? $_SERVER['DATABASE_URL']
    ?? getenv('DATABASE_URL')
    ?: ($_ENV['DATABASE_URL_UNPOOLED'] ?? $_SERVER['DATABASE_URL_UNPOOLED'] ?? getenv('DATABASE_URL_UNPOOLED') ?: '');

if (!empty($databaseUrl)) {
    $parts = parse_url($databaseUrl);
    $host  = $parts['host'] ?? '';
    $port  = $parts['port'] ?? 5432;
    $db    = ltrim($parts['path'] ?? '', '/');
    $user  = $parts['user'] ?? '';
    $pass  = $parts['pass'] ?? '';

    // Build SSL parameters from URL query string
    $sslOptions = '';
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $queryParams);
        if (!empty($queryParams['sslmode'])) {
            $sslOptions .= 'sslmode=' . $queryParams['sslmode'] . ' ';
        }
        if (!empty($queryParams['channel_binding'])) {
            $sslOptions .= 'channel_binding=' . $queryParams['channel_binding'] . ' ';
        }
    }
    // Default sslmode to require if not specified
    if (empty($sslOptions)) {
        $sslOptions = 'sslmode=require ';
    }

    $dsn = "pgsql:host=$host;port=$port;dbname=$db;" . trim($sslOptions);
} else {
    // Fallback untuk XAMPP lokal (MySQL) - hanyalah fallback, jangan gunakan di produksi jika mau Neon
    $dsn  = "mysql:host=127.0.0.1;port=3306;dbname=kantinflow_db;charset=utf8mb4";
    $user = 'root';
    $pass = '';
}

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    // Log error ke file (tidak langsung tampil ke user untuk keamanan)
    error_log("[KantinFlow DB Error] " . $e->getMessage());
    // Tunjukkan pesan yang lebih friendly namun tetap informatif
    http_response_code(500);
    echo "Kesalahan koneksi database.
    Pastikan environment variable DATABASE_URL sudah benar di Vercel dashboard.
    Detail technical: " . htmlspecialchars($e->getMessage());
    exit;
}