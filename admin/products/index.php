<?php
/**
 * Manajemen Produk (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$search = trim((string)($_GET['q'] ?? ''));
$categoryId = (int)($_GET['category_id'] ?? 0);
$statusFilter = (string)($_GET['status'] ?? '');

$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();

$sql = "SELECT * FROM v_product_stock WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (product_code LIKE :q1 OR product_name LIKE :q2)";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
if ($categoryId > 0) {
    $sql .= " AND category_id = :cat_id";
    $params[':cat_id'] = $categoryId;
}
if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $sql .= " AND status = :status";
    $params[':status'] = $statusFilter;
}

$sql .= " ORDER BY product_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Manajemen Produk';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="kf-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2 flex-grow-1">
      <div class="input-group" style="max-width: 280px;">
        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Kode atau nama produk..." value="<?= e($search) ?>">
      </div>

      <select name="category_id" class="form-select" style="max-width: 190px;">
        <option value="0">Semua Kategori</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['category_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <select name="status" class="form-select" style="max-width: 150px;">
        <option value="">Semua Status</option>
        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
        <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
      </select>

      <button type="submit" class="btn btn-light border">Filter</button>
      <?php if ($search !== '' || $categoryId > 0 || $statusFilter !== ''): ?>
        <a href="<?= e(url('/admin/products/index.php')) ?>" class="btn btn-light border">Reset</a>
      <?php endif; ?>
    </form>

    <a href="<?= e(url('/admin/products/create.php')) ?>" class="btn btn-emerald">
      <i class="bi bi-plus-lg me-1"></i> Tambah Produk
    </a>
  </div>

  <?php if (empty($products)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-box-seam"></i>
      <div class="fw-semibold text-dark">Produk Tidak Ditemukan</div>
      <div class="small">Ubah filter pencarian atau tambahkan produk baru.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama Produk</th>
            <th>Kategori</th>
            <th class="text-end">Harga Beli</th>
            <th class="text-end">Harga Jual</th>
            <th class="text-center">Stok</th>
            <th class="text-center">Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td><code><?= e($p['product_code']) ?></code></td>
              <td>
                <a href="<?= e(url('/admin/products/detail.php?id=' . (int)$p['id'])) ?>" class="fw-semibold text-decoration-none text-dark">
                  <?= e($p['product_name']) ?>
                </a>
                <div class="text-muted" style="font-size: 0.75rem;">Satuan: <?= e($p['unit']) ?> &middot; Min: <?= (int)$p['minimum_stock'] ?></div>
              </td>
              <td><span class="badge badge-soft-secondary"><?= e($p['category_name']) ?></span></td>
              <td class="text-end text-muted"><?= e(formatRupiah($p['purchase_price'])) ?></td>
              <td class="text-end fw-semibold"><?= e(formatRupiah($p['selling_price'])) ?></td>
              <td class="text-center">
                <?php if ($p['stock_status'] === 'HABIS'): ?>
                  <span class="badge badge-soft-danger">0 (Habis)</span>
                <?php elseif ($p['stock_status'] === 'MENIPIS'): ?>
                  <span class="badge badge-soft-warning"><?= (int)$p['stock'] ?> (Menipis)</span>
                <?php else: ?>
                  <span class="badge badge-soft-success"><?= (int)$p['stock'] ?></span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <?php if ($p['status'] === 'active'): ?>
                  <span class="badge bg-emerald-soft">Aktif</span>
                <?php else: ?>
                  <span class="badge badge-soft-secondary">Nonaktif</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="<?= e(url('/admin/products/detail.php?id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-light border" title="Detail">
                    <i class="bi bi-eye"></i>
                  </a>
                  <a href="<?= e(url('/admin/products/edit.php?id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-light border" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <form method="POST" action="<?= e(url('/admin/products/delete.php')) ?>" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-confirm-delete="produk <?= e($p['product_name']) ?>" title="Hapus">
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
