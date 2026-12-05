<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/functions.php';

$id          = (int)($_GET['id'] ?? 0);
$kriteria_id = (int)($_GET['kriteria_id'] ?? 0);

$stmt = $pdo->prepare("SELECT id_sub_kriteria, kriteria_id, nama, nilai FROM sub_kriteria WHERE id_sub_kriteria = ? AND kriteria_id = ?");
$stmt->execute([$id, $kriteria_id]);
$sub = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$sub) {
    redirect('kriteria.php');
}
$kembali = 'sub_kriteria.php?kriteria_id=' . $kriteria_id;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $nilai = (float)str_replace(',', '.', $_POST['nilai'] ?? '0');

    if ($nama === '') {
        $error = 'Nama sub kriteria wajib diisi.';
    } elseif ($nilai <= 0) {
        $error = 'Nilai harus lebih besar dari 0.';
    } else {
        $cek = $pdo->prepare("SELECT COUNT(*) FROM sub_kriteria
                              WHERE kriteria_id = ? AND id_sub_kriteria != ?
                              AND (LOWER(nama) = LOWER(?) OR ABS(nilai - ?) < 0.0001)");
        $cek->execute([$kriteria_id, $id, $nama, $nilai]);
        if ($cek->fetchColumn() > 0) {
            $error = 'Nama atau nilai sub kriteria sudah digunakan pada kriteria ini.';
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE sub_kriteria SET nama = ?, nilai = ? WHERE id_sub_kriteria = ? AND kriteria_id = ?")
                ->execute([$nama, $nilai, $id, $kriteria_id]);
            // penilaian menyimpan nilai sub kriteria; ikut perbarui agar tetap konsisten
            $pdo->prepare("UPDATE penilaian SET nilai = ? WHERE kriteria_id = ? AND ABS(nilai - ?) < 0.0001")
                ->execute([$nilai, $kriteria_id, (float)$sub['nilai']]);
            $pdo->commit();
            set_flash('success', 'Sub kriteria berhasil diperbarui.');
            redirect($kembali);
        }
    }
    $sub['nama']  = $nama;
    $sub['nilai'] = $nilai;
}

$stmt = $pdo->prepare("SELECT kriteria_id, nama FROM kriteria WHERE kriteria_id = ?");
$stmt->execute([$kriteria_id]);
$kriteria = $stmt->fetch(PDO::FETCH_ASSOC);

$title = 'Ubah Sub Kriteria';
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
    <div class="container-fluid">
        <div class="card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h4 class="mb-0">Ubah Sub Kriteria</h4>
                    <div class="small text-muted">Kriteria: <?= e($kriteria['nama'] ?? '-') ?></div>
                </div>
                <a href="<?= e($kembali) ?>" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Nama Sub Kriteria</label>
                    <input type="text" name="nama" class="form-control" required maxlength="100" value="<?= e($sub['nama']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nilai</label>
                    <input type="number" name="nilai" step="0.01" min="0.01" class="form-control" required value="<?= e(round((float)$sub['nilai'], 4)) ?>">
                </div>
                <div class="col-12">
                    <small class="text-muted d-block mb-2">Mengubah nilai akan ikut memperbarui nilai penilaian induk yang memakai sub kriteria ini.</small>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                    <a href="<?= e($kembali) ?>" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
</body>
</html>
