<?php
require_once __DIR__ . '/../inc/auth.php';
require_role(role: 'admin');
require_once __DIR__ . '/../inc/config.php';

$smart = require __DIR__ . '/../inc/smart.php';

$is_valid = $smart['is_valid'] ?? false;
$total_bobot = $smart['total_bobot'] ?? 0;
$hasil_original = $smart['hasil'] ?? []; 

$filters = [];
$hasil = $hasil_original;
$active_filters = [];
$num_active_filters = 0;
$info_filter = null;
$is_exact_match = true;
$filter_aktif = false;
// ---------------------------------------------------------

$data_kosong = empty($hasil);
$nilai_tidak_lengkap = false;

if (!$data_kosong && empty($active_filters)) {
    foreach ($hasil as $h) {
        if ((float)$h['skor'] <= 0) {
            $nilai_tidak_lengkap = true;
            break;
        }
    }
}

$boleh_tampil = $is_valid && !$data_kosong && !$nilai_tidak_lengkap;

$pesan_validasi = null;
if (!$is_valid) {
    $pesan_validasi = "Total bobot kriteria harus = 1 (Saat ini: {$total_bobot})";
} elseif ($data_kosong && !$filter_aktif) {
    $pesan_validasi = "Data kambing belum tersedia.";
} elseif ($data_kosong && $filter_aktif) {
    $pesan_validasi = "Tidak ada kambing yang mendekati spesifikasi kriteria filter tersebut.";
} elseif ($nilai_tidak_lengkap) {
    $pesan_validasi = "Masih terdapat kambing dengan nilai penilaian belum lengkap.";
}

$kambing_terbaik = ($boleh_tampil) ? $hasil[0]['nama'] : '-';

$pesan = null;
$tipe_pesan = "success";

if ($boleh_tampil && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    try {
        $hasil_json = json_encode($hasil, JSON_UNESCAPED_UNICODE);
        $stmt = $pdo->prepare("INSERT INTO riwayat_laporan (user_id, tanggal, hasil_json) VALUES (?, NOW(), ?)");
        $stmt->execute([$_SESSION['user']['id'], $hasil_json]);
        $pesan = "Laporan berhasil disimpan ke riwayat.";
    } catch (Exception $e) {
        $tipe_pesan = "danger";
        $pesan = "Gagal menyimpan laporan: " . $e->getMessage();
    }
}

function fmt_score($v) {
    return number_format((float)$v, 3, '.', '');
}

$bulan_indonesia = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April',  '05' => 'Mei',      '06' => 'Juni',
    '07' => 'Juli',   '08' => 'Agustus',  '09' => 'September',
    '10' => 'Oktober','11' => 'November', '12' => 'Desember'
];
$tanggal_cetak = date('d') . ' ' . $bulan_indonesia[date('m')] . ' ' . date('Y');
$admin_penanggung_jawab = $_SESSION['user']['nama'] ?? 'Admin';
?>
<!doctype html>
<html lang="id">
<head>
<?php include __DIR__ . '/../inc/header.php'; ?>
<meta charset="utf-8">
<title>Laporan SMART - SPK Kambing</title>

<style>
.content { margin-left:260px; padding:20px; transition:margin-left .3s ease; position:relative; }
.sidebar.collapsed ~ .content { margin-left:70px; }
@media (max-width:768px){ .content{margin-left:0;} }

.laporan-container {
    background:#fff; padding:40px; border-radius:10px;
    box-shadow:0 3px 15px rgba(0,0,0,.1);
    max-width:1000px; margin:auto;
}
.kop-surat { text-align:center; border-bottom:2px solid #333; padding-bottom:15px; margin-bottom:20px; }
.laporan-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
.table th, .table td { border:1px solid #dee2e6; padding:12px; text-align:center; }
.table thead th { background:#f8f9fa; font-weight:bold; }
.best-row { background:#e8f5e9; font-weight:bold; }
.ttd-area { margin-top:40px; display:flex; justify-content:flex-end; }
.ttd-box { text-align:center; width:300px; }
.ttd-space { height:80px; }

.filter-wrapper { background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 20px; }
.filter-toggle-btn { margin-bottom: 15px; }
.sembunyikan-area { display: none; }

@media print {
    .no-print { display:none !important; }
    .content { margin-left:0; padding:0; }
    .laporan-container { box-shadow:none; padding:0; max-width:100%; }
}
</style>
</head>

<body>
<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
<div class="laporan-container">

    <div class="kop-surat">
        <h2>Peternakan Kambing Mas Hari</h2>
        <p class="mb-0">Jl. Pinus, Desa Gunung Melati, Kalimantan Selatan</p>
        <p class="mb-0">Telp: 0812-5081-5730 | Email: hari_farm@gmail.com</p>
    </div>


    <div class="laporan-header mt-4">
        <h4 class="fw-bold mb-0">LAPORAN KAMBING BERKUALITAS</h4>
        <div class="no-print">
            <?php if ($boleh_tampil): ?>
                <form method="post" style="display:inline">
                    <button name="simpan" class="btn btn-success btn-sm">💾 Simpan Riwayat</button>
                </form>
                <button onclick="window.print()" class="btn btn-primary btn-sm">🖨 Cetak</button>
            <?php endif; ?>
            <a href="riwayat_laporan.php" class="btn btn-outline-dark btn-sm">📜 Riwayat</a>
        </div>
    </div>

    <?php if ($pesan_validasi): ?>
        <div class="alert alert-danger no-print"><?= htmlspecialchars($pesan_validasi) ?></div>
    <?php endif; ?>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe_pesan ?> no-print"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <?php if ($info_filter && !$is_exact_match): ?>
        <div class="alert alert-warning no-print">
            <i class="bi bi-info-circle-fill"></i> <?= htmlspecialchars($info_filter) ?>
        </div>
    <?php endif; ?>

    <?php if ($boleh_tampil): ?>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama Kambing</th>
                <th>Skor</th>
                <th>Peringkat</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($hasil as $i => $h): ?>
            <tr class="<?= $i === 0 ? 'best-row' : '' ?>">
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($h['kode']) ?></td>
                <td style="text-align:left"><?= htmlspecialchars($h['nama']) ?></td>
                <td><?= fmt_score($h['skor']) ?></td>
                <td><?= $i + 1 ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="alert alert-success mt-4 shadow-sm border-0" style="background: #e8f5e9; color: #1b5e20;">
        <i class="fas fa-award me-2"></i>
        Berdasarkan hasil perhitungan SMART, kambing yang paling berkualitas adalah 
        <strong><?= htmlspecialchars($hasil[0]['nama']) ?></strong> 
        dengan nilai <strong><?= fmt_score($hasil[0]['skor']) ?></strong>.
    </div>

    <div class="ttd-area">
        <div class="ttd-box">
            <p>Pelaihari, <?= htmlspecialchars($tanggal_cetak) ?></p>
            <p><strong>Penanggung Jawab</strong></p>
            <div class="ttd-space"></div>
            <p class="mb-0"><strong><?= htmlspecialchars($admin_penanggung_jawab) ?></strong></p>
        </div>
    </div>
    <?php endif; ?>

</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

</body>
</html>