<?php
/**
 * Manajemen Kategori Produk (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$search = trim((string)($_GET['q'] ?? ''));

$sql = "
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
";
$params = [];
if ($search !== '') {
    $sql .= " WHERE c.category_name LIKE :q1 OR c.description LIKE :q2";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
$sql .= " GROUP BY c.id ORDER BY c.category_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll();

$pageTitle = 'Manajemen Kategori';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="kf-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex gap-2 flex-grow-1" style="max-width: 380px;">
      <div class="input-group">
        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Cari kategori..." value="<?= e($search) ?>">
        <?php if ($search !== ''): ?>
          <a href="<?= e(url('/admin/categories/index.php')) ?>" class="btn btn-light border" title="Reset"><i class="bi bi-x-lg"></i></a>
        <?php endif; ?>
      </div>
      <button type="submit" class="btn btn-light border">Cari</button>
    </form>

    <a href="<?= e(url('/admin/categories/create.php')) ?>" class="btn btn-emerald">
      <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
    </a>
  </div>

  <?php if (empty($categories)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-tags"></i>
      <div class="fw-semibold text-dark">Belum Ada Kategori</div>
      <div class="small">Tambahkan kategori baru untuk mengelompokkan produk kantin.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Kategori</th>
            <th>Deskripsi</th>
            <th class="text-center">Jumlah Produk</th>
            <th>Diperbarui</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $idx => $cat): ?>
            <tr>
              <td><?= $idx + 1 ?></td>
              <td class="fw-semibold"><?= e($cat['category_name']) ?></td>
              <td class="text-muted small"><?= e($cat['description'] ?: '-') ?></td>
              <td class="text-center">
                <span class="badge badge-soft-info"><?= (int)$cat['product_count'] ?> produk</span>
              </td>
              <td class="text-muted small"><?= e(formatTanggal($cat['updated_at'])) ?></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="<?= e(url('/admin/categories/edit.php?id=' . (int)$cat['id'])) ?>" class="btn btn-sm btn-light border" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <form method="POST" action="<?= e(url('/admin/categories/delete.php')) ?>" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-confirm-delete="kategori <?= e($cat['category_name']) ?>" title="Hapus">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
