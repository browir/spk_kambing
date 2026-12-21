<?php
/**
 * Tombol + pilihan folder untuk menyimpan hasil SAW ke Folder Pemijahan.
 * Dipakai di admin/perhitungan.php dan inc/page_laporan.php.
 * Butuh: $folderTujuan (daftar_folder_tujuan()), $bisaSimpanFolder (bool).
 * Diproses oleh proses_simpan_ke_folder() (POST "simpan_folder").
 */
?>
<?php if (!$folderTujuan): ?>
    <a href="pemijahan_form.php" class="btn btn-outline-success btn-sm no-print">
        <i class="fas fa-folder-plus me-1"></i> Buat Folder Pemijahan
    </a>
<?php else: ?>
    <form method="post" class="d-inline-flex gap-1 m-0 no-print"
          onsubmit="const o = this.id_pemijahan.selectedOptions[0];
                    return confirm(o.dataset.selesai === '1'
                        ? 'Folder ini sudah berisi hasil SAW. Ganti dengan hasil perhitungan saat ini?'
                        : 'Simpan hasil perhitungan SAW ini ke folder pemijahan terpilih?');">
        <select name="id_pemijahan" class="form-select form-select-sm" style="max-width:280px;" required <?= $bisaSimpanFolder ? '' : 'disabled' ?>>
            <?php foreach ($folderTujuan as $f): ?>
                <option value="<?= (int)$f['id_pemijahan'] ?>" data-selesai="<?= $f['status'] === 'selesai' ? '1' : '0' ?>">
                    <?= e($f['nama_folder']) ?> – <?= e(label_periode($f)) ?><?= $f['status'] === 'selesai' ? ' (sudah berisi)' : '' ?><?= pemijahan_is_admin() ? ' [' . e($f['username']) . ']' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button name="simpan_folder" value="1" class="btn btn-success btn-sm text-nowrap" <?= $bisaSimpanFolder ? '' : 'disabled' ?>>
            <i class="fas fa-folder-plus me-1"></i> Simpan ke Folder Pemijahan
        </button>
    </form>
<?php endif; ?>
