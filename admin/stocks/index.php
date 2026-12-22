<?php
/**
 * Manajemen Stok Produk (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$search = trim((string)($_GET['q'] ?? ''));
$filter = (string)($_GET['filter'] ?? 'all');
$categoryId = (int)($_GET['category_id'] ?? 0);

$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();

// Ringkasan dari v_product_stock
$summary = $pdo->query("
    SELECT
      COUNT(*) AS total_sku,
      SUM(CASE WHEN stock_status = 'AMAN' THEN 1 ELSE 0 END) AS safe_count,
      SUM(CASE WHEN stock_status = 'MENIPIS' THEN 1 ELSE 0 END) AS low_count,
      SUM(CASE WHEN stock_status = 'HABIS' THEN 1 ELSE 0 END) AS empty_count,
      COALESCE(SUM(stock_asset_value), 0) AS total_asset
    FROM v_product_stock
    WHERE status = 'active'
")->fetch() ?: [];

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
if ($filter === 'low') {
    $sql .= " AND stock_status IN ('MENIPIS', 'HABIS')";
} elseif ($filter === 'empty') {
    $sql .= " AND stock_status = 'HABIS'";
} elseif ($filter === 'safe') {
    $sql .= " AND stock_status = 'AMAN'";
}

$sql .= " ORDER BY stock ASC, product_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stocks = $stmt->fetchAll();

$pageTitle = 'Manajemen Stok';
require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Ringkasan Stok -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="kf-stat-card">
      <div class="kf-stat-label">Nilai Aset Persediaan</div>
      <div class="kf-stat-value fs-5 mt-1 text-emerald"><?= e(formatRupiah($summary['total_asset'] ?? 0)) ?></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="kf-stat-card">
      <div class="kf-stat-label">Stok Aman</div>
      <div class="kf-stat-value mt-1 text-success"><?= (int)($summary['safe_count'] ?? 0) ?></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="kf-stat-card">
      <div class="kf-stat-label">Stok Menipis</div>
      <div class="kf-stat-value mt-1 text-warning"><?= (int)($summary['low_count'] ?? 0) ?></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="kf-stat-card">
      <div class="kf-stat-label">Stok Habis</div>
      <div class="kf-stat-value mt-1 text-danger"><?= (int)($summary['empty_count'] ?? 0) ?></div>
    </div>
  </div>
</div>

<div class="kf-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2 flex-grow-1">
      <input type="text" name="q" class="form-control" style="max-width: 220px;" placeholder="Cari produk..." value="<?= e($search) ?>">
      <select name="category_id" class="form-select" style="max-width: 180px;">
        <option value="0">Semua Kategori</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['category_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <select name="filter" class="form-select" style="max-width: 180px;">
        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Semua Kondisi Stok</option>
        <option value="low" <?= $filter === 'low' ? 'selected' : '' ?>>Menipis &amp; Habis</option>
        <option value="empty" <?= $filter === 'empty' ? 'selected' : '' ?>>Stok Habis</option>
        <option value="safe" <?= $filter === 'safe' ? 'selected' : '' ?>>Stok Aman</option>
      </select>
      <button type="submit" class="btn btn-light border">Filter</button>
      <?php if ($search !== '' || $categoryId > 0 || $filter !== 'all'): ?>
        <a href="<?= e(url('/admin/stocks/index.php')) ?>" class="btn btn-light border">Reset</a>
      <?php endif; ?>
    </form>

    <div class="d-flex gap-2">
      <a href="<?= e(url('/admin/stocks/movements.php')) ?>" class="btn btn-outline-emerald">
        <i class="bi bi-clock-history me-1"></i> Riwayat Stok
      </a>
      <a href="<?= e(url('/admin/stocks/adjust.php')) ?>" class="btn btn-emerald">
        <i class="bi bi-sliders me-1"></i> Penyesuaian Stok
      </a>
    </div>
  </div>

  <?php if (empty($stocks)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-clipboard2-data"></i>
      <div class="fw-semibold text-dark">Data Stok Tidak Ditemukan</div>
      <div class="small">Tidak ada produk sesuai filter kondisi stok saat ini.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Produk</th>
            <th>Kategori</th>
            <th class="text-center">Stok Saat Ini</th>
            <th class="text-center">Minimum</th>
            <th class="text-center">Kondisi</th>
            <th class="text-end">Nilai Aset</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($stocks as $st): ?>
            <tr>
              <td><code><?= e($st['product_code']) ?></code></td>
              <td>
                <div class="fw-semibold"><?= e($st['product_name']) ?></div>
                <?php if ($st['status'] !== 'active'): ?>
                  <span class="badge badge-soft-secondary">Nonaktif</span>
                <?php endif; ?>
              </td>
              <td><?= e($st['category_name']) ?></td>
              <td class="text-center fw-bold"><?= (int)$st['stock'] ?> <?= e($st['unit']) ?></td>
              <td class="text-center text-muted"><?= (int)$st['minimum_stock'] ?> <?= e($st['unit']) ?></td>
              <td class="text-center">
                <?php if ($st['stock_status'] === 'HABIS'): ?>
                  <span class="badge badge-soft-danger">Habis</span>
                <?php elseif ($st['stock_status'] === 'MENIPIS'): ?>
                  <span class="badge badge-soft-warning">Menipis</span>
                <?php else: ?>
                  <span class="badge badge-soft-success">Aman</span>
                <?php endif; ?>
              </td>
              <td class="text-end"><?= e(formatRupiah($st['stock_asset_value'])) ?></td>
              <td class="text-end">
                <a href="<?= e(url('/admin/stocks/adjust.php?product_id=' . (int)$st['id'])) ?>" class="btn btn-sm btn-light border">
                  <i class="bi bi-sliders me-1"></i> Sesuaikan
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
