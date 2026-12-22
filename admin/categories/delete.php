<?php
/**
 * Hapus Kategori (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

if (!isPost()) {
    redirect('/admin/categories/index.php');
}

requireCsrfToken();

$pdo = getDB();
$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    setFlash('danger', 'ID kategori tidak valid.');
    redirect('/admin/categories/index.php');
}

$check = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
$check->execute([':id' => $id]);
if ((int)$check->fetchColumn() > 0) {
    setFlash('warning', 'Kategori tidak dapat dihapus karena masih memiliki produk terdaftar.');
    redirect('/admin/categories/index.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
    $stmt->execute([':id' => $id]);
    setFlash('success', 'Kategori berhasil dihapus.');
} catch (PDOException $e) {
    error_log('[Category Delete Error] ' . $e->getMessage());
    setFlash('danger', 'Gagal menghapus kategori.');
}

redirect('/admin/categories/index.php');
