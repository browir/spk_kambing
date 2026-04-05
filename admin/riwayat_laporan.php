<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';


if (!empty($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $del_stmt = $pdo->prepare("DELETE FROM riwayat_laporan WHERE id = ?");
    $del_stmt->execute([$delete_id]);
    header("Location: riwayat_laporan.php");
    exit;
}


$where = "1";
$params = [];
if (!empty($_GET['from']) && !empty($_GET['to'])) {
    $where = "tanggal BETWEEN ? AND ?";
    $params = [ $_GET['from'] . ' 00:00:00', $_GET['to'] . ' 23:59:59' ];
}


$sql = "SELECT r.*, u.username 
        FROM riwayat_laporan r
        LEFT JOIN users u ON u.id = r.user_id
        WHERE $where
        ORDER BY r.tanggal DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Riwayat Laporan</title>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <style>
        .content { margin-left:260px; padding:20px; transition:margin-left .3s; }
        .sidebar.collapsed ~ .content { margin-left:70px; }
        .data-card {
            background-color: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 10px;
            font-size: 0.95rem;
        }
        .table-hover tbody tr:hover { background-color: #f1f5f9; }
    </style>
</head>
<body>
<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
        <h3 class="fw-bold text-primary">📜 Riwayat Laporan</h3>
        <a href="laporan.php" class="btn btn-secondary mt-2"><i class="fas fa-arrow-left"></i>Laporan</a>
    </div>

    <!-- Filter Form -->
    <form class="row g-2 mb-3 align-items-center">
        <div class="col-auto">
            <label class="form-label mb-0 small">Dari</label>
            <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($_GET['from'] ?? '') ?>">
        </div>
        <div class="col-auto">
            <label class="form-label mb-0 small">Sampai</label>
            <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($_GET['to'] ?? '') ?>">
        </div>
        <div class="col-auto mt-4">
            <button class="btn btn-primary">Filter</button>
        </div>
        <div class="col-auto mt-4">
            <a class="btn btn-outline-secondary" href="riwayat_laporan.php">Reset</a>
        </div>
    </form>

    <!-- Table -->
    <div class="table-responsive shadow-sm rounded">
        <table class="table table-hover align-middle bg-white">
            <thead class="table-dark">
                <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>Pengguna</th>
                    <th>Data Laporan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $no = 1;
            foreach ($rows as $r):
                $jsonField = null;
                if (!empty($r['hasil_json'])) $jsonField = $r['hasil_json'];
                elseif (!empty($r['data'])) $jsonField = $r['data'];
                elseif (!empty($r['bobot_json'])) $jsonField = $r['bobot_json'];
                else $jsonField = null;

                $data = $jsonField ? json_decode($jsonField, true) : null;
            ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($r['tanggal']) ?></td>
                    <td><?= htmlspecialchars($r['username'] ?? 'Unknown') ?></td>
                    <td style="min-width:320px;">
                        <?php if (is_array($data) && count($data) > 0): ?>
                            <div class="data-card">
                                <?php
                                
                                $i = 0;
                                foreach ($data as $item) {
                                    $i++;
                                    // dapatkan nama
                                    if (is_array($item)) {
                                        $nama = $item['nama'] ?? $item['kode'] ?? ($item['nama_kambing'] ?? null);
                                        $score = $item['skor'] ?? $item['score'] ?? $item['nilai'] ?? null;
                                    } else {
                                        
                                        $nama = (string)$item;
                                        $score = null;
                                    }

                                    if ($nama === null) {
                                        
                                        echo htmlspecialchars(json_encode($item, JSON_UNESCAPED_UNICODE)) . "<br>";
                                    } else {
                                        echo htmlspecialchars($nama);
                                        if ($score !== null) {
                                            echo " - " . htmlspecialchars(round((float)$score, 4));
                                        }
                                        echo "<br>";
                                    }
                                    
                                    if ($i >= 50) { echo "..."; break; }
                                }
                                ?>
                            </div>
                        <?php else: ?>
                            <em>Tidak ada data</em>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="riwayat_laporan.php?delete_id=<?= (int)$r['id'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Yakin ingin menghapus riwayat laporan ini?');">
                            <i class="fas fa-trash-alt"></i> Hapus
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (count($rows) === 0): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat laporan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
</div>
</body>
</html>
