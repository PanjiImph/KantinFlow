<?php
/**
 * Proteksi CSRF (Cross-Site Request Forgery)
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    $token = htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validasi CSRF wajib untuk request POST/AJAX yang mengubah data
 */
function requireCsrfToken(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!verifyCsrfToken($token)) {
        if (
            !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
        ) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Token keamanan (CSRF) tidak valid atau kedaluwarsa. Muat ulang halaman.']);
            exit;
        }
        http_response_code(403);
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Sesi formulir tidak valid atau kedaluwarsa (CSRF). Silakan coba lagi.',
        ];
        $fallback = (defined('BASE_URL') ? BASE_URL : '') . '/index.php';
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $safeTarget = $fallback;
        if ($referer !== '') {
            $refHost = parse_url($referer, PHP_URL_HOST);
            $curHost = $_SERVER['HTTP_HOST'] ?? '';
            $curHostNoPort = explode(':', $curHost)[0];
            if ($refHost === null || ($refHost !== '' && ($refHost === $curHost || $refHost === $curHostNoPort))) {
                $safeTarget = $referer;
            }
        }
        header('Location: ' . $safeTarget);
        exit;
    }
}
