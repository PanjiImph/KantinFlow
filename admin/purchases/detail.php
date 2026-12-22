<?php
/**
 * Detail Transaksi Pembelian (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT p.*, s.supplier_name, s.contact_name, s.phone, u.name AS admin_name
    FROM purchases p
    INNER JOIN suppliers s ON s.id = p.supplier_id
    INNER JOIN users u ON u.id = p.user_id
    WHERE p.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$purchase = $stmt->fetch();

if (!$purchase) {
    setFlash('danger', 'Data pembelian tidak ditemukan.');
    redirect('/admin/purchases/index.php');
}

$detStmt = $pdo->prepare("
    SELECT pd.*, pr.product_code, pr.product_name, pr.unit
    FROM purchase_details pd
    INNER JOIN products pr ON pr.id = pd.product_id
    WHERE pd.purchase_id = :poid
    ORDER BY pd.id ASC
");
$detStmt->execute([':poid' => $id]);
$details = $detStmt->fetchAll();

$pageTitle = 'Detail Pembelian';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 kf-no-print">
  <div>
    <h5 class="fw-bold mb-0">Pembelian: <?= e($purchase['purchase_code']) ?></h5>
    <small class="text-muted">Dicatat pada <?= e(formatTanggal($purchase['created_at'], true)) ?></small>
  </div>
  <div class="d-flex gap-2">
    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-emerald">
      <i class="bi bi-printer me-1"></i> Cetak
    </button>
    <a href="<?= e(url('/admin/purchases/index.php')) ?>" class="btn btn-sm btn-light border">
      <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
  </div>
</div>

<div class="kf-card p-4">
  <div class="row g-3 border-bottom pb-3 mb-4 small">
    <div class="col-md-4">
      <div class="text-muted">Kode Pembelian</div>
      <div class="fw-bold fs-6 text-emerald"><?= e($purchase['purchase_code']) ?></div>
    </div>
    <div class="col-md-4">
      <div class="text-muted">Pemasok</div>
      <div class="fw-semibold"><?= e($purchase['supplier_name']) ?></div>
      <div class="text-muted"><?= e($purchase['contact_name'] ?: '-') ?> &middot; <?= e($purchase['phone'] ?: '-') ?></div>
    </div>
    <div class="col-md-4">
      <div class="text-muted">Tanggal Pembelian &amp; Petugas</div>
      <div class="fw-semibold"><?= e(formatTanggalLengkap($purchase['purchase_date'])) ?></div>
      <div class="text-muted">Oleh: <?= e($purchase['admin_name']) ?></div>
    </div>
    <?php if (!empty($purchase['notes'])): ?>
      <div class="col-12">
        <div class="text-muted">Catatan:</div>
        <div><?= e($purchase['notes']) ?></div>
      </div>
    <?php endif; ?>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>No</th>
          <th>Kode Produk</th>
          <th>Nama Produk</th>
          <th class="text-center">Kuantitas</th>
          <th class="text-end">Harga Beli</th>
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
            <td class="text-end"><?= e(formatRupiah($d['purchase_price'])) ?></td>
            <td class="text-end fw-semibold"><?= e(formatRupiah($d['subtotal'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr class="table-light">
          <th colspan="5" class="text-end fs-6">Total Pembelian:</th>
          <th class="text-end fs-5 text-emerald fw-bold"><?= e(formatRupiah($purchase['total_amount'])) ?></th>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
