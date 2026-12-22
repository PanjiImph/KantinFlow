<?php
/**
 * Cetak Struk Transaksi Penjualan (Kasir melihat miliknya, Admin bisa akses juga)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pdo = getDB();
$saleId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT s.*, u.name AS cashier_name
    FROM sales s
    INNER JOIN users u ON u.id = s.user_id
    WHERE s.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $saleId]);
$sale = $stmt->fetch();

if (!$sale) {
    setFlash('danger', 'Transaksi tidak ditemukan.');
    redirectToDashboard();
}

// Kasir hanya boleh melihat struk transaksi miliknya sendiri
if (currentUserRole() === 'kasir' && (int)$sale['user_id'] !== currentUserId()) {
    setFlash('danger', 'Akses ditolak: Anda tidak dapat membuka struk kasir lain.');
    redirect('/cashier/history.php');
}

$detStmt = $pdo->prepare("
    SELECT sd.*, p.product_code, p.product_name, p.unit
    FROM sale_details sd
    INNER JOIN products p ON p.id = sd.product_id
    WHERE sd.sale_id = :sid
    ORDER BY sd.id ASC
");
$detStmt->execute([':sid' => $saleId]);
$details = $detStmt->fetchAll();

$backUrl = currentUserRole() === 'admin' ? '/admin/sales/index.php' : '/cashier/history.php';

$pageTitle = 'Struk Transaksi';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 kf-no-print">
  <a href="<?= e(url($backUrl)) ?>" class="btn btn-sm btn-light border">
    <i class="bi bi-arrow-left me-1"></i> Kembali
  </a>
  <div class="d-flex gap-2">
    <?php if (currentUserRole() === 'kasir'): ?>
      <a href="<?= e(url('/cashier/pos.php')) ?>" class="btn btn-sm btn-outline-emerald">
        <i class="bi bi-plus-circle me-1"></i> Transaksi Baru
      </a>
    <?php endif; ?>
    <button type="button" onclick="window.print()" class="btn btn-sm btn-emerald">
      <i class="bi bi-printer me-1"></i> Cetak Struk
    </button>
  </div>
</div>

<div class="d-flex justify-content-center">
  <div class="kf-card p-4" style="width: 100%; max-width: 420px;">
    <div class="text-center border-bottom pb-3 mb-3">
      <img src="<?= e(url('/assets/img/logo.png')) ?>" alt="<?= e(APP_NAME) ?> Logo" width="64" height="64" class="kf-receipt-logo mb-2">
      <h5 class="fw-bold mb-0"><?= e(APP_NAME) ?></h5>
      <div class="text-muted small">Kantin Kampus Digital</div>
      <div class="text-muted" style="font-size: 0.78rem;">Jl. Kampus Raya No. 1</div>
    </div>

    <div class="small mb-3 border-bottom pb-2">
      <div class="d-flex justify-content-between">
        <span class="text-muted">No. Struk</span>
        <span class="fw-semibold"><?= e($sale['sale_code']) ?></span>
      </div>
      <div class="d-flex justify-content-between">
        <span class="text-muted">Tanggal</span>
        <span><?= e(formatTanggal($sale['sale_date'], true)) ?></span>
      </div>
      <div class="d-flex justify-content-between">
        <span class="text-muted">Kasir</span>
        <span><?= e($sale['cashier_name']) ?></span>
      </div>
    </div>

    <div class="border-bottom pb-2 mb-3">
      <?php foreach ($details as $d): ?>
        <div class="mb-2 small">
          <div class="fw-semibold"><?= e($d['product_name']) ?></div>
          <div class="d-flex justify-content-between text-muted">
            <span><?= (int)$d['quantity'] ?> <?= e($d['unit']) ?> &times; <?= e(formatRupiah($d['unit_price'])) ?></span>
            <span class="fw-semibold text-dark"><?= e(formatRupiah($d['subtotal'])) ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="small">
      <div class="d-flex justify-content-between mb-1">
        <span class="fw-bold">Total</span>
        <span class="fw-bold fs-6 text-emerald"><?= e(formatRupiah($sale['total_amount'])) ?></span>
      </div>
      <div class="d-flex justify-content-between mb-1">
        <span class="text-muted">Tunai</span>
        <span><?= e(formatRupiah($sale['paid_amount'])) ?></span>
      </div>
      <div class="d-flex justify-content-between">
        <span class="text-muted">Kembalian</span>
        <span class="fw-semibold"><?= e(formatRupiah($sale['change_amount'])) ?></span>
      </div>
    </div>

    <div class="text-center border-top pt-3 mt-3 text-muted" style="font-size: 0.78rem;">
      Terima kasih telah berbelanja di KantinFlow!
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
