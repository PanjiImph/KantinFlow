<?php
/**
 * Sidebar Navigasi KantinFlow (Dinamis Berdasarkan Role)
 */

declare(strict_types=1);

$user = currentUser();
$role = $user['role'] ?? '';
$currentPath = $_SERVER['SCRIPT_NAME'] ?? '';
?>
<div id="kfSidebarBackdrop" class="kf-sidebar-backdrop"></div>

<aside id="kfSidebar" class="kf-sidebar">
  <a href="<?= e(url($role === 'admin' ? '/admin/dashboard.php' : '/cashier/dashboard.php')) ?>" class="kf-sidebar-brand">
    <img src="<?= e(url('/assets/img/logo.png')) ?>" alt="<?= e(APP_NAME) ?> Logo" width="40" height="40" class="kf-brand-logo">
    <div>
      <div class="kf-brand-title"><?= e(APP_NAME) ?></div>
      <div class="kf-brand-sub">Kantin Kampus Digital</div>
    </div>
  </a>

  <nav class="kf-sidebar-nav">
    <?php if ($role === 'admin'): ?>
      <div class="kf-nav-section">Utama</div>
      <a href="<?= e(url('/admin/dashboard.php')) ?>" class="kf-nav-link <?= str_ends_with($currentPath, '/admin/dashboard.php') ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
      </a>

      <div class="kf-nav-section">Master Data</div>
      <a href="<?= e(url('/admin/categories/index.php')) ?>" class="kf-nav-link <?= str_contains($currentPath, '/admin/categories/') ? 'active' : '' ?>">
        <i class="bi bi-tags-fill"></i>
        <span>Kategori Produk</span>
      </a>
      <a href="<?= e(url('/admin/products/index.php')) ?>" class="kf-nav-link <?= str_contains($currentPath, '/admin/products/') ? 'active' : '' ?>">
        <i class="bi bi-box-seam-fill"></i>
        <span>Produk</span>
      </a>
      <a href="<?= e(url('/admin/suppliers/index.php')) ?>" class="kf-nav-link <?= str_contains($currentPath, '/admin/suppliers/') ? 'active' : '' ?>">
        <i class="bi bi-truck"></i>
        <span>Pemasok</span>
      </a>

      <div class="kf-nav-section">Operasional</div>
      <a href="<?= e(url('/admin/purchases/index.php')) ?>" class="kf-nav-link <?= str_contains($currentPath, '/admin/purchases/') ? 'active' : '' ?>">
        <i class="bi bi-cart-plus-fill"></i>
        <span>Pembelian / Stok Masuk</span>
      </a>
      <a href="<?= e(url('/admin/stocks/index.php')) ?>" class="kf-nav-link <?= str_contains($currentPath, '/admin/stocks/') ? 'active' : '' ?>">
        <i class="bi bi-clipboard2-data-fill"></i>
        <span>Manajemen Stok</span>
      </a>
      <a href="<?= e(url('/admin/sales/index.php')) ?>" class="kf-nav-link <?= str_contains($currentPath, '/admin/sales/') ? 'active' : '' ?>">
        <i class="bi bi-receipt-cutoff"></i>
        <span>Riwayat Penjualan</span>
      </a>

      <div class="kf-nav-section">Laporan & Sistem</div>
      <a href="<?= e(url('/admin/reports/index.php')) ?>" class="kf-nav-link <?= str_contains($currentPath, '/admin/reports/') ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line-fill"></i>
        <span>Laporan</span>
      </a>
      <a href="<?= e(url('/admin/users/index.php')) ?>" class="kf-nav-link <?= str_contains($currentPath, '/admin/users/') ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i>
        <span>Pengguna</span>
      </a>
      <a href="<?= e(url('/account.php')) ?>" class="kf-nav-link <?= str_ends_with($currentPath, '/account.php') ? 'active' : '' ?>">
        <i class="bi bi-person-gear"></i>
        <span>Pengaturan Akun</span>
      </a>

    <?php elseif ($role === 'kasir'): ?>
      <div class="kf-nav-section">Menu Kasir</div>
      <a href="<?= e(url('/cashier/dashboard.php')) ?>" class="kf-nav-link <?= str_ends_with($currentPath, '/cashier/dashboard.php') ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard Kasir</span>
      </a>
      <a href="<?= e(url('/cashier/pos.php')) ?>" class="kf-nav-link <?= str_ends_with($currentPath, '/cashier/pos.php') ? 'active' : '' ?>">
        <i class="bi bi-calculator-fill"></i>
        <span>Kasir (POS)</span>
      </a>
      <a href="<?= e(url('/cashier/products.php')) ?>" class="kf-nav-link <?= str_ends_with($currentPath, '/cashier/products.php') ? 'active' : '' ?>">
        <i class="bi bi-box-seam-fill"></i>
        <span>Daftar Produk & Stok</span>
      </a>
      <a href="<?= e(url('/cashier/history.php')) ?>" class="kf-nav-link <?= str_ends_with($currentPath, '/cashier/history.php') ? 'active' : '' ?>">
        <i class="bi bi-clock-history"></i>
        <span>Riwayat Transaksi</span>
      </a>
      <a href="<?= e(url('/account.php')) ?>" class="kf-nav-link <?= str_ends_with($currentPath, '/account.php') ? 'active' : '' ?>">
        <i class="bi bi-person-circle"></i>
        <span>Profil Akun</span>
      </a>
    <?php endif; ?>
  </nav>

  <div class="kf-sidebar-footer">
    <div class="d-flex align-items-center justify-content-between">
      <div class="text-truncate pe-2">
        <div class="fw-semibold small text-truncate"><?= e($user['name'] ?? '') ?></div>
        <div class="text-muted" style="font-size: 0.75rem;">
          <span class="badge <?= $role === 'admin' ? 'bg-emerald-soft' : 'badge-soft-info' ?>">
            <?= $role === 'admin' ? 'Administrator' : 'Kasir' ?>
          </span>
        </div>
      </div>
      <a href="<?= e(url('/logout.php')) ?>" class="btn btn-sm btn-outline-danger" title="Keluar">
        <i class="bi bi-box-arrow-right"></i>
      </a>
    </div>
  </div>
</aside>
