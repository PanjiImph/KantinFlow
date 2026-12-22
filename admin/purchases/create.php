<?php
/**
 * Buat Transaksi Pembelian / Stok Masuk (Admin Only - Database Transaction)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$suppliers = $pdo->query('SELECT id, supplier_name FROM suppliers ORDER BY supplier_name ASC')->fetchAll();
$products = $pdo->query("
    SELECT id, product_code, product_name, purchase_price, stock, unit
    FROM products
    WHERE status = 'active'
    ORDER BY product_name ASC
")->fetchAll();

$errors = [];
$formSupplierId = 0;
$formPurchaseDate = date('Y-m-d');
$formNotes = '';

if (isPost()) {
    requireCsrfToken();

    $supplierId   = (int)($_POST['supplier_id'] ?? 0);
    $purchaseDate = trim((string)($_POST['purchase_date'] ?? date('Y-m-d')));
    $notes        = trim((string)($_POST['notes'] ?? ''));

    $formSupplierId   = $supplierId;
    $formPurchaseDate = $purchaseDate;
    $formNotes        = $notes;

    $productIds = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $prices     = $_POST['purchase_price'] ?? [];

    if ($supplierId <= 0) {
        $errors[] = 'Pilih pemasok terlebih dahulu.';
    }
    $dateObj = DateTime::createFromFormat('Y-m-d', $purchaseDate);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $purchaseDate) {
        $errors[] = 'Format tanggal pembelian tidak valid.';
    }

    // Gabungkan item yang sama jika dipilih lebih dari satu baris
    $items = [];
    if (is_array($productIds)) {
        for ($i = 0; $i < count($productIds); $i++) {
            $pid = (int)($productIds[$i] ?? 0);
            $qty = (int)($quantities[$i] ?? 0);
            $price = (float)($prices[$i] ?? 0);

            if ($pid <= 0) {
                continue;
            }
            if ($qty <= 0) {
                $errors[] = 'Kuantitas pembelian pada setiap baris harus lebih dari 0.';
                break;
            }
            if ($price < 0) {
                $errors[] = 'Harga beli tidak boleh bernilai negatif.';
                break;
            }

            if (isset($items[$pid])) {
                $items[$pid]['quantity'] += $qty;
                $items[$pid]['purchase_price'] = $price;
            } else {
                $items[$pid] = [
                    'product_id'     => $pid,
                    'quantity'       => $qty,
                    'purchase_price' => $price,
                ];
            }
        }
    }

    if (empty($items)) {
        $errors[] = 'Tambahkan minimal 1 produk ke daftar pembelian.';
    } else {
        // Urutkan product_id ASC agar penguncian baris FOR UPDATE konsisten dan bebas deadlock
        ksort($items);
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Validasi pemasok ada
            $supStmt = $pdo->prepare('SELECT id FROM suppliers WHERE id = :id LIMIT 1');
            $supStmt->execute([':id' => $supplierId]);
            if (!$supStmt->fetch()) {
                throw new RuntimeException('Pemasok tidak ditemukan.');
            }

            $purchaseCode = generateTransactionCode($pdo, 'purchases', 'purchase_code', 'PO');
            $userId = currentUserId();

            $insertPo = $pdo->prepare("
                INSERT INTO purchases (purchase_code, supplier_id, user_id, purchase_date, total_amount, notes)
                VALUES (:code, :sid, :uid, :pdate, 0, :notes)
            ");
            $insertPo->execute([
                ':code'  => $purchaseCode,
                ':sid'   => $supplierId,
                ':uid'   => $userId,
                ':pdate' => $purchaseDate,
                ':notes' => $notes !== '' ? $notes : null,
            ]);
            $purchaseId = (int)$pdo->lastInsertId();

            $lockProduct   = $pdo->prepare('SELECT id, product_name, stock, status FROM products WHERE id = :id FOR UPDATE');
            $insertDetail  = $pdo->prepare("
                INSERT INTO purchase_details (purchase_id, product_id, quantity, purchase_price, subtotal)
                VALUES (:poid, :pid, :qty, :price, :subtotal)
            ");
            $updateProduct = $pdo->prepare("
                UPDATE products SET stock = :new_stock, purchase_price = :new_price WHERE id = :pid
            ");
            $insertMove    = $pdo->prepare("
                INSERT INTO stock_movements (product_id, user_id, movement_type, quantity, stock_before, stock_after, reference_type, reference_id, notes)
                VALUES (:pid, :uid, 'PURCHASE', :qty, :before, :after, 'PURCHASE', :ref_id, :notes)
            ");

            $grandTotal = 0.0;

            foreach ($items as $item) {
                $lockProduct->execute([':id' => $item['product_id']]);
                $prod = $lockProduct->fetch();

                if (!$prod) {
                    throw new RuntimeException('Salah satu produk yang dipilih tidak ditemukan.');
                }
                if ($prod['status'] !== 'active') {
                    throw new RuntimeException("Produk \"{$prod['product_name']}\" berstatus nonaktif.");
                }

                $qty         = $item['quantity'];
                $unitPrice   = round($item['purchase_price'], 2);
                $subtotal    = round($qty * $unitPrice, 2);
                $stockBefore = (int)$prod['stock'];
                $stockAfter  = $stockBefore + $qty;

                $insertDetail->execute([
                    ':poid'     => $purchaseId,
                    ':pid'      => $item['product_id'],
                    ':qty'      => $qty,
                    ':price'    => $unitPrice,
                    ':subtotal' => $subtotal,
                ]);

                $updateProduct->execute([
                    ':new_stock' => $stockAfter,
                    ':new_price' => $unitPrice,
                    ':pid'       => $item['product_id'],
                ]);

                $insertMove->execute([
                    ':pid'    => $item['product_id'],
                    ':uid'    => $userId,
                    ':qty'    => $qty,
                    ':before' => $stockBefore,
                    ':after'  => $stockAfter,
                    ':ref_id' => $purchaseId,
                    ':notes'  => 'Pembelian ' . $purchaseCode,
                ]);

                $grandTotal += $subtotal;
            }

            $updPoTotal = $pdo->prepare('UPDATE purchases SET total_amount = :total WHERE id = :id');
            $updPoTotal->execute([':total' => $grandTotal, ':id' => $purchaseId]);

            $pdo->commit();

            setFlash('success', "Pembelian {$purchaseCode} berhasil disimpan dan stok produk telah diperbarui.");
            redirect('/admin/purchases/detail.php?id=' . $purchaseId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[Purchase Error] ' . $e->getMessage());
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Gagal menyimpan transaksi pembelian. Semua perubahan dibatalkan (rollback).';
        }
    }
}

$pageTitle = 'Buat Pembelian Baru';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="kf-card p-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h5 class="fw-bold mb-0">Transaksi Pembelian / Stok Masuk</h5>
      <small class="text-muted">Stok produk dan riwayat pergerakan stok otomatis bertambah saat transaksi disimpan.</small>
    </div>
    <a href="<?= e(url('/admin/purchases/index.php')) ?>" class="btn btn-sm btn-light border">
      <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger small">
      <ul class="mb-0 ps-3"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="POST" id="purchaseForm">
    <?= csrfField() ?>

    <div class="row g-3 mb-4">
      <div class="col-md-5">
        <label for="supplier_id" class="form-label small fw-semibold">Pemasok <span class="text-danger">*</span></label>
        <select name="supplier_id" id="supplier_id" class="form-select" required>
          <option value="">-- Pilih Pemasok --</option>
          <?php foreach ($suppliers as $sup): ?>
            <option value="<?= (int)$sup['id'] ?>" <?= $formSupplierId === (int)$sup['id'] ? 'selected' : '' ?>><?= e($sup['supplier_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label for="purchase_date" class="form-label small fw-semibold">Tanggal Pembelian <span class="text-danger">*</span></label>
        <input type="date" name="purchase_date" id="purchase_date" class="form-control" value="<?= e($formPurchaseDate) ?>" required>
      </div>
      <div class="col-md-4">
        <label for="notes" class="form-label small fw-semibold">Catatan</label>
        <input type="text" name="notes" id="notes" class="form-control" value="<?= e($formNotes) ?>" placeholder="Nomor faktur pemasok atau catatan...">
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
      <h6 class="fw-bold mb-0">Daftar Produk yang Dibeli</h6>
      <button type="button" class="btn btn-sm btn-outline-emerald" id="addRowBtn">
        <i class="bi bi-plus-circle me-1"></i> Tambah Baris Produk
      </button>
    </div>

    <div class="table-responsive mb-4">
      <table class="table table-bordered align-middle mb-0" id="purchaseItemsTable">
        <thead>
          <tr>
            <th style="min-width: 240px;">Produk</th>
            <th style="min-width: 110px;">Stok Saat Ini</th>
            <th style="min-width: 95px;">Qty Beli</th>
            <th style="min-width: 135px;">Harga Beli (Rp)</th>
            <th style="min-width: 130px;" class="text-end">Subtotal</th>
            <th style="width: 45px;"></th>
          </tr>
        </thead>
        <tbody id="purchaseItemsBody">
          <!-- Baris dinamis diisi JS -->
        </tbody>
        <tfoot>
          <tr class="table-light">
            <th colspan="4" class="text-end fs-6">Total Pembelian:</th>
            <th class="text-end fs-5 text-emerald fw-bold" id="grandTotalCell">Rp 0</th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>

    <div class="d-flex justify-content-end gap-2">
      <a href="<?= e(url('/admin/purchases/index.php')) ?>" class="btn btn-light border">Batal</a>
      <button type="submit" class="btn btn-emerald px-4">
        <i class="bi bi-check-circle me-1"></i> Simpan Pembelian &amp; Tambah Stok
      </button>
    </div>
  </form>
</div>

<?php
$productsJson = json_encode($products, JSON_UNESCAPED_UNICODE);
$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const products = {$productsJson};
  const tbody = document.getElementById('purchaseItemsBody');
  const addRowBtn = document.getElementById('addRowBtn');
  const grandTotalCell = document.getElementById('grandTotalCell');

  function buildProductOptions() {
    let html = '<option value="">-- Pilih Produk --</option>';
    products.forEach(p => {
      html += `<option value="\${p.id}" data-price="\${p.purchase_price}" data-stock="\${p.stock}" data-unit="\${escapeHtml(p.unit)}">[\${escapeHtml(p.product_code)}] \${escapeHtml(p.product_name)}</option>`;
    });
    return html;
  }

  function recalcTotals() {
    let grandTotal = 0;
    tbody.querySelectorAll('tr').forEach(tr => {
      const qty = parseInt(tr.querySelector('.qty-input').value, 10) || 0;
      const price = parseFloat(tr.querySelector('.price-input').value) || 0;
      const sub = qty * price;
      grandTotal += sub;
      tr.querySelector('.subtotal-cell').textContent = formatRupiahJS(sub);
    });
    grandTotalCell.textContent = formatRupiahJS(grandTotal);
  }

  function addRow() {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>
        <select name="product_id[]" class="form-select form-select-sm product-select" required>
          \${buildProductOptions()}
        </select>
      </td>
      <td class="small text-muted stock-info">-</td>
      <td>
        <input type="number" name="quantity[]" class="form-control form-control-sm qty-input" min="1" value="1" required>
      </td>
      <td>
        <input type="number" name="purchase_price[]" class="form-control form-control-sm price-input" min="0" step="1" value="0" required>
      </td>
      <td class="text-end fw-semibold subtotal-cell">Rp 0</td>
      <td class="text-center">
        <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Hapus Baris">
          <i class="bi bi-x-lg"></i>
        </button>
      </td>
    `;
    tbody.appendChild(tr);
  }

  tbody.addEventListener('change', (e) => {
    if (e.target.classList.contains('product-select')) {
      const opt = e.target.selectedOptions[0];
      const tr = e.target.closest('tr');
      const priceInput = tr.querySelector('.price-input');
      const stockInfo = tr.querySelector('.stock-info');
      if (opt && opt.value) {
        priceInput.value = Math.round(parseFloat(opt.dataset.price || 0));
        stockInfo.textContent = `\${opt.dataset.stock} \${opt.dataset.unit}`;
      } else {
        priceInput.value = 0;
        stockInfo.textContent = '-';
      }
      recalcTotals();
    }
  });

  tbody.addEventListener('input', (e) => {
    if (e.target.classList.contains('qty-input') || e.target.classList.contains('price-input')) {
      recalcTotals();
    }
  });

  tbody.addEventListener('click', (e) => {
    const btn = e.target.closest('.remove-row-btn');
    if (!btn) return;
    if (tbody.querySelectorAll('tr').length <= 1) {
      showToast('Minimal harus ada 1 baris produk.', 'warning');
      return;
    }
    btn.closest('tr').remove();
    recalcTotals();
  });

  addRowBtn.addEventListener('click', addRow);

  // Baris pertama default
  addRow();
});
</script>
HTML;
require_once __DIR__ . '/../../includes/footer.php';
?>
