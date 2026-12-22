<?php
/**
 * Detail Produk & Riwayat Stok / Audit (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM v_product_stock WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('danger', 'Produk tidak ditemukan.');
    redirect('/admin/products/index.php');
}

$movStmt = $pdo->prepare("
    SELECT sm.*, u.name AS user_name
    FROM stock_movements sm
    INNER JOIN users u ON u.id = sm.user_id
    WHERE sm.product_id = :pid
    ORDER BY sm.created_at DESC, sm.id DESC
    LIMIT 15
");
$movStmt->execute([':pid' => $id]);
$movements = $movStmt->fetchAll();

$auditStmt = $pdo->prepare("
    SELECT * FROM audit_logs
    WHERE table_name = 'products' AND record_id = :pid
    ORDER BY created_at DESC
    LIMIT 10
");
$auditStmt->execute([':pid' => $id]);
$audits = $auditStmt->fetchAll();

$pageTitle = 'Detail Produk';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h5 class="fw-bold mb-0"><?= e($product['product_name']) ?></h5>
    <small class="text-muted">Kode: <code><?= e($product['product_code']) ?></code> &middot; Kategori: <?= e($product['category_name']) ?></small>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/admin/products/edit.php?id=' . (int)$product['id'])) ?>" class="btn btn-sm btn-outline-emerald">
      <i class="bi bi-pencil me-1"></i> Edit Produk
    </a>
    <a href="<?= e(url('/admin/products/index.php')) ?>" class="btn btn-sm btn-light border">
      <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-3">
    <div class="kf-stat-card">
      <div class="kf-stat-label">Harga Beli</div>
      <div class="kf-stat-value fs-5 mt-1"><?= e(formatRupiah($product['purchase_price'])) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="kf-stat-card">
      <div class="kf-stat-label">Harga Jual</div>
      <div class="kf-stat-value fs-5 mt-1 text-emerald"><?= e(formatRupiah($product['selling_price'])) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="kf-stat-card">
      <div class="kf-stat-label">Stok Saat Ini</div>
      <div class="kf-stat-value fs-5 mt-1"><?= (int)$product['stock'] ?> <?= e($product['unit']) ?></div>
      <div class="small text-muted">Minimum: <?= (int)$product['minimum_stock'] ?> <?= e($product['unit']) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="kf-stat-card">
      <div class="kf-stat-label">Nilai Aset Stok</div>
      <div class="kf-stat-value fs-5 mt-1"><?= e(formatRupiah($product['stock_asset_value'])) ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="kf-card p-4">
      <h6 class="fw-bold mb-3">Riwayat Pergerakan Stok Terbaru</h6>
      <?php if (empty($movements)): ?>
        <div class="kf-empty-state">
          <i class="bi bi-clock-history"></i>
          <div>Belum ada pergerakan stok untuk produk ini.</div>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Waktu</th>
                <th>Jenis</th>
                <th class="text-center">Perubahan</th>
                <th class="text-center">Sebelum &rarr; Sesudah</th>
                <th>Petugas</th>
                <th>Catatan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($movements as $m): ?>
                <tr>
                  <td class="small"><?= e(formatTanggal($m['created_at'], true)) ?></td>
                  <td>
                    <?php if ($m['movement_type'] === 'PURCHASE'): ?>
                      <span class="badge badge-soft-success">PURCHASE</span>
                    <?php elseif ($m['movement_type'] === 'SALE'): ?>
                      <span class="badge badge-soft-info">SALE</span>
                    <?php else: ?>
                      <span class="badge badge-soft-warning">ADJUSTMENT</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center fw-bold <?= (int)$m['quantity'] >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= (int)$m['quantity'] >= 0 ? '+' . (int)$m['quantity'] : (int)$m['quantity'] ?>
                  </td>
                  <td class="text-center small"><?= (int)$m['stock_before'] ?> &rarr; <strong><?= (int)$m['stock_after'] ?></strong></td>
                  <td class="small"><?= e($m['user_name']) ?></td>
                  <td class="small text-muted"><?= e($m['notes'] ?: '-') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="kf-card p-4">
      <h6 class="fw-bold mb-3">Log Audit Perubahan (Trigger DB)</h6>
      <?php if (empty($audits)): ?>
        <div class="text-muted small py-3 text-center">Belum ada perubahan harga atau status tercatat.</div>
      <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($audits as $a): ?>
            <div class="list-group-item px-0">
              <div class="d-flex justify-content-between small fw-semibold">
                <span class="badge badge-soft-secondary"><?= e($a['action_type']) ?></span>
                <span class="text-muted"><?= e(formatTanggal($a['created_at'], true)) ?></span>
              </div>
              <div class="small mt-1"><?= e($a['description']) ?></div>
              <div class="text-muted" style="font-size: 0.75rem;">
                <?= e($a['old_value']) ?> &rarr; <?= e($a['new_value']) ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
