<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/functions.php';

$kriteria_id = (int)($_GET['kriteria_id'] ?? 0);
$stmt = $pdo->prepare("SELECT kriteria_id, nama FROM kriteria WHERE kriteria_id = ?");
$stmt->execute([$kriteria_id]);
$kriteria = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$kriteria) {
    redirect('kriteria.php');
}
$kode = kode_kriteria(ambil_kriteria($pdo))[$kriteria_id] ?? '';
$self = 'sub_kriteria.php?kriteria_id=' . $kriteria_id;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $nama_sub = trim($_POST['nama_sub'] ?? '');
        $nilai    = (float)str_replace(',', '.', $_POST['nilai'] ?? '0');

        if ($nama_sub === '') {
            $error = 'Nama sub kriteria wajib diisi.';
        } elseif ($nilai <= 0) {
            $error = 'Nilai harus lebih besar dari 0.';
        } else {
            $cek = $pdo->prepare("SELECT COUNT(*) FROM sub_kriteria
                                  WHERE kriteria_id = ? AND (LOWER(nama) = LOWER(?) OR ABS(nilai - ?) < 0.0001)");
            $cek->execute([$kriteria_id, $nama_sub, $nilai]);
            if ($cek->fetchColumn() > 0) {
                $error = 'Nama atau nilai sub kriteria sudah digunakan pada kriteria ini.';
            } else {
                $pdo->prepare("INSERT INTO sub_kriteria (kriteria_id, nama, nilai) VALUES (?, ?, ?)")
                    ->execute([$kriteria_id, $nama_sub, $nilai]);
                set_flash('success', 'Sub kriteria berhasil ditambahkan.');
                redirect($self);
            }
        }
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("SELECT nilai FROM sub_kriteria WHERE id_sub_kriteria = ? AND kriteria_id = ?");
        $st->execute([$id, $kriteria_id]);
        $nilai = $st->fetchColumn();
        if ($nilai !== false) {
            $pakai = $pdo->prepare("SELECT COUNT(*) FROM penilaian WHERE kriteria_id = ? AND ABS(nilai - ?) < 0.0001");
            $pakai->execute([$kriteria_id, $nilai]);
            $jml = (int)$pakai->fetchColumn();
            $pdo->prepare("DELETE FROM sub_kriteria WHERE id_sub_kriteria = ? AND kriteria_id = ?")->execute([$id, $kriteria_id]);
            if ($jml > 0) {
                set_flash('warning', "Sub kriteria dihapus. {$jml} penilaian induk masih memakai nilai ini; perbarui nilainya di Data Induk Ikan.");
            } else {
                set_flash('success', 'Sub kriteria berhasil dihapus.');
            }
        }
        redirect($self);
    }
}

$stmt = $pdo->prepare("SELECT id_sub_kriteria, nama, nilai FROM sub_kriteria WHERE kriteria_id = ? ORDER BY nilai ASC, id_sub_kriteria ASC");
$stmt->execute([$kriteria_id]);
$subs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$title = 'Sub Kriteria ' . $kriteria['nama'];
?>
<!doctype html>
<html lang="id">
<head>
<?php include __DIR__ . '/../inc/header.php'; ?>
<style>
.small-muted { color: #6c757d; font-size: .95rem; }
</style>
</head>
<body>
<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h4 class="mb-0">Sub Kriteria untuk: <?= e($kode) ?> - <?= e($kriteria['nama']) ?></h4>
            <a href="kriteria.php" class="btn btn-secondary btn-sm">⟵ Kembali</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (!$subs): ?>
            <div class="alert alert-info">
                Kriteria ini belum punya sub kriteria, sehingga diinput sebagai <strong>nilai aktual</strong> (angka).
                Tambahkan sub kriteria bila kriteria ini ingin diinput lewat pilihan.
            </div>
        <?php endif; ?>

        <div class="row gy-3">
            <div class="col-md-5">
                <div class="card p-3">
                    <h5>Tambah Sub Kriteria</h5>
                    <form method="post">
                        <input type="hidden" name="aksi" value="tambah">
                        <div class="mb-3">
                            <label class="form-label">Nama Sub <span class="text-danger">*</span></label>
                            <input type="text" name="nama_sub" class="form-control" required maxlength="100" value="<?= e($_POST['nama_sub'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nilai <span class="text-danger">*</span></label>
                            <input type="number" name="nilai" step="0.01" min="0.01" class="form-control" placeholder="Contoh: 1" required value="<?= e($_POST['nilai'] ?? '') ?>">
                            <div class="small-muted mt-1">Nama dan nilai tidak boleh sama dengan sub lain pada kriteria ini.</div>
                        </div>
                        <button class="btn btn-primary">Tambah Sub Kriteria</button>
                    </form>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card p-3">
                    <h5>Daftar Sub Kriteria (<?= count($subs) ?>)</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-light">
                                <tr class="text-center">
                                    <th style="width:60px">No</th>
                                    <th>Nama Sub</th>
                                    <th style="width:120px">Nilai</th>
                                    <th style="width:160px">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subs as $i => $s): ?>
                                    <tr>
                                        <td class="text-center"><?= $i + 1 ?></td>
                                        <td><?= e($s['nama']) ?></td>
                                        <td class="text-center"><?= format_angka($s['nilai']) ?></td>
                                        <td class="text-center text-nowrap">
                                            <a href="sub_kriteria_edit.php?id=<?= (int)$s['id_sub_kriteria'] ?>&kriteria_id=<?= $kriteria_id ?>" class="btn btn-sm btn-success">Ubah</a>
                                            <button type="button" class="btn btn-sm btn-danger btn-hapus"
                                                    data-action="<?= e($self) ?>"
                                                    data-id="<?= (int)$s['id_sub_kriteria'] ?>"
                                                    data-nama="<?= e($s['nama']) ?>">Hapus</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$subs): ?>
                                    <tr><td colspan="4" class="text-center text-muted">Belum ada sub kriteria.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
</body>
</html>
