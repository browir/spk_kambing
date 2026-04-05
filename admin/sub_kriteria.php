<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';

$kriteria_id = (int)($_GET['kriteria_id'] ?? 0);
if ($kriteria_id <= 0) {
    header('Location: kriteria.php');
    exit;
}


$stmt = $pdo->prepare("SELECT * FROM kriteria WHERE id = ?");
$stmt->execute([$kriteria_id]);
$kriteria = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$kriteria) {
    header('Location: kriteria.php');
    exit;
}

$error = '';
$success = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_sub'])) {
    $nama_sub = trim($_POST['nama_sub'] ?? '');
    $nilai = isset($_POST['nilai']) ? (float)$_POST['nilai'] : 0.0;

    if ($nama_sub === '') {
        $error = 'Nama sub-kriteria wajib diisi.';
    } elseif ($nilai <= 0) {
        $error = 'Nilai harus lebih besar dari 0.';
    } else {
        
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM sub_kriteria
            WHERE kriteria_id = ?
            AND (LOWER(nama) = LOWER(?) OR nilai = ?)
        ");
        $stmt->execute([$kriteria_id, $nama_sub, $nilai]);
        $exists = (int)$stmt->fetchColumn();

        if ($exists > 0) {
            $error = 'Nama atau nilai sub-kriteria sudah digunakan pada kriteria ini.';
        } else {
            $ins = $pdo->prepare("INSERT INTO sub_kriteria (kriteria_id, nama, nilai) VALUES (?, ?, ?)");
            $ins->execute([$kriteria_id, $nama_sub, $nilai]);
            $success = 'Sub-kriteria berhasil ditambahkan.';
            // reload daftar
            header("Location: sub_kriteria.php?kriteria_id=" . $kriteria_id);
            exit;
        }
    }
}


if (isset($_GET['hapus_sub'])) {
    $id = (int)$_GET['hapus_sub'];
    $stmt = $pdo->prepare("DELETE FROM sub_kriteria WHERE id = ? AND kriteria_id = ?");
    $stmt->execute([$id, $kriteria_id]);
    header("Location: sub_kriteria.php?kriteria_id=" . $kriteria_id);
    exit;
}


$stmt = $pdo->prepare("SELECT * FROM sub_kriteria WHERE kriteria_id = ? ORDER BY nilai ASC, id ASC");
$stmt->execute([$kriteria_id]);
$subs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="id">
<head>
<?php include __DIR__.'/../inc/header.php'; ?>
<style>
.content { margin-left: 260px; padding: 20px; transition: margin-left 0.3s ease; }
.card { border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.04); }
.table thead th { vertical-align: middle; text-align: center; }
.table tbody td { vertical-align: middle; }
.small-muted { color: #6c757d; font-size: .95rem; }
</style>
</head>
<body>
<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">Sub Kriteria untuk: <?= 'C' . (int)$kriteria['id'] ?> - <?= htmlspecialchars($kriteria['nama']) ?></h4>
            <a href="kriteria.php" class="btn btn-secondary btn-sm">⟵ Kembali</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="row gy-3">
            <div class="col-md-5">
                <div class="card p-3">
                    <h5>Tambah Sub Kriteria</h5>
                    <form method="post" novalidate>
                        <input type="hidden" name="tambah_sub" value="1">
                        <div class="mb-3">
                            <label class="form-label">Nama Sub <span class="text-danger">*</span></label>
                            <input type="text" name="nama_sub" class="form-control" required value="<?= isset($_POST['nama_sub']) ? htmlspecialchars($_POST['nama_sub']) : '' ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nilai <span class="text-danger">*</span></label>
                            <input type="number" name="nilai" step="0.01" min="0.01" class="form-control" placeholder="Contoh: 1" required value="<?= isset($_POST['nilai']) ? htmlspecialchars($_POST['nilai']) : '' ?>">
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
                                    <th style="width:140px">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($subs)): foreach ($subs as $i => $s): ?>
                                    <tr>
                                        <td class="text-center"><?= $i + 1 ?></td>
                                        <td><?= htmlspecialchars($s['nama']) ?></td>
                                        <td class="text-center"><?= number_format((float)$s['nilai'], 2) ?></td>
                                        <td class="text-center">
                                            <a href="sub_kriteria_edit.php?id=<?= (int)$s['id'] ?>&kriteria_id=<?= $kriteria_id ?>" class="btn btn-sm btn-success">Ubah</a>
                                            <a href="sub_kriteria.php?kriteria_id=<?= $kriteria_id ?>&hapus_sub=<?= (int)$s['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus sub-kriteria ini?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; else: ?>
                                    <tr><td colspan="4" class="text-center text-muted">Belum ada sub-kriteria.</td></tr>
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

</body>
</html>
