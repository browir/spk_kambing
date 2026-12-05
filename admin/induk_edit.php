<?php
/**
 * Form tambah / ubah data induk ikan (admin).
 * induk_add.php memakai file ini dengan $mode_tambah = true.
 */
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/functions.php';

$mode_tambah = $mode_tambah ?? false;
$id = $mode_tambah ? 0 : (int)($_GET['id'] ?? 0);

$kriteriaList = ambil_kriteria($pdo);
$subMap       = ambil_sub_kriteria($pdo);
$pembudidaya  = $pdo->query("SELECT user_id, username FROM users WHERE role = 'user' ORDER BY username")
                    ->fetchAll(PDO::FETCH_ASSOC);

if ($mode_tambah) {
    // Nomor berikutnya: angka terbesar pada kode A{n} yang sudah dipakai + 1
    $maks = 0;
    foreach ($pdo->query("SELECT alternatif_id, nama FROM alternatif")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if (preg_match('/^A(\d+)$/', kode_alternatif($r['nama'], $r['alternatif_id']), $m)) $maks = max($maks, (int)$m[1]);
    }
    $data = ['nama' => nama_alternatif_default($maks + 1), 'user_id' => '', 'jumlah_telur' => ''];
    $nilaiSekarang = [];
} else {
    $st = $pdo->prepare("SELECT alternatif_id, nama, user_id, jumlah_telur FROM alternatif WHERE alternatif_id = ?");
    $st->execute([$id]);
    $data = $st->fetch(PDO::FETCH_ASSOC);
    if (!$data) {
        set_flash('danger', 'Data induk tidak ditemukan.');
        redirect('induk.php');
    }
    $nilaiSekarang = ambil_penilaian($pdo, [$id])[$id] ?? [];
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama         = trim($_POST['nama'] ?? '');
    $user_id      = (int)($_POST['user_id'] ?? 0);
    $telur_raw    = trim($_POST['jumlah_telur'] ?? '');
    $input_nilai  = $_POST['nilai'] ?? [];

    if ($nama === '') $errors[] = 'Nama alternatif wajib diisi.';
    if (!in_array($user_id, array_map('intval', array_column($pembudidaya, 'user_id')), true)) {
        $errors[] = 'Pilih pembudidaya pemilik induk.';
    }
    if ($telur_raw !== '' && (!ctype_digit($telur_raw))) {
        $errors[] = 'Jumlah telur harus bilangan bulat ≥ 0 (kosongkan bila belum ada).';
    }
    $cek = $pdo->prepare("SELECT COUNT(*) FROM alternatif WHERE nama = ? AND alternatif_id != ?");
    $cek->execute([$nama, $id]);
    if ($cek->fetchColumn() > 0) $errors[] = "Alternatif {$nama} sudah ada.";
    // Kode (A{n}) diambil dari angka di akhir nama; tidak boleh sama dengan alternatif lain.
    if ($nama !== '') {
        $kode_baru = kode_alternatif($nama, $id ?: null);
        $lain = $pdo->prepare("SELECT alternatif_id, nama FROM alternatif WHERE alternatif_id != ?");
        $lain->execute([$id]);
        foreach ($lain->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (kode_alternatif($r['nama'], $r['alternatif_id']) === $kode_baru) {
                $errors[] = "Kode {$kode_baru} sudah dipakai oleh {$r['nama']}. Gunakan nomor lain di akhir nama.";
                break;
            }
        }
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            $telur = $telur_raw === '' ? null : (int)$telur_raw;
            if ($mode_tambah) {
                $pdo->prepare("INSERT INTO alternatif (nama, user_id, jumlah_telur) VALUES (?, ?, ?)")
                    ->execute([$nama, $user_id, $telur]);
                $id = (int)$pdo->lastInsertId();
            } else {
                $pdo->prepare("UPDATE alternatif SET nama = ?, user_id = ?, jumlah_telur = ? WHERE alternatif_id = ?")
                    ->execute([$nama, $user_id, $telur, $id]);
            }

            $hasil = simpan_penilaian($pdo, $id, $kriteriaList, $subMap, $input_nilai, current_user_id(), false);
            if ($hasil['errors']) {
                $pdo->rollBack();
                $errors = $hasil['errors'];
                if ($mode_tambah) $id = 0;
            } else {
                $pdo->commit();
                set_flash('success', $mode_tambah ? "Induk {$nama} berhasil ditambahkan." : "Data induk {$nama} berhasil diperbarui.");
                foreach ($hasil['warnings'] as $w) set_flash('warning', 'Peringatan: ' . $w);
                redirect('induk.php');
            }
        } catch (PDOException $ex) {
            $pdo->rollBack();
            error_log('Simpan induk gagal: ' . $ex->getMessage());
            $errors[] = 'Gagal menyimpan data induk.';
            if ($mode_tambah) $id = 0;
        }
    }

    // isi ulang form dari POST
    $data = ['nama' => $nama, 'user_id' => $user_id, 'jumlah_telur' => $telur_raw];
    $nilaiSekarang = [];
    foreach ($kriteriaList as $kr) {
        $kid = (int)$kr['kriteria_id'];
        $raw = trim((string)($input_nilai[$kid] ?? ''));
        if ($raw === '') continue;
        if (!empty($subMap[$kid])) {
            foreach ($subMap[$kid] as $s) {
                if ((int)$s['id_sub_kriteria'] === (int)$raw) $nilaiSekarang[$kid] = $s['nilai'];
            }
        } else {
            $nilaiSekarang[$kid] = $raw;
        }
    }
}

$wajibIsi = false;
$title = $mode_tambah ? 'Tambah Induk Ikan' : 'Ubah Induk Ikan';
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
        <?php if ($mode_tambah): ?>
            <i class="fas fa-plus-circle text-success me-2"></i> Tambah Induk Ikan Baru
        <?php else: ?>
            <i class="fas fa-edit text-warning me-2"></i> Ubah Data Induk Ikan
        <?php endif; ?>
    </h4>

    <?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <?php if (!$pembudidaya): ?>
    <div class="alert alert-warning">
        Belum ada akun pembudidaya. Tambahkan dulu di menu <a href="pengguna.php">Pengguna</a> (role Pembudidaya).
    </div>
    <?php endif; ?>

    <form method="post" class="row g-3">
        <div class="col-md-4">
            <label class="form-label fw-bold">Alternatif</label>
            <input type="text" name="nama" class="form-control" maxlength="100" required value="<?= e($data['nama']) ?>"
                   placeholder="Induk Ikan Gabus Betina 16">
            <div class="form-text">Kode diambil dari angka di akhir nama, mis. "… Betina 16" → A16.</div>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-bold">Pembudidaya</label>
            <select name="user_id" class="form-select" required>
                <option value="">-- Pilih Pembudidaya --</option>
                <?php foreach ($pembudidaya as $p): ?>
                    <option value="<?= (int)$p['user_id'] ?>" <?= (int)$data['user_id'] === (int)$p['user_id'] ? 'selected' : '' ?>>
                        <?= e($p['username']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-bold">Jumlah Telur <small class="text-muted fw-normal">(opsional, pembanding uji Spearman)</small></label>
            <input type="number" name="jumlah_telur" class="form-control" min="0" step="1" value="<?= e($data['jumlah_telur'] ?? '') ?>">
        </div>

        <hr class="mt-4 mb-0">
        <h5 class="text-primary fw-bold mb-0">Penilaian Kriteria</h5>
        <small class="text-muted mt-1">Boleh dikosongkan; nilai dapat diisi kemudian oleh pembudidaya pemilik induk.</small>

        <?php include __DIR__ . '/../inc/form_penilaian.php'; ?>

        <div class="col-12 d-flex justify-content-between mt-4">
            <a href="induk.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Batal</a>
            <button class="btn btn-success"><i class="fas fa-save me-1"></i> Simpan</button>
        </div>
    </form>
</div>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
</body>
</html>
