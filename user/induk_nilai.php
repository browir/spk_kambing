<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('user');
require_once __DIR__ . '/../inc/functions.php';

$uid = current_user_id();
$id  = (int)($_GET['id'] ?? 0);

// Hanya induk milik pembudidaya yang login
$st = $pdo->prepare("SELECT alternatif_id, nama FROM alternatif WHERE alternatif_id = ? AND user_id = ?");
$st->execute([$id, $uid]);
$induk = $st->fetch(PDO::FETCH_ASSOC);
if (!$induk) {
    set_flash('danger', 'Data induk tidak ditemukan.');
    redirect('induk.php');
}

$kriteriaList  = ambil_kriteria($pdo);
$subMap        = ambil_sub_kriteria($pdo);
$nilaiSekarang = ambil_penilaian($pdo, [$id])[$id] ?? [];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = $_POST['nilai'] ?? [];
    $pdo->beginTransaction();
    $hasil = simpan_penilaian($pdo, $id, $kriteriaList, $subMap, $input, $uid, true);
    if ($hasil['errors']) {
        $pdo->rollBack();
        $errors = $hasil['errors'];
        // isi ulang form dari POST
        foreach ($kriteriaList as $kr) {
            $kid = (int)$kr['kriteria_id'];
            $raw = trim((string)($input[$kid] ?? ''));
            if (!empty($subMap[$kid])) {
                $nilaiSekarang[$kid] = null;
                foreach ($subMap[$kid] as $s) {
                    if ((int)$s['id_sub_kriteria'] === (int)$raw) $nilaiSekarang[$kid] = $s['nilai'];
                }
            } else {
                $nilaiSekarang[$kid] = $raw;
            }
        }
    } else {
        $pdo->commit();
        set_flash('success', "Nilai kriteria induk {$induk['nama']} berhasil disimpan.");
        foreach ($hasil['warnings'] as $w) set_flash('warning', 'Peringatan: ' . $w);
        redirect('induk.php');
    }
}

$wajibIsi = true;
$title = 'Nilai Induk ' . $induk['nama'];
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <style>
        .card-container { max-width: 1000px; margin: 0 auto; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
<div class="container-fluid">
<div class="card p-4 card-container">

    <h4 class="mb-3">
        <i class="fas fa-clipboard-check text-primary me-2"></i> Penilaian Induk <?= e($induk['nama']) ?>
    </h4>

    <?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="post" class="row g-3">
        <?php include __DIR__ . '/../inc/form_penilaian.php'; ?>

        <div class="col-12 d-flex justify-content-between mt-4">
            <a href="induk.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Batal</a>
            <button class="btn btn-success"><i class="fas fa-save me-1"></i> Simpan Nilai</button>
        </div>
    </form>
</div>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
</body>
</html>
