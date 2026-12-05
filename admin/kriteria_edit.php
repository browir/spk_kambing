<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/functions.php';

$id = (int)($_GET['id'] ?? $_POST['update_id'] ?? 0);

$stmt = $pdo->prepare("SELECT kriteria_id, nama, ROUND(bobot, 4) AS bobot, tipe FROM kriteria WHERE kriteria_id = ?");
$stmt->execute([$id]);
$kriteria = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$kriteria) {
    set_flash('danger', 'Data kriteria tidak ditemukan.');
    redirect('kriteria.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama'] ?? '');
    $bobot_raw = str_replace(',', '.', trim($_POST['bobot'] ?? ''));
    $tipe      = ($_POST['tipe'] ?? '') === 'cost' ? 'cost' : 'benefit';

    if ($nama === '') {
        $error = 'Nama kriteria wajib diisi.';
    } elseif (!is_numeric($bobot_raw)) {
        $error = 'Bobot tidak valid. Masukkan angka (mis. 0.25).';
    } elseif ((float)$bobot_raw <= 0 || (float)$bobot_raw > 1) {
        $error = 'Bobot harus di antara 0.01 – 1.00.';
    } else {
        $bobot = (float)$bobot_raw;
        $pdo->prepare("UPDATE kriteria SET nama = ?, bobot = ?, tipe = ? WHERE kriteria_id = ?")
            ->execute([$nama, $bobot, $tipe, $id]);

        $total = (float)$pdo->query("SELECT SUM(ROUND(bobot, 4)) FROM kriteria")->fetchColumn();
        if (abs($total - 1) > 0.0001) {
            set_flash('warning', 'Kriteria diperbarui, tetapi total bobot sekarang ' . number_format($total, 2)
                . '. Total bobot wajib = 1 sebelum perhitungan SAW.');
        } else {
            set_flash('success', 'Kriteria berhasil diperbarui. Total bobot = 1.00.');
        }
        redirect('kriteria.php');
    }
    $kriteria['nama']  = $nama;
    $kriteria['bobot'] = $bobot_raw;
    $kriteria['tipe']  = $tipe;
}

$title = 'Ubah Kriteria';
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
        <div class="card p-4 mx-auto" style="max-width: 600px;">
            <h3 class="mb-4"><i class="fas fa-edit"></i> Ubah Kriteria</h3>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="update_id" value="<?= (int)$kriteria['kriteria_id'] ?>">

                <div class="mb-3">
                    <label for="nama" class="form-label">Nama Kriteria</label>
                    <input type="text" name="nama" id="nama" class="form-control" maxlength="100"
                           value="<?= e($kriteria['nama']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="bobot" class="form-label">Bobot (0 - 1)</label>
                    <input type="number" name="bobot" id="bobot" class="form-control" step="0.01" min="0.01" max="1"
                           value="<?= e(is_numeric($kriteria['bobot']) ? number_format((float)$kriteria['bobot'], 2, '.', '') : $kriteria['bobot']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="tipe" class="form-label">Tipe</label>
                    <select name="tipe" id="tipe" class="form-select" required>
                        <option value="benefit" <?= $kriteria['tipe'] === 'benefit' ? 'selected' : '' ?>>Benefit</option>
                        <option value="cost" <?= $kriteria['tipe'] === 'cost' ? 'selected' : '' ?>>Cost</option>
                    </select>
                </div>

                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="kriteria.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
</body>
</html>
