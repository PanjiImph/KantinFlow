<?php
/**
 * Edit Kategori (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$category = $stmt->fetch();

if (!$category) {
    setFlash('danger', 'Kategori tidak ditemukan.');
    redirect('/admin/categories/index.php');
}

$errors = [];

if (isPost()) {
    requireCsrfToken();

    $categoryName = trim((string)($_POST['category_name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));

    if ($categoryName === '' || mb_strlen($categoryName) < 2) {
        $errors[] = 'Nama kategori minimal 2 karakter.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE category_name = :name AND id <> :id');
        $check->execute([':name' => $categoryName, ':id' => $id]);
        if ((int)$check->fetchColumn() > 0) {
            $errors[] = 'Nama kategori sudah digunakan.';
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare('UPDATE categories SET category_name = :name, description = :desc WHERE id = :id');
        $upd->execute([
            ':name' => $categoryName,
            ':desc' => $description !== '' ? $description : null,
            ':id'   => $id,
        ]);
        setFlash('success', 'Kategori berhasil diperbarui.');
        redirect('/admin/categories/index.php');
    }

    $category['category_name'] = $categoryName;
    $category['description'] = $description;
}

$pageTitle = 'Edit Kategori';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="kf-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Edit Kategori</h5>
        <a href="<?= e(url('/admin/categories/index.php')) ?>" class="btn btn-sm btn-light border">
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
          <label for="category_name" class="form-label small fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="category_name" name="category_name" value="<?= e($category['category_name']) ?>" required>
        </div>

        <div class="mb-4">
          <label for="description" class="form-label small fw-semibold">Deskripsi</label>
          <textarea class="form-control" id="description" name="description" rows="3"><?= e($category['description'] ?? '') ?></textarea>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= e(url('/admin/categories/index.php')) ?>" class="btn btn-light border">Batal</a>
          <button type="submit" class="btn btn-emerald">
            <i class="bi bi-save me-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
