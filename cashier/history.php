<?php
/**
 * Riwayat Transaksi Kasir (Kasir hanya melihat transaksi miliknya sendiri)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('kasir');

$pdo = getDB();
$userId = currentUserId();
$search = trim((string)($_GET['q'] ?? ''));
$startDate = trim((string)($_GET['start_date'] ?? ''));
$endDate = trim((string)($_GET['end_date'] ?? ''));

$sql = "SELECT * FROM v_sales_report WHERE user_id = :uid";
$params = [':uid' => $userId];

if ($search !== '') {
    $sql .= " AND sale_code LIKE :q";
    $params[':q'] = '%' . $search . '%';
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

$pageTitle = 'Riwayat Transaksi Saya';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="kf-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2 flex-grow-1">
      <input type="text" name="q" class="form-control" style="max-width: 220px;" placeholder="Cari nomor transaksi..." value="<?= e($search) ?>">
      <input type="date" name="start_date" class="form-control" style="max-width: 160px;" value="<?= e($startDate) ?>">
      <input type="date" name="end_date" class="form-control" style="max-width: 160px;" value="<?= e($endDate) ?>">
      <button type="submit" class="btn btn-light border">Filter</button>
      <?php if ($search !== '' || $startDate !== '' || $endDate !== ''): ?>
        <a href="<?= e(url('/cashier/history.php')) ?>" class="btn btn-light border">Reset</a>
      <?php endif; ?>
    </form>

    <a href="<?= e(url('/cashier/pos.php')) ?>" class="btn btn-emerald">
      <i class="bi bi-plus-circle me-1"></i> Transaksi Baru
    </a>
  </div>

  <?php if (empty($sales)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-receipt"></i>
      <div class="fw-semibold text-dark">Belum Ada Transaksi</div>
      <div class="small">Tidak ditemukan transaksi sesuai filter saat ini.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>No. Transaksi</th>
            <th>Tanggal &amp; Waktu</th>
            <th class="text-center">Jumlah Item</th>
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
              <td class="text-center"><span class="badge badge-soft-secondary"><?= (int)$s['total_qty'] ?> pcs</span></td>
              <td class="text-end fw-bold"><?= e(formatRupiah($s['total_amount'])) ?></td>
              <td class="text-end"><?= e(formatRupiah($s['paid_amount'])) ?></td>
              <td class="text-end text-muted"><?= e(formatRupiah($s['change_amount'])) ?></td>
              <td class="text-end">
                <a href="<?= e(url('/cashier/receipt.php?id=' . (int)$s['sale_id'])) ?>" class="btn btn-sm btn-outline-emerald">
                  <i class="bi bi-printer me-1"></i> Struk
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
