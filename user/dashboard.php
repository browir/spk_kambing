<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('user');
require_once __DIR__ . '/../inc/functions.php';

$uid      = current_user_id();
$kriteria = ambil_kriteria($pdo);
$subMap   = ambil_sub_kriteria($pdo);

$st = $pdo->prepare("SELECT alternatif_id, nama FROM alternatif WHERE user_id = ? ORDER BY alternatif_id ASC");
$st->execute([$uid]);
$induk  = $st->fetchAll(PDO::FETCH_ASSOC);
$penMap = ambil_penilaian($pdo, array_column($induk, 'alternatif_id'));

$belum = 0;
foreach ($induk as $a) {
    if (count($penMap[$a['alternatif_id']] ?? []) < count($kriteria)) $belum++;
}

$title = 'Halaman Utama Pembudidaya';
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <style>
    .card { overflow: hidden; }
    .card-icon { font-size: 2.2rem; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
    <div class="container-fluid">
        <h3 class="mb-3"><i class="fas fa-fish"></i> Aplikasi Penentuan Induk Ikan Gabus dengan Metode Simple Additive Weighting (SAW)</h3>

        <div class="card p-4 mb-4 shadow-sm border-0 bg-light">
            <h5 class="mb-2">Selamat datang, <strong><?= e($_SESSION['user']['username']) ?></strong> 👋</h5>
            <p class="mb-0" style="line-height:1.8;">
                Di aplikasi ini Anda dapat mengisi dan memperbarui nilai kriteria (berat, panjang, umur, TKG, dan kondisi kesehatan)
                untuk induk ikan gabus yang telah didaftarkan admin atas nama Anda, lalu melihat laporan peringkatnya.
            </p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4 col-6">
                <div class="card shadow-sm border-0 text-center p-3">
                    <div class="card-icon text-primary mb-2">🐟</div>
                    <h6 class="card-title">Jumlah Induk Ikan Anda</h6>
                    <p class="display-6 text-primary mb-0"><?= count($induk) ?></p>
                </div>
            </div>
            <div class="col-md-4 col-6">
                <div class="card shadow-sm border-0 text-center p-3">
                    <div class="card-icon text-danger mb-2">📝</div>
                    <h6 class="card-title">Nilai Belum Lengkap</h6>
                    <p class="display-6 <?= $belum ? 'text-danger' : 'text-success' ?> mb-0"><?= $belum ?></p>
                </div>
            </div>
        </div>

        <div class="card p-3 mb-4">
            <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <span>🐟 Daftar Induk Ikan Anda</span>
                <a href="induk.php" class="btn btn-light btn-sm">Kelola Nilai</a>
            </div>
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
                            <?php foreach ($induk as $i => $a): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td class="fw-bold"><?= e(kode_alternatif($a['nama'], $a['alternatif_id'])) ?></td>
                                <td class="text-start"><?= e($a['nama']) ?></td>
                                <?php foreach ($kriteria as $kr): $v = $penMap[$a['alternatif_id']][$kr['kriteria_id']] ?? null; ?>
                                    <td class="<?= $v === null ? 'text-danger' : '' ?>"><?= e(label_nilai($kr, $v, $subMap)) ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$induk): ?>
                            <tr><td colspan="<?= 3 + count($kriteria) ?>" class="text-muted">Belum ada induk ikan yang didaftarkan admin atas nama Anda.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
</body>
</html>
