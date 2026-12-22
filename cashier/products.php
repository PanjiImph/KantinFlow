<?php
/**
 * Daftar Produk & Informasi Stok (Kasir Only - Read Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('kasir');

$pdo = getDB();
$search = trim((string)($_GET['q'] ?? ''));
$categoryId = (int)($_GET['category_id'] ?? 0);

$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();

$sql = "SELECT * FROM v_product_stock WHERE status = 'active'";
$params = [];
if ($search !== '') {
    $sql .= " AND (product_code LIKE :q1 OR product_name LIKE :q2)";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
if ($categoryId > 0) {
    $sql .= " AND category_id = :cat";
    $params[':cat'] = $categoryId;
}
$sql .= " ORDER BY product_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Daftar Produk & Stok';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="kf-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2 flex-grow-1">
      <input type="text" name="q" class="form-control" style="max-width: 260px;" placeholder="Cari kode atau nama produk..." value="<?= e($search) ?>">
      <select name="category_id" class="form-select" style="max-width: 200px;">
        <option value="0">Semua Kategori</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $categoryId === (int)$c['id'] ? 'selected' : '' ?>>
            <?= e($c['category_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-light border">Filter</button>
      <?php if ($search !== '' || $categoryId > 0): ?>
        <a href="<?= e(url('/cashier/products.php')) ?>" class="btn btn-light border">Reset</a>
      <?php endif; ?>
    </form>

    <a href="<?= e(url('/cashier/pos.php')) ?>" class="btn btn-emerald">
      <i class="bi bi-calculator me-1"></i> Ke Halaman POS
    </a>
  </div>

  <?php if (empty($products)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-box-seam"></i>
      <div class="fw-semibold text-dark">Produk Tidak Ditemukan</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama Produk</th>
            <th>Kategori</th>
            <th class="text-end">Harga Jual</th>
            <th class="text-center">Stok Tersedia</th>
            <th class="text-center">Kondisi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td><code><?= e($p['product_code']) ?></code></td>
              <td class="fw-semibold"><?= e($p['product_name']) ?></td>
              <td><span class="badge badge-soft-secondary"><?= e($p['category_name']) ?></span></td>
              <td class="text-end fw-bold text-emerald"><?= e(formatRupiah($p['selling_price'])) ?></td>
              <td class="text-center fw-semibold"><?= (int)$p['stock'] ?> <?= e($p['unit']) ?></td>
              <td class="text-center">
                <?php if ($p['stock_status'] === 'HABIS'): ?>
                  <span class="badge badge-soft-danger">Habis</span>
                <?php elseif ($p['stock_status'] === 'MENIPIS'): ?>
                  <span class="badge badge-soft-warning">Menipis</span>
                <?php else: ?>
                  <span class="badge badge-soft-success">Tersedia</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
