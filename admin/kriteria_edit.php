<?php

require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';

$error = '';
$success = '';
$warning = ''; 


$id = (int)($_GET['id'] ?? $_POST['update_id'] ?? 0);

if ($id <= 0) {
    header("Location: kriteria.php?error=" . urlencode("ID Kriteria tidak valid."));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_kriteria'])) {
    $nama = trim($_POST['nama'] ?? '');
    $bobot_raw = $_POST['bobot'] ?? '';
    $tipe = trim($_POST['tipe'] ?? 'benefit');
    $tolerance = 0.0001;

    // Validasi dasar
    if ($nama === '') {
        $error = 'Nama kriteria wajib diisi.';
    } else {
        
        $bobot_raw = str_replace(',', '.', trim($bobot_raw));
        if ($bobot_raw === '' || !is_numeric($bobot_raw)) {
            $error = 'Bobot tidak valid. Masukkan angka (mis. 0.19).';
        } else {
            $bobot = (float)$bobot_raw;
            if ($bobot <= 0) {
                $error = 'Bobot harus lebih besar dari 0.';
            } elseif ($bobot > 1.0) {
                $error = 'Bobot kriteria tunggal tidak boleh lebih dari 1.';
            } else {
                $tipe = strtolower($tipe) === 'cost' ? 'cost' : 'benefit';

                try {
                    
                    $stmt = $pdo->query("SELECT id, bobot FROM kriteria");
                    $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    $total_bobot = 0.0;
                    foreach ($all as $k) {
                        
                        if ((int)$k['id'] === $id) {
                            $total_bobot += $bobot;
                        } else {
                            $total_bobot += (float)$k['bobot'];
                        }
                    }

                    
                    $upd = $pdo->prepare("UPDATE kriteria SET nama = ?, bobot = ?, tipe = ? WHERE id = ?");
                    $upd->execute([$nama, $bobot, $tipe, $id]);
                    
                    
                    if (abs($total_bobot - 1.0) > $tolerance) {
                        
                        $warning = "⚠️ Perubahan Berhasil! Namun, total bobot saat ini = " . number_format($total_bobot, 2) . " (seharusnya 1.00).";
                    } else {
                        
                        $success = "Kriteria berhasil diupdate. Total bobot = 1.00.";
                    }
                    
                    
                    $kriteria = ['id' => $id, 'nama' => $nama, 'bobot' => $bobot, 'tipe' => $tipe];

                } catch (PDOException $e) {
                    $error = 'Terjadi kesalahan saat update database.';
                }
            }
        }
    }
}

// ========== AMBIL DATA KRITERIA UNTUK TAMPILAN FORM ==========
// Ambil data untuk diisi di form.
if (!isset($kriteria) || (isset($_GET['id'])) || ($error && !isset($_POST['update_kriteria'])) ) { 
    $stmt = $pdo->prepare("SELECT id, nama, bobot, tipe FROM kriteria WHERE id = ?");
    $stmt->execute([$id]);
    $kriteria = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$kriteria) {
        header("Location: kriteria.php?error=" . urlencode("Data kriteria tidak ditemukan."));
        exit;
    }
}

// Jika terjadi error validasi, gunakan data dari POST untuk mengisi ulang form
if ($error && isset($_POST['update_kriteria'])) { 
    $kriteria['nama'] = $nama ?? $kriteria['nama'];
    $kriteria['bobot'] = $bobot_raw ?? $kriteria['bobot'];
    $kriteria['tipe'] = $tipe ?? $kriteria['tipe'];
}

?>
<!doctype html>
<html lang="id">
<head>
<?php include __DIR__.'/../inc/header.php'; ?>
<style>
.content { margin-left: 260px; padding: 20px; transition: margin-left 0.3s ease; position: relative; }
.sidebar.collapsed ~ .content { margin-left: 70px; }
.card { border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
</style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
    <div class="container-fluid">
        <div class="card p-4 mx-auto" style="max-width: 600px;">
            <h3 class="mb-4"><i class="fas fa-edit"></i> Ubah Kriteria</h3>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= nl2br(htmlspecialchars($error)) ?></div>
            <?php elseif ($warning): ?>
                <div class="alert alert-warning"><?= nl2br(htmlspecialchars($warning)) ?></div>
                <a href="kriteria.php" class="btn btn-sm btn-primary mb-3">
                    <i class="fas fa-arrow-left"></i> Kembali ke Kriteria
                </a>
            <?php elseif ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <a href="kriteria.php" class="btn btn-sm btn-primary mb-3">
                    <i class="fas fa-arrow-left"></i> Kembali ke Kriteria
                </a>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="update_kriteria" value="1">
                <input type="hidden" name="update_id" value="<?= htmlspecialchars($kriteria['id']) ?>">
                
                <div class="mb-3">
                    <label for="nama" class="form-label">Nama Kriteria</label>
                    <input type="text" name="nama" id="nama" class="form-control" value="<?= htmlspecialchars($kriteria['nama']) ?>" required>
                </div>
                
                <div class="mb-3">
                    <label for="bobot" class="form-label">Bobot (0 - 1)</label>
                    <input type="text" name="bobot" id="bobot" class="form-control" 
                           value="<?= number_format((float)$kriteria['bobot'], 2, '.', '') ?>" 
                           placeholder="0.00 - 1.00" step="0.01" required>
                </div>
                
                <div class="mb-3">
                    <label for="tipe" class="form-label">Tipe</label>
                    <select name="tipe" id="tipe" class="form-control" required>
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

</body>
</html>