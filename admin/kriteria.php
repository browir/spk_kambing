<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/functions.php';

$toleransi = 0.0001;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    /* ---------- Tambah kriteria ---------- */
    if ($aksi === 'tambah') {
        $nama  = trim($_POST['nama'] ?? '');
        $bobot = (float)str_replace(',', '.', $_POST['bobot'] ?? '0');
        $tipe  = ($_POST['tipe'] ?? '') === 'cost' ? 'cost' : 'benefit';

        if ($nama === '') {
            set_flash('danger', 'Nama kriteria wajib diisi.');
        } elseif ($bobot <= 0 || $bobot > 1) {
            set_flash('danger', 'Bobot harus di antara 0.01 – 1.00.');
        } else {
            $pdo->prepare("INSERT INTO kriteria (nama, tipe, bobot) VALUES (?, ?, ?)")
                ->execute([$nama, $tipe, $bobot]);
            $total = (float)$pdo->query("SELECT SUM(ROUND(bobot, 4)) FROM kriteria")->fetchColumn();
            if (abs($total - 1) > $toleransi) {
                set_flash('warning', "Kriteria ditambahkan, tetapi total bobot sekarang " . number_format($total, 2)
                    . ". Total bobot wajib = 1 sebelum perhitungan SAW. Sesuaikan lewat \"Atur Bobot\".");
            } else {
                set_flash('success', 'Kriteria berhasil ditambahkan. Total bobot = 1.00.');
            }
        }
        redirect('kriteria.php');
    }

    /* ---------- Atur bobot semua kriteria sekaligus (pengganti kelola_bobot) ---------- */
    if ($aksi === 'atur_bobot') {
        $input = $_POST['bobot'] ?? [];
        $total = 0.0;
        $valid = true;
        foreach ($input as $v) {
            $v = str_replace(',', '.', trim((string)$v));
            if (!is_numeric($v) || (float)$v <= 0 || (float)$v > 1) { $valid = false; break; }
            $total += (float)$v;
        }
        if (!$valid || !$input) {
            set_flash('danger', 'Setiap bobot harus berupa angka di antara 0.01 – 1.00.');
        } elseif (abs($total - 1) > $toleransi) {
            set_flash('danger', 'Bobot tidak disimpan: total bobot wajib = 1 (input Anda: ' . format_angka($total, 4) . ').');
        } else {
            $up = $pdo->prepare("UPDATE kriteria SET bobot = ? WHERE kriteria_id = ?");
            $pdo->beginTransaction();
            foreach ($input as $id => $v) {
                $up->execute([round((float)str_replace(',', '.', $v), 4), (int)$id]);
            }
            $pdo->commit();
            set_flash('success', 'Bobot seluruh kriteria berhasil disimpan. Total bobot = 1.00.');
        }
        redirect('kriteria.php');
    }

    /* ---------- Hapus kriteria ---------- */
    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("SELECT nama FROM kriteria WHERE kriteria_id = ?");
        $st->execute([$id]);
        $nama = $st->fetchColumn();
        if ($nama !== false) {
            // sub_kriteria & penilaian ikut terhapus (ON DELETE CASCADE)
            $pdo->prepare("DELETE FROM kriteria WHERE kriteria_id = ?")->execute([$id]);
            set_flash('success', "Kriteria '{$nama}' berhasil dihapus. Periksa kembali total bobot.");
        } else {
            set_flash('danger', 'Kriteria tidak ditemukan.');
        }
        redirect('kriteria.php');
    }
}

$kriteriaList = $pdo->query("
    SELECT k.kriteria_id, k.nama, k.tipe, ROUND(k.bobot, 4) AS bobot,
           (SELECT COUNT(*) FROM sub_kriteria s WHERE s.kriteria_id = k.kriteria_id) AS sub_count
    FROM kriteria k
    ORDER BY k.kriteria_id ASC
")->fetchAll(PDO::FETCH_ASSOC);
$kode       = kode_kriteria($kriteriaList);
$totalBobot = array_sum(array_map('floatval', array_column($kriteriaList, 'bobot')));

$title = 'Manajemen Kriteria';
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <style>
        .content { min-height: 100vh; display: flex; flex-direction: column; }
        .table thead th { background: #343a40; color: #fff; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div id="toast-container"></div>

<div class="content">
    <div class="container-fluid flex-grow-1">
        <h3 class="fw-bold mb-4">
            <i class="fas fa-project-diagram me-2"></i> Manajemen Kriteria (SAW)
        </h3>

        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3 text-primary">Tambah Kriteria</h5>
            <form method="post" class="row g-3 align-items-center bg-light p-3 rounded">
                <input type="hidden" name="aksi" value="tambah">
                <div class="col-md-4">
                    <input type="text" name="nama" class="form-control" placeholder="Nama Kriteria" required maxlength="100">
                </div>
                <div class="col-md-3">
                    <input type="number" name="bobot" class="form-control" step="0.01" min="0.01" max="1" placeholder="Bobot (0.01 – 1)" required>
                </div>
                <div class="col-md-3">
                    <select name="tipe" class="form-select">
                        <option value="benefit">Benefit</option>
                        <option value="cost">Cost</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-success w-100">
                        <i class="fas fa-plus-circle me-1"></i> Tambah
                    </button>
                </div>
            </form>
            <small class="text-muted mt-2">
                Kriteria tanpa sub kriteria diisi dengan nilai aktual (contoh: Berat dalam gram, Panjang dalam cm).
                Kriteria dengan sub kriteria diisi lewat pilihan (dropdown).
            </small>
        </div>

        <div class="card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h5 class="fw-bold mb-0 text-info">Daftar Kriteria</h5>
                <?php if ($kriteriaList): ?>
                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#aturBobot">
                    <i class="fas fa-sliders-h me-1"></i> Atur Bobot
                </button>
                <?php endif; ?>
            </div>

            <?php if (abs($totalBobot - 1) > $toleransi && $kriteriaList): ?>
                <div class="alert alert-danger py-2">
                    Total bobot saat ini <strong><?= number_format($totalBobot, 2) ?></strong>. Total bobot wajib = 1 agar perhitungan SAW dapat dijalankan.
                </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-bordered table-hover text-center">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Tipe</th>
                            <th>Cara Input</th>
                            <th>Sub Kriteria</th>
                            <th>Bobot</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kriteriaList as $k):
                            $info = info_kriteria_aktual($k['nama']); ?>
                        <tr>
                            <td class="fw-bold"><?= $kode[$k['kriteria_id']] ?></td>
                            <td class="text-start"><?= e($k['nama']) ?></td>
                            <td>
                                <span class="badge <?= $k['tipe'] === 'benefit' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= ucfirst(e($k['tipe'])) ?>
                                </span>
                            </td>
                            <td class="small">
                                <?php if ($k['sub_count'] > 0): ?>
                                    Pilihan sub kriteria
                                <?php else: ?>
                                    Nilai aktual<?= $info['satuan'] ? ' (' . $info['satuan'] . ', ideal ' . $info['min'] . '–' . $info['max'] . ')' : '' ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="sub_kriteria.php?kriteria_id=<?= (int)$k['kriteria_id'] ?>" class="btn btn-info btn-sm">
                                    Kelola (<?= (int)$k['sub_count'] ?>)
                                </a>
                            </td>
                            <td><?= number_format((float)$k['bobot'], 2) ?></td>
                            <td class="text-nowrap">
                                <a href="kriteria_edit.php?id=<?= (int)$k['kriteria_id'] ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Ubah
                                </a>
                                <button type="button" class="btn btn-danger btn-sm btn-hapus"
                                        data-action="kriteria.php"
                                        data-id="<?= (int)$k['kriteria_id'] ?>"
                                        data-pesan="Hapus kriteria <?= e($k['nama']) ?> beserta sub kriteria dan seluruh nilai penilaiannya?">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$kriteriaList): ?>
                        <tr><td colspan="7" class="text-muted">Belum ada data.</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end fw-bold">Total Bobot</td>
                            <td class="<?= abs($totalBobot - 1) > $toleransi ? 'text-danger' : 'text-success' ?> fw-bold">
                                <?= number_format($totalBobot, 2) ?>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <?php if ($kriteriaList): ?>
            <div class="collapse mt-3" id="aturBobot">
                <form method="post" class="bg-light p-3 rounded border" id="formBobot">
                    <input type="hidden" name="aksi" value="atur_bobot">
                    <h6 class="fw-bold mb-3">Atur Bobot Semua Kriteria (total wajib = 1)</h6>
                    <div class="row g-3">
                        <?php foreach ($kriteriaList as $k): ?>
                        <div class="col-md-2 col-6">
                            <label class="form-label small mb-1"><?= $kode[$k['kriteria_id']] ?> – <?= e($k['nama']) ?></label>
                            <input type="number" step="0.01" min="0.01" max="1" class="form-control input-bobot"
                                   name="bobot[<?= (int)$k['kriteria_id'] ?>]"
                                   value="<?= number_format((float)$k['bobot'], 2, '.', '') ?>" required>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <span>Total: <strong id="totalBobotInput"></strong></span>
                        <button class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Bobot</button>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
<script>
(function () {
    const inputs = document.querySelectorAll('.input-bobot');
    const out = document.getElementById('totalBobotInput');
    if (!out) return;
    function hitung() {
        let t = 0;
        inputs.forEach(i => t += parseFloat(i.value || 0));
        out.textContent = t.toFixed(2);
        out.className = Math.abs(t - 1) < 0.0001 ? 'text-success' : 'text-danger';
    }
    inputs.forEach(i => i.addEventListener('input', hitung));
    hitung();
})();
</script>
</body>
</html>
