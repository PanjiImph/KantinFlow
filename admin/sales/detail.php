<?php
/**
 * Detail Transaksi Penjualan (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT s.*, u.name AS cashier_name, u.username AS cashier_username
    FROM sales s
    INNER JOIN users u ON u.id = s.user_id
    WHERE s.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$sale = $stmt->fetch();

if (!$sale) {
    setFlash('danger', 'Transaksi penjualan tidak ditemukan.');
    redirect('/admin/sales/index.php');
}

$detStmt = $pdo->prepare("
    SELECT sd.*, p.product_code, p.product_name, p.unit
    FROM sale_details sd
    INNER JOIN products p ON p.id = sd.product_id
    WHERE sd.sale_id = :sid
    ORDER BY sd.id ASC
");
$detStmt->execute([':sid' => $id]);
$details = $detStmt->fetchAll();

$pageTitle = 'Detail Penjualan';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 kf-no-print">
  <div>
    <h5 class="fw-bold mb-0">Transaksi: <?= e($sale['sale_code']) ?></h5>
    <small class="text-muted">Tanggal: <?= e(formatTanggal($sale['sale_date'], true)) ?></small>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/cashier/receipt.php?id=' . (int)$sale['id'])) ?>" class="btn btn-sm btn-outline-emerald">
      <i class="bi bi-printer me-1"></i> Cetak Struk
    </a>
    <a href="<?= e(url('/admin/sales/index.php')) ?>" class="btn btn-sm btn-light border">
      <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
  </div>
</div>

<div class="kf-card p-4">
  <div class="row g-3 border-bottom pb-3 mb-4 small">
    <div class="col-md-3">
      <div class="text-muted">Nomor Transaksi</div>
      <div class="fw-bold text-emerald fs-6"><?= e($sale['sale_code']) ?></div>
    </div>
    <div class="col-md-3">
      <div class="text-muted">Tanggal Transaksi</div>
      <div class="fw-semibold"><?= e(formatTanggal($sale['sale_date'], true)) ?></div>
    </div>
    <div class="col-md-3">
      <div class="text-muted">Kasir Bertugas</div>
      <div class="fw-semibold"><?= e($sale['cashier_name']) ?> (<code><?= e($sale['cashier_username']) ?></code>)</div>
    </div>
    <div class="col-md-3">
      <div class="text-muted">Status</div>
      <span class="badge badge-soft-success">Lunas</span>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>No</th>
          <th>Kode Produk</th>
          <th>Nama Produk</th>
          <th class="text-center">Qty</th>
          <th class="text-end">Harga Satuan (Snapshot)</th>
          <th class="text-end">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($details as $idx => $d): ?>
          <tr>
            <td><?= $idx + 1 ?></td>
            <td><code><?= e($d['product_code']) ?></code></td>
            <td class="fw-medium"><?= e($d['product_name']) ?></td>
            <td class="text-center"><?= (int)$d['quantity'] ?> <?= e($d['unit']) ?></td>
            <td class="text-end"><?= e(formatRupiah($d['unit_price'])) ?></td>
            <td class="text-end fw-semibold"><?= e(formatRupiah($d['subtotal'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="5" class="text-end">Total Transaksi:</th>
          <th class="text-end text-emerald fs-5 fw-bold"><?= e(formatRupiah($sale['total_amount'])) ?></th>
        </tr>
        <tr>
          <td colspan="5" class="text-end text-muted">Tunai Dibayar:</td>
          <td class="text-end fw-semibold"><?= e(formatRupiah($sale['paid_amount'])) ?></td>
        </tr>
        <tr>
          <td colspan="5" class="text-end text-muted">Kembalian:</td>
          <td class="text-end fw-semibold"><?= e(formatRupiah($sale['change_amount'])) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
