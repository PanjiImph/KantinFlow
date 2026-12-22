<?php
/**
 * Tambah Pemasok (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$errors = [];
$form = [
    'supplier_name' => '',
    'contact_name'  => '',
    'phone'         => '',
    'address'       => '',
    'notes'         => '',
];

if (isPost()) {
    requireCsrfToken();

    foreach ($form as $k => $v) {
        $form[$k] = trim((string)($_POST[$k] ?? ''));
    }

    if ($form['supplier_name'] === '' || mb_strlen($form['supplier_name']) < 2) {
        $errors[] = 'Nama pemasok wajib diisi (minimal 2 karakter).';
    }
    if ($form['phone'] !== '' && !preg_match('/^[0-9+\-\s]{6,30}$/', $form['phone'])) {
        $errors[] = 'Format nomor telepon tidak valid.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO suppliers (supplier_name, contact_name, phone, address, notes)
            VALUES (:sname, :cname, :phone, :addr, :notes)
        ");
        $stmt->execute([
            ':sname' => $form['supplier_name'],
            ':cname' => $form['contact_name'] !== '' ? $form['contact_name'] : null,
            ':phone' => $form['phone'] !== '' ? $form['phone'] : null,
            ':addr'  => $form['address'] !== '' ? $form['address'] : null,
            ':notes' => $form['notes'] !== '' ? $form['notes'] : null,
        ]);

        setFlash('success', 'Pemasok baru berhasil ditambahkan.');
        redirect('/admin/suppliers/index.php');
    }
}

$pageTitle = 'Tambah Pemasok';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="kf-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Form Tambah Pemasok</h5>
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
          <input type="text" class="form-control" id="supplier_name" name="supplier_name" value="<?= e($form['supplier_name']) ?>" required autofocus>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="contact_name" class="form-label small fw-semibold">Nama Kontak (PIC)</label>
            <input type="text" class="form-control" id="contact_name" name="contact_name" value="<?= e($form['contact_name']) ?>">
          </div>
          <div class="col-md-6">
            <label for="phone" class="form-label small fw-semibold">Nomor Telepon</label>
            <input type="text" class="form-control" id="phone" name="phone" value="<?= e($form['phone']) ?>" placeholder="0812xxxxxxxx">
          </div>
        </div>

        <div class="mb-3">
          <label for="address" class="form-label small fw-semibold">Alamat</label>
          <textarea class="form-control" id="address" name="address" rows="2"><?= e($form['address']) ?></textarea>
        </div>

        <div class="mb-4">
          <label for="notes" class="form-label small fw-semibold">Catatan</label>
          <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Jenis barang yang dipasok, jadwal kirim, dll..."><?= e($form['notes']) ?></textarea>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= e(url('/admin/suppliers/index.php')) ?>" class="btn btn-light border">Batal</a>
          <button type="submit" class="btn btn-emerald">
            <i class="bi bi-save me-1"></i> Simpan Pemasok
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
