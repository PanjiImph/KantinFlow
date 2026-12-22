<?php
/**
 * Detail Pemasok & Riwayat Pembelian (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$supplier = $stmt->fetch();

if (!$supplier) {
    setFlash('danger', 'Pemasok tidak ditemukan.');
    redirect('/admin/suppliers/index.php');
}

$purStmt = $pdo->prepare("
    SELECT p.*, u.name AS admin_name
    FROM purchases p
    INNER JOIN users u ON u.id = p.user_id
    WHERE p.supplier_id = :sid
    ORDER BY p.purchase_date DESC, p.id DESC
    LIMIT 20
");
$purStmt->execute([':sid' => $id]);
$purchases = $purStmt->fetchAll();

$pageTitle = 'Detail Pemasok';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h5 class="fw-bold mb-0"><?= e($supplier['supplier_name']) ?></h5>
    <small class="text-muted">PIC: <?= e($supplier['contact_name'] ?: '-') ?> &middot; Telp: <?= e($supplier['phone'] ?: '-') ?></small>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/admin/suppliers/edit.php?id=' . (int)$supplier['id'])) ?>" class="btn btn-sm btn-outline-emerald">
      <i class="bi bi-pencil me-1"></i> Edit
    </a>
    <a href="<?= e(url('/admin/suppliers/index.php')) ?>" class="btn btn-sm btn-light border">
      <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="kf-card p-4 h-100">
      <h6 class="fw-bold mb-3">Informasi Pemasok</h6>
      <dl class="row mb-0 small">
        <dt class="col-4 text-muted">Nama</dt>
        <dd class="col-8 fw-semibold"><?= e($supplier['supplier_name']) ?></dd>
        <dt class="col-4 text-muted">Kontak</dt>
        <dd class="col-8"><?= e($supplier['contact_name'] ?: '-') ?></dd>
        <dt class="col-4 text-muted">Telepon</dt>
        <dd class="col-8"><?= e($supplier['phone'] ?: '-') ?></dd>
        <dt class="col-4 text-muted">Alamat</dt>
        <dd class="col-8"><?= e($supplier['address'] ?: '-') ?></dd>
        <dt class="col-4 text-muted">Catatan</dt>
        <dd class="col-8 mb-0"><?= e($supplier['notes'] ?: '-') ?></dd>
      </dl>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="kf-card p-4 h-100">
      <h6 class="fw-bold mb-3">Riwayat Pembelian dari Pemasok Ini</h6>
      <?php if (empty($purchases)): ?>
        <div class="kf-empty-state">
          <i class="bi bi-cart-x"></i>
          <div>Belum ada transaksi pembelian dari pemasok ini.</div>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead>
              <tr>
                <th>Kode PO</th>
                <th>Tanggal</th>
                <th>Petugas</th>
                <th class="text-end">Total</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($purchases as $po): ?>
                <tr>
                  <td class="fw-semibold text-emerald"><?= e($po['purchase_code']) ?></td>
                  <td><?= e(formatTanggal($po['purchase_date'])) ?></td>
                  <td><?= e($po['admin_name']) ?></td>
                  <td class="text-end fw-bold"><?= e(formatRupiah($po['total_amount'])) ?></td>
                  <td class="text-end">
                    <a href="<?= e(url('/admin/purchases/detail.php?id=' . (int)$po['id'])) ?>" class="btn btn-sm btn-light border">Detail</a>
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
