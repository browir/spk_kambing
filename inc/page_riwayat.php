<?php
/**
 * Halaman Riwayat Laporan (admin & pembudidaya).
 * Admin melihat & menghapus semua riwayat; pembudidaya hanya miliknya.
 */
require_once __DIR__ . '/functions.php';

$is_admin = ($_SESSION['user']['role'] ?? '') === 'admin';
$uid      = current_user_id();

/* ---------- Hapus ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $id = (int)($_POST['id'] ?? 0);
    if ($is_admin) {
        $st = $pdo->prepare("DELETE FROM laporan WHERE id_laporan = ?");
        $st->execute([$id]);
    } else {
        $st = $pdo->prepare("DELETE FROM laporan WHERE id_laporan = ? AND id_user = ?");
        $st->execute([$id, $uid]);
    }
    set_flash($st->rowCount() ? 'success' : 'danger', $st->rowCount() ? 'Riwayat laporan dihapus.' : 'Riwayat tidak ditemukan.');
    redirect('riwayat_laporan.php');
}

/* ---------- Filter tanggal ---------- */
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';
$valid_tgl = fn($d) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

$where  = [];
$params = [];
if (!$is_admin) {
    $where[]  = 'l.id_user = ?';
    $params[] = $uid;
}
if ($valid_tgl($from) && $valid_tgl($to)) {
    $where[]  = 'l.tanggal BETWEEN ? AND ?';
    $params[] = $from;
    $params[] = $to;
}
$sql = "SELECT l.id_laporan, l.id_user, l.data, l.tanggal, u.username
        FROM laporan l
        LEFT JOIN users u ON u.user_id = l.id_user"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY l.tanggal DESC, l.id_laporan DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

$title = 'Riwayat Laporan';
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/header.php'; ?>
    <style>
        .data-card { background: #f8f9fa; border: 1px solid #ddd; border-radius: 6px; padding: 10px 12px; font-size: .9rem; }
        .data-card table td, .data-card table th { padding: 2px 8px; }
    </style>
</head>
<body>
<?php include __DIR__ . '/navbar.php'; ?>

<div class="content container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h3 class="fw-bold text-primary mb-0">📜 Riwayat Laporan</h3>
        <a href="laporan.php" class="btn btn-secondary no-print"><i class="fas fa-arrow-left me-1"></i> Laporan</a>
    </div>

    <form class="row g-2 mb-3 align-items-end no-print">
        <div class="col-auto">
            <label class="form-label mb-0 small">Dari</label>
            <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
        </div>
        <div class="col-auto">
            <label class="form-label mb-0 small">Sampai</label>
            <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
        </div>
        <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
        <div class="col-auto"><a class="btn btn-outline-secondary" href="riwayat_laporan.php">Reset</a></div>
    </form>

    <div class="table-responsive shadow-sm rounded">
        <table class="table table-hover align-middle bg-white">
            <thead class="table-dark">
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <?php if ($is_admin): ?><th>Pengguna</th><?php endif; ?>
                    <th>Hasil Peringkat</th>
                    <th class="no-print">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $no => $r):
                $data  = json_decode($r['data'], true);
                $hasil = is_array($data) ? ($data['hasil'] ?? []) : [];
            ?>
                <tr>
                    <td class="text-center"><?= $no + 1 ?></td>
                    <td class="text-nowrap"><?= e(tanggal_indo($r['tanggal'])) ?></td>
                    <?php if ($is_admin): ?><td><?= e($r['username'] ?? '-') ?></td><?php endif; ?>
                    <td style="min-width:320px;">
                        <?php if ($hasil): ?>
                            <div class="data-card">
                                <div class="mb-1">
                                    Induk terbaik: <strong><?= e($hasil[0]['nama']) ?></strong>
                                    (<?= number_format((float)$hasil[0]['nilai'], 4, '.', '') ?>, peringkat <?= (int)$hasil[0]['peringkat'] ?>)
                                    &middot; <?= count($hasil) ?> dari <?= (int)($data['total_alternatif'] ?? count($hasil)) ?> induk
                                </div>
                                <a class="small" data-bs-toggle="collapse" href="#detail<?= (int)$r['id_laporan'] ?>">Lihat semua peringkat</a>
                                <div class="collapse mt-2" id="detail<?= (int)$r['id_laporan'] ?>">
                                    <table class="table table-sm table-bordered mb-0 bg-white">
                                        <thead><tr><th>Peringkat</th><th>Alternatif</th><th>V<sub>i</sub></th></tr></thead>
                                        <tbody>
                                        <?php foreach ($hasil as $h): ?>
                                            <tr>
                                                <td class="text-center"><?= (int)$h['peringkat'] ?></td>
                                                <td><?= e($h['nama']) ?></td>
                                                <td><?= number_format((float)$h['nilai'], 4, '.', '') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php else: ?>
                            <em>Tidak ada data</em>
                        <?php endif; ?>
                    </td>
                    <td class="no-print">
                        <?php if ($is_admin || (int)$r['id_user'] === $uid): ?>
                        <button type="button" class="btn btn-sm btn-danger btn-hapus"
                                data-action="riwayat_laporan.php" data-id="<?= (int)$r['id_laporan'] ?>"
                                data-pesan="Hapus riwayat laporan tanggal <?= e(tanggal_indo($r['tanggal'])) ?>?">
                            <i class="fas fa-trash-alt"></i> Hapus
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="<?= $is_admin ? 5 : 4 ?>" class="text-center text-muted py-4">Belum ada riwayat laporan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/footer.php'; ?>
</div>

<?php include __DIR__ . '/scripts.php'; ?>
</body>
</html>
