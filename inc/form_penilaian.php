<?php
/**
 * Potongan form nilai kriteria satu induk ikan (dipakai admin & pembudidaya).
 * Variabel yang harus disiapkan:
 *   $kriteriaList  : hasil ambil_kriteria()
 *   $subMap        : hasil ambil_sub_kriteria()
 *   $nilaiSekarang : [kriteria_id => nilai] (nilai tersimpan / isian POST)
 *   $wajibIsi      : bool, semua kriteria wajib diisi
 * Isian POST bernama nilai[kriteria_id].
 */
$kodeKr = kode_kriteria($kriteriaList);
?>
<div class="col-12">
    <div class="alert alert-info py-2 mb-0 small">
        <i class="fas fa-info-circle me-1"></i>
        Induk ikan gabus berumur <strong>kurang dari 1 tahun tidak boleh didaftarkan/dinilai</strong>.
        Berat ideal 200–600 g dan panjang ideal 25–40 cm; nilai di luar kisaran tetap bisa disimpan dengan peringatan.
    </div>
</div>

<?php foreach ($kriteriaList as $kr):
    $kid    = (int)$kr['kriteria_id'];
    $subs   = $subMap[$kid] ?? [];
    $isi    = $nilaiSekarang[$kid] ?? null;
    $info   = info_kriteria_aktual($kr['nama']);
?>
<div class="col-md-6">
    <label class="form-label fw-semibold">
        <?= e($kodeKr[$kid]) ?> – <?= e($kr['nama']) ?>
        <?php if (!$subs && $info['satuan']): ?><span class="text-muted">(<?= e($info['label']) ?>)</span><?php endif; ?>
    </label>

    <?php if ($subs):
        $terpilih = ($isi !== null && $isi !== '') ? cari_sub_dari_nilai($subs, $isi) : null; ?>
        <select name="nilai[<?= $kid ?>]" class="form-select" <?= $wajibIsi ? 'required' : '' ?>>
            <option value="">-- Pilih <?= e($kr['nama']) ?> --</option>
            <?php foreach ($subs as $s): ?>
                <option value="<?= (int)$s['id_sub_kriteria'] ?>"
                    <?= $terpilih && (int)$terpilih['id_sub_kriteria'] === (int)$s['id_sub_kriteria'] ? 'selected' : '' ?>>
                    <?= e($s['nama']) ?> (nilai <?= format_angka($s['nilai']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <div class="input-group">
            <input type="number" step="any" min="0.01" name="nilai[<?= $kid ?>]"
                   class="form-control input-aktual"
                   data-nama="<?= e($kr['nama']) ?>"
                   data-min="<?= e($info['min'] ?? '') ?>" data-max="<?= e($info['max'] ?? '') ?>"
                   data-satuan="<?= e($info['satuan']) ?>"
                   value="<?= $isi !== null && $isi !== '' ? e(is_numeric($isi) ? round((float)$isi, 4) : $isi) : '' ?>"
                   placeholder="<?= $info['min'] !== null ? 'Contoh: ' . (int)(($info['min'] + $info['max']) / 2) : 'Nilai aktual' ?>"
                   <?= $wajibIsi ? 'required' : '' ?>>
            <?php if ($info['satuan']): ?><span class="input-group-text"><?= e($info['satuan']) ?></span><?php endif; ?>
        </div>
        <div class="form-text text-warning fw-semibold d-none peringatan-ideal"></div>
    <?php endif; ?>
</div>
<?php endforeach; ?>

<script>
document.querySelectorAll('.input-aktual').forEach(function (inp) {
    const box = inp.closest('.col-md-6').querySelector('.peringatan-ideal');
    function cek() {
        const min = parseFloat(inp.dataset.min), max = parseFloat(inp.dataset.max), v = parseFloat(inp.value);
        if (isNaN(min) || isNaN(v)) { box.classList.add('d-none'); return; }
        if (v < min || v > max) {
            box.textContent = `⚠️ ${inp.dataset.nama} di luar kisaran ideal ${min}–${max} ${inp.dataset.satuan}. Data tetap bisa disimpan.`;
            box.classList.remove('d-none');
        } else {
            box.classList.add('d-none');
        }
    }
    inp.addEventListener('input', cek);
    cek();
});
</script>
