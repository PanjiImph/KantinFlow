<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$filePath = __DIR__ . '/..' . $uri;

// Jika path adalah root, arahkan ke index.php utama
if ($uri === '/' || $uri === '') {
    require __DIR__ . '/../index.php';
    exit;
}

// Jika file PHP yang diminta ada, jalankan file tersebut
if (is_file($filePath) && pathinfo($filePath, PATHINFO_EXTENSION) === 'php') {
    require $filePath;
    exit;
}

// Fallback jika tidak ditemukan
http_response_code(404);
echo "Halaman tidak ditemukan.";