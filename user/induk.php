<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('user');
require_once __DIR__ . '/../inc/functions.php';

$uid = current_user_id();

/* ---------- Hapus nilai kriteria (induk tetap ada; hanya admin yang bisa menghapus induk) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $id = (int)($_POST['id'] ?? 0);
    $st = $pdo->prepare("SELECT nama FROM alternatif WHERE alternatif_id = ? AND user_id = ?");
    $st->execute([$id, $uid]);
    $nama = $st->fetchColumn();
    if ($nama !== false) {
        $pdo->prepare("DELETE FROM penilaian WHERE alternatif_id = ?")->execute([$id]);
        set_flash('success', "Nilai kriteria induk {$nama} berhasil dihapus.");
    } else {
        set_flash('danger', 'Data induk tidak ditemukan.');
    }
    redirect('induk.php');
}

$kriteria = ambil_kriteria($pdo);
$kode     = kode_kriteria($kriteria);
$subMap   = ambil_sub_kriteria($pdo);

$st = $pdo->prepare("SELECT alternatif_id, nama FROM alternatif WHERE user_id = ? ORDER BY alternatif_id ASC");
$st->execute([$uid]);
$induk  = $st->fetchAll(PDO::FETCH_ASSOC);
$penMap = ambil_penilaian($pdo, array_column($induk, 'alternatif_id'));

$title = 'Penilaian Induk Ikan';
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
        <h3 class="fw-bold mb-2"><i class="fas fa-fish me-2"></i> Penilaian Induk Ikan</h3>
        <p class="text-muted">Induk ikan didaftarkan oleh admin. Anda dapat menginput, mengubah, atau menghapus nilai kriterianya.</p>

        <div class="card p-4">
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
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($induk as $i => $a):
                            $aid = (int)$a['alternatif_id'];
                            $jml = count($penMap[$aid] ?? []); ?>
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
                                <td>
                                    <?php if ($jml >= count($kriteria)): ?>
                                        <span class="badge bg-success">Lengkap</span>
                                    <?php elseif ($jml === 0): ?>
                                        <span class="badge bg-danger">Belum dinilai</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Belum lengkap</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <a href="induk_nilai.php?id=<?= $aid ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-<?= $jml ? 'edit' : 'plus' ?>"></i> <?= $jml ? 'Ubah' : 'Input' ?> Nilai
                                    </a>
                                    <?php if ($jml): ?>
                                    <button type="button" class="btn btn-danger btn-sm btn-hapus"
                                            data-action="induk.php" data-id="<?= $aid ?>"
                                            data-pesan="Hapus semua nilai kriteria induk <?= e($a['nama']) ?>? Data induk tetap ada.">
                                        <i class="fas fa-eraser"></i> Hapus Nilai
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$induk): ?>
                            <tr><td colspan="<?= 5 + count($kriteria) ?>" class="text-muted">Belum ada induk ikan yang didaftarkan admin atas nama Anda.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
</body>
</html>
