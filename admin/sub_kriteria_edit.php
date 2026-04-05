<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';

$id = (int)($_GET['id'] ?? 0);
$kriteria_id = (int)($_GET['kriteria_id'] ?? 0);


if (!$id || !$kriteria_id) {
    header('Location: kriteria.php');
    exit;
}


$stmt = $pdo->prepare("SELECT * FROM sub_kriteria WHERE id = ? AND kriteria_id = ?");
$stmt->execute([$id, $kriteria_id]);
$sub = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sub) {
    header("Location: sub_kriteria.php?kriteria_id=" . $kriteria_id);
    exit;
}

$error = '';
$success = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $nilai = (float)($_POST['nilai'] ?? 0);

    if ($nama === '') {
        $error = 'Nama sub-kriteria wajib diisi.';
    } elseif ($nilai <= 0) {
        $error = 'Nilai harus lebih besar dari 0.';
    } else {
        
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM sub_kriteria 
            WHERE kriteria_id = ? 
            AND id != ? 
            AND (LOWER(nama) = LOWER(?) OR nilai = ?)
        ");
        $stmt->execute([$kriteria_id, $id, $nama, $nilai]);
        $duplikat = $stmt->fetchColumn();

        if ($duplikat > 0) {
            $error = 'Nama atau nilai sub-kriteria sudah digunakan pada kriteria ini.';
        } else {
            
            $stmt = $pdo->prepare("UPDATE sub_kriteria SET nama = ?, nilai = ? WHERE id = ? AND kriteria_id = ?");
            $stmt->execute([$nama, $nilai, $id, $kriteria_id]);
            header("Location: sub_kriteria.php?kriteria_id=" . $kriteria_id);
            exit;
        }
    }
}


$stmt = $pdo->prepare("SELECT id, nama FROM kriteria WHERE id = ?");
$stmt->execute([$kriteria_id]);
$kriteria = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <style>
    .content { margin-left: 260px; padding: 20px; transition: margin-left 0.3s ease; }
    .card { border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    </style>
</head>
<body>
<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
    <div class="container-fluid">
        <div class="card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h4 class="mb-0">Ubah Sub-Kriteria</h4>
                    <?php if ($kriteria): ?>
                        <div class="small text-muted">Kriteria: <?= htmlspecialchars($kriteria['nama']) ?> (ID: <?= (int)$kriteria['id'] ?>)</div>
                    <?php endif; ?>
                </div>
                <div>
                    <a href="sub_kriteria.php?kriteria_id=<?= $kriteria_id ?>" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php elseif ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="post" class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Nama Sub-Kriteria</label>
                    <input type="text" name="nama" class="form-control" required value="<?= htmlspecialchars($sub['nama']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nilai</label>
                    <input type="number" name="nilai" step="0.01" min="0.01" class="form-control" required value="<?= htmlspecialchars($sub['nilai']) ?>">
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                    <a href="sub_kriteria.php?kriteria_id=<?= $kriteria_id ?>" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

</body>
</html>
