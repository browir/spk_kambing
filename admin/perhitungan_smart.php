<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';


$data = require __DIR__ . '/../inc/smart.php';

$kriteria          = $data['kriteria'] ?? [];
$bobot_normal      = $data['bobot_normal'] ?? [];
$matriks_keputusan = $data['matriks_keputusan'] ?? [];
$matriks_utilitas  = $data['matriks_utilitas'] ?? [];
$hasil             = $data['hasil'] ?? [];

$total_bobot = array_sum(array_map(fn($k) => (float)$k['bobot'], $kriteria));
$bobot_asli  = [];
foreach ($kriteria as $k) {
    $bobot_asli[$k['id']] = (float)$k['bobot'];
}

$is_valid = round($total_bobot, 2) === 1.00;
?>

<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Perhitungan SMART</title>
<?php include __DIR__.'/../inc/header.php'; ?>
<style>
.content {
    margin-left: 260px;
    padding: 20px;
    transition: margin-left .3s ease;
}
.sidebar.collapsed ~ .content { margin-left: 70px; }
@media (max-width:768px){ .content{margin-left:0;} }

.card {
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(0,0,0,.1);
}
.table th, .table td {
    text-align: center;
    vertical-align: middle;
}
</style>
</head>

<body>
<?php include __DIR__.'/../inc/navbar.php'; ?>

<div class="content container-fluid">

    <h3 class="fw-bold mb-4">📐 Proses Perhitungan SMART</h3>

    <?php if (!$is_valid): ?>
        
        <div class="row justify-content-center">
            <div class="col-lg-8">

                <div class="card border-danger mb-4">
                    <div class="card-body text-center py-4">

                        <div class="mb-3">
                            <i class="fas fa-exclamation-triangle text-danger fa-3x"></i>
                        </div>

                        <h4 class="fw-bold text-danger mb-2">
                            Perhitungan Tidak Dapat Dilanjutkan
                        </h4>

                        <p class="text-muted mb-3">
                            Total bobot seluruh kriteria <strong>WAJIB sama dengan 1.00</strong>
                            sesuai ketentuan metode SMART.
                        </p>

                        <div class="mb-3">
                            <span class="badge bg-danger fs-6 px-4 py-2">
                                Total Bobot Saat Ini: <?= number_format($total_bobot, 2) ?>
                            </span>
                        </div>

                        <div class="alert alert-warning d-inline-block px-4 py-2 mb-4">
                            Silakan sesuaikan bobot kriteria agar totalnya tepat <strong>1.00</strong>
                        </div>

                        <div>
                            <a href="kriteria.php" class="btn btn-danger btn-lg px-4">
                                <i class="fas fa-sliders-h me-2"></i> Perbaiki Bobot Kriteria
                            </a>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    <?php else: ?>

        

        
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <strong>Data Kriteria & Normalisasi Bobot</strong>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Kriteria</th>
                            <th>Bobot Asli</th>
                            <th>Tipe</th>
                            <th>Bobot Relatif (Wj)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kriteria as $k): ?>
                        <tr>
                            <td class="text-start fw-bold"><?= htmlspecialchars($k['nama']) ?></td>
                            <td><?= number_format($bobot_asli[$k['id']], 2) ?></td>
                            <td>
                                <span class="badge <?= strtolower($k['tipe']) === 'benefit' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= ucfirst($k['tipe']) ?>
                                </span>
                            </td>
                            <td class="fw-bold"><?= number_format($bobot_normal[$k['id']], 3) ?></td>
                        </tr>
                        <?php endforeach ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="text-end">Total Bobot</td>
                            <td><?= number_format($total_bobot, 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        
        <div class="card mb-4">
            <div class="card-header bg-secondary text-white">
                <strong>Matriks Keputusan</strong>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Kambing</th>
                            <?php foreach ($kriteria as $k): ?>
                                <th><?= htmlspecialchars($k['nama']) ?></th>
                            <?php endforeach ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matriks_keputusan as $row): ?>
                        <tr>
                            <td class="text-start fw-bold"><?= htmlspecialchars($row['Kambing']) ?></td>
                            <?php foreach ($kriteria as $k): ?>
                                <td><?= $row[$k['nama']] ?? 0 ?></td>
                            <?php endforeach ?>
                        </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>

       
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <strong>Nilai Utilitas</strong>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Kambing</th>
                            <?php foreach ($kriteria as $k): ?>
                                <th><?= htmlspecialchars($k['nama']) ?></th>
                            <?php endforeach ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matriks_utilitas as $row): ?>
                        <tr>
                            <td class="text-start fw-bold"><?= htmlspecialchars($row['Kambing']) ?></td>
                            <?php foreach ($kriteria as $k): ?>
                                <td><?= number_format($row[$k['nama']] ?? 0, 3) ?></td>
                            <?php endforeach ?>
                        </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>

        
        <div class="card mb-5">
            <div class="card-header bg-warning fw-bold">
                Nilai Akhir & Peringkat
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Peringkat</th>
                            <th>Kode</th>
                            <th class="text-start">Nama Kambing</th>
                            <th>Total Skor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil as $h): ?>
                        <tr class="<?= $h['peringkat'] == 1 ? 'table-success' : '' ?>">
                            <td><?= $h['peringkat'] ?></td>
                            <td><?= htmlspecialchars($h['kode']) ?></td>
                            <td class="text-start fw-bold"><?= htmlspecialchars($h['nama']) ?></td>
                            <td class="fw-bold"><?= number_format($h['skor'], 3) ?></td>
                        </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php include __DIR__ . '/../inc/footer.php'; ?>
        </div>

    <?php endif; ?>

</div>
</body>
</html>
