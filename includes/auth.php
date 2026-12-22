<?php
/**
 * Sistem Autentikasi, Session Management & Role-Based Access Control (RBAC)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Cek apakah pengguna sudah login
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user']['id']) && !empty($_SESSION['user']['role']);
}

/**
 * Ambil data user yang sedang login dari session
 */
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Ambil ID user yang sedang login
 */
function currentUserId(): int
{
    return (int)($_SESSION['user']['id'] ?? 0);
}

/**
 * Ambil role user yang sedang login ('admin' | 'kasir')
 */
function currentUserRole(): string
{
    return (string)($_SESSION['user']['role'] ?? '');
}

/**
 * Autentikasi login dengan username & password
 */
function attemptLogin(string $username, string $password): array
{
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id, name, username, password, role, status FROM users WHERE username = :username LIMIT 1');
    $stmt->execute([':username' => trim($username)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Username atau kata sandi salah.'];
    }

    if ($user['status'] !== 'active') {
        return ['success' => false, 'message' => 'Akun Anda dinonaktifkan. Hubungi Administrator.'];
    }

    // Regenerasi session ID untuk mencegah session fixation
    session_regenerate_id(true);
    generateCsrfToken();

    $_SESSION['user'] = [
        'id'       => (int)$user['id'],
        'name'     => $user['name'],
        'username' => $user['username'],
        'role'     => $user['role'],
        'login_at' => date('Y-m-d H:i:s'),
    ];

    return ['success' => true, 'user' => $_SESSION['user']];
}

/**
 * Logout dan hancurkan session
 */
function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Pastikan pengguna sudah login dan masih aktif di database
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        redirect('/login.php');
    }

    // Validasi status akun di DB agar akun yang baru dinonaktifkan langsung tertolak
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT name, role, status FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => currentUserId()]);
        $row = $stmt->fetch();

        if (!$row || $row['status'] !== 'active') {
            logoutUser();
            session_start();
            session_regenerate_id(true);
            setFlash('danger', 'Sesi dihentikan karena akun tidak aktif atau tidak ditemukan.');
            redirect('/login.php');
        }

        // Sinkronisasi nama dan role jika diubah admin
        $_SESSION['user']['name'] = $row['name'];
        $_SESSION['user']['role'] = $row['role'];
    } catch (Throwable $e) {
        error_log('[Auth Check Error] ' . $e->getMessage());
    }
}

/**
 * Proteksi halaman berdasarkan role (RBAC backend enforcement)
 * @param string|array $allowedRoles
 */
function requireRole(string|array $allowedRoles): void
{
    requireLogin();

    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $userRole = currentUserRole();

    if (!in_array($userRole, $roles, true)) {
        if (
            !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
        ) {
            jsonResponse(['success' => false, 'message' => 'Akses ditolak: Anda tidak memiliki hak akses untuk fitur ini.'], 403);
        }

        http_response_code(403);
        setFlash('danger', 'Akses ditolak! Anda tidak memiliki izin untuk membuka halaman tersebut.');
        if ($userRole === 'kasir') {
            redirect('/cashier/dashboard.php');
        } elseif ($userRole === 'admin') {
            redirect('/admin/dashboard.php');
        }
        redirect('/login.php');
    }
}

/**
 * Redirect ke dashboard sesuai role
 */
function redirectToDashboard(): never
{
    $role = currentUserRole();
    if ($role === 'admin') {
        redirect('/admin/dashboard.php');
    }
    if ($role === 'kasir') {
        redirect('/cashier/dashboard.php');
    }
    redirect('/login.php');
}
