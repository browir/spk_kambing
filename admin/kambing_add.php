<?php
require_once __DIR__.'/../inc/auth.php';
require_role('admin');
require_once __DIR__.'/../inc/config.php';
require_once __DIR__.'/../inc/functions.php';


$user_id = $_SESSION['user']['id'];


$kriteriaList = $pdo->query("
    SELECT id, nama 
    FROM kriteria 
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

$sub_rows = $pdo->query("
    SELECT id, kriteria_id, nama, nilai 
    FROM sub_kriteria 
    ORDER BY kriteria_id, nilai ASC
")->fetchAll(PDO::FETCH_ASSOC);

$subList = [];
foreach ($sub_rows as $s) {
    $subList[$s['kriteria_id']][] = $s;
}

$error = '';


$stmt = $pdo->prepare("SELECT COUNT(*) FROM kambing WHERE user_id = ?");
$stmt->execute([$user_id]);
$nextNum = (int)$stmt->fetchColumn() + 1;
$kode_kambing_default = 'A' . $nextNum;


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');

    if ($nama === '') {
        $error = 'Nama wajib diisi.';
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();


            $stmtK = $pdo->prepare("
                INSERT INTO kambing (user_id, kode_kambing, nama, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmtK->execute([$user_id, $kode_kambing_default, $nama]);

            $kambing_id = $pdo->lastInsertId();


            $stmtPen = $pdo->prepare("
                INSERT INTO penilaian 
                    (kambing_id, kriteria_id, sub_kriteria_id, nilai)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    sub_kriteria_id = VALUES(sub_kriteria_id),
                    nilai = VALUES(nilai),
                    updated_at = NOW()
            ");

            $stmtSub = $pdo->prepare("
                SELECT nilai FROM sub_kriteria WHERE id = ?
            ");


            foreach ($kriteriaList as $kr) {

                $kid = (int)$kr['id'];
                $raw = $_POST['nilai'][$kid] ?? '';

                if ($raw === '') continue;

                // === JIKA KRITERIA PUNYA SUB ===
                if (!empty($subList[$kid])) {

                    $sub_id = (int)$raw;

                    $stmtSub->execute([$sub_id]);
                    $nilai = (float)$stmtSub->fetchColumn();

                    $stmtPen->execute([
                        $kambing_id,
                        $kid,
                        $sub_id,
                        $nilai
                    ]);

                } else {
                    
                    $nilai = (float) str_replace(',', '', $raw);

                    $stmtPen->execute([
                        $kambing_id,
                        $kid,
                        null,
                        $nilai
                    ]);
                }
            }

            $pdo->commit();

            header("Location: kambing.php?success=" . urlencode(
                "Data {$nama} berhasil ditambahkan."
            ));
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__.'/../inc/header.php'; ?>
    <meta charset="utf-8">
    <title>Tambah Kambing</title>
    <style>
        .content { margin-left:260px; padding:20px; transition:margin-left .3s; }
        .sidebar.collapsed ~ .content { margin-left:70px; }
        .card-container { max-width:1000px; margin:0 auto; border-radius:12px;
            box-shadow:0 4px 12px rgba(0,0,0,.08); }
    </style>
</head>
<body>

<?php include __DIR__.'/../inc/navbar.php'; ?>

<div class="content">
<div class="container-fluid">
<div class="card p-4 card-container">

<h4 class="mb-3">
    <i class="fas fa-plus-circle text-success me-2"></i> Tambah Kambing Baru
</h4>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <?= htmlspecialchars($error) ?>
    <button class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form method="post" class="row g-3">

<div class="col-md-6">
    <label class="form-label fw-bold">Kode Kambing</label>
    <input type="text" class="form-control"
           value="<?= htmlspecialchars($kode_kambing_default) ?>" readonly>
</div>

<div class="col-md-6">
    <label class="form-label fw-bold">Nama Kambing</label>
    <input type="text" name="nama" class="form-control" required>
</div>

<hr class="mt-4 mb-3">
<h5 class="text-primary fw-bold">Penilaian Kriteria</h5>

<?php foreach ($kriteriaList as $kr):
    $kid = (int)$kr['id'];
    $hasSub = !empty($subList[$kid]);
?>
<div class="col-md-6">
<label class="form-label"><?= htmlspecialchars($kr['nama']) ?></label>

<?php if ($hasSub): ?>
<select name="nilai[<?= $kid ?>]" class="form-select" required>
    <option value="">-- Pilih --</option>
    <?php 
    foreach ($subList[$kid] as $s): 
        $nama_tampil = $s['nama'];
        $ket = get_sub_kriteria_description($kr['nama'], $s['nama']);
        if ($ket) {
            $nama_tampil .= " (" . $ket . ")";
        }
    ?>
        <option value="<?= $s['id'] ?>">
            <?= htmlspecialchars($nama_tampil) ?>
        </option>
    <?php endforeach; ?>
</select>
<?php else: ?>
<input type="text" name="nilai[<?= $kid ?>]" class="form-control harga">
<?php endif; ?>

</div>
<?php endforeach; ?>

<div class="col-12 d-flex justify-content-between mt-4">
<a href="kambing.php" class="btn btn-secondary">
    <i class="fas fa-arrow-left me-1"></i> Batal
</a>
<button class="btn btn-success">
    <i class="fas fa-save me-1"></i> Simpan
</button>
</div>

</form>
</div>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<script>
document.querySelectorAll('.harga').forEach(input => {
    input.addEventListener('input', () => {
        let v = input.value.replace(/,/g,'').replace(/\D/g,'');
        input.value = v ? Number(v).toLocaleString('en-US') : '';
    });
});
</script>

</body>
</html>
