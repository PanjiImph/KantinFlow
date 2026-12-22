<?php
/**
 * Hapus Pemasok (Admin Only - Cek integritas referensial)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

if (!isPost()) {
    redirect('/admin/suppliers/index.php');
}

requireCsrfToken();

$pdo = getDB();
$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    setFlash('danger', 'ID pemasok tidak valid.');
    redirect('/admin/suppliers/index.php');
}

$check = $pdo->prepare('SELECT COUNT(*) FROM purchases WHERE supplier_id = :id');
$check->execute([':id' => $id]);
if ((int)$check->fetchColumn() > 0) {
    setFlash('warning', 'Pemasok tidak dapat dihapus karena sudah terhubung dengan transaksi pembelian.');
    redirect('/admin/suppliers/index.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM suppliers WHERE id = :id');
    $stmt->execute([':id' => $id]);
    setFlash('success', 'Pemasok berhasil dihapus.');
} catch (PDOException $e) {
    error_log('[Supplier Delete Error] ' . $e->getMessage());
    setFlash('danger', 'Gagal menghapus pemasok.');
}

redirect('/admin/suppliers/index.php');
