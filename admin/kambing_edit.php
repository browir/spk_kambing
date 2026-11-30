<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/functions.php';


$user_id = $_SESSION['user']['id'] ?? 0;
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: kambing.php');
    exit;
}


$stmt = $pdo->prepare("
    SELECT * FROM kambing
    WHERE id = ? AND user_id = ?
");
$stmt->execute([$id, $user_id]);
$k = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$k) {
    header('Location: kambing.php');
    exit;
}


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


$penStmt = $pdo->prepare("
    SELECT kriteria_id, sub_kriteria_id, nilai
    FROM penilaian
    WHERE kambing_id = ?
");
$penStmt->execute([$id]);

$penMap = [];
foreach ($penStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $penMap[$r['kriteria_id']] = [
        'sub_id' => $r['sub_kriteria_id'],
        'nilai'  => $r['nilai']
    ];
}

$error = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');

    if ($nama === '') {
        $error = 'Nama kambing wajib diisi.';
    } else {
        try {
            $pdo->beginTransaction();

            /* Update kambing */
            $pdo->prepare("
                UPDATE kambing 
                SET nama = ?
                WHERE id = ? AND user_id = ?
            ")->execute([$nama, $id, $user_id]);

            /* Statement */
            $stmtInsert = $pdo->prepare("
                INSERT INTO penilaian (kambing_id, kriteria_id, sub_kriteria_id, nilai)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    sub_kriteria_id = VALUES(sub_kriteria_id),
                    nilai = VALUES(nilai),
                    updated_at = NOW()
            ");

            $stmtDelete = $pdo->prepare("
                DELETE FROM penilaian
                WHERE kambing_id = ? AND kriteria_id = ?
            ");

            foreach ($kriteriaList as $kr) {
                $kid = (int)$kr['id'];
                $raw = $_POST['nilai'][$kid] ?? '';

                if ($raw === '') {
                    $stmtDelete->execute([$id, $kid]);
                    continue;
                }

                
                if (!empty($subList[$kid])) {
                    $sub_id = (int)$raw;

                    $q = $pdo->prepare("
                        SELECT nilai FROM sub_kriteria WHERE id = ?
                    ");
                    $q->execute([$sub_id]);
                    $nilai = (float)$q->fetchColumn();

                    $stmtInsert->execute([$id, $kid, $sub_id, $nilai]);

                } else {
                    
                    $nilai = (float)str_replace(',', '', $raw);
                    $stmtInsert->execute([$id, $kid, null, $nilai]);
                }
            }

            $pdo->commit();

            header("Location: kambing.php?success=" . urlencode("Data kambing berhasil diperbarui"));
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Gagal menyimpan data: " . $e->getMessage();
        }
    }
}


function format_ribuan($v) {
    return is_numeric($v) ? number_format($v, 0, '.', ',') : '';
}
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <title>Ubah Data Kambing</title>
        <style>
        .content { margin-left:260px; padding:20px; transition:margin-left .3s; }
        .sidebar.collapsed ~ .content { margin-left:70px; } 
        .card-container { max-width: 1000px; margin: 0 auto; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
    </style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
    <div class="container-fluid">
        <div class="card p-4" style="max-width:1000px;margin:auto">
            <h4 class="text-center mb-3">
                Ubah Data Kambing: <?= htmlspecialchars($k['nama']) ?>
            </h4>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post" class="row g-3">

                <div class="col-md-6">
                    <label class="fw-bold">Kode Kambing</label>
                    <input class="form-control" value="<?= htmlspecialchars($k['kode_kambing']) ?>" readonly>
                </div>

                <div class="col-md-6">
                    <label class="fw-bold">Nama Kambing</label>
                    <input name="nama" class="form-control"
                           value="<?= htmlspecialchars($_POST['nama'] ?? $k['nama']) ?>" required>
                </div>

                <hr>

                <h5 class="text-primary">Penilaian Kriteria</h5>

                <?php foreach ($kriteriaList as $kr):
                    $kid = $kr['id'];
                    $hasSub = !empty($subList[$kid]);
                    $current = $_POST['nilai'][$kid]
                        ?? ($penMap[$kid]['sub_id'] ?? $penMap[$kid]['nilai'] ?? '');
                ?>
                    <div class="col-md-6">
                        <label><?= htmlspecialchars($kr['nama']) ?></label>

                        <?php if ($hasSub): ?>
                            <select name="nilai[<?= $kid ?>]" class="form-select">
                                <option value="">-- Pilih --</option>
                                <?php 
                                foreach ($subList[$kid] as $s): 
                                    $nama_tampil = $s['nama'];
                                    $ket = get_sub_kriteria_description($kr['nama'], $s['nama']);
                                    if ($ket) {
                                        $nama_tampil .= " (" . $ket . ")";
                                    }
                                ?>
                                    <option value="<?= $s['id'] ?>"
                                        <?= ((string)$current === (string)$s['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($nama_tampil) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input class="form-control harga"
                                   name="nilai[<?= $kid ?>]"
                                   value="<?= htmlspecialchars(format_ribuan($current)) ?>">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="col-12 d-flex justify-content-between mt-4">
                    <a href="kambing.php" class="btn btn-secondary">Batal</a>
                    <button class="btn btn-primary">Perbarui</button>
                </div>

            </form>
        </div>
    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<script>
document.querySelectorAll('.harga').forEach(el => {
    el.addEventListener('input', () => {
        let v = el.value.replace(/,/g,'').replace(/\D/g,'');
        el.value = v ? Number(v).toLocaleString('en-US') : '';
    });
});
</script>

</body>
</html>
