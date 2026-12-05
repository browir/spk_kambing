<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/functions.php';

/* ---------- Hapus induk (POST + modal konfirmasi) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $id = (int)($_POST['id'] ?? 0);
    $st = $pdo->prepare("SELECT nama FROM alternatif WHERE alternatif_id = ?");
    $st->execute([$id]);
    $nama = $st->fetchColumn();
    if ($nama !== false) {
        // penilaian ikut terhapus (ON DELETE CASCADE)
        $pdo->prepare("DELETE FROM alternatif WHERE alternatif_id = ?")->execute([$id]);
        set_flash('success', "Data induk {$nama} berhasil dihapus.");
    } else {
        set_flash('danger', 'Data induk tidak ditemukan.');
    }
    redirect('induk.php');
}

$kriteria = ambil_kriteria($pdo);
$kode     = kode_kriteria($kriteria);
$subMap   = ambil_sub_kriteria($pdo);

$search = trim($_GET['search'] ?? '');
$sql = "SELECT a.alternatif_id, a.nama, a.jumlah_telur, u.username AS pemilik
        FROM alternatif a
        LEFT JOIN users u ON u.user_id = a.user_id";
$params = [];
if ($search !== '') {
    $sql .= " WHERE a.nama LIKE ? OR u.username LIKE ?";
    $params = ["%$search%", "%$search%"];
}
$sql .= " ORDER BY a.alternatif_id ASC";
$st = $pdo->prepare($sql);
$st->execute($params);
$induk = $st->fetchAll(PDO::FETCH_ASSOC);

$penMap = ambil_penilaian($pdo, array_column($induk, 'alternatif_id'));

$title = 'Data Induk Ikan';
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <style>
        .content { min-height: 100vh; display: flex; flex-direction: column; }
        .table thead th { font-size: .875rem; background-color: #343a40; color: #fff; }
        .table tbody td { font-size: .875rem; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div id="toast-container"></div>

<div class="content">
    <div class="container-fluid flex-grow-1">
        <h3 class="fw-bold mb-4"><i class="fas fa-fish me-2"></i> Manajemen Data Induk Ikan</h3>

        <div class="card p-4">
            <form method="get" class="d-flex gap-2 mb-4 align-items-center bg-light p-3 rounded shadow-sm flex-wrap">
                <div class="input-group input-group-sm" style="max-width:300px;">
                    <input type="search" name="search" placeholder="Cari alternatif / pembudidaya..." class="form-control" value="<?= e($search) ?>">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                </div>
                <a href="induk.php" class="btn btn-secondary btn-sm"><i class="fas fa-sync"></i> Reset</a>
                <a href="induk_add.php" class="btn btn-success btn-sm ms-auto"><i class="fas fa-plus"></i> Tambah Induk</a>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle text-center">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Alternatif</th>
                            <?php foreach ($kriteria as $kr): ?>
                                <th><?= e($kode[$kr['kriteria_id']]) ?><br><small><?= e($kr['nama']) ?></small></th>
                            <?php endforeach; ?>
                            <th>Jumlah Telur<br><small>(pembanding)</small></th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($induk as $i => $a):
                            $aid = (int)$a['alternatif_id']; ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td class="fw-bold"><?= e(kode_alternatif($a['nama'], $a['alternatif_id'])) ?></td>
                                <td class="text-start"><?= e($a['nama']) ?></td>
                                <?php foreach ($kriteria as $kr):
                                    $v = $penMap[$aid][$kr['kriteria_id']] ?? null;
                                    $warn = $v !== null ? peringatan_ideal($kr, $v) : null; ?>
                                    <td class="<?= $v === null ? 'text-danger' : ($warn ? 'text-warning fw-bold' : '') ?>" <?= $warn ? 'title="' . e($warn) . '"' : '' ?>>
                                        <?= e(label_nilai($kr, $v, $subMap)) ?>
                                    </td>
                                <?php endforeach; ?>
                                <td><?= $a['jumlah_telur'] !== null ? format_angka($a['jumlah_telur']) : '-' ?></td>
                                <td class="text-nowrap">
                                    <a href="induk_edit.php?id=<?= $aid ?>" class="btn btn-warning btn-sm" title="Ubah"><i class="fas fa-edit"></i></a>
                                    <button type="button" class="btn btn-danger btn-sm btn-hapus" title="Hapus"
                                            data-action="induk.php" data-id="<?= $aid ?>"
                                            data-pesan="Hapus data induk <?= e($a['nama']) ?> beserta seluruh nilai penilaiannya?">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$induk): ?>
                            <tr><td colspan="<?= 5 + count($kriteria) ?>" class="text-muted">Data tidak ditemukan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <small class="text-muted">
                Tanda <span class="text-danger">-</span> merah: nilai belum diisi. Angka <span class="text-warning fw-bold">kuning</span>: di luar kisaran ideal.
            </small>
        </div>
    </div>

    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
</body>
</html>
