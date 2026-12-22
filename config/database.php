<?php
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

    $dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=require";
} else {
    // Fallback untuk XAMPP lokal (MySQL)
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
    error_log("[KantinFlow DB Error] " . $e->getMessage());
    http_response_code(500);
    echo "<h3>Detail Error Koneksi:</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    exit;
}