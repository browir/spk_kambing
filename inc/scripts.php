<?php
/**
 * Script bersama: Bootstrap JS, toast pesan flash, dan konfirmasi hapus.
 * Sertakan tepat sebelum </body>. Pesan tambahan bisa ditaruh di $messages.
 *
 * Tombol hapus: <button class="btn-hapus" data-action="url" data-nama="..."
 *   data-pesan="(opsional)"> → membuka modal konfirmasi lalu POST ke data-action
 *   dengan field "id" = data-id.
 */
require_once __DIR__ . '/functions.php';
$__messages = array_merge(get_flash(), $messages ?? []);
?>
<div class="modal fade no-print" id="hapusModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content" id="hapusForm">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> Konfirmasi Hapus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <span id="hapusPesan"></span>
                <input type="hidden" name="id" id="hapusId">
                <input type="hidden" name="aksi" value="hapus">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="fas fa-trash me-1"></i> Hapus</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    function showToast(type, text) {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            document.body.appendChild(container);
        }
        const el = document.createElement('div');
        el.className = `toast toast-custom align-items-center text-white bg-${type} border-0 show no-print`;
        el.setAttribute('role', 'alert');
        const wrap = document.createElement('div');
        wrap.className = 'd-flex';
        const body = document.createElement('div');
        body.className = 'toast-body';
        body.textContent = text;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn-close btn-close-white me-2 m-auto';
        btn.onclick = () => el.remove();
        wrap.append(body, btn);
        el.appendChild(wrap);
        container.appendChild(el);
        setTimeout(() => el.remove(), type === 'warning' ? 9000 : 5000);
    }
    window.showToast = showToast;
    <?= json_encode($__messages, JSON_UNESCAPED_UNICODE) ?>.forEach(m => showToast(m.type, m.text));

    const modalEl = document.getElementById('hapusModal');
    const modal = new bootstrap.Modal(modalEl);
    document.querySelectorAll('.btn-hapus').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('hapusForm').action = btn.dataset.action || '';
            document.getElementById('hapusId').value = btn.dataset.id || '';
            const pesan = btn.dataset.pesan || `Hapus data ${btn.dataset.nama || ''} secara permanen?`;
            document.getElementById('hapusPesan').textContent = pesan;
            modal.show();
        });
    });
})();
</script>
