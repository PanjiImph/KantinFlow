<?php
/**
 * Manajemen & Riwayat Penjualan (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$search = trim((string)($_GET['q'] ?? ''));
$cashierId = (int)($_GET['cashier_id'] ?? 0);
$startDate = trim((string)($_GET['start_date'] ?? ''));
$endDate = trim((string)($_GET['end_date'] ?? ''));

$cashiers = $pdo->query("SELECT id, name FROM users WHERE role = 'kasir' ORDER BY name ASC")->fetchAll();

$sql = "SELECT * FROM v_sales_report WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (sale_code LIKE :q1 OR cashier_name LIKE :q2)";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
if ($cashierId > 0) {
    $sql .= " AND user_id = :uid";
    $params[':uid'] = $cashierId;
}
if ($startDate !== '') {
    $sql .= " AND sale_day >= :start_date";
    $params[':start_date'] = $startDate;
}
if ($endDate !== '') {
    $sql .= " AND sale_day <= :end_date";
    $params[':end_date'] = $endDate;
}

$sql .= " ORDER BY sale_date DESC, sale_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll();

$totalRevenue = array_sum(array_column($sales, 'total_amount'));

$pageTitle = 'Riwayat Penjualan';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="kf-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2 flex-grow-1">
      <input type="text" name="q" class="form-control" style="max-width: 210px;" placeholder="No. transaksi / kasir..." value="<?= e($search) ?>">
      <select name="cashier_id" class="form-select" style="max-width: 190px;">
        <option value="0">Semua Kasir</option>
        <?php foreach ($cashiers as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $cashierId === (int)$c['id'] ? 'selected' : '' ?>>
            <?= e($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <input type="date" name="start_date" class="form-control" style="max-width: 155px;" value="<?= e($startDate) ?>">
      <input type="date" name="end_date" class="form-control" style="max-width: 155px;" value="<?= e($endDate) ?>">
      <button type="submit" class="btn btn-light border">Filter</button>
      <?php if ($search !== '' || $cashierId > 0 || $startDate !== '' || $endDate !== ''): ?>
        <a href="<?= e(url('/admin/sales/index.php')) ?>" class="btn btn-light border">Reset</a>
      <?php endif; ?>
    </form>

    <div class="text-end">
      <div class="text-muted small">Total Omzet (Filter)</div>
      <div class="fw-bold fs-5 text-emerald"><?= e(formatRupiah($totalRevenue)) ?></div>
    </div>
  </div>

  <?php if (empty($sales)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-receipt"></i>
      <div class="fw-semibold text-dark">Belum Ada Transaksi Penjualan</div>
      <div class="small">Tidak ditemukan transaksi penjualan sesuai filter saat ini.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>No. Transaksi</th>
            <th>Tanggal &amp; Waktu</th>
            <th>Kasir</th>
            <th class="text-center">Qty Item</th>
            <th class="text-end">Total</th>
            <th class="text-end">Dibayar</th>
            <th class="text-end">Kembalian</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($sales as $s): ?>
            <tr>
              <td class="fw-semibold text-emerald"><?= e($s['sale_code']) ?></td>
              <td><?= e(formatTanggal($s['sale_date'], true)) ?></td>
              <td><?= e($s['cashier_name']) ?></td>
              <td class="text-center"><span class="badge badge-soft-secondary"><?= (int)$s['total_qty'] ?> pcs</span></td>
              <td class="text-end fw-bold"><?= e(formatRupiah($s['total_amount'])) ?></td>
              <td class="text-end"><?= e(formatRupiah($s['paid_amount'])) ?></td>
              <td class="text-end text-muted"><?= e(formatRupiah($s['change_amount'])) ?></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="<?= e(url('/admin/sales/detail.php?id=' . (int)$s['sale_id'])) ?>" class="btn btn-sm btn-light border" title="Detail">
                    <i class="bi bi-eye"></i>
                  </a>
                  <a href="<?= e(url('/cashier/receipt.php?id=' . (int)$s['sale_id'])) ?>" class="btn btn-sm btn-outline-emerald" title="Cetak Struk">
                    <i class="bi bi-printer"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
