<?php
/**
 * Riwayat Pembelian / Stok Masuk (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$search = trim((string)($_GET['q'] ?? ''));
$supplierId = (int)($_GET['supplier_id'] ?? 0);
$startDate = trim((string)($_GET['start_date'] ?? ''));
$endDate = trim((string)($_GET['end_date'] ?? ''));

$suppliers = $pdo->query('SELECT id, supplier_name FROM suppliers ORDER BY supplier_name ASC')->fetchAll();

$sql = "
    SELECT p.*, s.supplier_name, u.name AS admin_name,
           (SELECT COUNT(*) FROM purchase_details pd WHERE pd.purchase_id = p.id) AS item_count
    FROM purchases p
    INNER JOIN suppliers s ON s.id = p.supplier_id
    INNER JOIN users u ON u.id = p.user_id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (p.purchase_code LIKE :q1 OR s.supplier_name LIKE :q2)";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
if ($supplierId > 0) {
    $sql .= " AND p.supplier_id = :sid";
    $params[':sid'] = $supplierId;
}
if ($startDate !== '') {
    $sql .= " AND p.purchase_date >= :start_date";
    $params[':start_date'] = $startDate;
}
if ($endDate !== '') {
    $sql .= " AND p.purchase_date <= :end_date";
    $params[':end_date'] = $endDate;
}

$sql .= " ORDER BY p.purchase_date DESC, p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$purchases = $stmt->fetchAll();

$pageTitle = 'Pembelian / Stok Masuk';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="kf-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2 flex-grow-1">
      <input type="text" name="q" class="form-control" style="max-width: 210px;" placeholder="Kode PO / Pemasok..." value="<?= e($search) ?>">
      <select name="supplier_id" class="form-select" style="max-width: 210px;">
        <option value="0">Semua Pemasok</option>
        <?php foreach ($suppliers as $sup): ?>
          <option value="<?= (int)$sup['id'] ?>" <?= $supplierId === (int)$sup['id'] ? 'selected' : '' ?>>
            <?= e($sup['supplier_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <input type="date" name="start_date" class="form-control" style="max-width: 155px;" value="<?= e($startDate) ?>" title="Dari tanggal">
      <input type="date" name="end_date" class="form-control" style="max-width: 155px;" value="<?= e($endDate) ?>" title="Sampai tanggal">
      <button type="submit" class="btn btn-light border">Filter</button>
      <?php if ($search !== '' || $supplierId > 0 || $startDate !== '' || $endDate !== ''): ?>
        <a href="<?= e(url('/admin/purchases/index.php')) ?>" class="btn btn-light border">Reset</a>
      <?php endif; ?>
    </form>

    <a href="<?= e(url('/admin/purchases/create.php')) ?>" class="btn btn-emerald">
      <i class="bi bi-cart-plus-fill me-1"></i> Pembelian Baru
    </a>
  </div>

  <?php if (empty($purchases)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-cart-check"></i>
      <div class="fw-semibold text-dark">Belum Ada Data Pembelian</div>
      <div class="small">Catat pembelian barang dari pemasok untuk menambah stok secara otomatis.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Kode Pembelian</th>
            <th>Tanggal</th>
            <th>Pemasok</th>
            <th>Petugas</th>
            <th class="text-center">Jumlah Item</th>
            <th class="text-end">Total Pembelian</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($purchases as $po): ?>
            <tr>
              <td class="fw-semibold text-emerald"><?= e($po['purchase_code']) ?></td>
              <td><?= e(formatTanggal($po['purchase_date'])) ?></td>
              <td class="fw-medium"><?= e($po['supplier_name']) ?></td>
              <td class="small text-muted"><?= e($po['admin_name']) ?></td>
              <td class="text-center"><span class="badge badge-soft-info"><?= (int)$po['item_count'] ?> item</span></td>
              <td class="text-end fw-bold"><?= e(formatRupiah($po['total_amount'])) ?></td>
              <td class="text-end">
                <a href="<?= e(url('/admin/purchases/detail.php?id=' . (int)$po['id'])) ?>" class="btn btn-sm btn-light border">
                  <i class="bi bi-eye me-1"></i> Detail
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
