<?php
require_once __DIR__ . '/../inc/auth.php';
require_role(role: 'admin');
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/functions.php';

$smart = require __DIR__ . '/../inc/smart.php';

$is_valid = $smart['is_valid'] ?? false;
$total_bobot = $smart['total_bobot'] ?? 0;
$hasil_original = $smart['hasil'] ?? []; 

// --- LOGIKA FILTER PENCARIAN MENDEKATI ---
$filter_aktif = isset($_POST['cari']);
$filters = $_POST['f'] ?? [];
$hasil = $hasil_original;

$active_filters = array_filter($filters, function($v) { return $v !== ""; });
$num_active_filters = count($active_filters);

$info_filter = null; 
$is_exact_match = true; 

if ($filter_aktif && $num_active_filters > 0) {
    $scored_hasil = [];
    $max_match_found = 0;

    foreach ($hasil_original as $h) {
        $match_count = 0;
        $matched_details = []; // Menampung kriteria yang cocok

        foreach ($active_filters as $kriteria_id => $sub_id) {
            // Ambil detail kriteria dan sub kriteria yang cocok dari database
            $stmt = $pdo->prepare("
                SELECT k.nama as kriteria, sk.nama as sub 
                FROM penilaian p
                JOIN kriteria k ON p.kriteria_id = k.id
                JOIN sub_kriteria sk ON p.sub_kriteria_id = sk.id
                WHERE p.kambing_id = ? AND p.kriteria_id = ? AND p.sub_kriteria_id = ?
            ");
            $stmt->execute([$h['id'], $kriteria_id, $sub_id]);
            $row = $stmt->fetch();
            
            if ($row) {
                $match_count++;
                
                $nama_sub = $row['sub'];
                $ket = get_sub_kriteria_description($row['kriteria'], $row['sub']);
                if ($ket) {
                    $nama_sub .= " (" . $ket . ")";
                }

                $matched_details[] = "<strong>{$row['kriteria']}:</strong> " . htmlspecialchars($nama_sub);
            }
        }
        
        if ($match_count > 0) {
            $h['match_count'] = $match_count;
            $h['matched_details'] = $matched_details; 
            $scored_hasil[] = $h;
            if ($match_count > $max_match_found) {
                $max_match_found = $match_count;
            }
        }
    }

    if (empty($scored_hasil)) {
        $hasil = [];
    } else {
        // Hanya tampilkan yang paling banyak kecocokannya (closest match)
        $final_filtered = array_filter($scored_hasil, function($item) use ($max_match_found) {
            return $item['match_count'] == $max_match_found;
        });

        usort($final_filtered, function($a, $b) {
            return $b['skor'] <=> $a['skor'];
        });

        $hasil = $final_filtered;
    }
} else {
    if (!$filter_aktif) { $hasil = []; }
}

$data_kriteria = $pdo->query("SELECT * FROM kriteria ORDER BY id ASC")->fetchAll();
$data_kosong = empty($hasil);
$nilai_tidak_lengkap = false;

if (!$data_kosong && empty($active_filters)) {
    foreach ($hasil as $h) {
        if ((float)$h['skor'] <= 0) {
            $nilai_tidak_lengkap = true;
            break;
        }
    }
}

$boleh_tampil = $is_valid && !$data_kosong && !$nilai_tidak_lengkap;

$pesan_validasi = null;
if (!$is_valid) {
    $pesan_validasi = "Total bobot kriteria harus = 1 (Saat ini: {$total_bobot})";
} elseif ($data_kosong && $filter_aktif) {
    $pesan_validasi = "Tidak ada kambing yang mendekati spesifikasi kriteria filter tersebut.";
}

function fmt_score($v) {
    return number_format((float)$v, 3, '.', '');
}
?>
<!doctype html>
<html lang="id">
<head>
<?php include __DIR__ . '/../inc/header.php'; ?>
<meta charset="utf-8">
<title>Filter Kambing - SPK Kambing</title>

<style>
.content { margin-left:260px; padding:20px; transition:margin-left .3s ease; position:relative; }
.sidebar.collapsed ~ .content { margin-left:70px; }
@media (max-width:768px){ .content{margin-left:0;} }

.filter-container {
    background:#fff; padding:30px; border-radius:10px;
    box-shadow:0 3px 15px rgba(0,0,0,.1);
    max-width:1000px; margin:auto;
}

.filter-wrapper { background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 20px; }
.table th, .table td { border:1px solid #dee2e6; padding:12px; text-align:center; }
.table thead th { background:#f8f9fa; font-weight:bold; }
.best-row { background:#e8f5e9; font-weight:bold; }
</style>
</head>

<body>
<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
<div class="filter-container">
    <h4 class="fw-bold mb-4"><i class="fas fa-filter me-2"></i> Filter Pemilihan Kambing</h4>

    <div class="filter-wrapper">
        <h6 class="fw-bold mb-3">Pilih Kriteria Spesifik</h6>
        <form method="post">
            <div class="row g-3">
                <?php foreach ($data_kriteria as $kr): ?>
                <div class="col-md-4">
                    <label class="small fw-bold"><?= htmlspecialchars($kr['nama']) ?></label>
                    <select name="f[<?= $kr['id'] ?>]" class="form-select form-select-sm">
                        <option value="">-- Semua --</option>
                        <?php 
                        $stmt_sub = $pdo->prepare("SELECT * FROM sub_kriteria WHERE kriteria_id = ? ORDER BY id ASC");
                        $stmt_sub->execute([$kr['id']]);
                        
                        while($sub = $stmt_sub->fetch()):
                            $nama_tampil = $sub['nama'];
                            $ket = get_sub_kriteria_description($kr['nama'], $sub['nama']);
                            if ($ket) {
                                $nama_tampil .= " (" . $ket . ")";
                            }
                        ?>
                        <option value="<?= $sub['id'] ?>" <?= (isset($filters[$kr['id']]) && $filters[$kr['id']] == $sub['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($nama_tampil) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-3">
                <button type="submit" name="cari" class="btn btn-primary btn-sm px-4">🔍 Terapkan Filter</button>
                <a href="filter_kambing.php" class="btn btn-secondary btn-sm px-4">🔄 Reset</a>
            </div>
        </form>
    </div>

    <?php if ($pesan_validasi): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($pesan_validasi) ?></div>
    <?php endif; ?>

    <?php if ($boleh_tampil): ?>
    <div class="mt-4">
        <h5 class="fw-bold mb-3">Hasil Pencarian Terdekat</h5>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Kambing</th>
                        <th>Skor SMART</th>
                        <th>Kecocokan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($hasil as $i => $h): ?>
                    <tr class="<?= $i === 0 ? 'best-row' : '' ?>">
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($h['kode']) ?></td>
                        <td style="text-align:left"><?= htmlspecialchars($h['nama']) ?></td>
                        <td><?= fmt_score($h['skor']) ?></td>
                        <td><span class="badge bg-success"><?= $h['match_count'] ?> Kriteria Cocok</span></td>
                        <td>
                            <button type="button" class="btn btn-info btn-sm text-white" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#modalDetail<?= $h['id'] ?>">
                                <i class="fas fa-eye"></i> Detail
                            </button>
                        </td>
                    </tr>

                    <div class="modal fade" id="modalDetail<?= $h['id'] ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog">
                        <div class="modal-content text-dark">
                          <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-info-circle me-2"></i>Kriteria Cocok: <?= htmlspecialchars($h['nama']) ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                          </div>
                          <div class="modal-body text-start">
                            <p class="small text-muted mb-3">Kambing ini memenuhi filter kriteria berikut:</p>
                            <ul class="list-group">
                                <?php if (!empty($h['matched_details'])): ?>
                                    <?php foreach ($h['matched_details'] as $detail): ?>
                                        <li class="list-group-item bg-light border-0 mb-1">
                                            <i class="fas fa-check text-success me-2"></i> <?= $detail ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="list-group-item">Tidak ada detail kecocokan kriteria.</li>
                                <?php endif; ?>
                            </ul>
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                          </div>
                        </div>
                      </div>
                    </div>

                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php elseif ($filter_aktif && !$pesan_validasi): ?>
        <div class="alert alert-info">Tidak ada data yang sesuai dengan filter.</div>
    <?php endif; ?>

</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>