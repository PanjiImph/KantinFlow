<?php
/**
 * Halaman Point of Sale (POS) - Kasir Only
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('kasir');

$pdo = getDB();
$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();
$products = $pdo->query("
    SELECT p.id, p.category_id, c.category_name, p.product_code, p.product_name,
           p.selling_price, p.stock, p.minimum_stock, p.unit
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.status = 'active'
    ORDER BY (p.stock > 0) DESC, p.product_name ASC
")->fetchAll();

$pageTitle = 'Kasir (Point of Sale)';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
  <!-- Kolom Kiri: Daftar Produk -->
  <div class="col-lg-7 col-xl-8">
    <div class="kf-card p-3 mb-3">
      <div class="row g-2 align-items-center">
        <div class="col-md-7">
          <div class="input-group">
            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
            <input type="text" id="posSearch" class="form-control" placeholder="Cari nama atau kode produk...">
          </div>
        </div>
        <div class="col-md-5">
          <select id="posCategoryFilter" class="form-select">
            <option value="0">Semua Kategori</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>"><?= e($cat['category_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>

    <div id="posProductGrid" class="row g-3">
      <?php if (empty($products)): ?>
        <div class="col-12">
          <div class="kf-card kf-empty-state">
            <i class="bi bi-box-seam"></i>
            <div class="fw-semibold text-dark">Belum Ada Produk Aktif</div>
            <div class="small">Hubungi administrator untuk menambahkan produk kantin.</div>
          </div>
        </div>
      <?php else: ?>
        <?php foreach ($products as $p): ?>
          <?php $isEmpty = (int)$p['stock'] <= 0; ?>
          <div class="col-6 col-md-4 col-xl-3 pos-product-col"
               data-id="<?= (int)$p['id'] ?>"
               data-category="<?= (int)$p['category_id'] ?>"
               data-search="<?= e(strtolower($p['product_code'] . ' ' . $p['product_name'])) ?>">
            <div class="kf-pos-product <?= $isEmpty ? 'disabled' : '' ?>"
                 data-product-id="<?= (int)$p['id'] ?>">
              <div>
                <div class="d-flex justify-content-between align-items-start gap-1 mb-1">
                  <span class="badge badge-soft-secondary" style="font-size: 0.68rem;"><?= e($p['category_name']) ?></span>
                  <?php if ($isEmpty): ?>
                    <span class="badge badge-soft-danger" style="font-size: 0.68rem;">Habis</span>
                  <?php elseif ((int)$p['stock'] <= (int)$p['minimum_stock']): ?>
                    <span class="badge badge-soft-warning" style="font-size: 0.68rem;">Sisa <?= (int)$p['stock'] ?></span>
                  <?php else: ?>
                    <span class="badge badge-soft-success" style="font-size: 0.68rem;">Stok <?= (int)$p['stock'] ?></span>
                  <?php endif; ?>
                </div>
                <div class="text-muted" style="font-size: 0.72rem;"><?= e($p['product_code']) ?></div>
                <div class="fw-semibold small text-dark mt-1" style="line-height: 1.3;"><?= e($p['product_name']) ?></div>
              </div>
              <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                <span class="fw-bold text-emerald"><?= e(formatRupiah($p['selling_price'])) ?></span>
                <span class="text-muted" style="font-size: 0.72rem;">/ <?= e($p['unit']) ?></span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div id="posNoMatch" class="kf-card kf-empty-state d-none mt-3">
      <i class="bi bi-search"></i>
      <div class="fw-semibold text-dark">Produk Tidak Ditemukan</div>
      <div class="small">Coba kata kunci atau kategori lainnya.</div>
    </div>
  </div>

  <!-- Kolom Kanan: Keranjang & Pembayaran -->
  <div class="col-lg-5 col-xl-4">
    <div class="kf-card p-4 kf-pos-cart">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-cart3 me-2 text-emerald"></i>Keranjang</h5>
        <button type="button" id="clearCartBtn" class="btn btn-sm btn-light border text-danger d-none">
          <i class="bi bi-trash"></i> Kosongkan
        </button>
      </div>

      <div id="cartEmptyState" class="text-center py-4 text-muted small border rounded-3 bg-light mb-3">
        <i class="bi bi-basket fs-3 d-block mb-1 text-secondary"></i>
        Klik produk di sebelah kiri untuk menambahkan ke keranjang.
      </div>

      <div id="cartItemsContainer" class="d-none mb-3" style="max-height: 290px; overflow-y: auto;">
        <!-- Item keranjang dirender oleh JS -->
      </div>

      <div class="border-top pt-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="text-muted small">Total Item</span>
          <span class="fw-semibold" id="cartTotalQty">0</span>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="fw-bold">Total Bayar</span>
          <span class="fw-bold fs-4 text-emerald" id="cartGrandTotal">Rp 0</span>
        </div>

        <div class="mb-2">
          <label for="paidAmountInput" class="form-label small fw-semibold">Nominal Pembayaran (Rp)</label>
          <input type="number" id="paidAmountInput" class="form-control form-control-lg fw-bold" min="0" step="1" placeholder="0">
        </div>

        <div class="d-flex flex-wrap gap-1 mb-3" id="quickCashBtns">
          <button type="button" class="btn btn-sm btn-light border quick-cash" data-mode="exact">Uang Pas</button>
          <button type="button" class="btn btn-sm btn-light border quick-cash" data-amount="10000">10rb</button>
          <button type="button" class="btn btn-sm btn-light border quick-cash" data-amount="20000">20rb</button>
          <button type="button" class="btn btn-sm btn-light border quick-cash" data-amount="50000">50rb</button>
          <button type="button" class="btn btn-sm btn-light border quick-cash" data-amount="100000">100rb</button>
        </div>

        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light mb-3">
          <span class="small fw-semibold text-muted">Kembalian</span>
          <span class="fw-bold fs-6" id="cartChangeAmount">Rp 0</span>
        </div>

        <button type="button" id="checkoutBtn" class="btn btn-emerald w-100 py-2 fw-bold" disabled>
          <i class="bi bi-check2-circle me-1"></i> Selesaikan Transaksi
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Bukti Transaksi Berhasil -->
<div class="modal fade" id="posSuccessModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-body text-center p-4">
        <div class="kf-brand-icon mx-auto mb-3" style="width:58px;height:58px;font-size:1.75rem;border-radius:50%;">
          <i class="bi bi-check-lg"></i>
        </div>
        <h5 class="fw-bold mb-1">Transaksi Berhasil!</h5>
        <p class="text-muted small mb-3" id="modalSaleCode">No. Transaksi: -</p>

        <div class="bg-light rounded-3 p-3 text-start small mb-4">
          <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Total Belanja</span>
            <strong id="modalTotalAmount">Rp 0</strong>
          </div>
          <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Tunai Dibayar</span>
            <strong id="modalPaidAmount">Rp 0</strong>
          </div>
          <div class="d-flex justify-content-between border-top pt-2 mt-2">
            <span class="fw-semibold">Kembalian</span>
            <strong class="text-emerald fs-6" id="modalChangeAmount">Rp 0</strong>
          </div>
        </div>

        <div class="d-flex gap-2 justify-content-center">
          <a href="#" id="modalReceiptLink" class="btn btn-outline-emerald">
            <i class="bi bi-printer me-1"></i> Lihat &amp; Cetak Struk
          </a>
          <button type="button" id="modalNewTrxBtn" class="btn btn-emerald">
            Transaksi Baru
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
$productsMap = [];
foreach ($products as $p) {
    $productsMap[(int)$p['id']] = [
        'id'            => (int)$p['id'],
        'product_code'  => $p['product_code'],
        'product_name'  => $p['product_name'],
        'selling_price' => (float)$p['selling_price'],
        'stock'         => (int)$p['stock'],
        'unit'          => $p['unit'],
    ];
}
$productsJson = json_encode($productsMap, JSON_UNESCAPED_UNICODE);
$csrfToken = generateCsrfToken();
$processUrl = url('/cashier/pos_process.php');

$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const products = {$productsJson};
  const csrfToken = "{$csrfToken}";
  const processUrl = "{$processUrl}";

  const cart = new Map(); // product_id -> qty

  const searchInput = document.getElementById('posSearch');
  const catFilter = document.getElementById('posCategoryFilter');
  const productCols = document.querySelectorAll('.pos-product-col');
  const noMatchEl = document.getElementById('posNoMatch');

  const cartItemsContainer = document.getElementById('cartItemsContainer');
  const cartEmptyState = document.getElementById('cartEmptyState');
  const clearCartBtn = document.getElementById('clearCartBtn');
  const cartTotalQty = document.getElementById('cartTotalQty');
  const cartGrandTotal = document.getElementById('cartGrandTotal');
  const paidInput = document.getElementById('paidAmountInput');
  const cartChangeAmount = document.getElementById('cartChangeAmount');
  const checkoutBtn = document.getElementById('checkoutBtn');

  const successModal = new bootstrap.Modal(document.getElementById('posSuccessModal'));

  function filterProducts() {
    const q = searchInput.value.trim().toLowerCase();
    const cat = catFilter.value;
    let visible = 0;

    productCols.forEach(col => {
      const matchSearch = col.dataset.search.includes(q);
      const matchCat = (cat === '0' || col.dataset.category === cat);
      if (matchSearch && matchCat) {
        col.classList.remove('d-none');
        visible++;
      } else {
        col.classList.add('d-none');
      }
    });

    noMatchEl.classList.toggle('d-none', visible > 0 || productCols.length === 0);
  }

  searchInput.addEventListener('input', filterProducts);
  catFilter.addEventListener('change', filterProducts);

  function getCartTotal() {
    let total = 0;
    let qtySum = 0;
    cart.forEach((qty, pid) => {
      const p = products[pid];
      if (p) {
        total += p.selling_price * qty;
        qtySum += qty;
      }
    });
    return { total, qtySum };
  }

  function updatePaymentSummary() {
    const { total, qtySum } = getCartTotal();
    const paid = parseFloat(paidInput.value) || 0;
    const change = paid - total;

    cartTotalQty.textContent = qtySum + ' item';
    cartGrandTotal.textContent = formatRupiahJS(total);

    if (total > 0 && paid > 0) {
      cartChangeAmount.textContent = change >= 0 ? formatRupiahJS(change) : 'Kurang ' + formatRupiahJS(Math.abs(change));
      cartChangeAmount.className = change >= 0 ? 'fw-bold fs-6 text-emerald' : 'fw-bold fs-6 text-danger';
    } else {
      cartChangeAmount.textContent = 'Rp 0';
      cartChangeAmount.className = 'fw-bold fs-6';
    }

    checkoutBtn.disabled = !(cart.size > 0 && paid >= total && total > 0);
  }

  function renderCart() {
    if (cart.size === 0) {
      cartEmptyState.classList.remove('d-none');
      cartItemsContainer.classList.add('d-none');
      clearCartBtn.classList.add('d-none');
      cartItemsContainer.innerHTML = '';
      updatePaymentSummary();
      return;
    }

    cartEmptyState.classList.add('d-none');
    cartItemsContainer.classList.remove('d-none');
    clearCartBtn.classList.remove('d-none');

    let html = '';
    cart.forEach((qty, pid) => {
      const p = products[pid];
      if (!p) return;
      const sub = p.selling_price * qty;
      html += `
        <div class="border rounded-3 p-2 mb-2 bg-white">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <div class="small fw-semibold">\${escapeHtml(p.product_name)}</div>
            <button type="button" class="btn btn-sm p-0 text-danger remove-cart-item" data-id="\${pid}" title="Hapus">
              <i class="bi bi-x-circle"></i>
            </button>
          </div>
          <div class="d-flex justify-content-between align-items-center mt-2">
            <div class="text-muted" style="font-size: 0.78rem;">\${formatRupiahJS(p.selling_price)} &times; \${qty}</div>
            <div class="d-flex align-items-center gap-1">
              <button type="button" class="btn btn-sm btn-light border px-2 py-0 dec-qty" data-id="\${pid}">-</button>
              <input type="number" class="form-control form-control-sm text-center qty-direct" style="width:52px;"
                     min="1" max="\${p.stock}" value="\${qty}" data-id="\${pid}">
              <button type="button" class="btn btn-sm btn-light border px-2 py-0 inc-qty" data-id="\${pid}">+</button>
            </div>
            <div class="fw-bold small text-emerald">\${formatRupiahJS(sub)}</div>
          </div>
        </div>
      `;
    });

    cartItemsContainer.innerHTML = html;
    updatePaymentSummary();
  }

  document.querySelectorAll('.kf-pos-product').forEach(card => {
    card.addEventListener('click', () => {
      const pid = parseInt(card.dataset.productId, 10);
      const p = products[pid];
      if (!p || p.stock <= 0) {
        showToast('Stok produk ini sedang habis.', 'warning');
        return;
      }

      const currentQty = cart.get(pid) || 0;
      if (currentQty + 1 > p.stock) {
        showToast(`Stok \${p.product_name} tersisa \${p.stock} \${p.unit}.`, 'warning');
        return;
      }
      cart.set(pid, currentQty + 1);
      renderCart();
    });
  });

  cartItemsContainer.addEventListener('click', (e) => {
    const incBtn = e.target.closest('.inc-qty');
    const decBtn = e.target.closest('.dec-qty');
    const remBtn = e.target.closest('.remove-cart-item');

    if (incBtn) {
      const pid = parseInt(incBtn.dataset.id, 10);
      const p = products[pid];
      const cur = cart.get(pid) || 0;
      if (cur + 1 > p.stock) {
        showToast(`Maksimal stok tersedia: \${p.stock} \${p.unit}.`, 'warning');
        return;
      }
      cart.set(pid, cur + 1);
      renderCart();
    } else if (decBtn) {
      const pid = parseInt(decBtn.dataset.id, 10);
      const cur = cart.get(pid) || 0;
      if (cur <= 1) {
        cart.delete(pid);
      } else {
        cart.set(pid, cur - 1);
      }
      renderCart();
    } else if (remBtn) {
      const pid = parseInt(remBtn.dataset.id, 10);
      cart.delete(pid);
      renderCart();
    }
  });

  cartItemsContainer.addEventListener('change', (e) => {
    if (!e.target.classList.contains('qty-direct')) return;
    const pid = parseInt(e.target.dataset.id, 10);
    const p = products[pid];
    let val = parseInt(e.target.value, 10) || 1;
    if (val < 1) val = 1;
    if (val > p.stock) {
      val = p.stock;
      showToast(`Jumlah disesuaikan ke stok maksimal (\${p.stock} \${p.unit}).`, 'warning');
    }
    cart.set(pid, val);
    renderCart();
  });

  clearCartBtn.addEventListener('click', () => {
    cart.clear();
    paidInput.value = '';
    renderCart();
  });

  paidInput.addEventListener('input', updatePaymentSummary);

  document.querySelectorAll('.quick-cash').forEach(btn => {
    btn.addEventListener('click', () => {
      const { total } = getCartTotal();
      if (btn.dataset.mode === 'exact') {
        paidInput.value = total;
      } else {
        paidInput.value = parseInt(btn.dataset.amount, 10);
      }
      updatePaymentSummary();
    });
  });

  checkoutBtn.addEventListener('click', async () => {
    const items = [];
    cart.forEach((quantity, product_id) => items.push({ product_id, quantity }));

    const paidAmount = parseFloat(paidInput.value) || 0;
    checkoutBtn.disabled = true;
    checkoutBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';

    try {
      const res = await fetch(processUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({ items, paid_amount: paidAmount })
      });

      const data = await res.json();
      if (!res.ok || !data.success) {
        showToast(data.message || 'Gagal memproses transaksi.', 'danger');
        checkoutBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Selesaikan Transaksi';
        updatePaymentSummary();
        return;
      }

      document.getElementById('modalSaleCode').textContent = 'No. Transaksi: ' + data.sale_code;
      document.getElementById('modalTotalAmount').textContent = formatRupiahJS(data.total_amount);
      document.getElementById('modalPaidAmount').textContent = formatRupiahJS(data.paid_amount);
      document.getElementById('modalChangeAmount').textContent = formatRupiahJS(data.change_amount);
      document.getElementById('modalReceiptLink').href = data.receipt_url;

      successModal.show();
    } catch (err) {
      showToast('Terjadi gangguan jaringan saat mengirim transaksi.', 'danger');
      checkoutBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Selesaikan Transaksi';
      updatePaymentSummary();
    }
  });

  document.getElementById('modalNewTrxBtn').addEventListener('click', () => {
    window.location.reload();
  });
});
</script>
HTML;
require_once __DIR__ . '/../includes/footer.php';
?>
