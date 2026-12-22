<?php
/**
 * Penyesuaian Stok Manual dengan Audit Trail & DB Transaction (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$selectedProductId = (int)($_GET['product_id'] ?? 0);

$products = $pdo->query("
    SELECT id, product_code, product_name, stock, unit
    FROM products
    ORDER BY product_name ASC
")->fetchAll();

$errors = [];
$adjustType = 'increase';
$qtyInput = 1;
$reason = '';

if (isPost()) {
    requireCsrfToken();

    $selectedProductId = (int)($_POST['product_id'] ?? 0);
    $adjustType = (string)($_POST['adjust_type'] ?? 'increase');
    $qtyInput = (int)($_POST['quantity'] ?? 0);
    $reason = trim((string)($_POST['notes'] ?? ''));

    if ($selectedProductId <= 0) {
        $errors[] = 'Pilih produk yang akan disesuaikan stoknya.';
    }
    if (!in_array($adjustType, ['increase', 'decrease'], true)) {
        $errors[] = 'Jenis penyesuaian tidak valid.';
    }
    if ($qtyInput <= 0) {
        $errors[] = 'Jumlah penyesuaian harus lebih dari 0.';
    }
    if (mb_strlen($reason) < 5) {
        $errors[] = 'Alasan penyesuaian stok wajib diisi (minimal 5 karakter) untuk audit trail.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $lockStmt = $pdo->prepare('SELECT id, product_name, stock, unit FROM products WHERE id = :id FOR UPDATE');
            $lockStmt->execute([':id' => $selectedProductId]);
            $prod = $lockStmt->fetch();

            if (!$prod) {
                throw new RuntimeException('Produk tidak ditemukan.');
            }

            $stockBefore = (int)$prod['stock'];
            $delta = $adjustType === 'increase' ? $qtyInput : -$qtyInput;
            $stockAfter = $stockBefore + $delta;

            if ($stockAfter < 0) {
                throw new RuntimeException("Pengurangan melebihi stok saat ini ({$stockBefore} {$prod['unit']}).");
            }

            $updStmt = $pdo->prepare('UPDATE products SET stock = :new_stock WHERE id = :id');
            $updStmt->execute([':new_stock' => $stockAfter, ':id' => $selectedProductId]);

            $movStmt = $pdo->prepare("
                INSERT INTO stock_movements (product_id, user_id, movement_type, quantity, stock_before, stock_after, reference_type, reference_id, notes)
                VALUES (:pid, :uid, 'ADJUSTMENT', :qty, :before, :after, 'MANUAL', :ref_id, :notes)
            ");
            $movStmt->execute([
                ':pid'    => $selectedProductId,
                ':uid'    => currentUserId(),
                ':qty'    => $delta,
                ':before' => $stockBefore,
                ':after'  => $stockAfter,
                ':ref_id' => $selectedProductId,
                ':notes'  => $reason,
            ]);

            $pdo->commit();
            setFlash('success', "Stok {$prod['product_name']} berhasil disesuaikan ({$stockBefore} -> {$stockAfter} {$prod['unit']}).");
            redirect('/admin/stocks/movements.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[Stock Adjustment Error] ' . $e->getMessage());
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Gagal menyesuaikan stok. Transaksi dibatalkan.';
        }
    }
}

$pageTitle = 'Penyesuaian Stok Manual';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="kf-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h5 class="fw-bold mb-0">Penyesuaian Stok Manual</h5>
          <small class="text-muted">Setiap perubahan stok manual wajib menyertakan alasan dan dicatat dalam audit trail.</small>
        </div>
        <a href="<?= e(url('/admin/stocks/index.php')) ?>" class="btn btn-sm btn-light border">
          <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger small">
          <ul class="mb-0 ps-3"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <form method="POST">
        <?= csrfField() ?>

        <div class="mb-3">
          <label for="product_id" class="form-label small fw-semibold">Produk <span class="text-danger">*</span></label>
          <select name="product_id" id="product_id" class="form-select" required>
            <option value="">-- Pilih Produk --</option>
            <?php foreach ($products as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= $selectedProductId === (int)$p['id'] ? 'selected' : '' ?>>
                [<?= e($p['product_code']) ?>] <?= e($p['product_name']) ?> — Stok: <?= (int)$p['stock'] ?> <?= e($p['unit']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="adjust_type" class="form-label small fw-semibold">Jenis Penyesuaian</label>
            <select name="adjust_type" id="adjust_type" class="form-select">
              <option value="increase" <?= $adjustType === 'increase' ? 'selected' : '' ?>>Penambahan Stok (+)</option>
              <option value="decrease" <?= $adjustType === 'decrease' ? 'selected' : '' ?>>Pengurangan Stok (-)</option>
            </select>
          </div>
          <div class="col-md-6">
            <label for="quantity" class="form-label small fw-semibold">Jumlah <span class="text-danger">*</span></label>
            <input type="number" name="quantity" id="quantity" class="form-control" min="1" value="<?= (int)$qtyInput ?>" required>
          </div>
        </div>

        <div class="mb-4">
          <label for="notes" class="form-label small fw-semibold">Alasan Penyesuaian <span class="text-danger">*</span></label>
          <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="Contoh: Stok opname mingguan / barang rusak / kedaluwarsa..." required><?= e($reason) ?></textarea>
          <div class="form-text">Alasan wajib diisi agar pergerakan stok dapat diaudit.</div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= e(url('/admin/stocks/index.php')) ?>" class="btn btn-light border">Batal</a>
          <button type="submit" class="btn btn-emerald">
            <i class="bi bi-check-circle me-1"></i> Simpan Penyesuaian
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
