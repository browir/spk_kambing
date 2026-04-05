<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';


$user_id = $_SESSION['user']['id'];


$stmt = $pdo->prepare("SELECT COUNT(*) FROM kambing WHERE user_id = ?");
$stmt->execute([$user_id]);
$jml_kambing = $stmt->fetchColumn();

$jml_kriteria = $pdo->query("SELECT COUNT(*) FROM kriteria")->fetchColumn();
$total_bobot  = $pdo->query("SELECT SUM(bobot) FROM kriteria")->fetchColumn() ?: 0;
$jml_user     = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();


$kriteria = $pdo->query("
    SELECT id, nama, bobot
    FROM kriteria
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);


$chart_labels = [];
$chart_values = [];
foreach ($kriteria as $kr) {
    $chart_labels[] = $kr['nama'];
    $chart_values[] = (float)$kr['bobot'];
}


$stmtLatest = $pdo->prepare("
    SELECT *
    FROM kambing
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$stmtLatest->execute([$user_id]);
$latest = $stmtLatest->fetchAll(PDO::FETCH_ASSOC);


$sub_rows_all = $pdo->query("
    SELECT id, kriteria_id, nama
    FROM sub_kriteria
")->fetchAll(PDO::FETCH_ASSOC);

$subMap = [];
foreach ($sub_rows_all as $sr) {
    $subMap[$sr['kriteria_id']][(int)$sr['id']] = $sr['nama'];
}


$penMap = [];
$kambingIds = array_column($latest, 'id');

if (!empty($kambingIds)) {
    $placeholders = implode(',', array_fill(0, count($kambingIds), '?'));
    $stmtPenAll = $pdo->prepare("
        SELECT kambing_id, kriteria_id, sub_kriteria_id
        FROM penilaian
        WHERE kambing_id IN ($placeholders)
    ");
    $stmtPenAll->execute($kambingIds);

    foreach ($stmtPenAll->fetchAll(PDO::FETCH_ASSOC) as $pr) {
        $penMap[$pr['kambing_id']][$pr['kriteria_id']] =
            (int)$pr['sub_kriteria_id'];
    }
}


function display_penilaian($kambing_id, $kriteria_id, $penMap, $subMap, $kriteria_name = '')
{
    if (!isset($penMap[$kambing_id][$kriteria_id])) {
        return '-';
    }

    $subId = $penMap[$kambing_id][$kriteria_id];
    return htmlspecialchars($subMap[$kriteria_id][$subId] ?? '-');
}

function safe_display($row, $key, $default = '-') {
    if (is_array($row) && array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
        return $row[$key];
    }
    return $default;
}
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__.'/../inc/header.php'; ?>
    <meta charset="utf-8">
    <title>Dasbor Kambing</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
    .content {
        margin-left: 260px;
        padding: 20px;
        transition: margin-left 0.3s ease;
    }
    .sidebar.collapsed ~ .content {
        margin-left: 70px;
    }
    .card {
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .card-icon { font-size: 2.2rem; }
    .table thead th { text-align: center; vertical-align: middle; }
    .table tbody td { vertical-align: middle; }
    .chart-container {
        position: relative;
        height: 300px;
        width: 100%;
    }
    </style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
    <div class="container-fluid">
        <h3 class="mb-3"><i class="fas fa-database"></i> Sistem Pendukung Keputusan Pemilihan Kambing Berkualitas Menggunakan Metode SMART </h3> 

        <div class="mb-4">
            <p class="text-muted mb-0">Selamat datang, <strong><?= htmlspecialchars($_SESSION['user']['username']) ?></strong></p>
        </div>

        <div class="card p-4 mb-4 shadow-sm border-0 bg-light">
            <p class="mb-0 leading-relaxed" style="font-size: 1.15rem; line-height: 1.8; color: #000; font-weight: 400;">
                Kambing merupakan salah satu hewan ternak yang memiliki nilai ekonomi tinggi, baik sebagai penghasil daging, susu, maupun kulit. 
                Pemilihan kambing yang berkualitas merupakan langkah krusial bagi peternak untuk memastikan produktivitas dan keuntungan yang optimal. 
                Sistem ini dirancang untuk membantu dalam proses pengambilan keputusan pemilihan kambing berkualitas berdasarkan kriteria-kriteria yang telah ditentukan menggunakan metode SMART (Simple Multi-Attribute Rating Technique).
            </p>
        </div>

        <div class="card p-4 mb-4">

            <div class="row g-3 mt-3">
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 text-center p-3">
                        <div class="card-icon text-primary mb-2">🐐</div>
                        <h6 class="card-title">Jumlah Kambing</h6>
                        <p class="display-6 text-primary mb-0"><?= $jml_kambing ?></p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 text-center p-3">
                        <div class="card-icon text-success mb-2">⚙️</div>
                        <h6 class="card-title">Jumlah Kriteria</h6>
                        <p class="display-6 text-success mb-0"><?= $jml_kriteria ?></p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 text-center p-3">
                        <div class="card-icon text-warning mb-2">📏</div>
                        <h6 class="card-title">Total Bobot Kriteria</h6>
                        <p class="display-6 text-warning mb-0"><?= number_format((float)$total_bobot, 2) ?> / 1.00</p>
                    </div>
                </div>
                <div class="col-md-3">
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
                    <div class="card-header bg-secondary text-white">🆕 5 Kambing Terbaru</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle text-center mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama</th>
                                        <?php foreach ($kriteria as $kr): ?>
                                            <th><?= htmlspecialchars($kr['nama']) ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($latest) > 0): ?>
                                        <?php foreach($latest as $i => $k): ?>
                                        <tr>
                                            <td><?= $i+1 ?></td>
                                            <td><?= htmlspecialchars(safe_display($k, 'nama', '-')) ?></td>
                                            <?php foreach ($kriteria as $kr): ?>
                                                <td><?= display_penilaian($k['id'], $kr['id'], $penMap, $subMap) ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="<?= 2 + count($kriteria) ?>" class="text-muted">
                                                Belum ada data kambing.
                                            </td>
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


<script>
const ctx = document.getElementById('chartKriteria');
if (window.myDashboardChart) window.myDashboardChart.destroy();

const chartColors = [
    'rgba(59,130,246,0.8)',
    'rgba(16,185,129,0.8)',
    'rgba(245,158,11,0.8)',
    'rgba(239,68,68,0.8)',
    'rgba(139,92,246,0.8)',
    'rgba(249,115,22,0.8)',
    'rgba(20,184,166,0.8)'
];
const chartBorderColors = chartColors.map(c => c.replace('0.8','1'));

window.myDashboardChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
            label: 'Bobot Kriteria',
            data: <?= json_encode($chart_values) ?>,
            backgroundColor: chartColors,
            borderColor: chartBorderColors,
            borderWidth: 1,
            borderRadius: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, max: 1.0 },
            x: { grid: { display: false } }
        },
        plugins: { legend: { display: false } }
    }
});
</script>

</body>
</html>
