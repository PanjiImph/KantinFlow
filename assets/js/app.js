/**
 * KantinFlow - Utilitas JavaScript Vanilla
 */

document.addEventListener('DOMContentLoaded', () => {
  // Toggle Sidebar di layar mobile/tablet
  const sidebar = document.getElementById('kfSidebar');
  const backdrop = document.getElementById('kfSidebarBackdrop');
  const toggleBtn = document.getElementById('kfSidebarToggle');

  function closeSidebar() {
    sidebar?.classList.remove('show');
    backdrop?.classList.remove('show');
  }

  toggleBtn?.addEventListener('click', () => {
    sidebar?.classList.toggle('show');
    backdrop?.classList.toggle('show');
  });

  backdrop?.addEventListener('click', closeSidebar);

  // Tampilkan semua toast yang dirender oleh server
  document.querySelectorAll('.kf-auto-toast').forEach((el) => {
    const toast = new bootstrap.Toast(el, { delay: 4500 });
    toast.show();
  });

  // Konfirmasi hapus global menggunakan Bootstrap Modal
  const deleteModalEl = document.getElementById('kfConfirmDeleteModal');
  if (deleteModalEl) {
    const deleteModal = new bootstrap.Modal(deleteModalEl);
    const deleteMessageEl = document.getElementById('kfConfirmDeleteMessage');
    const deleteConfirmBtn = document.getElementById('kfConfirmDeleteBtn');
    let pendingForm = null;

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-confirm-delete]');
      if (!btn) return;
      e.preventDefault();
      pendingForm = btn.closest('form');
      const itemLabel = btn.getAttribute('data-confirm-delete') || 'data ini';
      if (deleteMessageEl) {
        deleteMessageEl.textContent = `Apakah Anda yakin ingin menghapus ${itemLabel}? Tindakan ini tidak dapat dibatalkan.`;
      }
      deleteModal.show();
    });

    deleteConfirmBtn?.addEventListener('click', () => {
      if (pendingForm) {
        deleteConfirmBtn.disabled = true;
        deleteConfirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menghapus...';
        pendingForm.submit();
      }
    });
  }
});

/**
 * Tampilkan Toast dinamis dari JavaScript
 */
function showToast(message, type = 'success') {
  const container = document.getElementById('kfToastContainer');
  if (!container) return;

  const iconMap = {
    success: 'bi-check-circle-fill text-success',
    danger: 'bi-exclamation-triangle-fill text-danger',
    warning: 'bi-exclamation-circle-fill text-warning',
    info: 'bi-info-circle-fill text-info',
  };

  const borderMap = {
    success: 'border-success',
    danger: 'border-danger',
    warning: 'border-warning',
    info: 'border-info',
  };

  const toastEl = document.createElement('div');
  toastEl.className = `toast align-items-center bg-white border-0 border-start border-4 ${borderMap[type] || 'border-success'} shadow`;
  toastEl.setAttribute('role', 'alert');
  toastEl.innerHTML = `
    <div class="d-flex">
      <div class="toast-body d-flex align-items-center gap-2">
        <i class="bi ${iconMap[type] || iconMap.success} fs-5"></i>
        <span class="small fw-medium">${escapeHtml(message)}</span>
      </div>
      <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
    </div>
  `;

  container.appendChild(toastEl);
  const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
  toast.show();
  toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}

/**
 * Format angka ke Rupiah di JavaScript
 */
function formatRupiahJS(amount) {
  const num = Number(amount) || 0;
  const prefix = num < 0 ? '-Rp ' : 'Rp ';
  return prefix + Math.abs(Math.round(num)).toLocaleString('id-ID');
}

/**
 * Escape HTML untuk mencegah XSS di rendering DOM dinamis
 */
function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}
