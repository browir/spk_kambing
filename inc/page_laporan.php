<?php
/**
 * Halaman Laporan (dipakai admin/laporan.php dan user/laporan.php).
 * Sebelum include: require_role(...) sudah dipanggil.
 *
 * - Peringkat selalu dihitung dari SELURUH induk (lihat inc/saw.php).
 *   Pembudidaya hanya melihat baris induk miliknya, dengan peringkat keseluruhan.
 * - Tab Uji Spearman khusus admin.
 */
require_once __DIR__ . '/saw.php';
require_once __DIR__ . '/pemijahan.php';

$is_admin = ($_SESSION['user']['role'] ?? '') === 'admin';
$uid      = current_user_id();

$saw   = hitung_saw($pdo);
$pesan = pesan_saw_belum_siap($saw);
$total = count($saw['hasil']);

$baris = $is_admin
    ? $saw['hasil']
    : array_values(array_filter($saw['hasil'], fn($h) => $h['user_id'] === $uid));

$tab = ($is_admin && ($_GET['tab'] ?? '') === 'spearman') ? 'spearman' : 'peringkat';

/* ---------- Simpan ke riwayat ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    if (!$saw['siap']) {
        set_flash('danger', 'Laporan belum bisa disimpan: ' . $pesan);
    } elseif (!$baris) {
        set_flash('danger', 'Tidak ada data induk untuk disimpan.');
    } else {
        $pdo->prepare("INSERT INTO laporan (id_user, data, tanggal) VALUES (?, ?, CURDATE())")
            ->execute([$uid, data_laporan_json($saw, $baris)]);
        set_flash('success', 'Laporan berhasil disimpan ke riwayat.');
    }
    redirect('laporan.php');
}

/* ---------- Simpan ke folder pemijahan (snapshot) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_folder'])) {
    proses_simpan_ke_folder($pdo, $saw, 'laporan.php');
}
$folderTujuan     = daftar_folder_tujuan($pdo);
$bisaSimpanFolder = $saw['siap'] && $baris;

$spearman = ($is_admin && $tab === 'spearman' && $saw['siap']) ? hitung_spearman($saw) : null;

$tanggal_cetak = tanggal_indo(date('Y-m-d'));
$penanggung    = $_SESSION['user']['username'] ?? '';

$title = 'Laporan Peringkat Induk Ikan Gabus';
?>
<!doctype html>
<html lang="id">
<head>
<?php include __DIR__ . '/header.php'; ?>
<style>
.laporan-container {
    background: #fff; padding: 40px; border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,.1);
    max-width: 1000px; margin: auto;
}
.kop-surat { text-align: center; border-bottom: 3px double #333; padding-bottom: 15px; margin-bottom: 20px; }
.laporan-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 10px; flex-wrap: wrap; }
.laporan-container .table th, .laporan-container .table td { border: 1px solid #dee2e6; padding: 10px; text-align: center; }
.laporan-container .table thead th { background: #f8f9fa; font-weight: bold; }
.best-row td { background: #e8f5e9 !important; font-weight: bold; }
.ttd-area { margin-top: 40px; display: flex; justify-content: flex-end; }
.ttd-box { text-align: center; width: 300px; }
.ttd-space { height: 80px; }
@media (max-width: 768px) { .laporan-container { padding: 16px; } }
@media print {
    .laporan-container { box-shadow: none; padding: 0; max-width: 100%; }
    .best-row td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
</head>

<body>
<?php include __DIR__ . '/navbar.php'; ?>

<div class="content">

    <?php if ($is_admin): ?>
    <ul class="nav nav-tabs mb-3 no-print" style="max-width:1000px;margin:auto;">
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'peringkat' ? 'active' : '' ?>" href="laporan.php"><i class="fas fa-list-ol me-1"></i> Peringkat</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'spearman' ? 'active' : '' ?>" href="laporan.php?tab=spearman"><i class="fas fa-chart-line me-1"></i> Uji Spearman</a>
        </li>
    </ul>
    <?php endif; ?>

<div class="laporan-container">

    <div class="kop-surat">
        <h4 class="mb-1 fw-bold">BALAI PERIKANAN BUDIDAYA AIR TAWAR (BPBAT) MANDIANGIN</h4>
        <p class="mb-0">Mandiangin, Kabupaten Banjar, Kalimantan Selatan</p>
    </div>

    <div class="laporan-header mt-4">
        <h5 class="fw-bold mb-0">
            <?= $tab === 'spearman' ? 'UJI KORELASI SPEARMAN – PERINGKAT SAW vs JUMLAH TELUR' : 'LAPORAN PERINGKAT INDUK IKAN GABUS' ?>
        </h5>
        <div class="no-print d-flex gap-1 flex-wrap">
            <?php if ($tab === 'peringkat' && $saw['siap'] && $baris): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Simpan laporan ini ke riwayat?');">
                    <button name="simpan" value="1" class="btn btn-success btn-sm">💾 Simpan Riwayat</button>
                </form>
                <?php include __DIR__ . '/form_simpan_pemijahan.php'; ?>
            <?php endif; ?>
            <?php if ($saw['siap']): ?>
                <button onclick="window.print()" class="btn btn-primary btn-sm">🖨 Cetak / PDF</button>
            <?php endif; ?>
            <a href="riwayat_laporan.php" class="btn btn-outline-dark btn-sm">📜 Riwayat</a>
        </div>
    </div>

    <p class="mb-3">
        Metode: Simple Additive Weighting (SAW) &nbsp;|&nbsp; Tanggal: <?= e($tanggal_cetak) ?>
        <?php if (!$is_admin): ?> &nbsp;|&nbsp; Pembudidaya: <strong><?= e($penanggung) ?></strong><?php endif; ?>
    </p>

    <?php if ($pesan): ?>
        <div class="alert alert-danger"><?= e($pesan) ?></div>
    <?php elseif ($tab === 'peringkat'): ?>

        <?php if (!$baris): ?>
            <div class="alert alert-info">Belum ada induk ikan yang terdaftar atas nama Anda.</div>
        <?php else: ?>
        <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Alternatif</th>
                    <?php if ($is_admin): ?><th>Pembudidaya</th><?php endif; ?>
                    <th>Nilai Preferensi (V<sub>i</sub>)</th>
                    <th>Peringkat<?= $is_admin ? '' : ' (dari ' . $total . ' induk)' ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($baris as $i => $h): ?>
                <tr class="<?= $h['peringkat'] === 1 ? 'best-row' : '' ?>">
                    <td><?= $i + 1 ?></td>
                    <td><?= e($h['kode']) ?></td>
                    <td style="text-align:left"><?= e($h['nama']) ?></td>
                    <?php if ($is_admin): ?><td><?= e($h['pemilik'] ?? '-') ?></td><?php endif; ?>
                    <td><?= number_format($h['nilai'], 4, '.', '') ?></td>
                    <td><?= $h['peringkat'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <?php $best = $saw['hasil'][0]; ?>
        <div class="alert alert-success mt-4 shadow-sm border-0" style="background:#e8f5e9;color:#1b5e20;">
            <i class="fas fa-award me-2"></i>
            <?php if ($is_admin): ?>
                Berdasarkan perhitungan metode SAW, induk ikan gabus yang direkomendasikan adalah
                <strong><?= e($best['nama']) ?></strong> dengan nilai preferensi <strong><?= number_format($best['nilai'], 4, '.', '') ?></strong>.
                <?php if ($total >= 3): ?>
                    <br>Tiga induk terbaik:
                    <?= e(implode(', ', array_map(fn($h) => $h['kode'] . ' (' . number_format($h['nilai'], 4, '.', '') . ')', array_slice($saw['hasil'], 0, 3)))) ?>.
                <?php endif; ?>
            <?php else: $mine = $baris[0]; ?>
                Induk terbaik milik Anda adalah <strong><?= e($mine['nama']) ?></strong>
                (nilai <?= number_format($mine['nilai'], 4, '.', '') ?>, peringkat <?= $mine['peringkat'] ?> dari <?= $total ?> induk).
                <?php if ($best['user_id'] !== $uid): ?>
                    <br>Induk terbaik dari seluruh data: <strong><?= e($best['nama']) ?></strong> (<?= number_format($best['nilai'], 4, '.', '') ?>).
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="ttd-area">
            <div class="ttd-box">
                <p>Mandiangin, <?= e($tanggal_cetak) ?></p>
                <p><strong><?= $is_admin ? 'Penanggung Jawab' : 'Pembudidaya' ?></strong></p>
                <div class="ttd-space"></div>
                <p class="mb-0"><strong><?= e($penanggung) ?></strong></p>
            </div>
        </div>
        <?php endif; ?>

    <?php else: /* tab spearman (admin) */ ?>

        <?php if ($spearman['tanpa_telur'] > 0): ?>
            <div class="alert alert-warning no-print">
                <?= $spearman['tanpa_telur'] ?> induk belum memiliki data jumlah telur dan tidak diikutkan dalam uji.
                Peringkat SAW diurutkan ulang di antara <?= $spearman['n'] ?> induk yang diuji.
            </div>
        <?php endif; ?>

        <?php if ($spearman['n'] < 2): ?>
            <div class="alert alert-info">Uji Spearman membutuhkan minimal 2 induk dengan data jumlah telur.</div>
        <?php else: ?>
        <p class="small text-muted">
            Peringkat aktual = urutan jumlah telur terbesar ke terkecil (nilai sama memakai rata-rata peringkat).
            d = peringkat SAW − peringkat aktual.
        </p>
        <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>V<sub>i</sub></th>
                    <th>Peringkat SAW</th>
                    <th>Jumlah Telur</th>
                    <th>Peringkat Aktual</th>
                    <th>d</th>
                    <th>d²</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($spearman['baris'] as $b): ?>
                <tr>
                    <td title="<?= e($b['nama']) ?>"><?= e($b['kode']) ?></td>
                    <td><?= number_format($b['nilai'], 4, '.', '') ?></td>
                    <td><?= format_angka($b['rank_saw'], 1) ?></td>
                    <td><?= format_angka($b['jumlah_telur']) ?></td>
                    <td><?= format_angka($b['rank_aktual'], 1) ?></td>
                    <td><?= format_angka($b['d'], 1) ?></td>
                    <td><?= format_angka($b['d2'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="fw-bold">
                    <td colspan="6" class="text-end">Σd²</td>
                    <td><?= format_angka($spearman['sum_d2'], 2) ?></td>
                </tr>
            </tfoot>
        </table>
        </div>

        <?php $n = $spearman['n']; ?>
        <div class="card p-3 mb-3">
            <p class="mb-1 fw-bold">Perhitungan:</p>
            <p class="mb-1">r<sub>s</sub> = 1 − (6 Σd²) / (n(n² − 1))</p>
            <p class="mb-1">r<sub>s</sub> = 1 − (6 × <?= format_angka($spearman['sum_d2'], 2) ?>) / (<?= $n ?> × (<?= $n ?>² − 1))
                = 1 − <?= format_angka(6 * $spearman['sum_d2'], 2) ?> / <?= format_angka($n * ($n * $n - 1)) ?></p>
            <p class="mb-0 fs-5">
                r<sub>s</sub> = <strong><?= number_format($spearman['rs'], 2, ',', '') ?></strong>
                <span class="text-muted small">(<?= number_format($spearman['rs'], 4, ',', '') ?>)</span>
                → korelasi <strong><?= e($spearman['interpretasi']) ?></strong>
            </p>
        </div>

        <table class="table table-bordered w-auto">
            <thead><tr><th>Nilai r<sub>s</sub></th><th>Interpretasi</th></tr></thead>
            <tbody>
                <tr><td>0,01 – 0,09</td><td>Sangat Lemah</td></tr>
                <tr><td>0,10 – 0,29</td><td>Lemah</td></tr>
                <tr><td>0,30 – 0,49</td><td>Moderat</td></tr>
                <tr><td>0,50 – 0,69</td><td>Cukup Kuat</td></tr>
                <tr><td>0,70 – 0,89</td><td>Kuat</td></tr>
                <tr><td>≥ 0,90</td><td>Sangat Kuat</td></tr>
            </tbody>
        </table>
        <?php endif; ?>

    <?php endif; ?>

</div>
<?php include __DIR__ . '/footer.php'; ?>
</div>

<?php include __DIR__ . '/scripts.php'; ?>
</body>
</html>
