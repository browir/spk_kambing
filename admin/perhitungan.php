<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/saw.php';
require_once __DIR__ . '/../inc/pemijahan.php';

$saw   = hitung_saw($pdo);
$pesan = pesan_saw_belum_siap($saw);

/* ---------- Simpan ke laporan ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_laporan'])) {
    if ($saw['siap']) {
        $pdo->prepare("INSERT INTO laporan (id_user, data, tanggal) VALUES (?, ?, CURDATE())")
            ->execute([current_user_id(), data_laporan_json($saw, $saw['hasil'])]);
        set_flash('success', 'Hasil perhitungan berhasil disimpan ke laporan.');
    } else {
        set_flash('danger', 'Hasil belum bisa disimpan: ' . $pesan);
    }
    redirect('perhitungan.php');
}

/* ---------- Simpan ke folder pemijahan (snapshot) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_folder'])) {
    proses_simpan_ke_folder($pdo, $saw, 'perhitungan.php');
}
$folderTujuan     = daftar_folder_tujuan($pdo);
$bisaSimpanFolder = $saw['siap'];

$kriteria = $saw['kriteria'];
$kode     = $saw['kode_kriteria'];
$alt      = $saw['alternatif'];
$subMap   = ambil_sub_kriteria($pdo);

$title = 'Perhitungan SAW';
?>
<!doctype html>
<html lang="id">
<head>
<?php include __DIR__ . '/../inc/header.php'; ?>
<style>
.table th, .table td { text-align: center; vertical-align: middle; }
.table .text-start { text-align: left !important; }
.row-maxmin td { background: #fff3cd !important; font-weight: bold; }
.rumus { font-family: "Cambria Math", "Times New Roman", serif; font-size: 1.05rem; }
</style>
</head>

<body>
<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content container-fluid">

    <h3 class="fw-bold mb-4">📐 Proses Perhitungan Simple Additive Weighting (SAW)</h3>

    <?php if (!$saw['bobot_valid']): ?>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-danger mb-4">
                    <div class="card-body text-center py-4">
                        <div class="mb-3"><i class="fas fa-exclamation-triangle text-danger fa-3x"></i></div>
                        <h4 class="fw-bold text-danger mb-2">Perhitungan Tidak Dapat Dilanjutkan</h4>
                        <p class="text-muted mb-3">Total bobot seluruh kriteria <strong>WAJIB sama dengan 1.00</strong>.</p>
                        <div class="mb-3">
                            <span class="badge bg-danger fs-6 px-4 py-2">Total Bobot Saat Ini: <?= number_format($saw['total_bobot'], 2) ?></span>
                        </div>
                        <a href="kriteria.php" class="btn btn-danger btn-lg px-4">
                            <i class="fas fa-sliders-h me-2"></i> Perbaiki Bobot Kriteria
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php elseif (!$saw['ada_data']): ?>
        <div class="alert alert-warning">Data induk ikan belum tersedia. Tambahkan di menu <a href="induk.php">Data Induk Ikan</a>.</div>
    <?php else: ?>

        <?php if (!$saw['nilai_lengkap']): ?>
            <div class="alert alert-warning">
                <strong>Nilai belum lengkap.</strong> Induk berikut masih memiliki kriteria kosong (dihitung sebagai 0 dan hasil belum bisa disimpan):
                <ul class="mb-0">
                    <?php foreach ($alt as $a): if (isset($saw['belum_lengkap'][$a['alternatif_id']])): ?>
                        <li><?= e($a['nama']) ?>: <?= e(implode(', ', $saw['belum_lengkap'][$a['alternatif_id']])) ?></li>
                    <?php endif; endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Data kriteria -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white"><strong>Data Kriteria & Bobot (W)</strong></div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr><th>Kode</th><th>Kriteria</th><th>Tipe</th><th>Bobot (W)</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kriteria as $k): ?>
                        <tr>
                            <td class="fw-bold"><?= $kode[$k['kriteria_id']] ?></td>
                            <td class="text-start"><?= e($k['nama']) ?></td>
                            <td><span class="badge <?= $k['tipe'] === 'benefit' ? 'bg-success' : 'bg-danger' ?>"><?= ucfirst($k['tipe']) ?></span></td>
                            <td class="fw-bold"><?= format_angka($k['bobot'], 4) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr><td colspan="3" class="text-end">Total Bobot</td><td><?= number_format($saw['total_bobot'], 2) ?></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- 1. Matriks keputusan -->
        <div class="card mb-4">
            <div class="card-header bg-secondary text-white"><strong>Tahap 1 – Matriks Keputusan (X)</strong></div>
            <div class="card-body table-responsive">
                <p class="small text-muted mb-2">
                    Nilai sub kriteria dikonversi ke angka; kriteria bernilai aktual (mis. berat & panjang) memakai nilai hasil pengukuran.
                </p>
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Alternatif</th>
                            <?php foreach ($kriteria as $k): ?>
                                <th><?= $kode[$k['kriteria_id']] ?><br><small><?= e($k['nama']) ?></small></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alt as $a): ?>
                        <tr>
                            <td class="fw-bold" title="<?= e($a['nama']) ?>"><?= e($a['kode']) ?></td>
                            <?php foreach ($kriteria as $k): ?>
                                <td><?= format_angka($saw['X'][$a['alternatif_id']][$k['kriteria_id']], 4) ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="row-maxmin">
                            <td>Max</td>
                            <?php foreach ($kriteria as $k): ?><td><?= format_angka($saw['max'][$k['kriteria_id']], 4) ?></td><?php endforeach; ?>
                        </tr>
                        <tr class="row-maxmin">
                            <td>Min</td>
                            <?php foreach ($kriteria as $k): ?><td><?= format_angka($saw['min'][$k['kriteria_id']], 4) ?></td><?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. Normalisasi -->
        <div class="card mb-4">
            <div class="card-header bg-success text-white"><strong>Tahap 2 – Normalisasi Matriks (R)</strong></div>
            <div class="card-body table-responsive">
                <p class="rumus mb-2">
                    Benefit: r<sub>ij</sub> = x<sub>ij</sub> / max(x<sub>j</sub>) &nbsp;&nbsp;|&nbsp;&nbsp;
                    Cost: r<sub>ij</sub> = min(x<sub>j</sub>) / x<sub>ij</sub>
                </p>
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Alternatif</th>
                            <?php foreach ($kriteria as $k): ?>
                                <th><?= $kode[$k['kriteria_id']] ?> <small>(<?= $k['tipe'] ?>)</small></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alt as $a): ?>
                        <tr>
                            <td class="fw-bold" title="<?= e($a['nama']) ?>"><?= e($a['kode']) ?></td>
                            <?php foreach ($kriteria as $k): ?>
                                <td><?= number_format($saw['R'][$a['alternatif_id']][$k['kriteria_id']], 3, '.', '') ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 3. Preferensi -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white"><strong>Tahap 3 – Nilai Preferensi (V<sub>i</sub> = Σ w<sub>j</sub> × r<sub>ij</sub>)</strong></div>
            <div class="card-body table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Alternatif</th>
                            <?php foreach ($kriteria as $k): ?>
                                <th><?= $kode[$k['kriteria_id']] ?> × <?= format_angka($k['bobot'], 4) ?></th>
                            <?php endforeach; ?>
                            <th>V<sub>i</sub></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alt as $a): $aid = $a['alternatif_id']; ?>
                        <tr>
                            <td class="fw-bold" title="<?= e($a['nama']) ?>"><?= e($a['kode']) ?></td>
                            <?php foreach ($kriteria as $k): ?>
                                <td><?= number_format($saw['terbobot'][$aid][$k['kriteria_id']], 4, '.', '') ?></td>
                            <?php endforeach; ?>
                            <td class="fw-bold"><?= number_format($saw['V'][$aid], 4, '.', '') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. Peringkat -->
        <div class="card mb-4">
            <div class="card-header bg-warning fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>Tahap 4 – Peringkat</span>
                <div class="d-flex gap-1 flex-wrap align-items-center">
                <form method="post" class="m-0">
                    <button name="simpan_laporan" value="1" class="btn btn-success btn-sm" <?= $saw['siap'] ? '' : 'disabled' ?>
                            onclick="return confirm('Simpan hasil peringkat ini ke laporan?');">
                        <i class="fas fa-save me-1"></i> Simpan ke Laporan
                    </button>
                </form>
                <?php include __DIR__ . '/../inc/form_simpan_pemijahan.php'; ?>
                </div>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr><th>Peringkat</th><th>Kode</th><th>Alternatif</th><th>Pembudidaya</th><th>Nilai V<sub>i</sub></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($saw['hasil'] as $h): ?>
                        <tr class="<?= $h['peringkat'] == 1 ? 'table-success fw-bold' : '' ?>">
                            <td><?= $h['peringkat'] ?></td>
                            <td><?= e($h['kode']) ?></td>
                            <td class="text-start"><?= e($h['nama']) ?></td>
                            <td><?= e($h['pemilik'] ?? '-') ?></td>
                            <td><?= number_format($h['nilai'], 4, '.', '') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($saw['siap']): $best = $saw['hasil'][0]; ?>
                <div class="alert alert-success mb-0">
                    <i class="fas fa-award me-2"></i>
                    Rekomendasi induk ikan gabus terbaik: <strong><?= e($best['nama']) ?></strong>
                    dengan nilai preferensi <strong><?= number_format($best['nilai'], 4, '.', '') ?></strong>.
                </div>
                <?php endif; ?>
            </div>
        </div>

    <?php endif; ?>

    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
</body>
</html>
