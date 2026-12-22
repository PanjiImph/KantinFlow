<?php
/**
 * Manajemen Pengguna (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$search = trim((string)($_GET['q'] ?? ''));

$sql = "SELECT id, name, username, role, status, created_at FROM users";
$params = [];
if ($search !== '') {
    $sql .= " WHERE name LIKE :q1 OR username LIKE :q2";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
$sql .= " ORDER BY id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manajemen Pengguna';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="kf-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex gap-2 flex-grow-1" style="max-width: 380px;">
      <div class="input-group">
        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Cari nama atau username..." value="<?= e($search) ?>">
        <?php if ($search !== ''): ?>
          <a href="<?= e(url('/admin/users/index.php')) ?>" class="btn btn-light border" title="Reset"><i class="bi bi-x-lg"></i></a>
        <?php endif; ?>
      </div>
      <button type="submit" class="btn btn-light border">Cari</button>
    </form>

    <a href="<?= e(url('/admin/users/create.php')) ?>" class="btn btn-emerald">
      <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna
    </a>
  </div>

  <?php if (empty($users)): ?>
    <div class="kf-empty-state">
      <i class="bi bi-people"></i>
      <div class="fw-semibold text-dark">Pengguna Tidak Ditemukan</div>
      <div class="small">Tidak ada pengguna yang sesuai dengan pencarian Anda.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Lengkap</th>
            <th>Username</th>
            <th>Role</th>
            <th>Status</th>
            <th>Terdaftar</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $idx => $u): ?>
            <tr>
              <td><?= $idx + 1 ?></td>
              <td class="fw-semibold">
                <?= e($u['name']) ?>
                <?php if ((int)$u['id'] === currentUserId()): ?>
                  <span class="badge bg-emerald-soft ms-1">Anda</span>
                <?php endif; ?>
              </td>
              <td><code><?= e($u['username']) ?></code></td>
              <td>
                <?php if ($u['role'] === 'admin'): ?>
                  <span class="badge bg-emerald-soft">Admin</span>
                <?php else: ?>
                  <span class="badge badge-soft-info">Kasir</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($u['status'] === 'active'): ?>
                  <span class="badge badge-soft-success">Aktif</span>
                <?php else: ?>
                  <span class="badge badge-soft-secondary">Nonaktif</span>
                <?php endif; ?>
              </td>
              <td class="text-muted small"><?= e(formatTanggal($u['created_at'])) ?></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="<?= e(url('/admin/users/edit.php?id=' . (int)$u['id'])) ?>" class="btn btn-sm btn-light border" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <?php if ((int)$u['id'] !== currentUserId()): ?>
                    <form method="POST" action="<?= e(url('/admin/users/delete.php')) ?>" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                      <button type="button" class="btn btn-sm btn-outline-danger"
                              data-confirm-delete="pengguna <?= e($u['name']) ?>" title="Hapus">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  <?php endif; ?>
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
