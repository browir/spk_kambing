<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/functions.php';

$jml_induk    = (int)$pdo->query("SELECT COUNT(*) FROM alternatif")->fetchColumn();
$jml_kriteria = (int)$pdo->query("SELECT COUNT(*) FROM kriteria")->fetchColumn();
$jml_user     = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$kriteria    = ambil_kriteria($pdo);
$kode        = kode_kriteria($kriteria);
$subMap      = ambil_sub_kriteria($pdo);
$total_bobot = array_sum(array_column($kriteria, 'bobot'));

$chart_labels = [];
$chart_values = [];
foreach ($kriteria as $kr) {
    $chart_labels[] = $kode[$kr['kriteria_id']] . ' ' . $kr['nama'];
    $chart_values[] = $kr['bobot'];
}

$latest = $pdo->query("
    SELECT a.alternatif_id, a.nama, u.username AS pemilik
    FROM alternatif a
    LEFT JOIN users u ON u.user_id = a.user_id
    ORDER BY a.alternatif_id DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
$penMap = ambil_penilaian($pdo, array_column($latest, 'alternatif_id'));

$title = 'Halaman Utama Admin';
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
    .card { overflow: hidden; }
    .card-icon { font-size: 2.2rem; }
    .chart-container { position: relative; height: 300px; width: 100%; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
    <div class="container-fluid">
        <h3 class="mb-3"><i class="fas fa-fish"></i> Aplikasi Penentuan Induk Ikan Gabus dengan Metode Simple Additive Weighting (SAW)</h3>

        <div class="mb-4">
            <p class="text-muted mb-0">Selamat datang, <strong><?= e($_SESSION['user']['username']) ?></strong></p>
        </div>

        <div class="card p-4 mb-4 shadow-sm border-0 bg-light">
            <p class="mb-0" style="font-size: 1.1rem; line-height: 1.8; color: #000;">
                Ikan gabus (<em>Channa striata</em>) merupakan ikan air tawar bernilai ekonomi tinggi yang banyak dibudidayakan di Kalimantan Selatan.
                Keberhasilan pembenihan sangat ditentukan oleh kualitas induk yang dipilih.
                Aplikasi ini membantu Balai Perikanan Budidaya Air Tawar (BPBAT) Mandiangin menentukan induk ikan gabus terbaik
                berdasarkan kriteria berat, panjang, umur, tingkat kematangan gonad (TKG), dan kondisi kesehatan
                menggunakan metode Simple Additive Weighting (SAW).
            </p>
        </div>

        <div class="card p-4 mb-4">
            <div class="row g-3">
                <div class="col-md-3 col-6">
                    <div class="card shadow-sm border-0 text-center p-3">
                        <div class="card-icon text-primary mb-2">🐟</div>
                        <h6 class="card-title">Jumlah Induk Ikan</h6>
                        <p class="display-6 text-primary mb-0"><?= $jml_induk ?></p>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card shadow-sm border-0 text-center p-3">
                        <div class="card-icon text-success mb-2">⚙️</div>
                        <h6 class="card-title">Jumlah Kriteria</h6>
                        <p class="display-6 text-success mb-0"><?= $jml_kriteria ?></p>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card shadow-sm border-0 text-center p-3">
                        <div class="card-icon text-warning mb-2">📏</div>
                        <h6 class="card-title">Total Bobot Kriteria</h6>
                        <p class="display-6 mb-0 <?= abs($total_bobot - 1) < 0.0001 ? 'text-warning' : 'text-danger' ?>"><?= number_format($total_bobot, 2) ?> / 1.00</p>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card shadow-sm border-0 text-center p-3">
                        <div class="card-icon text-danger mb-2">🧑‍💻</div>
                        <h6 class="card-title">Jumlah Pengguna</h6>
                        <p class="display-6 text-danger mb-0"><?= $jml_user ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 mb-4">
                <div class="card p-3">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-chart-bar me-2"></i> Bobot Per Kriteria
                    </div>
                    <div class="card-body chart-container">
                        <canvas id="chartKriteria"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card p-3">
                    <div class="card-header bg-secondary text-white">🆕 5 Induk Ikan Terbaru</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle text-center mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>No</th>
                                        <th>Kode</th>
                                        <th>Alternatif</th>
                                        <?php foreach ($kriteria as $kr): ?>
                                            <th><?= e($kr['nama']) ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($latest as $i => $a): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td class="fw-bold"><?= e(kode_alternatif($a['nama'], $a['alternatif_id'])) ?></td>
                                        <td class="text-start"><?= e($a['nama']) ?></td>
                                        <?php foreach ($kriteria as $kr): ?>
                                            <td><?= e(label_nilai($kr, $penMap[$a['alternatif_id']][$kr['kriteria_id']] ?? null, $subMap)) ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (!$latest): ?>
                                    <tr>
                                        <td colspan="<?= 3 + count($kriteria) ?>" class="text-muted">Belum ada data induk ikan.</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
<script>
const ctx = document.getElementById('chartKriteria');
const chartColors = [
    'rgba(59,130,246,0.8)', 'rgba(16,185,129,0.8)', 'rgba(245,158,11,0.8)',
    'rgba(239,68,68,0.8)',  'rgba(139,92,246,0.8)', 'rgba(249,115,22,0.8)',
    'rgba(20,184,166,0.8)'
];
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($chart_labels, JSON_UNESCAPED_UNICODE) ?>,
        datasets: [{
            label: 'Bobot Kriteria',
            data: <?= json_encode($chart_values) ?>,
            backgroundColor: chartColors,
            borderColor: chartColors.map(c => c.replace('0.8', '1')),
            borderWidth: 1,
            borderRadius: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: { y: { beginAtZero: true, max: 1.0 }, x: { grid: { display: false } } },
        plugins: { legend: { display: false } }
    }
});
</script>
</body>
</html>
