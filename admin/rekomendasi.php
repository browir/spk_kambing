<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';


$kriteria_stmt = $pdo->query("SELECT * FROM kriteria ORDER BY id");
$kriteria = $kriteria_stmt->fetchAll(PDO::FETCH_ASSOC);

// Placeholder default
$placeholder_map = [
    'umur'=>'12','bobot'=>'25','harga'=>'2500000','kesehatan'=>'3','kualitas_genetik'=>'3'
];

$error = '';
$hasil = [];


function kriteriaToKolom($nama){
    return strtolower(str_replace(' ','_', $nama));
}


function getColValue($row, $col){
    return array_key_exists($col, $row) ? $row[$col] : 0;
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    $bobot_input = [];
    $total = 0;

    foreach($kriteria as $k){
        $key = 'b_'.$k['nama'];
        $w = floatval($_POST[$key] ?? 0);
        $bobot_input[$k['nama']] = $w;
        $total += $w;
    }

    if($total <= 0){
        $error = "Jumlah bobot harus > 0.";
    } else {
        $bobot_asli = $bobot_input;
        foreach($bobot_input as $kname=>$w) $bobot_input[$kname] = $w/$total;

        
        $stmt = $pdo->query("SELECT * FROM kambing");
        $alts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $max=[]; $min=[];
        foreach($kriteria as $k){
            $col = kriteriaToKolom($k['nama']);
            $vals = array_map(fn($a)=>getColValue($a,$col), $alts);
            $max[$col] = $vals ? max($vals) : 0;
            $min[$col] = $vals ? min($vals) : 0;
        }

        
        foreach($alts as $a){
            $score = 0;
            foreach($kriteria as $k){
                $col = kriteriaToKolom($k['nama']);
                $val = (float)getColValue($a,$col);
                $norm = ($k['tipe']==='benefit')
                    ? ($max[$col]>0?($val/$max[$col]):0)
                    : ($val>0?($min[$col]/$val):0);
                $score += $norm * $bobot_input[$k['nama']];
            }
            $a['score'] = $score;
            $hasil[] = $a;
        }

        usort($hasil, fn($x,$y)=>$y['score']<=>$x['score']);
    }
}
?>

<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekomendasi Kambing - SMART</title>
<?php include __DIR__.'/../inc/header.php'; ?>
<style>
body{background:#f8f9fa;}
.content{margin-left:260px;padding:20px;transition:margin-left 0.3s;}
.sidebar.collapsed ~ .content{margin-left:70px;}
.card{border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,0.05);}
.card-header{font-weight:600;}
.table thead th{background-color:#0d6efd;color:#fff;}
.table tbody tr{border-bottom:1px solid #dee2e6;}
.badge-benefit{background-color:#198754;}
.badge-cost{background-color:#dc3545;}
</style>
</head>
<body>
<?php include __DIR__.'/../inc/navbar.php'; ?>

<div class="content container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
        <h3 class="fw-bold text-primary">🐐 Rekomendasi Kambing</h3>
        <a href="dashboard.php" class="btn btn-secondary mt-2"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">⚙️ Masukkan Bobot Kriteria</div>
        <div class="card-body">
            <form method="post" class="row g-3">
                <?php foreach($kriteria as $k): 
                    $col = kriteriaToKolom($k['nama']); ?>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label"><?= ucfirst($k['nama']) ?>
                            <?php if($k['tipe']==='benefit'): ?>
                                <span class="badge badge-benefit">Benefit</span>
                            <?php else: ?>
                                <span class="badge badge-cost">Cost</span>
                            <?php endif; ?>
                        </label>
                        <input name="b_<?= $k['nama'] ?>" type="number" step="0.01" min="0"
                               class="form-control" placeholder="<?= $placeholder_map[$col] ?? '' ?>"
                               value="<?= htmlspecialchars($_POST['b_'.$k['nama']] ?? '') ?>">
                    </div>
                <?php endforeach; ?>
                <div class="col-12 mt-2">
                    <button class="btn btn-success"><i class="fas fa-search"></i> Hitung Rekomendasi</button>
                    <button type="reset" class="btn btn-outline-secondary">Reset</button>
                </div>
            </form>
        </div>
    </div>

    
    <?php if(!empty($hasil)): ?>
        <div class="card">
            <div class="card-header bg-success text-white">📊 Hasil Rekomendasi</div>
            <div class="card-body table-responsive">
                <table class="table table-hover table-striped align-middle text-center">
                    <thead>
                        <tr>
                            <th>🏆 Rank</th>
                            <th>Nama Kambing</th>
                            <?php foreach($kriteria as $k): ?>
                                <th><?= htmlspecialchars($k['nama']) ?></th>
                            <?php endforeach; ?>
                            <th>Score</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $r=1; foreach($hasil as $h): ?>
                        <tr>
                            <td class="fw-bold"><?= $r++ ?></td>
                            <td><?= htmlspecialchars($h['nama']) ?></td>
                            <?php foreach($kriteria as $k): 
                                $col = kriteriaToKolom($k['nama']); ?>
                                <td><?= htmlspecialchars(getColValue($h,$col)) ?></td>
                            <?php endforeach; ?>
                            <td class="text-primary fw-bold"><?= round($h['score'],4) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php include __DIR__ . '/../inc/footer.php'; ?>
        </div>
    <?php endif; ?>

</div>
</body>
</html>
