<?php
/**
 * Pengaturan Akun Pengguna (Profil & Ubah Kata Sandi)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pdo = getDB();
$userId = currentUserId();

$stmt = $pdo->prepare('SELECT id, name, username, role, status, created_at FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$account = $stmt->fetch();

if (!$account) {
    logoutUser();
    redirect('/login.php');
}

$errors = [];

if (isPost()) {
    requireCsrfToken();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) < 3) {
            $errors[] = 'Nama lengkap minimal 3 karakter.';
        } else {
            $upd = $pdo->prepare('UPDATE users SET name = :name WHERE id = :id');
            $upd->execute([':name' => $name, ':id' => $userId]);
            $_SESSION['user']['name'] = $name;
            setFlash('success', 'Profil akun berhasil diperbarui.');
            redirect('/account.php');
        }
    } elseif ($action === 'change_password') {
        $oldPassword = (string)($_POST['old_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        $pwdStmt = $pdo->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
        $pwdStmt->execute([':id' => $userId]);
        $currentHash = (string)$pwdStmt->fetchColumn();

        if (!password_verify($oldPassword, $currentHash)) {
            $errors[] = 'Kata sandi saat ini tidak sesuai.';
        } elseif (strlen($newPassword) < 6) {
            $errors[] = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            $upd = $pdo->prepare('UPDATE users SET password = :pwd WHERE id = :id');
            $upd->execute([':pwd' => $newHash, ':id' => $userId]);
            setFlash('success', 'Kata sandi berhasil diubah.');
            redirect('/account.php');
        }
    }
}

$pageTitle = 'Pengaturan Akun';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
  <?php if (!empty($errors)): ?>
    <div class="col-12">
      <div class="alert alert-danger mb-0">
        <ul class="mb-0 ps-3 small">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <div class="col-lg-6">
    <div class="kf-card p-4">
      <h5 class="fw-bold mb-1">Informasi Profil</h5>
      <p class="text-muted small mb-4">Kelola identitas akun Anda yang aktif saat ini.</p>

      <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_profile">

        <div class="mb-3">
          <label class="form-label small fw-semibold">Username</label>
          <input type="text" class="form-control bg-light" value="<?= e($account['username']) ?>" disabled>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Hak Akses (Role)</label>
          <input type="text" class="form-control bg-light" value="<?= $account['role'] === 'admin' ? 'Administrator' : 'Kasir' ?>" disabled>
        </div>

        <div class="mb-3">
          <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
          <input type="text" class="form-control" id="name" name="name" value="<?= e($account['name']) ?>" required>
        </div>

        <div class="mb-4 text-muted small">
          Terdaftar sejak: <?= e(formatTanggal($account['created_at'], true)) ?>
        </div>

        <button type="submit" class="btn btn-emerald">
          <i class="bi bi-save me-1"></i> Simpan Profil
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="kf-card p-4">
      <h5 class="fw-bold mb-1">Ubah Kata Sandi</h5>
      <p class="text-muted small mb-4">Gunakan minimal 6 karakter untuk menjaga keamanan akun.</p>

      <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="change_password">

        <div class="mb-3">
          <label for="old_password" class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
          <input type="password" class="form-control" id="old_password" name="old_password" required>
        </div>

        <div class="mb-3">
          <label for="new_password" class="form-label small fw-semibold">Kata Sandi Baru</label>
          <input type="password" class="form-control" id="new_password" name="new_password" minlength="6" required>
        </div>

        <div class="mb-4">
          <label for="confirm_password" class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
          <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" required>
        </div>

        <button type="submit" class="btn btn-outline-emerald">
          <i class="bi bi-key me-1"></i> Perbarui Kata Sandi
        </button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
