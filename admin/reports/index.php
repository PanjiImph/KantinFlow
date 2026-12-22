<?php
/**
 * Halaman Laporan Operasional Lengkap (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/_report_data.php';

$pdo = getDB();

$allowedTypes = [
    'daily'           => 'Penjualan Harian',
    'period'          => 'Penjualan Periode',
    'best_sellers'    => 'Produk Terlaris',
    'stock'           => 'Stok Produk',
    'low_stock'       => 'Stok Menipis & Habis',
    'stock_in'        => 'Stok Masuk',
    'purchases'       => 'Pembelian Pemasok',
    'revenue_summary' => 'Ringkasan Pendapatan',
];

$type = (string)($_GET['type'] ?? 'revenue_summary');
if (!array_key_exists($type, $allowedTypes)) {
    $type = 'revenue_summary';
}

$startDate  = trim((string)($_GET['start_date'] ?? ($type === 'daily' ? date('Y-m-d') : date('Y-m-01'))));
$endDate    = trim((string)($_GET['end_date'] ?? date('Y-m-d')));
$categoryId = (int)($_GET['category_id'] ?? 0);
$productId  = (int)($_GET['product_id'] ?? 0);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = date('Y-m-d');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = date('Y-m-d');
}
if ($type !== 'daily' && $startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();
$products   = $pdo->query('SELECT id, product_code, product_name FROM products ORDER BY product_name ASC')->fetchAll();

$filters = [
    'start_date'  => $startDate,
    'end_date'    => $endDate,
    'category_id' => $categoryId,
    'product_id'  => $productId,
];

$report = fetchReportData($pdo, $type, $filters);

$exportQuery = http_build_query([
    'type'        => $type,
    'start_date'  => $startDate,
    'end_date'    => $endDate,
    'category_id' => $categoryId,
    'product_id'  => $productId,
]);

$pageTitle = 'Laporan Operasional';
require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Navigasi Tab 8 Jenis Laporan -->
<div class="kf-card p-3 mb-4 kf-no-print">
  <div class="d-flex flex-wrap gap-2">
    <?php foreach ($allowedTypes as $key => $label): ?>
      <a href="<?= e(url('/admin/reports/index.php?type=' . $key)) ?>"
         class="btn btn-sm <?= $type === $key ? 'btn-emerald' : 'btn-light border' ?>">
        <?= e($label) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- Filter Laporan -->
<div class="kf-card p-4 mb-4 kf-no-print">
  <form method="GET" class="row g-3 align-items-end">
    <input type="hidden" name="type" value="<?= e($type) ?>">

    <?php if ($type === 'daily'): ?>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Tanggal Penjualan</label>
        <input type="date" name="start_date" class="form-control" value="<?= e($startDate) ?>">
      </div>
    <?php elseif (in_array($type, ['period', 'best_sellers', 'stock_in', 'purchases', 'revenue_summary'], true)): ?>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Dari Tanggal</label>
        <input type="date" name="start_date" class="form-control" value="<?= e($startDate) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Sampai Tanggal</label>
        <input type="date" name="end_date" class="form-control" value="<?= e($endDate) ?>">
      </div>
    <?php endif; ?>

    <?php if (in_array($type, ['best_sellers', 'stock', 'low_stock'], true)): ?>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Filter Kategori</label>
        <select name="category_id" class="form-select">
          <option value="0">Semua Kategori</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $categoryId === (int)$c['id'] ? 'selected' : '' ?>>
              <?= e($c['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>

    <?php if (in_array($type, ['stock', 'stock_in'], true)): ?>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Filter Produk</label>
        <select name="product_id" class="form-select">
          <option value="0">Semua Produk</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= $productId === (int)$p['id'] ? 'selected' : '' ?>>
              [<?= e($p['product_code']) ?>] <?= e($p['product_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>

    <div class="col-md-auto d-flex gap-2">
      <button type="submit" class="btn btn-emerald">
        <i class="bi bi-funnel me-1"></i> Tampilkan
      </button>
      <button type="button" onclick="window.print()" class="btn btn-outline-emerald">
        <i class="bi bi-printer me-1"></i> Cetak
      </button>
      <a href="<?= e(url('/admin/reports/export_csv.php?' . $exportQuery)) ?>" class="btn btn-light border">
        <i class="bi bi-file-earmark-spreadsheet me-1 text-success"></i> Export CSV
      </a>
    </div>
  </form>
</div>

<!-- Header Cetak -->
<div class="d-none d-print-block mb-3 border-bottom pb-2">
  <h4 class="fw-bold mb-0"><?= e(APP_NAME) ?> — <?= e($report['title']) ?></h4>
  <div class="small text-muted">Dicetak pada: <?= e(formatTanggal(date('Y-m-d H:i:s'), true)) ?></div>
</div>

<!-- Kartu Ringkasan -->
<?php if (!empty($report['summary'])): ?>
  <div class="row g-3 mb-4">
    <?php foreach ($report['summary'] as $label => $value): ?>
      <div class="col-6 col-md-3">
        <div class="kf-stat-card">
          <div class="kf-stat-label"><?= e($label) ?></div>
          <div class="kf-stat-value fs-5 mt-1 text-emerald"><?= e($value) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Tabel Data Laporan -->
<div class="kf-card p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0"><?= e($report['title']) ?></h5>
    <span class="badge badge-soft-secondary"><?= count($report['rows']) ?> baris data</span>
  </div>

  <?php if (empty($report['rows'])): ?>
    <div class="kf-empty-state">
      <i class="bi bi-bar-chart"></i>
      <div class="fw-semibold text-dark">Data Tidak Tersedia</div>
      <div class="small">Tidak ada data laporan untuk periode atau filter yang dipilih.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead>
          <tr>
            <th>No</th>
            <?php foreach ($report['columns'] as $colIdx => $colName): ?>
              <th class="<?= in_array($colIdx, $report['moneyCols'] ?? [], true) ? 'text-end' : '' ?>">
                <?= e($colName) ?>
              </th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($report['rows'] as $rowIdx => $row): ?>
            <tr>
              <td><?= $rowIdx + 1 ?></td>
              <?php foreach ($row as $colIdx => $cell): ?>
                <?php if (in_array($colIdx, $report['moneyCols'] ?? [], true)): ?>
                  <td class="text-end fw-semibold"><?= e(formatRupiah($cell)) ?></td>
                <?php else: ?>
                  <td><?= e((string)$cell) ?></td>
                <?php endif; ?>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
