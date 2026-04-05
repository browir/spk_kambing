<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/smart.php';


if (!isset($hasil) || !is_array($hasil)) {
    die('Data hasil SMART tidak tersedia.');
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rank_manual'])) {
    try {
        $user_id = $_SESSION['user']['id'];
        foreach ($_POST['rank_manual'] as $kambing_id => $rank) {
            $stmt = $pdo->prepare("
                INSERT INTO peringkat_aktual (user_id, kambing_id, ranking_pakar)
                VALUES (:user_id, :id, :rank)
                ON DUPLICATE KEY UPDATE ranking_pakar = :rank
            ");
            $stmt->execute([
                ':user_id' => (int)$user_id,
                ':id'      => (int)$kambing_id,
                ':rank'    => (int)$rank
            ]);
        }
        header("Location: pengujian.php?status=success");
        exit;
    } catch (PDOException $e) {
        die("Gagal menyimpan data: " . $e->getMessage());
    }
}


$peringkat_smart  = [];
$peringkat_aktual = [];

foreach ($hasil as $i => $h) {
    $peringkat_smart[$h['id']] = $i + 1;
}

$stmt = $pdo->query("SELECT kambing_id, ranking_pakar FROM peringkat_aktual");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $peringkat_aktual[$row['kambing_id']] = $row['ranking_pakar'];
}


$n = count($peringkat_smart);
$total_d2 = 0;
$data_uji = [];

foreach ($peringkat_smart as $id => $rank_smart) {

    $rank_pakar = $peringkat_aktual[$id] ?? $rank_smart;

    $d  = $rank_smart - $rank_pakar;
    $d2 = $d * $d;
    $total_d2 += $d2;

    $nama = '';
    foreach ($hasil as $h) {
        if ($h['id'] == $id) {
            $nama = $h['nama'];
            break;
        }
    }

    $data_uji[] = [
        'id'           => $id,
        'nama'         => $nama,
        'rank_smart'   => $rank_smart,
        'rank_manual' => $rank_pakar,
        'd'            => $d,
        'd2'           => $d2
    ];
}


$rho = 0;
if ($n > 1) {
    $rho = 1 - (6 * $total_d2) / ($n * ($n * $n - 1));
}


if (!function_exists('interpretasi_spearman')) {
    function interpretasi_spearman($rho) {
        if ($rho >= 0.80) return "Sangat Kuat";
        if ($rho >= 0.60) return "Kuat";
        if ($rho >= 0.40) return "Sedang";
        if ($rho >= 0.20) return "Rendah";
        return "Sangat Rendah";
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <title>Pengujian Spearman Rank</title>
    <style>
        .content { margin-left: 260px; 
        padding: 20px; 
        transition: margin-left 0.3s ease; 
        position: relative;
        }

        .sidebar.collapsed ~ .content { 
        margin-left: 70px; 
        }
        @media(max-width:768px){.content{margin-left:0}}
        .card{border:none;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.1)}
        .table th,.table td{text-align:center;vertical-align:middle}
        .input-rank{width:80px;text-align:center;font-weight:bold}
    </style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content container-fluid">

<h3 class="fw-bold mb-4">📈 Pengujian Spearman Rank Correlation</h3>

<form method="POST">
<div class="card mb-4">
<div class="card-body table-responsive">
<table class="table table-hover">
<thead class="table-primary">
<tr>
<th>No</th>
<th style="text-align:left">Nama Kambing</th>
<th>Peringkat SMART</th>
<th>Peringkat Aktual</th>
<th>d</th>
<th>d²</th>
</tr>
</thead>
<tbody>
<?php foreach ($data_uji as $i => $d): ?>
<tr>
<td><?= $i + 1 ?></td>
<td style="text-align:left"><?= htmlspecialchars($d['nama']) ?></td>
<td><?= $d['rank_smart'] ?></td>
<td>
<input type="number"
       name="rank_manual[<?= $d['id'] ?>]"
       value="<?= $d['rank_manual'] ?>"
       min="1" max="<?= $n ?>"
       class="form-control form-control-sm mx-auto input-rank"
       required>
</td>
<td><?= $d['d'] ?></td>
<td class="fw-bold"><?= $d['d2'] ?></td>
</tr>
<?php endforeach; ?>
</tbody>
<tfoot class="table-light fw-bold">
<tr>
<td colspan="5" class="text-end">Σd²</td>
<td><?= $total_d2 ?></td>
</tr>
</tfoot>
</table>
</div>
<div class="card-footer text-end bg-white">
<button class="btn btn-primary px-4">💾 Simpan & Hitung</button>
</div>
</div>
</form>


<div class="card mb-4">
    <div class="card-header bg-white fw-bold">📐 Rumus Spearman Rank Correlation</div>
    <div class="card-body">
    <div class="alert alert-light border text-center fs-5">
        <b>ρ = 1 − (6 Σd²) / (n(n² − 1))</b>
    </div>
        <ul>
            <li>ρ : Koefisien korelasi Spearman</li>
            <li>d : Selisih peringkat SMART dan pakar</li>
            <li>n : Jumlah alternatif</li>
        </ul>
    </div>
</div>


<div class="card mb-4">
<div class="card-header bg-white fw-bold">🧮 Proses Perhitungan</div>
<div class="card-body">

<table class="table table-bordered w-50 mx-auto">
<tr><th class="text-start">Jumlah Alternatif (n)</th><td><?= $n ?></td></tr>
<tr><th class="text-start">Total Σd²</th><td><?= $total_d2 ?></td></tr>
</table>

<div class="alert alert-info mt-3">
ρ = 1 − (6 × <?= $total_d2 ?>) / (<?= $n ?> × (<?= $n ?>² − 1))<br><br>
ρ = 1 − <?= 6 * $total_d2 ?> / <?= $n * ($n * $n - 1) ?><br><br>
<b>ρ = <?= number_format($rho, 4, '.', '') ?></b>
</div>

</div>
</div>


<div class="row">
<div class="col-md-6 mb-3">
<div class="card bg-dark text-white text-center p-4">
<h5>Nilai Spearman (ρ)</h5>
<h1 class="fw-bold text-info"><?= number_format($rho, 4, '.', '') ?></h1>
</div>
</div>

<div class="col-md-6 mb-3">
<div class="card text-center p-4 border-primary">
<h5>Tingkat Korelasi</h5>
<h2 class="fw-bold text-primary"><?= interpretasi_spearman($rho) ?></h2>
</div>
</div>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>

</div>
</body>
</html>
