<?php
/**
 * Tambah Pengguna Baru (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$errors = [];
$form = [
    'name'     => '',
    'username' => '',
    'role'     => 'kasir',
    'status'   => 'active',
];

if (isPost()) {
    requireCsrfToken();

    $form['name'] = trim((string)($_POST['name'] ?? ''));
    $form['username'] = trim((string)($_POST['username'] ?? ''));
    $form['role'] = (string)($_POST['role'] ?? 'kasir');
    $form['status'] = (string)($_POST['status'] ?? 'active');
    $password = (string)($_POST['password'] ?? '');

    if ($form['name'] === '' || mb_strlen($form['name']) < 3) {
        $errors[] = 'Nama lengkap minimal 3 karakter.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $form['username'])) {
        $errors[] = 'Username harus 3-50 karakter dan hanya boleh huruf, angka, atau garis bawah.';
    }
    if (!in_array($form['role'], ['admin', 'kasir'], true)) {
        $errors[] = 'Role pengguna tidak valid.';
    }
    if (!in_array($form['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Status pengguna tidak valid.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Kata sandi minimal 6 karakter.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :username');
        $check->execute([':username' => $form['username']]);
        if ((int)$check->fetchColumn() > 0) {
            $errors[] = 'Username sudah digunakan oleh pengguna lain.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("
            INSERT INTO users (name, username, password, role, status)
            VALUES (:name, :username, :password, :role, :status)
        ");
        $stmt->execute([
            ':name'     => $form['name'],
            ':username' => $form['username'],
            ':password' => $hash,
            ':role'     => $form['role'],
            ':status'   => $form['status'],
        ]);

        setFlash('success', 'Pengguna baru berhasil ditambahkan.');
        redirect('/admin/users/index.php');
    }
}

$pageTitle = 'Tambah Pengguna';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="kf-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Form Tambah Pengguna</h5>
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
          <input type="text" class="form-control" id="name" name="name" value="<?= e($form['name']) ?>" required>
        </div>

        <div class="mb-3">
          <label for="username" class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="username" name="username" value="<?= e($form['username']) ?>" required>
          <div class="form-text">Hanya huruf, angka, dan underscore (3-50 karakter).</div>
        </div>

        <div class="mb-3">
          <label for="password" class="form-label small fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
          <input type="password" class="form-control" id="password" name="password" minlength="6" required>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label for="role" class="form-label small fw-semibold">Hak Akses (Role)</label>
            <select class="form-select" id="role" name="role">
              <option value="kasir" <?= $form['role'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
              <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
          </div>
          <div class="col-md-6">
            <label for="status" class="form-label small fw-semibold">Status Akun</label>
            <select class="form-select" id="status" name="status">
              <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
              <option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= e(url('/admin/users/index.php')) ?>" class="btn btn-light border">Batal</a>
          <button type="submit" class="btn btn-emerald">
            <i class="bi bi-save me-1"></i> Simpan Pengguna
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
