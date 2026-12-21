<?php
/**
 * Detail folder pemijahan (dipakai admin/pemijahan_detail.php dan user/pemijahan_detail.php).
 * Menampilkan info folder, bobot kriteria tersimpan, nilai kriteria tiap induk,
 * serta nilai preferensi dan peringkat hasil SAW yang tersimpan (snapshot).
 * Khusus admin: "Muat ke Data Induk" untuk memakai nilai folder sebagai data aktif.
 */
require_once __DIR__ . '/pemijahan.php';

$is_admin = pemijahan_is_admin();
$folder   = ambil_pemijahan($pdo, (int)($_GET['id'] ?? $_POST['id'] ?? 0));
if (!$folder) {
    set_flash('danger', 'Folder pemijahan tidak ditemukan.');
    redirect('pemijahan.php');
}
$fid = (int)$folder['id_pemijahan'];

/* ---------- Muat ke Data Induk (admin) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'muat') {
    if (!$is_admin) {
        set_flash('danger', 'Hanya admin yang dapat memuat data folder ke Data Induk.');
    } elseif (jumlah_detail_pemijahan($pdo, $fid) === 0) {
        set_flash('danger', 'Folder belum berisi data induk.');
    } else {
        try {
            $m = muat_folder_ke_data_induk($pdo, $folder, current_user_id());
            set_flash('success', "Nilai kriteria {$m['dimuat']} induk dari folder \"{$folder['nama_folder']}\" berhasil dimuat ke Data Induk.");
            if ($m['dilewati']) {
                set_flash('warning', "{$m['dilewati']} induk dilewati karena sudah dihapus dari Data Induk.");
            }
        } catch (PDOException $ex) {
            error_log('Muat folder pemijahan gagal: ' . $ex->getMessage());
            set_flash('danger', 'Gagal memuat data folder ke Data Induk.');
        }
    }
    redirect('pemijahan_detail.php?id=' . $fid);
}

/* ---------- Data snapshot ---------- */
$st = $pdo->prepare("
    SELECT DISTINCT n.kriteria_id, n.kode_kriteria, n.nama_kriteria, n.tipe, n.bobot
    FROM pemijahan_nilai n
    JOIN pemijahan_detail d ON d.id_detail = n.id_detail
    WHERE d.id_pemijahan = ?
    ORDER BY CAST(SUBSTRING(n.kode_kriteria, 2) AS UNSIGNED), n.kode_kriteria
");
$st->execute([$fid]);
$kriteria = $st->fetchAll(PDO::FETCH_ASSOC);

$st = $pdo->prepare("
    SELECT id_detail, alternatif_id, kode, nama_alternatif, pemilik, nilai_preferensi, peringkat
    FROM pemijahan_detail
    WHERE id_pemijahan = ?
    ORDER BY peringkat IS NULL, peringkat ASC, id_detail ASC
");
$st->execute([$fid]);
$details = $st->fetchAll(PDO::FETCH_ASSOC);

$st = $pdo->prepare("
    SELECT n.id_detail, n.kode_kriteria, n.nilai
    FROM pemijahan_nilai n
    JOIN pemijahan_detail d ON d.id_detail = n.id_detail
    WHERE d.id_pemijahan = ?
");
$st->execute([$fid]);
$nilai = [];   // [id_detail][kode_kriteria] => nilai
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $n) {
    $nilai[(int)$n['id_detail']][$n['kode_kriteria']] = (float)$n['nilai'];
}

$subMap  = ambil_sub_kriteria($pdo);
$selesai = $folder['status'] === 'selesai';
[$label_status, $badge_status] = status_pemijahan($folder['status']);
$sumber  = periode_sumber($folder);
$kolom   = 3 + ($is_admin ? 1 : 0) + count($kriteria) + ($selesai ? 1 : 0);

$title = 'Detail Folder Pemijahan';
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/header.php'; ?>
    <style>
        .content { min-height: 100vh; display: flex; flex-direction: column; }
        .table thead th { font-size: .875rem; background-color: #343a40; color: #fff; }
        .table tbody td { font-size: .875rem; }
        .info-folder th { width: 200px; font-weight: 600; background: #f8f9fa; }
        @media print { .card { box-shadow: none; } .table-success td { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
    </style>
</head>
<body>

<?php include __DIR__ . '/navbar.php'; ?>

<div id="toast-container"></div>

<div class="content">
    <div class="container-fluid flex-grow-1">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h3 class="fw-bold mb-0"><i class="fas fa-folder-open me-2"></i> Detail Folder Pemijahan</h3>
            <div class="no-print d-flex gap-1 flex-wrap">
                <a href="pemijahan.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
                <?php if ($details): ?>
                    <a href="pemijahan_form.php?salin=<?= $fid ?>" class="btn btn-info btn-sm text-white">
                        <i class="fas fa-copy me-1"></i> Gunakan untuk Periode Baru
                    </a>
                    <?php if ($is_admin): ?>
                    <form method="post" class="d-inline"
                          onsubmit="return confirm('Muat nilai kriteria folder ini ke Data Induk?\nNilai penilaian induk yang ada saat ini akan DITIMPA.');">
                        <input type="hidden" name="id" value="<?= $fid ?>">
                        <button name="aksi" value="muat" class="btn btn-dark btn-sm">
                            <i class="fas fa-file-import me-1"></i> Muat ke Data Induk
                        </button>
                    </form>
                    <?php endif; ?>
                <?php endif; ?>
                <a href="pemijahan_form.php?id=<?= $fid ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit me-1"></i> Ubah</a>
                <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-print me-1"></i> Cetak</button>
            </div>
        </div>

        <!-- Info folder -->
        <div class="card p-4 mb-4">
            <table class="table table-bordered info-folder mb-0">
                <tr><th>Nama Folder</th><td><strong><?= e($folder['nama_folder']) ?></strong></td></tr>
                <tr>
                    <th>Periode</th>
                    <td>
                        <span class="badge bg-dark me-1"><?= e(PEMIJAHAN_JENIS_PERIODE[$folder['jenis_periode']]) ?></span>
                        <?php if ($folder['jenis_periode'] !== 'rentang'): ?><strong><?= e(label_periode($folder)) ?></strong> &middot; <?php endif; ?>
                        <?= e(rentang_periode_teks($folder)) ?>
                    </td>
                </tr>
                <tr><th>Tanggal Pelaksanaan</th><td><?= e(tanggal_indo($folder['tanggal_pelaksanaan'])) ?></td></tr>
                <tr><th>Status</th><td><span class="badge <?= $badge_status ?>"><?= $label_status ?></span></td></tr>
                <?php if ($is_admin): ?><tr><th>Pemilik</th><td><?= e($folder['username']) ?></td></tr><?php endif; ?>
                <?php if ($sumber): ?>
                <tr>
                    <th>Salinan dari</th>
                    <td>
                        <a href="pemijahan_detail.php?id=<?= (int)$folder['id_sumber'] ?>"><?= e($sumber['nama_folder']) ?></a>
                        (<?= e(label_periode($sumber)) ?>)
                    </td>
                </tr>
                <?php endif; ?>
                <tr><th>Keterangan</th><td><?= $folder['keterangan'] !== null && $folder['keterangan'] !== '' ? nl2br(e($folder['keterangan'])) : '-' ?></td></tr>
                <tr><th>Dibuat</th><td><?= e(tanggal_indo($folder['created_at'])) ?></td></tr>
            </table>
        </div>

        <?php if (!$details): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-1"></i>
                Folder ini belum berisi data. Simpan hasil perhitungan SAW ke folder ini melalui halaman
                <?= $is_admin ? '<a href="perhitungan.php">Perhitungan SAW</a> atau ' : '' ?><a href="laporan.php">Laporan</a>.
            </div>
        <?php else: ?>

            <?php if (!$selesai): ?>
            <div class="alert alert-warning">
                <i class="fas fa-hourglass-half me-1"></i>
                Folder berstatus <strong>Rencana</strong>: berisi data awal induk dan nilai kriteria<?= $sumber ? ' dari folder ' . e($sumber['nama_folder']) : '' ?>,
                belum ada hasil SAW. <?= $is_admin
                    ? 'Gunakan tombol <strong>Muat ke Data Induk</strong>, perbarui nilai pada menu Data Induk Ikan, lalu simpan hasil perhitungan SAW ke folder ini.'
                    : 'Perbarui nilai induk pada menu Penilaian Induk Ikan, lalu simpan hasil SAW dari halaman Laporan ke folder ini.' ?>
            </div>
            <?php endif; ?>

            <!-- Bobot kriteria tersimpan -->
            <div class="card p-4 mb-4">
                <h5 class="fw-bold mb-3">Kriteria &amp; Bobot Tersimpan</h5>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle text-center mb-0">
                        <thead><tr><th>Kode</th><th>Kriteria</th><th>Tipe</th><th>Bobot (W)</th></tr></thead>
                        <tbody>
                        <?php foreach ($kriteria as $k): ?>
                            <tr>
                                <td class="fw-bold"><?= e($k['kode_kriteria']) ?></td>
                                <td class="text-start"><?= e($k['nama_kriteria']) ?></td>
                                <td><span class="badge <?= $k['tipe'] === 'cost' ? 'bg-danger' : 'bg-success' ?>"><?= e(ucfirst($k['tipe'])) ?></span></td>
                                <td><?= format_angka($k['bobot'], 4) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Peringkat / data induk tersimpan -->
            <div class="card p-4 mb-4">
                <h5 class="fw-bold mb-3"><?= $selesai ? 'Peringkat Induk Tersimpan' : 'Data Awal Induk' ?></h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle text-center mb-0">
                        <thead>
                            <tr>
                                <th><?= $selesai ? 'Peringkat' : 'No' ?></th>
                                <th>Kode</th>
                                <th>Alternatif</th>
                                <?php if ($is_admin): ?><th>Pembudidaya</th><?php endif; ?>
                                <?php foreach ($kriteria as $k): ?>
                                    <th><?= e($k['kode_kriteria']) ?><br><small><?= e($k['nama_kriteria']) ?></small></th>
                                <?php endforeach; ?>
                                <?php if ($selesai): ?><th>Nilai V<sub>i</sub></th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($details as $i => $d): $did = (int)$d['id_detail']; ?>
                            <tr class="<?= $selesai && (int)$d['peringkat'] === (int)$details[0]['peringkat'] ? 'table-success fw-bold' : '' ?>">
                                <td><?= $selesai ? (int)$d['peringkat'] : $i + 1 ?></td>
                                <td class="fw-bold"><?= e($d['kode']) ?></td>
                                <td class="text-start">
                                    <?= e($d['nama_alternatif']) ?>
                                    <?php if ($d['alternatif_id'] === null): ?><small class="text-muted">(sudah dihapus dari Data Induk)</small><?php endif; ?>
                                </td>
                                <?php if ($is_admin): ?><td><?= e($d['pemilik'] ?? '-') ?></td><?php endif; ?>
                                <?php foreach ($kriteria as $k):
                                    $v = $nilai[$did][$k['kode_kriteria']] ?? null; ?>
                                    <td><?= e(label_nilai(['kriteria_id' => (int)$k['kriteria_id'], 'nama' => $k['nama_kriteria']], $v, $subMap)) ?></td>
                                <?php endforeach; ?>
                                <?php if ($selesai): ?><td><?= number_format((float)$d['nilai_preferensi'], 4, '.', '') ?></td><?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($selesai): $best = $details[0]; ?>
                <div class="alert alert-success mt-3 mb-0">
                    <i class="fas fa-award me-2"></i>
                    Induk terpilih untuk pemijahan pada periode <strong><?= e(label_periode($folder)) ?></strong>:
                    <strong><?= e($best['nama_alternatif']) ?></strong> dengan nilai preferensi
                    <strong><?= number_format((float)$best['nilai_preferensi'], 4, '.', '') ?></strong>
                    (peringkat <?= (int)$best['peringkat'] ?>).
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
</div>

<?php include __DIR__ . '/scripts.php'; ?>
</body>
</html>
