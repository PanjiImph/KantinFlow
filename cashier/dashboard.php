<?php
/**
 * Dashboard Kasir KantinFlow
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('kasir');

$pdo = getDB();
$userId = currentUserId();

// Statistik kasir hari ini
$myTodayStmt = $pdo->prepare("
    SELECT COUNT(*) AS trx_count, COALESCE(SUM(total_amount), 0) AS revenue
    FROM sales
    WHERE user_id = :uid AND DATE(sale_date) = CURDATE()
");
$myTodayStmt->execute([':uid' => $userId]);
$myToday = $myTodayStmt->fetch() ?: ['trx_count' => 0, 'revenue' => 0];

// Informasi ketersediaan produk
$readyProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active' AND stock > 0")->fetchColumn();
$emptyProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active' AND stock <= 0")->fetchColumn();

// Transaksi terbaru oleh kasir ini
$recentStmt = $pdo->prepare("
    SELECT * FROM v_sales_report
    WHERE user_id = :uid
    ORDER BY sale_date DESC, sale_id DESC
    LIMIT 8
");
$recentStmt->execute([':uid' => $userId]);
$recentSales = $recentStmt->fetchAll();

$pageTitle = 'Dashboard Kasir';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Banner Aksi Cepat Kasir -->
<div class="kf-card p-4 mb-4 border-0" style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: #fff;">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <h4 class="fw-bold mb-1">Halo, <?= e(currentUser()['name'] ?? 'Kasir') ?>!</h4>
      <p class="mb-0 opacity-75 small">Siap melayani transaksi kantin kampus hari ini dengan cepat dan akurat.</p>
    </div>
    <a href="<?= e(url('/cashier/pos.php')) ?>" class="btn btn-light text-emerald fw-bold px-4 py-2 shadow-sm">
      <i class="bi bi-calculator-fill me-2"></i>Buka Halaman POS
    </a>
  </div>
</div>

<!-- Kartu Statistik Kasir -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="kf-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kf-stat-label">Transaksi Saya Hari Ini</span>
        <span class="kf-stat-icon bg-emerald-soft"><i class="bi bi-receipt"></i></span>
      </div>
      <div class="kf-stat-value"><?= number_format((int)$myToday['trx_count']) ?></div>
      <div class="text-muted small mt-1">Struk diterbitkan</div>
    </div>
  </div>

  <div class="col-6 col-md-3">
    <div class="kf-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kf-stat-label">Omzet Saya Hari Ini</span>
        <span class="kf-stat-icon badge-soft-success"><i class="bi bi-wallet2"></i></span>
      </div>
      <div class="kf-stat-value fs-5"><?= e(formatRupiah($myToday['revenue'])) ?></div>
      <div class="text-muted small mt-1">Total penerimaan</div>
    </div>
  </div>

  <div class="col-6 col-md-3">
    <div class="kf-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kf-stat-label">Produk Siap Jual</span>
        <span class="kf-stat-icon badge-soft-info"><i class="bi bi-box-seam"></i></span>
      </div>
      <div class="kf-stat-value"><?= number_format($readyProducts) ?></div>
      <div class="text-muted small mt-1">Stok tersedia</div>
    </div>
  </div>

  <div class="col-6 col-md-3">
    <div class="kf-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kf-stat-label">Produk Kosong</span>
        <span class="kf-stat-icon badge-soft-danger"><i class="bi bi-exclamation-circle"></i></span>
      </div>
      <div class="kf-stat-value text-danger"><?= number_format($emptyProducts) ?></div>
      <div class="text-muted small mt-1">Perlu info ke admin</div>
    </div>
  </div>
</div>

<!-- Riwayat Transaksi Kasir Terbaru -->
<div class="kf-card p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h5 class="fw-bold mb-0">Transaksi Terakhir Anda</h5>
      <small class="text-muted">Daftar transaksi terbaru yang Anda proses</small>
    </div>
    <a href="<?= e(url('/cashier/history.php')) ?>" class="btn btn-sm btn-light border">
      Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
    </a>
  </div>

  <?php if (empty($recentSales)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-cart3"></i>
      <div class="fw-semibold text-dark">Belum Ada Transaksi</div>
      <div class="small mb-3">Mulai transaksi pertama Anda melalui halaman POS.</div>
      <a href="<?= e(url('/cashier/pos.php')) ?>" class="btn btn-emerald btn-sm">Mulai Transaksi</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>No. Transaksi</th>
            <th>Waktu</th>
            <th class="text-center">Item</th>
            <th class="text-end">Total</th>
            <th class="text-end">Bayar</th>
            <th class="text-end">Kembali</th>
            <th class="text-end">Struk</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentSales as $sale): ?>
            <tr>
              <td class="fw-semibold text-emerald"><?= e($sale['sale_code']) ?></td>
              <td><?= e(formatTanggal($sale['sale_date'], true)) ?></td>
              <td class="text-center"><span class="badge badge-soft-secondary"><?= (int)$sale['total_qty'] ?> pcs</span></td>
              <td class="text-end fw-bold"><?= e(formatRupiah($sale['total_amount'])) ?></td>
              <td class="text-end"><?= e(formatRupiah($sale['paid_amount'])) ?></td>
              <td class="text-end text-muted"><?= e(formatRupiah($sale['change_amount'])) ?></td>
              <td class="text-end">
                <a href="<?= e(url('/cashier/receipt.php?id=' . (int)$sale['sale_id'])) ?>" class="btn btn-sm btn-outline-emerald">
                  <i class="bi bi-printer"></i> Struk
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
