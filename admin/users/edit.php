<?php
/**
 * Edit Pengguna (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT id, name, username, role, status FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$userRow = $stmt->fetch();

if (!$userRow) {
    setFlash('danger', 'Pengguna tidak ditemukan.');
    redirect('/admin/users/index.php');
}

$errors = [];

if (isPost()) {
    requireCsrfToken();

    $name = trim((string)($_POST['name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $role = (string)($_POST['role'] ?? $userRow['role']);
    $status = (string)($_POST['status'] ?? $userRow['status']);
    $newPassword = (string)($_POST['password'] ?? '');

    if ($name === '' || mb_strlen($name) < 3) {
        $errors[] = 'Nama lengkap minimal 3 karakter.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $errors[] = 'Username harus 3-50 karakter dan hanya boleh huruf, angka, atau garis bawah.';
    }
    if (!in_array($role, ['admin', 'kasir'], true)) {
        $errors[] = 'Role pengguna tidak valid.';
    }
    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = 'Status pengguna tidak valid.';
    }
    if ($id === currentUserId() && ($role !== 'admin' || $status !== 'active')) {
        $errors[] = 'Anda tidak dapat menurunkan role atau menonaktifkan akun Anda sendiri.';
    }
    if ($newPassword !== '' && strlen($newPassword) < 6) {
        $errors[] = 'Kata sandi baru minimal 6 karakter.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :username AND id <> :id');
        $check->execute([':username' => $username, ':id' => $id]);
        if ((int)$check->fetchColumn() > 0) {
            $errors[] = 'Username sudah digunakan pengguna lain.';
        }
    }

    if (empty($errors)) {
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $upd = $pdo->prepare("
                UPDATE users SET name = :name, username = :username, password = :pwd, role = :role, status = :status
                WHERE id = :id
            ");
            $upd->execute([
                ':name'     => $name,
                ':username' => $username,
                ':pwd'      => $hash,
                ':role'     => $role,
                ':status'   => $status,
                ':id'       => $id,
            ]);
        } else {
            $upd = $pdo->prepare("
                UPDATE users SET name = :name, username = :username, role = :role, status = :status
                WHERE id = :id
            ");
            $upd->execute([
                ':name'     => $name,
                ':username' => $username,
                ':role'     => $role,
                ':status'   => $status,
                ':id'       => $id,
            ]);
        }

        setFlash('success', 'Data pengguna berhasil diperbarui.');
        redirect('/admin/users/index.php');
    }

    $userRow['name'] = $name;
    $userRow['username'] = $username;
    $userRow['role'] = $role;
    $userRow['status'] = $status;
}

$pageTitle = 'Edit Pengguna';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="kf-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Edit Pengguna: <?= e($userRow['name']) ?></h5>
        <a href="<?= e(url('/admin/users/index.php')) ?>" class="btn btn-sm btn-light border">
          <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger small">
          <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST">
        <?= csrfField() ?>

        <div class="mb-3">
          <label for="name" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="name" name="name" value="<?= e($userRow['name']) ?>" required>
        </div>

        <div class="mb-3">
          <label for="username" class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="username" name="username" value="<?= e($userRow['username']) ?>" required>
        </div>

        <div class="mb-3">
          <label for="password" class="form-label small fw-semibold">Kata Sandi Baru (Opsional)</label>
          <input type="password" class="form-control" id="password" name="password" minlength="6" placeholder="Kosongkan jika tidak ingin mengganti">
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label for="role" class="form-label small fw-semibold">Hak Akses (Role)</label>
            <select class="form-select" id="role" name="role">
              <option value="kasir" <?= $userRow['role'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
              <option value="admin" <?= $userRow['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
          </div>
          <div class="col-md-6">
            <label for="status" class="form-label small fw-semibold">Status Akun</label>
            <select class="form-select" id="status" name="status">
              <option value="active" <?= $userRow['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
              <option value="inactive" <?= $userRow['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= e(url('/admin/users/index.php')) ?>" class="btn btn-light border">Batal</a>
          <button type="submit" class="btn btn-emerald">
            <i class="bi bi-save me-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
