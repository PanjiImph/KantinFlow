<?php
/**
 * Tambah Produk Baru (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();

$errors = [];
$form = [
    'category_id'    => (string)($categories[0]['id'] ?? ''),
    'product_code'   => '',
    'product_name'   => '',
    'purchase_price' => '0',
    'selling_price'  => '0',
    'stock'          => '0',
    'minimum_stock'  => '5',
    'unit'           => 'pcs',
    'status'         => 'active',
];

if (isPost()) {
    requireCsrfToken();

    foreach ($form as $k => $v) {
        $form[$k] = trim((string)($_POST[$k] ?? $v));
    }
    $form['product_code'] = strtoupper($form['product_code']);

    $categoryId = (int)$form['category_id'];
    $purchasePrice = is_numeric($form['purchase_price']) ? (float)$form['purchase_price'] : -1;
    $sellingPrice = is_numeric($form['selling_price']) ? (float)$form['selling_price'] : -1;
    $initialStock = filter_var($form['stock'], FILTER_VALIDATE_INT);
    $minStock = filter_var($form['minimum_stock'], FILTER_VALIDATE_INT);

    if ($categoryId <= 0) {
        $errors[] = 'Pilih kategori produk terlebih dahulu.';
    } else {
        $catChk = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = :cid');
        $catChk->execute([':cid' => $categoryId]);
        if ((int)$catChk->fetchColumn() === 0) {
            $errors[] = 'Kategori yang dipilih tidak ditemukan.';
        }
    }
    if ($form['product_code'] === '' || !preg_match('/^[A-Z0-9\-]{3,30}$/', $form['product_code'])) {
        $errors[] = 'Kode produk harus 3-30 karakter (huruf kapital, angka, atau strip).';
    }
    if ($form['product_name'] === '' || mb_strlen($form['product_name']) < 2) {
        $errors[] = 'Nama produk minimal 2 karakter.';
    }
    if ($purchasePrice < 0 || $sellingPrice < 0) {
        $errors[] = 'Harga beli dan harga jual harus berupa angka valid (>= 0).';
    }
    if ($initialStock === false || $initialStock < 0 || $minStock === false || $minStock < 0) {
        $errors[] = 'Stok awal dan stok minimum harus berupa bilangan bulat >= 0.';
    }
    if ($form['unit'] === '') {
        $errors[] = 'Satuan produk wajib diisi.';
    }
    if (!in_array($form['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Status produk tidak valid.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM products WHERE product_code = :code');
        $check->execute([':code' => $form['product_code']]);
        if ((int)$check->fetchColumn() > 0) {
            $errors[] = 'Kode produk sudah digunakan oleh produk lain.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO products (category_id, product_code, product_name, purchase_price, selling_price, stock, minimum_stock, unit, status)
                VALUES (:cat_id, :code, :name, :p_price, :s_price, :stock, :min_stock, :unit, :status)
            ");
            $stmt->execute([
                ':cat_id'    => $categoryId,
                ':code'      => $form['product_code'],
                ':name'      => $form['product_name'],
                ':p_price'   => $purchasePrice,
                ':s_price'   => $sellingPrice,
                ':stock'     => $initialStock,
                ':min_stock' => $minStock,
                ':unit'      => $form['unit'],
                ':status'    => $form['status'],
            ]);
            $productId = (int)$pdo->lastInsertId();

            if ($initialStock > 0) {
                $mov = $pdo->prepare("
                    INSERT INTO stock_movements (product_id, user_id, movement_type, quantity, stock_before, stock_after, reference_type, reference_id, notes)
                    VALUES (:pid, :uid, 'ADJUSTMENT', :qty, 0, :after, 'INITIAL', :ref_id, 'Stok awal saat penambahan produk')
                ");
                $mov->execute([
                    ':pid'    => $productId,
                    ':uid'    => currentUserId(),
                    ':qty'    => $initialStock,
                    ':after'  => $initialStock,
                    ':ref_id' => $productId,
                ]);
            }

            $pdo->commit();
            setFlash('success', 'Produk baru berhasil ditambahkan.');
            redirect('/admin/products/index.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[Product Create Error] ' . $e->getMessage());
            $errors[] = 'Terjadi kesalahan saat menyimpan produk.';
        }
    }
}

$pageTitle = 'Tambah Produk';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="kf-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Form Tambah Produk</h5>
        <a href="<?= e(url('/admin/products/index.php')) ?>" class="btn btn-sm btn-light border">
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

        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label for="product_code" class="form-label small fw-semibold">Kode Produk <span class="text-danger">*</span></label>
            <input type="text" class="form-control text-uppercase" id="product_code" name="product_code" value="<?= e($form['product_code']) ?>" placeholder="MKN-005" required>
          </div>
          <div class="col-md-8">
            <label for="product_name" class="form-label small fw-semibold">Nama Produk <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="product_name" name="product_name" value="<?= e($form['product_name']) ?>" placeholder="Contoh: Bakso Urat Spesial" required>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="category_id" class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
            <select class="form-select" id="category_id" name="category_id" required>
              <option value="">-- Pilih Kategori --</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (int)$form['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                  <?= e($cat['category_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label for="unit" class="form-label small fw-semibold">Satuan <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="unit" name="unit" value="<?= e($form['unit']) ?>" placeholder="pcs / botol / porsi" required>
          </div>
          <div class="col-md-3">
            <label for="status" class="form-label small fw-semibold">Status</label>
            <select class="form-select" id="status" name="status">
              <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
              <option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="purchase_price" class="form-label small fw-semibold">Harga Beli (Rp) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="purchase_price" name="purchase_price" min="0" step="1" value="<?= e($form['purchase_price']) ?>" required>
          </div>
          <div class="col-md-6">
            <label for="selling_price" class="form-label small fw-semibold">Harga Jual (Rp) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="selling_price" name="selling_price" min="0" step="1" value="<?= e($form['selling_price']) ?>" required>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label for="stock" class="form-label small fw-semibold">Stok Awal</label>
            <input type="number" class="form-control" id="stock" name="stock" min="0" value="<?= e($form['stock']) ?>" required>
            <div class="form-text">Jika diisi > 0, otomatis tercatat pada riwayat pergerakan stok.</div>
          </div>
          <div class="col-md-6">
            <label for="minimum_stock" class="form-label small fw-semibold">Batas Stok Minimum</label>
            <input type="number" class="form-control" id="minimum_stock" name="minimum_stock" min="0" value="<?= e($form['minimum_stock']) ?>" required>
            <div class="form-text">Sistem memberi peringatan jika stok &le; batas ini.</div>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= e(url('/admin/products/index.php')) ?>" class="btn btn-light border">Batal</a>
          <button type="submit" class="btn btn-emerald">
            <i class="bi bi-save me-1"></i> Simpan Produk
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
