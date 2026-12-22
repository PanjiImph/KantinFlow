<?php
/**
 * Header Layout KantinFlow
 */

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Dashboard';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/png" href="<?= e(url('/assets/img/logo.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('/assets/css/style.css')) ?>?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>

<!-- Toast Container -->
<div id="kfToastContainer" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090;">
  <?php if ($flash): ?>
    <?php
      $flashType = $flash['type'] ?? 'info';
      $borderMap = ['success' => 'border-success', 'danger' => 'border-danger', 'warning' => 'border-warning', 'info' => 'border-info'];
      $iconMap = [
        'success' => 'bi-check-circle-fill text-success',
        'danger'  => 'bi-exclamation-triangle-fill text-danger',
        'warning' => 'bi-exclamation-circle-fill text-warning',
        'info'    => 'bi-info-circle-fill text-info',
      ];
    ?>
    <div class="toast kf-auto-toast align-items-center bg-white border-0 border-start border-4 <?= e($borderMap[$flashType] ?? 'border-info') ?> shadow" role="alert">
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center gap-2">
          <i class="bi <?= e($iconMap[$flashType] ?? $iconMap['info']) ?> fs-5"></i>
          <span class="small fw-medium"><?= e($flash['message']) ?></span>
        </div>
        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
      </div>
    </div>
  <?php endif; ?>
</div>

<div class="kf-wrapper">
<?php
require_once __DIR__ . '/sidebar.php';
?>
<div class="kf-main">
<?php
require_once __DIR__ . '/navbar.php';
?>
<main class="kf-content">
