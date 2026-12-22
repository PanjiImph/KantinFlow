<?php
/**
 * Hapus Produk (Admin Only - dengan proteksi integritas transaksi)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

if (!isPost()) {
    redirect('/admin/products/index.php');
}

requireCsrfToken();

$pdo = getDB();
$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    setFlash('danger', 'ID produk tidak valid.');
    redirect('/admin/products/index.php');
}

$checkStmt = $pdo->prepare('SELECT
    (SELECT COUNT(*) FROM sale_details WHERE product_id = :p1) +
    (SELECT COUNT(*) FROM purchase_details WHERE product_id = :p2) +
    (SELECT COUNT(*) FROM stock_movements WHERE product_id = :p3) AS total_refs');
$checkStmt->execute([':p1' => $id, ':p2' => $id, ':p3' => $id]);

if ((int)$checkStmt->fetchColumn() > 0) {
    setFlash('warning', 'Produk tidak dapat dihapus karena sudah digunakan dalam histori transaksi atau pergerakan stok. Silakan ubah status produk menjadi Nonaktif.');
    redirect('/admin/products/index.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    setFlash('success', 'Produk berhasil dihapus.');
} catch (PDOException $e) {
    error_log('[Product Delete Error] ' . $e->getMessage());
    setFlash('danger', 'Gagal menghapus produk.');
}

redirect('/admin/products/index.php');
