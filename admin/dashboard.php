<?php
/**
 * Dashboard Administrator KantinFlow
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();

// 1. Statistik Utama dari Database
$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
$totalCategories = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();

$todayStmt = $pdo->query("
    SELECT COUNT(*) AS trx_count, COALESCE(SUM(total_amount), 0) AS revenue
    FROM sales
    WHERE DATE(sale_date) = CURDATE()
");
$todayData = $todayStmt->fetch() ?: ['trx_count' => 0, 'revenue' => 0];

$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM v_low_stock_products WHERE stock > 0")->fetchColumn();
$outOfStockCount = (int)$pdo->query("SELECT COUNT(*) FROM v_low_stock_products WHERE stock <= 0")->fetchColumn();

// 2. Grafik Penjualan 7 Hari Terakhir (via Stored Procedure)
$rawChart = callProcedure($pdo, 'CALL sp_daily_sales_chart(7)');
$chartMap = [];
foreach ($rawChart as $row) {
    $chartMap[$row['sale_day']] = [
        'revenue' => (float)$row['total_revenue'],
        'count'   => (int)$row['total_transactions'],
    ];
}

$chartLabels = [];
$chartRevenues = [];
$chartCounts = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[] = formatTanggal($day);
    $chartRevenues[] = $chartMap[$day]['revenue'] ?? 0;
    $chartCounts[] = $chartMap[$day]['count'] ?? 0;
}

// 3. Produk Stok Menipis & Habis (via Database View)
$lowStockProducts = $pdo->query("SELECT * FROM v_low_stock_products LIMIT 8")->fetchAll();

// 4. Transaksi Penjualan Terbaru (via Database View)
$recentSales = $pdo->query("SELECT * FROM v_sales_report ORDER BY sale_date DESC, sale_id DESC LIMIT 6")->fetchAll();

$pageTitle = 'Dashboard Admin';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Kartu Statistik -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-2 col-md-4">
    <div class="kf-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kf-stat-label">Total Produk</span>
        <span class="kf-stat-icon bg-emerald-soft"><i class="bi bi-box-seam"></i></span>
      </div>
      <div class="kf-stat-value"><?= number_format($totalProducts) ?></div>
      <div class="text-muted small mt-1">Produk aktif</div>
    </div>
  </div>

  <div class="col-6 col-xl-2 col-md-4">
    <div class="kf-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kf-stat-label">Total Kategori</span>
        <span class="kf-stat-icon badge-soft-info"><i class="bi bi-tags"></i></span>
      </div>
      <div class="kf-stat-value"><?= number_format($totalCategories) ?></div>
      <div class="text-muted small mt-1">Kategori barang</div>
    </div>
  </div>

  <div class="col-6 col-xl-2 col-md-4">
    <div class="kf-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kf-stat-label">Transaksi Hari Ini</span>
        <span class="kf-stat-icon bg-emerald-soft"><i class="bi bi-receipt"></i></span>
      </div>
      <div class="kf-stat-value"><?= number_format((int)$todayData['trx_count']) ?></div>
      <div class="text-muted small mt-1">Penjualan hari ini</div>
    </div>
  </div>

  <div class="col-6 col-xl-2 col-md-4">
    <div class="kf-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kf-stat-label">Pendapatan Hari Ini</span>
        <span class="kf-stat-icon badge-soft-success"><i class="bi bi-cash-stack"></i></span>
      </div>
      <div class="kf-stat-value fs-5"><?= e(formatRupiah($todayData['revenue'])) ?></div>
      <div class="text-muted small mt-1">Omzet berjalan</div>
    </div>
  </div>

  <div class="col-6 col-xl-2 col-md-4">
    <div class="kf-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kf-stat-label">Stok Menipis</span>
        <span class="kf-stat-icon badge-soft-warning"><i class="bi bi-exclamation-triangle"></i></span>
      </div>
      <div class="kf-stat-value text-warning"><?= number_format($lowStockCount) ?></div>
      <div class="text-muted small mt-1">Perlu restock</div>
    </div>
  </div>

  <div class="col-6 col-xl-2 col-md-4">
    <div class="kf-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kf-stat-label">Stok Habis</span>
        <span class="kf-stat-icon badge-soft-danger"><i class="bi bi-x-octagon"></i></span>
      </div>
      <div class="kf-stat-value text-danger"><?= number_format($outOfStockCount) ?></div>
      <div class="text-muted small mt-1">Kosong (0 unit)</div>
    </div>
  </div>
</div>

<!-- Grafik Penjualan & Peringatan Stok -->
<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="kf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h5 class="fw-bold mb-0">Grafik Penjualan 7 Hari Terakhir</h5>
          <small class="text-muted">Total pendapatan harian berdasarkan data transaksi aktual</small>
        </div>
        <a href="<?= e(url('/admin/reports/index.php')) ?>" class="btn btn-sm btn-outline-emerald">
          Lihat Laporan <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>
      <div style="height: 290px;">
        <canvas id="salesChart"></canvas>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="kf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h5 class="fw-bold mb-0">Peringatan Stok</h5>
          <small class="text-muted">Produk dengan stok menipis atau habis</small>
        </div>
        <a href="<?= e(url('/admin/stocks/index.php?filter=low')) ?>" class="btn btn-sm btn-light border">
          Kelola Stok
        </a>
      </div>

      <?php if (empty($lowStockProducts)): ?>
        <div class="kf-empty-state">
          <i class="bi bi-check-circle text-success"></i>
          <div class="fw-semibold text-dark">Semua Stok Aman</div>
          <div class="small">Tidak ada produk di bawah batas minimum saat ini.</div>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0 small">
            <thead>
              <tr>
                <th>Produk</th>
                <th class="text-center">Stok</th>
                <th class="text-center">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($lowStockProducts as $item): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?= e($item['product_name']) ?></div>
                    <div class="text-muted" style="font-size: 0.75rem;"><?= e($item['product_code']) ?> &middot; Min: <?= (int)$item['minimum_stock'] ?></div>
                  </td>
                  <td class="text-center fw-bold">
                    <?= (int)$item['stock'] ?> <span class="text-muted fw-normal"><?= e($item['unit']) ?></span>
                  </td>
                  <td class="text-center">
                    <?php if ($item['stock_status'] === 'HABIS'): ?>
                      <span class="badge badge-soft-danger">Habis</span>
                    <?php else: ?>
                      <span class="badge badge-soft-warning">Menipis</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Transaksi Terbaru -->
<div class="kf-card p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h5 class="fw-bold mb-0">Ringkasan Transaksi Terbaru</h5>
      <small class="text-muted">6 transaksi penjualan terakhir di kantin</small>
    </div>
    <a href="<?= e(url('/admin/sales/index.php')) ?>" class="btn btn-sm btn-light border">
      Semua Transaksi <i class="bi bi-arrow-right ms-1"></i>
    </a>
  </div>

  <?php if (empty($recentSales)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-receipt"></i>
      <div class="fw-semibold text-dark">Belum Ada Transaksi</div>
      <div class="small">Transaksi penjualan dari kasir akan muncul di sini.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>No. Transaksi</th>
            <th>Tanggal</th>
            <th>Kasir</th>
            <th class="text-center">Item</th>
            <th class="text-end">Total</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentSales as $sale): ?>
            <tr>
              <td class="fw-semibold text-emerald"><?= e($sale['sale_code']) ?></td>
              <td><?= e(formatTanggal($sale['sale_date'], true)) ?></td>
              <td><?= e($sale['cashier_name']) ?></td>
              <td class="text-center">
                <span class="badge badge-soft-secondary"><?= (int)$sale['total_qty'] ?> pcs</span>
              </td>
              <td class="text-end fw-bold"><?= e(formatRupiah($sale['total_amount'])) ?></td>
              <td class="text-end">
                <a href="<?= e(url('/admin/sales/detail.php?id=' . (int)$sale['sale_id'])) ?>" class="btn btn-sm btn-light border">
                  <i class="bi bi-eye"></i> Detail
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php
$labelsJson = json_encode($chartLabels, JSON_UNESCAPED_UNICODE);
$revenuesJson = json_encode($chartRevenues);
$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('salesChart');
  if (!ctx) return;

  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: {$labelsJson},
      datasets: [{
        label: 'Pendapatan (Rp)',
        data: {$revenuesJson},
        backgroundColor: 'rgba(5, 150, 105, 0.2)',
        borderColor: '#059669',
        borderWidth: 2,
        borderRadius: 8,
        hoverBackgroundColor: 'rgba(5, 150, 105, 0.35)'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: (ctx) => 'Pendapatan: ' + formatRupiahJS(ctx.parsed.y)
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID')
          },
          grid: { color: '#f1f5f9' }
        },
        x: {
          grid: { display: false }
        }
      }
    }
  });
});
</script>
HTML;
require_once __DIR__ . '/../includes/footer.php';
?>
