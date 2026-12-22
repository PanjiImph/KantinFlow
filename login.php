<?php
/**
 * Halaman Login KantinFlow
 */

declare(strict_types=1);

// ACTIVATE ERROR REPORTING SEBELUM SEMI SEMUA
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectToDashboard();
}

$error = '';
$username = '';

if (isPost()) {
    requireCsrfToken();

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan kata sandi wajib diisi.';
    } else {
        $result = attemptLogin($username, $password);
        if ($result['success']) {
            setFlash('success', 'Selamat datang kembali, ' . $result['user']['name'] . '!');
            redirectToDashboard();
        }
        $error = $result['message'];
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/png" href="<?= e(url('/assets/img/logo.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('/assets/css/style.css')) ?>?v=<?= (int)@filemtime(__DIR__ . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="kf-login-wrapper">
  <div class="kf-login-card">
    <div class="text-center mb-4">
      <img src="<?= e(url('/assets/img/logo.png')) ?>" alt="<?= e(APP_NAME) ?> Logo" width="112" height="112" class="kf-login-logo mx-auto mb-3 d-block">
      <h1 class="h4 fw-bold mb-1"><?= e(APP_NAME) ?></h1>
      <p class="text-muted small mb-0">Sistem Informasi Penjualan &amp; Stok Kantin Kampus</p>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> small py-2 mb-3">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2 small py-2 mb-3">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('/login.php')) ?>" novalidate>
      <?= csrfField() ?>

      <div class="mb-3">
        <label for="username" class="form-label small fw-semibold">Username</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
          <input type="text" class="form-control border-start-0" id="username" name="username"
                 value="<?= e($username) ?>" placeholder="Masukkan username" required autofocus>
        </div>
      </div>

      <div class="mb-4">
        <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
          <input type="password" class="form-control border-start-0 border-end-0" id="password" name="password"
                 placeholder="Masukkan kata sandi" required>
          <button class="btn btn-light border border-start-0 text-muted" type="button" id="togglePwd" title="Lihat kata sandi">
            <i class="bi bi-eye"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-emerald w-100 py-2 fw-semibold">
        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
      </button>
    </form>

    <div class="mt-4 pt-3 border-top">
      <div class="small fw-semibold text-muted mb-2"><i class="bi bi-info-circle me-1"></i>Akun Demo Pengujian:</div>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill demo-fill" data-user="admin" data-pass="admin123">
          Admin (<code>admin</code>)
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill demo-fill" data-user="Panji" data-pass="Kasir123">
          Kasir (<code>Panji</code>)
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  document.getElementById('togglePwd')?.addEventListener('click', function () {
    const pwd = document.getElementById('password');
    const icon = this.querySelector('i');
    if (pwd.type === 'password') {
      pwd.type = 'text';
      icon.className = 'bi bi-eye-slash';
    } else {
      pwd.type = 'password';
      icon.className = 'bi bi-eye';
    }
  });

  document.querySelectorAll('.demo-fill').forEach(btn => {
    btn.addEventListener('click', () => {
      document.getElementById('username').value = btn.dataset.user;
      document.getElementById('password').value = btn.dataset.pass;
    });
  });
</script>
</body>
</html>
