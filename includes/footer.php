<?php
/**
 * Footer Layout & Modal Konfirmasi Global KantinFlow
 */

declare(strict_types=1);
?>
</main>
<footer class="px-4 py-3 border-top bg-white text-muted small d-flex flex-wrap justify-content-between gap-2 kf-no-print">
  <span>&copy; <?= date('Y') ?> <strong><?= e(APP_NAME) ?></strong> — Sistem Informasi Penjualan &amp; Stok Kantin Kampus</span>
  <span>PHP Native 8.2+ &amp; MySQL PDO</span>
</footer>
</div><!-- /.kf-main -->
</div><!-- /.kf-wrapper -->

<!-- Modal Konfirmasi Hapus Global -->
<div class="modal fade" id="kfConfirmDeleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-danger">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Hapus
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body text-secondary" id="kfConfirmDeleteMessage">
        Apakah Anda yakin ingin menghapus data ini?
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="kfConfirmDeleteBtn">
          <i class="bi bi-trash me-1"></i>Ya, Hapus
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= e(url('/assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
