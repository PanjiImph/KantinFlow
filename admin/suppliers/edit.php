<?php
/**
 * Edit Pemasok (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$supplier = $stmt->fetch();

if (!$supplier) {
    setFlash('danger', 'Pemasok tidak ditemukan.');
    redirect('/admin/suppliers/index.php');
}

$errors = [];

if (isPost()) {
    requireCsrfToken();

    $supplierName = trim((string)($_POST['supplier_name'] ?? ''));
    $contactName = trim((string)($_POST['contact_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));

    if ($supplierName === '' || mb_strlen($supplierName) < 2) {
        $errors[] = 'Nama pemasok wajib diisi (minimal 2 karakter).';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-\s]{6,30}$/', $phone)) {
        $errors[] = 'Format nomor telepon tidak valid.';
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("
            UPDATE suppliers
            SET supplier_name = :sname, contact_name = :cname, phone = :phone, address = :addr, notes = :notes
            WHERE id = :id
        ");
        $upd->execute([
            ':sname' => $supplierName,
            ':cname' => $contactName !== '' ? $contactName : null,
            ':phone' => $phone !== '' ? $phone : null,
            ':addr'  => $address !== '' ? $address : null,
            ':notes' => $notes !== '' ? $notes : null,
            ':id'    => $id,
        ]);

        setFlash('success', 'Data pemasok berhasil diperbarui.');
        redirect('/admin/suppliers/index.php');
    }

    $supplier['supplier_name'] = $supplierName;
    $supplier['contact_name'] = $contactName;
    $supplier['phone'] = $phone;
    $supplier['address'] = $address;
    $supplier['notes'] = $notes;
}

$pageTitle = 'Edit Pemasok';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="kf-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Edit Pemasok</h5>
        <a href="<?= e(url('/admin/suppliers/index.php')) ?>" class="btn btn-sm btn-light border">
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
          <label for="supplier_name" class="form-label small fw-semibold">Nama Pemasok <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="supplier_name" name="supplier_name" value="<?= e($supplier['supplier_name']) ?>" required>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="contact_name" class="form-label small fw-semibold">Nama Kontak (PIC)</label>
            <input type="text" class="form-control" id="contact_name" name="contact_name" value="<?= e($supplier['contact_name'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label for="phone" class="form-label small fw-semibold">Nomor Telepon</label>
            <input type="text" class="form-control" id="phone" name="phone" value="<?= e($supplier['phone'] ?? '') ?>">
          </div>
        </div>

        <div class="mb-3">
          <label for="address" class="form-label small fw-semibold">Alamat</label>
          <textarea class="form-control" id="address" name="address" rows="2"><?= e($supplier['address'] ?? '') ?></textarea>
        </div>

        <div class="mb-4">
          <label for="notes" class="form-label small fw-semibold">Catatan</label>
          <textarea class="form-control" id="notes" name="notes" rows="2"><?= e($supplier['notes'] ?? '') ?></textarea>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= e(url('/admin/suppliers/index.php')) ?>" class="btn btn-light border">Batal</a>
          <button type="submit" class="btn btn-emerald">
            <i class="bi bi-save me-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
