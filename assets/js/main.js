// PerpusMini - Main JS

// Toggle Sidebar (Mobile)
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('show');
}

// Auto-dismiss alerts setelah 4 detik
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert-pm');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity .5s ease';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });

    // Konfirmasi hapus
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function (e) {
            const msg = this.dataset.confirm || 'Apakah Anda yakin?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    // Loading state pada tombol submit
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function () {
            const btn = this.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.className = 'bi bi-arrow-repeat';
                    btn.classList.add('btn-loading');
                }
            }
        });
    });
});

// ── Modal helpers ─────────────────────────────
function openModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.add('active');
}
function closeModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.remove('active');
}
function closeModalOverlay(e, id) {
    if (e.target.id === id) closeModal(id);
}
// ESC key closes modal
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.pm-modal-overlay.active')
            .forEach(m => m.classList.remove('active'));
    }
});
