<?php
/**
 * Riwayat Pergerakan Stok / Audit Trail (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$productId = (int)($_GET['product_id'] ?? 0);
$movementType = (string)($_GET['type'] ?? '');
$startDate = trim((string)($_GET['start_date'] ?? ''));
$endDate = trim((string)($_GET['end_date'] ?? ''));

$products = $pdo->query('SELECT id, product_code, product_name FROM products ORDER BY product_name ASC')->fetchAll();

$sql = "
    SELECT sm.*, p.product_code, p.product_name, p.unit, u.name AS user_name
    FROM stock_movements sm
    INNER JOIN products p ON p.id = sm.product_id
    INNER JOIN users u ON u.id = sm.user_id
    WHERE 1=1
";
$params = [];

if ($productId > 0) {
    $sql .= " AND sm.product_id = :pid";
    $params[':pid'] = $productId;
}
if (in_array($movementType, ['PURCHASE', 'SALE', 'ADJUSTMENT'], true)) {
    $sql .= " AND sm.movement_type = :mtype";
    $params[':mtype'] = $movementType;
}
if ($startDate !== '') {
    $sql .= " AND DATE(sm.created_at) >= :start_date";
    $params[':start_date'] = $startDate;
}
if ($endDate !== '') {
    $sql .= " AND DATE(sm.created_at) <= :end_date";
    $params[':end_date'] = $endDate;
}

$sql .= " ORDER BY sm.created_at DESC, sm.id DESC LIMIT 250";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movements = $stmt->fetchAll();

$pageTitle = 'Riwayat Pergerakan Stok';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="kf-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2 flex-grow-1">
      <select name="product_id" class="form-select" style="max-width: 240px;">
        <option value="0">Semua Produk</option>
        <?php foreach ($products as $p): ?>
          <option value="<?= (int)$p['id'] ?>" <?= $productId === (int)$p['id'] ? 'selected' : '' ?>>
            [<?= e($p['product_code']) ?>] <?= e($p['product_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <select name="type" class="form-select" style="max-width: 170px;">
        <option value="">Semua Jenis</option>
        <option value="PURCHASE" <?= $movementType === 'PURCHASE' ? 'selected' : '' ?>>PURCHASE (Masuk)</option>
        <option value="SALE" <?= $movementType === 'SALE' ? 'selected' : '' ?>>SALE (Keluar)</option>
        <option value="ADJUSTMENT" <?= $movementType === 'ADJUSTMENT' ? 'selected' : '' ?>>ADJUSTMENT</option>
      </select>
      <input type="date" name="start_date" class="form-control" style="max-width: 155px;" value="<?= e($startDate) ?>">
      <input type="date" name="end_date" class="form-control" style="max-width: 155px;" value="<?= e($endDate) ?>">
      <button type="submit" class="btn btn-light border">Filter</button>
      <?php if ($productId > 0 || $movementType !== '' || $startDate !== '' || $endDate !== ''): ?>
        <a href="<?= e(url('/admin/stocks/movements.php')) ?>" class="btn btn-light border">Reset</a>
      <?php endif; ?>
    </form>

    <div class="d-flex gap-2">
      <a href="<?= e(url('/admin/stocks/index.php')) ?>" class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Stok Saat Ini
      </a>
      <a href="<?= e(url('/admin/stocks/adjust.php')) ?>" class="btn btn-emerald">
        <i class="bi bi-sliders me-1"></i> Penyesuaian
      </a>
    </div>
  </div>

  <?php if (empty($movements)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-clock-history"></i>
      <div class="fw-semibold text-dark">Belum Ada Pergerakan Stok</div>
      <div class="small">Setiap pembelian, penjualan, dan penyesuaian stok tercatat otomatis di sini.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead>
          <tr>
            <th>Tanggal &amp; Waktu</th>
            <th>Produk</th>
            <th>Jenis</th>
            <th class="text-center">Qty</th>
            <th class="text-center">Sebelum &rarr; Sesudah</th>
            <th>Sumber / Catatan</th>
            <th>Petugas</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($movements as $m): ?>
            <tr>
              <td><?= e(formatTanggal($m['created_at'], true)) ?></td>
              <td>
                <div class="fw-semibold"><?= e($m['product_name']) ?></div>
                <code><?= e($m['product_code']) ?></code>
              </td>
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
                <?= (int)$m['quantity'] >= 0 ? '+' . (int)$m['quantity'] : (int)$m['quantity'] ?> <?= e($m['unit']) ?>
              </td>
              <td class="text-center">
                <?= (int)$m['stock_before'] ?> &rarr; <strong><?= (int)$m['stock_after'] ?></strong>
              </td>
              <td>
                <span class="badge badge-soft-secondary me-1"><?= e($m['reference_type'] ?: '-') ?></span>
                <?= e($m['notes'] ?: '-') ?>
              </td>
              <td><?= e($m['user_name']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
