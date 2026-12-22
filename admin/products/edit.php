<?php
/**
 * Edit Produk (Admin Only)
 * Perubahan stok dilakukan lewat modul Pembelian atau Penyesuaian Stok agar audit trail terjaga.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('danger', 'Produk tidak ditemukan.');
    redirect('/admin/products/index.php');
}

$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();
$errors = [];

if (isPost()) {
    requireCsrfToken();

    $categoryId    = (int)($_POST['category_id'] ?? 0);
    $productCode   = strtoupper(trim((string)($_POST['product_code'] ?? '')));
    $productName   = trim((string)($_POST['product_name'] ?? ''));
    $rawPurchase   = trim((string)($_POST['purchase_price'] ?? ''));
    $rawSelling    = trim((string)($_POST['selling_price'] ?? ''));
    $rawMinStock   = trim((string)($_POST['minimum_stock'] ?? ''));
    $purchasePrice = is_numeric($rawPurchase) ? (float)$rawPurchase : -1;
    $sellingPrice  = is_numeric($rawSelling) ? (float)$rawSelling : -1;
    $minimumStock  = filter_var($rawMinStock, FILTER_VALIDATE_INT);
    $unit          = trim((string)($_POST['unit'] ?? ''));
    $status        = (string)($_POST['status'] ?? 'active');

    if ($categoryId <= 0) {
        $errors[] = 'Kategori wajib dipilih.';
    } else {
        $catChk = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = :cid');
        $catChk->execute([':cid' => $categoryId]);
        if ((int)$catChk->fetchColumn() === 0) {
            $errors[] = 'Kategori yang dipilih tidak ditemukan.';
        }
    }
    if ($productCode === '' || !preg_match('/^[A-Z0-9\-]{3,30}$/', $productCode)) {
        $errors[] = 'Kode produk harus 3-30 karakter (huruf kapital, angka, atau strip).';
    }
    if ($productName === '' || mb_strlen($productName) < 2) {
        $errors[] = 'Nama produk minimal 2 karakter.';
    }
    if ($purchasePrice < 0 || $sellingPrice < 0) {
        $errors[] = 'Harga beli dan harga jual harus berupa angka valid (>= 0).';
    }
    if ($minimumStock === false || $minimumStock < 0) {
        $errors[] = 'Stok minimum harus berupa bilangan bulat >= 0.';
    }
    if ($unit === '') {
        $errors[] = 'Satuan produk wajib diisi.';
    }
    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = 'Status produk tidak valid.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM products WHERE product_code = :code AND id <> :id');
        $check->execute([':code' => $productCode, ':id' => $id]);
        if ((int)$check->fetchColumn() > 0) {
            $errors[] = 'Kode produk sudah dipakai produk lain.';
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("
            UPDATE products
            SET category_id = :cat_id,
                product_code = :code,
                product_name = :name,
                purchase_price = :p_price,
                selling_price = :s_price,
                minimum_stock = :min_stock,
                unit = :unit,
                status = :status
            WHERE id = :id
        ");
        $upd->execute([
            ':cat_id'    => $categoryId,
            ':code'      => $productCode,
            ':name'      => $productName,
            ':p_price'   => $purchasePrice,
            ':s_price'   => $sellingPrice,
            ':min_stock' => $minimumStock,
            ':unit'      => $unit,
            ':status'    => $status,
            ':id'        => $id,
        ]);

        setFlash('success', 'Data produk berhasil diperbarui.');
        redirect('/admin/products/index.php');
    }

    $product['category_id']    = $categoryId;
    $product['product_code']   = $productCode;
    $product['product_name']   = $productName;
    $product['purchase_price'] = $purchasePrice;
    $product['selling_price']  = $sellingPrice;
    $product['minimum_stock']  = $minimumStock;
    $product['unit']           = $unit;
    $product['status']         = $status;
}

$pageTitle = 'Edit Produk';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="kf-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Edit Produk: <?= e($product['product_name']) ?></h5>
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
            <input type="text" class="form-control text-uppercase" id="product_code" name="product_code" value="<?= e($product['product_code']) ?>" required>
          </div>
          <div class="col-md-8">
            <label for="product_name" class="form-label small fw-semibold">Nama Produk <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="product_name" name="product_name" value="<?= e($product['product_name']) ?>" required>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="category_id" class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
            <select class="form-select" id="category_id" name="category_id" required>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (int)$product['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                  <?= e($cat['category_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label for="unit" class="form-label small fw-semibold">Satuan <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="unit" name="unit" value="<?= e($product['unit']) ?>" required>
          </div>
          <div class="col-md-3">
            <label for="status" class="form-label small fw-semibold">Status</label>
            <select class="form-select" id="status" name="status">
              <option value="active" <?= $product['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
              <option value="inactive" <?= $product['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="purchase_price" class="form-label small fw-semibold">Harga Beli (Rp) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="purchase_price" name="purchase_price" min="0" step="1" value="<?= e(rtrim(rtrim(number_format((float)$product['purchase_price'], 2, '.', ''), '0'), '.')) ?>" required>
          </div>
          <div class="col-md-6">
            <label for="selling_price" class="form-label small fw-semibold">Harga Jual (Rp) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="selling_price" name="selling_price" min="0" step="1" value="<?= e(rtrim(rtrim(number_format((float)$product['selling_price'], 2, '.', ''), '0'), '.')) ?>" required>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Stok Saat Ini</label>
            <div class="input-group">
              <input type="text" class="form-control bg-light fw-bold" value="<?= (int)$product['stock'] ?> <?= e($product['unit']) ?>" disabled>
              <a href="<?= e(url('/admin/stocks/adjust.php?product_id=' . (int)$product['id'])) ?>" class="btn btn-outline-emerald">
                Sesuaikan Stok
              </a>
            </div>
            <div class="form-text">Perubahan stok hanya melalui Pembelian atau Penyesuaian Stok (audit trail).</div>
          </div>
          <div class="col-md-6">
            <label for="minimum_stock" class="form-label small fw-semibold">Batas Stok Minimum</label>
            <input type="number" class="form-control" id="minimum_stock" name="minimum_stock" min="0" value="<?= (int)$product['minimum_stock'] ?>" required>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= e(url('/admin/products/index.php')) ?>" class="btn btn-light border">Batal</a>
          <button type="submit" class="btn btn-emerald">
            <i class="bi bi-save me-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
