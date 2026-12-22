<?php
/**
 * Hapus Pengguna (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

if (!isPost()) {
    redirect('/admin/users/index.php');
}

requireCsrfToken();

$pdo = getDB();
$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    setFlash('danger', 'ID pengguna tidak valid.');
    redirect('/admin/users/index.php');
}

if ($id === currentUserId()) {
    setFlash('danger', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
    redirect('/admin/users/index.php');
}

// Cek dependensi integritas referensial sebelum menghapus
$checkStmt = $pdo->prepare('SELECT
    (SELECT COUNT(*) FROM sales WHERE user_id = :u1) +
    (SELECT COUNT(*) FROM purchases WHERE user_id = :u2) +
    (SELECT COUNT(*) FROM stock_movements WHERE user_id = :u3) AS total_refs');
$checkStmt->execute([':u1' => $id, ':u2' => $id, ':u3' => $id]);
$totalRefs = (int)$checkStmt->fetchColumn();

if ($totalRefs > 0) {
    setFlash('warning', 'Pengguna tidak dapat dihapus karena memiliki histori transaksi/stok. Ubah statusnya menjadi Nonaktif.');
    redirect('/admin/users/index.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    setFlash('success', 'Pengguna berhasil dihapus.');
} catch (PDOException $e) {
    error_log('[User Delete Error] ' . $e->getMessage());
    setFlash('danger', 'Gagal menghapus pengguna karena terikat data lain.');
}

redirect('/admin/users/index.php');
