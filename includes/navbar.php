<?php
/**
 * Top Navbar KantinFlow
 */

declare(strict_types=1);

$user = currentUser();
$role = $user['role'] ?? '';
?>
<header class="kf-navbar">
  <div class="d-flex align-items-center gap-3">
    <button id="kfSidebarToggle" type="button" class="btn btn-light border d-lg-none" aria-label="Buka Menu">
      <i class="bi bi-list fs-5"></i>
    </button>
    <div>
      <h1 class="h6 mb-0 fw-bold text-dark"><?= e($pageTitle ?? 'Dashboard') ?></h1>
      <div class="text-muted d-none d-sm-block" style="font-size: 0.75rem;">
        <i class="bi bi-calendar3 me-1"></i><?= e(formatTanggalLengkap(date('Y-m-d'))) ?>
      </div>
    </div>
  </div>

  <div class="d-flex align-items-center gap-2">
    <?php if ($role === 'kasir'): ?>
      <a href="<?= e(url('/cashier/pos.php')) ?>" class="btn btn-emerald btn-sm d-none d-md-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-circle"></i> Transaksi Baru
      </a>
    <?php elseif ($role === 'admin'): ?>
      <a href="<?= e(url('/admin/purchases/create.php')) ?>" class="btn btn-outline-emerald btn-sm d-none d-md-inline-flex align-items-center gap-1">
        <i class="bi bi-cart-plus"></i> Stok Masuk
      </a>
    <?php endif; ?>

    <div class="dropdown">
      <button class="btn btn-light border btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-person-circle text-emerald"></i>
        <span class="d-none d-sm-inline fw-medium"><?= e($user['name'] ?? 'Pengguna') ?></span>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
        <li class="px-3 py-2 border-bottom">
          <div class="fw-semibold small"><?= e($user['name'] ?? '') ?></div>
          <div class="text-muted" style="font-size: 0.75rem;">@<?= e($user['username'] ?? '') ?> &middot; <?= ucfirst(e($role)) ?></div>
        </li>
        <li>
          <a class="dropdown-item small py-2" href="<?= e(url('/account.php')) ?>">
            <i class="bi bi-person-gear me-2"></i>Pengaturan Akun
          </a>
        </li>
        <li><hr class="dropdown-divider my-1"></li>
        <li>
          <a class="dropdown-item small py-2 text-danger" href="<?= e(url('/logout.php')) ?>">
            <i class="bi bi-box-arrow-right me-2"></i>Keluar
          </a>
        </li>
      </ul>
    </div>
  </div>
</header>
