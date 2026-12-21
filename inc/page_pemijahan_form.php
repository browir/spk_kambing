<?php
/**
 * Form folder pemijahan (dipakai admin/pemijahan_form.php dan user/pemijahan_form.php).
 * Tiga mode:
 *   pemijahan_form.php            → tambah folder baru
 *   pemijahan_form.php?id=ID      → ubah folder
 *   pemijahan_form.php?salin=ID   → "Gunakan untuk periode baru": salin data folder ID
 *                                   ke folder baru pada periode berikutnya
 * Sebelum include: require_role(...) sudah dipanggil.
 */
require_once __DIR__ . '/pemijahan.php';

$id_ubah  = (int)($_GET['id'] ?? 0);
$id_salin = (int)($_GET['salin'] ?? 0);
$mode     = $id_salin ? 'salin' : ($id_ubah ? 'ubah' : 'tambah');

$folder = null;   // folder yang diubah
$sumber = null;   // folder asal (mode salin)
if ($mode === 'ubah') {
    $folder = ambil_pemijahan($pdo, $id_ubah);
    if (!$folder) {
        set_flash('danger', 'Folder pemijahan tidak ditemukan.');
        redirect('pemijahan.php');
    }
} elseif ($mode === 'salin') {
    $sumber = ambil_pemijahan($pdo, $id_salin);
    if (!$sumber) {
        set_flash('danger', 'Folder pemijahan asal tidak ditemukan.');
        redirect('pemijahan.php');
    }
    if (jumlah_detail_pemijahan($pdo, $id_salin) === 0) {
        set_flash('danger', 'Folder asal belum berisi data induk, sehingga belum bisa digunakan untuk periode baru.');
        redirect('pemijahan.php');
    }
}

/** Isian form dari periode tersimpan (untuk mengisi dropdown). */
function isian_dari_periode($jenis, $mulai, $selesai, $tahun) {
    $d = new DateTime($mulai);
    return [
        'jenis_periode'   => $jenis,
        'tahun'           => (string)$tahun,
        'bulan'           => (string)(int)$d->format('n'),
        'minggu'          => (string)(int)$d->format('W'),
        'tanggal_mulai'   => $mulai,
        'tanggal_selesai' => $selesai,
    ];
}

/**
 * Periode berikutnya (jenis sama) yang dimulai setelah folder asal berakhir
 * dan belum lewat dari hari ini. Hanya untuk nilai awal form salin.
 */
function periode_berikutnya(array $src) {
    $dasar = (new DateTime($src['tanggal_selesai']))->modify('+1 day');
    $hari_ini = new DateTime(date('Y-m-d'));
    if ($dasar < $hari_ini) $dasar = $hari_ini;

    switch ($src['jenis_periode']) {
        case 'tahunan':
            $y = (int)$dasar->format('Y');
            return isian_dari_periode('tahunan', "$y-01-01", "$y-12-31", $y);
        case 'bulanan':
            $awal = $dasar->format('Y-m-01');
            return isian_dari_periode('bulanan', $awal, date('Y-m-t', strtotime($awal)), (int)$dasar->format('Y'));
        case 'mingguan':
            $y = (int)$dasar->format('o');
            $senin = (new DateTime())->setISODate($y, (int)$dasar->format('W'), 1);
            // Bila Senin minggu itu masih di dalam periode asal, pakai minggu sesudahnya.
            if ($senin->format('Y-m-d') <= $src['tanggal_selesai']) $senin->modify('+7 days');
            $mulai = $senin->format('Y-m-d');
            $y = (int)$senin->format('o');
            return isian_dari_periode('mingguan', $mulai, $senin->modify('+6 days')->format('Y-m-d'), $y);
        default:
            $hari = (int)(new DateTime($src['tanggal_mulai']))->diff(new DateTime($src['tanggal_selesai']))->days;
            $mulai = $dasar->format('Y-m-d');
            return isian_dari_periode('rentang', $mulai, $dasar->modify("+{$hari} days")->format('Y-m-d'), (int)substr($mulai, 0, 4));
    }
}

/* ---------- Nilai awal form ---------- */
if ($mode === 'ubah') {
    $isian = isian_dari_periode($folder['jenis_periode'], $folder['tanggal_mulai'], $folder['tanggal_selesai'], $folder['tahun']) + [
        'nama_folder'         => $folder['nama_folder'],
        'tanggal_pelaksanaan' => $folder['tanggal_pelaksanaan'],
        'keterangan'          => (string)$folder['keterangan'],
    ];
} elseif ($mode === 'salin') {
    $isian = periode_berikutnya($sumber);
    $isian += [
        'nama_folder'         => mb_substr($sumber['nama_folder'] . ' (lanjutan)', 0, 100),
        'tanggal_pelaksanaan' => max($isian['tanggal_mulai'], date('Y-m-d')),
        'keterangan'          => 'Data awal disalin dari folder "' . $sumber['nama_folder'] . '" (' . label_periode($sumber) . ').',
    ];
} else {
    $hari_ini = date('Y-m-d');
    $isian = isian_dari_periode('tahunan', date('Y-01-01'), date('Y-12-31'), date('Y'));
    $isian['bulan']  = (string)(int)date('n');
    $isian['minggu'] = (string)(int)date('W');
    $isian['tanggal_mulai'] = $isian['tanggal_selesai'] = $hari_ini;
    $isian += ['nama_folder' => '', 'tanggal_pelaksanaan' => $hari_ini, 'keterangan' => ''];
}

$tahunList = daftar_tahun_periode($mode === 'ubah' ? (int)$folder['tahun'] : null);

/* ---------- Simpan ---------- */
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $opsi = [];
    if ($mode === 'ubah') {
        $pemilik = (int)$folder['id_user'];
        $opsi['id_kecuali']   = (int)$folder['id_pemijahan'];
        $opsi['periode_lama'] = $folder;
        if ($folder['id_sumber'] && $folder['selesai_sumber']) $opsi['setelah'] = $folder['selesai_sumber'];
    } elseif ($mode === 'salin') {
        $pemilik = (int)$sumber['id_user'];   // folder salinan tetap milik pemilik folder asal
        $opsi['setelah'] = $sumber['tanggal_selesai'];
    } else {
        $pemilik = current_user_id();
    }

    $v = validasi_form_pemijahan($pdo, $_POST, $pemilik, $opsi);
    $errors = $v['errors'];
    $data   = $v['data'];

    if (!$errors) {
        try {
            if ($mode === 'tambah') {
                $pdo->prepare("
                    INSERT INTO pemijahan (nama_folder, jenis_periode, tanggal_mulai, tanggal_selesai, tahun,
                                           tanggal_pelaksanaan, keterangan, status, id_user)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'rencana', ?)
                ")->execute([
                    $data['nama_folder'], $data['jenis_periode'], $data['tanggal_mulai'], $data['tanggal_selesai'],
                    $data['tahun'], $data['tanggal_pelaksanaan'], $data['keterangan'] !== '' ? $data['keterangan'] : null,
                    $pemilik,
                ]);
                set_flash('success', "Folder \"{$data['nama_folder']}\" berhasil ditambahkan.");
                redirect('pemijahan.php');
            } elseif ($mode === 'ubah') {
                $pdo->prepare("
                    UPDATE pemijahan
                    SET nama_folder = ?, jenis_periode = ?, tanggal_mulai = ?, tanggal_selesai = ?, tahun = ?,
                        tanggal_pelaksanaan = ?, keterangan = ?
                    WHERE id_pemijahan = ?
                ")->execute([
                    $data['nama_folder'], $data['jenis_periode'], $data['tanggal_mulai'], $data['tanggal_selesai'],
                    $data['tahun'], $data['tanggal_pelaksanaan'], $data['keterangan'] !== '' ? $data['keterangan'] : null,
                    (int)$folder['id_pemijahan'],
                ]);
                set_flash('success', "Folder \"{$data['nama_folder']}\" berhasil diperbarui.");
                redirect('pemijahan.php');
            } else {
                $baru = salin_folder_pemijahan($pdo, $sumber, $data);
                set_flash('success', "Data folder \"{$sumber['nama_folder']}\" berhasil digunakan untuk periode "
                    . label_periode($data) . " pada folder \"{$data['nama_folder']}\".");
                redirect('pemijahan_detail.php?id=' . $baru);
            }
        } catch (PDOException $ex) {
            error_log('Simpan folder pemijahan gagal: ' . $ex->getMessage());
            $errors[] = 'Gagal menyimpan folder pemijahan.';
        }
    }

    // isi ulang form dari POST
    foreach (['nama_folder', 'jenis_periode', 'tahun', 'bulan', 'minggu', 'tanggal_mulai', 'tanggal_selesai',
              'tanggal_pelaksanaan', 'keterangan'] as $f) {
        $isian[$f] = trim((string)($_POST[$f] ?? ''));
    }
}

$judul = ['tambah' => 'Tambah Folder Pemijahan', 'ubah' => 'Ubah Folder Pemijahan', 'salin' => 'Gunakan untuk Periode Baru'][$mode];
$title = $judul;
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/header.php'; ?>
    <style>
        .card-container { max-width: 900px; margin: 0 auto; }
        .grup-periode { display: none; }
    </style>
</head>
<body>

<?php include __DIR__ . '/navbar.php'; ?>

<div class="content">
<div class="container-fluid">
<div class="card p-4 card-container">

    <h4 class="mb-3">
        <?php if ($mode === 'tambah'): ?>
            <i class="fas fa-folder-plus text-success me-2"></i> Tambah Folder Pemijahan
        <?php elseif ($mode === 'ubah'): ?>
            <i class="fas fa-edit text-warning me-2"></i> Ubah Folder Pemijahan
        <?php else: ?>
            <i class="fas fa-copy text-info me-2"></i> Gunakan Data Folder untuk Periode Baru
        <?php endif; ?>
    </h4>

    <?php if ($mode === 'salin'): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle me-1"></i>
        Data induk dan nilai kriteria dari folder <strong><?= e($sumber['nama_folder']) ?></strong>
        (<?= e(label_periode($sumber)) ?>, <?= e(rentang_periode_teks($sumber)) ?>) akan disalin sebagai data awal folder baru
        berstatus <span class="badge bg-secondary">Rencana</span>. Periode baru harus dimulai setelah
        <?= e(tanggal_indo($sumber['tanggal_selesai'])) ?>.
    </div>
    <?php endif; ?>

    <?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="post" class="row g-3" id="formPemijahan">
        <div class="col-md-8">
            <label class="form-label fw-bold" for="nama_folder">Nama Folder</label>
            <input type="text" name="nama_folder" id="nama_folder" class="form-control" maxlength="100" required
                   value="<?= e($isian['nama_folder']) ?>" placeholder="Pemijahan Induk Gabus Januari 2027">
        </div>
        <div class="col-md-4">
            <label class="form-label fw-bold" for="jenis_periode">Jenis Periode</label>
            <select name="jenis_periode" id="jenis_periode" class="form-select" required>
                <?php foreach (PEMIJAHAN_JENIS_PERIODE as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $isian['jenis_periode'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Pilihan periode sesuai jenis -->
        <div class="col-md-4 grup-periode" data-jenis="mingguan">
            <label class="form-label fw-bold" for="minggu">Minggu ke-</label>
            <select name="minggu" id="minggu" class="form-select">
                <?php for ($w = 1; $w <= 53; $w++): ?>
                    <option value="<?= $w ?>" <?= (string)$w === (string)$isian['minggu'] ? 'selected' : '' ?>><?= $w ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-4 grup-periode" data-jenis="bulanan">
            <label class="form-label fw-bold" for="bulan">Bulan</label>
            <select name="bulan" id="bulan" class="form-select">
                <?php foreach (PEMIJAHAN_NAMA_BULAN as $n => $b): ?>
                    <option value="<?= $n ?>" <?= (string)$n === (string)$isian['bulan'] ? 'selected' : '' ?>><?= $b ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 grup-periode" data-jenis="mingguan bulanan tahunan">
            <label class="form-label fw-bold" for="tahun">Tahun</label>
            <select name="tahun" id="tahun" class="form-select">
                <?php foreach ($tahunList as $t): ?>
                    <option value="<?= $t ?>" <?= (string)$t === (string)$isian['tahun'] ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 grup-periode" data-jenis="rentang">
            <label class="form-label fw-bold" for="tanggal_mulai">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control"
                   value="<?= e($isian['tanggal_mulai']) ?>">
        </div>
        <div class="col-md-4 grup-periode" data-jenis="rentang">
            <label class="form-label fw-bold" for="tanggal_selesai">Tanggal Selesai</label>
            <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control"
                   value="<?= e($isian['tanggal_selesai']) ?>">
        </div>

        <div class="col-12">
            <div class="alert alert-light border mb-0 py-2">
                <i class="fas fa-calendar-week me-1"></i> Rentang periode: <strong id="previewPeriode">-</strong>
            </div>
            <div class="form-text">
                Periode dapat dipilih mulai dari periode yang sedang berjalan sampai <?= e(tanggal_indo(batas_akhir_periode())) ?>.
                Minggu memakai penomoran minggu ISO (Senin–Minggu).
            </div>
        </div>

        <div class="col-md-4">
            <label class="form-label fw-bold" for="tanggal_pelaksanaan">Tanggal Pelaksanaan</label>
            <input type="date" name="tanggal_pelaksanaan" id="tanggal_pelaksanaan" class="form-control" required
                   value="<?= e($isian['tanggal_pelaksanaan']) ?>">
            <div class="form-text">Kapan pemilihan induk / pemijahan dilakukan (di dalam periode).</div>
        </div>
        <div class="col-md-8">
            <label class="form-label fw-bold" for="keterangan">Keterangan <small class="text-muted fw-normal">(opsional)</small></label>
            <textarea name="keterangan" id="keterangan" class="form-control" rows="3" maxlength="1000"><?= e($isian['keterangan']) ?></textarea>
        </div>

        <div class="col-12 d-flex justify-content-between mt-4">
            <a href="pemijahan.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Batal</a>
            <button class="btn btn-success">
                <i class="fas fa-<?= $mode === 'salin' ? 'copy' : 'save' ?> me-1"></i>
                <?= $mode === 'salin' ? 'Gunakan untuk Periode Baru' : 'Simpan' ?>
            </button>
        </div>
    </form>
</div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
</div>

<?php include __DIR__ . '/scripts.php'; ?>
<script>
/* Tampilkan pilihan sesuai jenis periode dan pratinjau rentang.
   Batas tanggal sengaja tidak dipasang di browser agar pesan validasi server yang tampil. */
(function () {
    const bulan = <?= json_encode(array_values(PEMIJAHAN_NAMA_BULAN)) ?>;
    const $ = id => document.getElementById(id);
    const pad = n => String(n).padStart(2, '0');
    const iso = d => d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate());
    const indo = s => { const [y, m, d] = s.split('-').map(Number); return d + ' ' + bulan[m - 1] + ' ' + y; };

    function rentang() {
        const jenis = $('jenis_periode').value;
        const y = Number($('tahun').value);
        if (jenis === 'tahunan') return [y + '-01-01', y + '-12-31'];
        if (jenis === 'bulanan') {
            const m = Number($('bulan').value);
            return [y + '-' + pad(m) + '-01', iso(new Date(Date.UTC(y, m, 0)))];
        }
        if (jenis === 'mingguan') {
            const w = Number($('minggu').value);
            const jan4 = new Date(Date.UTC(y, 0, 4));
            const senin = new Date(jan4.getTime() - ((jan4.getUTCDay() || 7) - 1) * 864e5 + (w - 1) * 7 * 864e5);
            // Minggu ke-53 hanya ada bila 28 Desember jatuh pada minggu ke-53
            const des28 = new Date(Date.UTC(y, 11, 28));
            const maksMinggu = Math.round((des28 - new Date(jan4.getTime() - ((jan4.getUTCDay() || 7) - 1) * 864e5)) / (7 * 864e5)) + 1;
            if (w > maksMinggu) return null;
            return [iso(senin), iso(new Date(senin.getTime() + 6 * 864e5))];
        }
        const m = $('tanggal_mulai').value, s = $('tanggal_selesai').value;
        return (m && s && m <= s) ? [m, s] : null;
    }

    function segarkan() {
        const jenis = $('jenis_periode').value;
        document.querySelectorAll('.grup-periode').forEach(el => {
            el.style.display = el.dataset.jenis.split(' ').includes(jenis) ? 'block' : 'none';
        });
        const r = rentang();
        $('previewPeriode').textContent = r ? indo(r[0]) + ' – ' + indo(r[1]) : 'belum valid';
    }

    ['jenis_periode', 'tahun', 'bulan', 'minggu', 'tanggal_mulai', 'tanggal_selesai']
        .forEach(id => $(id).addEventListener('change', segarkan));
    segarkan();
})();
</script>
</body>
</html>
