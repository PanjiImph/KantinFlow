<?php
/**
 * Manajemen Pemasok (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$search = trim((string)($_GET['q'] ?? ''));

$sql = "
    SELECT s.*, COUNT(p.id) AS purchase_count
    FROM suppliers s
    LEFT JOIN purchases p ON p.supplier_id = s.id
";
$params = [];
if ($search !== '') {
    $sql .= " WHERE s.supplier_name LIKE :q1 OR s.contact_name LIKE :q2 OR s.phone LIKE :q3";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}
$sql .= " GROUP BY s.id ORDER BY s.supplier_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$suppliers = $stmt->fetchAll();

$pageTitle = 'Manajemen Pemasok';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="kf-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex gap-2 flex-grow-1" style="max-width: 380px;">
      <div class="input-group">
        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Cari pemasok, kontak, atau telepon..." value="<?= e($search) ?>">
        <?php if ($search !== ''): ?>
          <a href="<?= e(url('/admin/suppliers/index.php')) ?>" class="btn btn-light border" title="Reset"><i class="bi bi-x-lg"></i></a>
        <?php endif; ?>
      </div>
      <button type="submit" class="btn btn-light border">Cari</button>
    </form>

    <a href="<?= e(url('/admin/suppliers/create.php')) ?>" class="btn btn-emerald">
      <i class="bi bi-plus-lg me-1"></i> Tambah Pemasok
    </a>
  </div>

  <?php if (empty($suppliers)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-truck"></i>
      <div class="fw-semibold text-dark">Belum Ada Pemasok</div>
      <div class="small">Tambahkan pemasok untuk mencatat pembelian barang masuk.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Pemasok</th>
            <th>Kontak</th>
            <th>No. Telepon</th>
            <th class="text-center">Pembelian</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($suppliers as $idx => $sup): ?>
            <tr>
              <td><?= $idx + 1 ?></td>
              <td>
                <a href="<?= e(url('/admin/suppliers/detail.php?id=' . (int)$sup['id'])) ?>" class="fw-semibold text-decoration-none text-dark">
                  <?= e($sup['supplier_name']) ?>
                </a>
                <div class="text-muted small text-truncate" style="max-width: 280px;"><?= e($sup['address'] ?: '-') ?></div>
              </td>
              <td><?= e($sup['contact_name'] ?: '-') ?></td>
              <td><?= e($sup['phone'] ?: '-') ?></td>
              <td class="text-center">
                <span class="badge badge-soft-info"><?= (int)$sup['purchase_count'] ?> PO</span>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="<?= e(url('/admin/suppliers/detail.php?id=' . (int)$sup['id'])) ?>" class="btn btn-sm btn-light border" title="Detail">
                    <i class="bi bi-eye"></i>
                  </a>
                  <a href="<?= e(url('/admin/suppliers/edit.php?id=' . (int)$sup['id'])) ?>" class="btn btn-sm btn-light border" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <form method="POST" action="<?= e(url('/admin/suppliers/delete.php')) ?>" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$sup['id'] ?>">
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-confirm-delete="pemasok <?= e($sup['supplier_name']) ?>" title="Hapus">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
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
