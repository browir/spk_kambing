<?php
/**
 * Halaman Folder Pemijahan (dipakai admin/pemijahan.php dan user/pemijahan.php).
 * Sebelum include: require_role(...) sudah dipanggil.
 * Admin melihat & mengelola semua folder; pembudidaya hanya folder miliknya.
 * Daftar dikelompokkan per tahun; tiap folder menampilkan label periodenya
 * (mingguan / bulanan / tahunan / rentang tanggal).
 */
require_once __DIR__ . '/pemijahan.php';

$is_admin = pemijahan_is_admin();
$uid      = current_user_id();

/* ---------- Hapus folder ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $folder = ambil_pemijahan($pdo, (int)($_POST['id'] ?? 0));
    if ($folder) {
        // pemijahan_detail & pemijahan_nilai ikut terhapus (ON DELETE CASCADE);
        // folder salinannya tetap ada dengan id_sumber = NULL.
        $pdo->prepare("DELETE FROM pemijahan WHERE id_pemijahan = ?")->execute([(int)$folder['id_pemijahan']]);
        set_flash('success', "Folder \"{$folder['nama_folder']}\" berhasil dihapus.");
    } else {
        set_flash('danger', 'Folder pemijahan tidak ditemukan.');
    }
    redirect('pemijahan.php');
}

/* ---------- Filter periode tahun ---------- */
$where  = [];
$params = [];
if (!$is_admin) {
    $where[]  = 'p.id_user = ?';
    $params[] = $uid;
}

$stTahun = $pdo->prepare("SELECT DISTINCT p.tahun FROM pemijahan p"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY p.tahun DESC");
$stTahun->execute($params);
$tahunAda = array_map('intval', $stTahun->fetchAll(PDO::FETCH_COLUMN));

$filter_tahun = (int)($_GET['tahun'] ?? 0);
if ($filter_tahun && in_array($filter_tahun, $tahunAda, true)) {
    $where[]  = 'p.tahun = ?';
    $params[] = $filter_tahun;
} else {
    $filter_tahun = 0;
}

$filter_jenis = (string)($_GET['jenis'] ?? '');
if (isset(PEMIJAHAN_JENIS_PERIODE[$filter_jenis])) {
    $where[]  = 'p.jenis_periode = ?';
    $params[] = $filter_jenis;
} else {
    $filter_jenis = '';
}

$sql = "SELECT p.id_pemijahan, p.nama_folder, p.jenis_periode, p.tanggal_mulai, p.tanggal_selesai,
               p.tahun, p.tanggal_pelaksanaan, p.keterangan, p.status, p.id_sumber, p.id_user, u.username,
               s.nama_folder AS nama_sumber, s.jenis_periode AS jenis_sumber,
               s.tanggal_mulai AS mulai_sumber, s.tanggal_selesai AS selesai_sumber, s.tahun AS tahun_sumber,
               (SELECT COUNT(*) FROM pemijahan_detail d WHERE d.id_pemijahan = p.id_pemijahan) AS jumlah_induk,
               (SELECT d.nama_alternatif FROM pemijahan_detail d
                 WHERE d.id_pemijahan = p.id_pemijahan AND d.peringkat IS NOT NULL
                 ORDER BY d.peringkat ASC LIMIT 1) AS induk_terbaik,
               (SELECT d.nilai_preferensi FROM pemijahan_detail d
                 WHERE d.id_pemijahan = p.id_pemijahan AND d.peringkat IS NOT NULL
                 ORDER BY d.peringkat ASC LIMIT 1) AS nilai_terbaik
        FROM pemijahan p
        JOIN users u ON u.user_id = p.id_user
        LEFT JOIN pemijahan s ON s.id_pemijahan = p.id_sumber"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY p.tahun DESC, p.tanggal_mulai DESC, p.id_pemijahan DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

$kolom = $is_admin ? 9 : 8;
$title = 'Folder Pemijahan';
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/header.php'; ?>
    <style>
        .content { min-height: 100vh; display: flex; flex-direction: column; }
        .table thead th { font-size: .875rem; background-color: #343a40; color: #fff; }
        .table tbody td { font-size: .875rem; }
        .baris-tahun td { background: #e9ecef !important; font-weight: bold; text-align: left; }
    </style>
</head>
<body>

<?php include __DIR__ . '/navbar.php'; ?>

<div id="toast-container"></div>

<div class="content">
    <div class="container-fluid flex-grow-1">
        <h3 class="fw-bold mb-2"><i class="fas fa-folder-open me-2"></i> Folder Pemijahan</h3>
        <p class="text-muted">
            Arsip pemilihan induk ikan gabus untuk pemijahan per periode (mingguan, bulanan, tahunan, atau rentang tanggal). Hasil perhitungan SAW disimpan ke folder
            dari halaman <?= $is_admin ? '<a href="perhitungan.php">Perhitungan SAW</a> atau ' : '' ?><a href="laporan.php">Laporan</a>,
            dan data folder dapat digunakan kembali untuk periode berikutnya.
        </p>

        <div class="card p-4">
            <form method="get" class="d-flex gap-2 mb-4 align-items-center bg-light p-3 rounded shadow-sm flex-wrap">
                <label class="small fw-bold mb-0" for="tahun">Tahun</label>
                <select name="tahun" id="tahun" class="form-select form-select-sm" style="max-width:160px;" onchange="this.form.submit()">
                    <option value="">Semua tahun</option>
                    <?php foreach ($tahunAda as $t): ?>
                        <option value="<?= $t ?>" <?= $filter_tahun === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
                <label class="small fw-bold mb-0 ms-2" for="jenis">Jenis Periode</label>
                <select name="jenis" id="jenis" class="form-select form-select-sm" style="max-width:180px;" onchange="this.form.submit()">
                    <option value="">Semua jenis</option>
                    <?php foreach (PEMIJAHAN_JENIS_PERIODE as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $filter_jenis === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
                <a href="pemijahan.php" class="btn btn-secondary btn-sm"><i class="fas fa-sync"></i> Reset</a>
                <a href="pemijahan_form.php" class="btn btn-success btn-sm ms-auto"><i class="fas fa-plus"></i> Tambah Folder</a>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle text-center">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Folder</th>
                            <th>Periode</th>
                            <th>Tanggal Pelaksanaan</th>
                            <th>Status</th>
                            <th>Jumlah Induk</th>
                            <th>Induk Terbaik (V<sub>i</sub>)</th>
                            <?php if ($is_admin): ?><th>Pemilik</th><?php endif; ?>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $tahunSebelum = null; foreach ($rows as $i => $r):
                            $fid = (int)$r['id_pemijahan'];
                            [$label, $badge] = status_pemijahan($r['status']);
                            if ((int)$r['tahun'] !== $tahunSebelum): $tahunSebelum = (int)$r['tahun']; ?>
                            <tr class="baris-tahun">
                                <td colspan="<?= $kolom ?>"><i class="fas fa-calendar-alt me-2"></i> Tahun <?= $tahunSebelum ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td class="text-start">
                                    <i class="fas fa-folder text-warning me-1"></i>
                                    <strong><?= e($r['nama_folder']) ?></strong>
                                    <?php if ($sumber = periode_sumber($r)): ?>
                                        <br><small class="text-muted">Salinan dari: <?= e($sumber['nama_folder']) ?> (<?= e(label_periode($sumber)) ?>)</small>
                                    <?php endif; ?>
                                    <?php if ($r['keterangan'] !== null && $r['keterangan'] !== ''): ?>
                                        <br><small class="text-muted"><?= e(mb_strimwidth($r['keterangan'], 0, 80, '…')) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-dark mb-1"><?= e(PEMIJAHAN_JENIS_PERIODE[$r['jenis_periode']]) ?></span><br>
                                    <?php if ($r['jenis_periode'] !== 'rentang'): ?><strong><?= e(label_periode($r)) ?></strong><br><?php endif; ?>
                                    <small class="text-muted"><?= e(rentang_periode_teks($r)) ?></small>
                                </td>
                                <td class="text-nowrap"><?= e(tanggal_indo($r['tanggal_pelaksanaan'])) ?></td>
                                <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
                                <td><?= (int)$r['jumlah_induk'] ?></td>
                                <td>
                                    <?php if ($r['induk_terbaik'] !== null): ?>
                                        <?= e($r['induk_terbaik']) ?> (<?= number_format((float)$r['nilai_terbaik'], 4, '.', '') ?>)
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($is_admin): ?><td><?= e($r['username']) ?></td><?php endif; ?>
                                <td class="text-nowrap">
                                    <a href="pemijahan_detail.php?id=<?= $fid ?>" class="btn btn-primary btn-sm" title="Detail"><i class="fas fa-eye"></i></a>
                                    <?php if ((int)$r['jumlah_induk'] > 0): ?>
                                    <a href="pemijahan_form.php?salin=<?= $fid ?>" class="btn btn-info btn-sm text-white" title="Gunakan untuk periode baru"><i class="fas fa-copy"></i></a>
                                    <?php endif; ?>
                                    <a href="pemijahan_form.php?id=<?= $fid ?>" class="btn btn-warning btn-sm" title="Ubah"><i class="fas fa-edit"></i></a>
                                    <button type="button" class="btn btn-danger btn-sm btn-hapus" title="Hapus"
                                            data-action="pemijahan.php" data-id="<?= $fid ?>"
                                            data-pesan="Hapus folder <?= e($r['nama_folder']) ?> (<?= e(label_periode($r)) ?>) beserta seluruh data arsipnya?">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$rows): ?>
                            <tr><td colspan="<?= $kolom ?>" class="text-muted py-4">Belum ada folder pemijahan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <small class="text-muted">
                <span class="badge bg-secondary">Rencana</span> belum ada hasil SAW tersimpan &middot;
                <span class="badge bg-success">Selesai</span> hasil SAW sudah tersimpan &middot;
                <i class="fas fa-copy text-info"></i> gunakan data folder untuk periode berikutnya.
            </small>
        </div>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
</div>

<?php include __DIR__ . '/scripts.php'; ?>
</body>
</html>
