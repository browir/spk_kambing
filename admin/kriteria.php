<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';

$error   = '';
$success = '';
$warning = '';

// Proses Tambah Kriteria
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_kriteria'])) {
    $nama  = trim($_POST['nama'] ?? '');
    $bobot = (float) ($_POST['bobot'] ?? 0);
    $tipe  = trim($_POST['tipe'] ?? 'benefit');

    $stmtTotal = $pdo->query("SELECT SUM(bobot) FROM kriteria");
    $currentTotal = (float) $stmtTotal->fetchColumn();
    $totalAfterAdd = $currentTotal + $bobot;
    $tolerance = 0.0001;

    if ($nama === '') {
        $error = 'Nama kriteria wajib diisi.';
    } elseif ($bobot <= 0 || $bobot > 1) {
        $error = 'Bobot harus di antara 0.01 – 1.00.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO kriteria (nama, bobot, tipe) VALUES (?, ?, ?)");
            $stmt->execute([$nama, $bobot, $tipe]);

            if (abs($totalAfterAdd - 1.0) > $tolerance) {
                $warning = "⚠️ Kriteria berhasil ditambahkan, namun total bobot saat ini = "
                         . number_format($totalAfterAdd, 2)
                         . " (ideal 1.00).";
            } else {
                $success = 'Kriteria berhasil ditambahkan. Total bobot = 1.00.';
            }
        } catch (PDOException $e) {
            $error = 'Gagal menambahkan kriteria: ' . $e->getMessage();
        }
    }
}

// Proses Hapus Kriteria
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    $stmtName = $pdo->prepare("SELECT nama FROM kriteria WHERE id = ?");
    $stmtName->execute([$id]);
    $nama = $stmtName->fetchColumn();

    $stmt = $pdo->prepare("DELETE FROM kriteria WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount()) {
        header("Location: kriteria.php?success=" . urlencode("Kriteria '{$nama}' berhasil dihapus."));
    } else {
        header("Location: kriteria.php?error=" . urlencode("Gagal menghapus kriteria."));
    }
    exit;
}

// Ambil Data Kriteria
$stmt = $pdo->query("
    SELECT k.*, 
           (SELECT COUNT(*) FROM sub_kriteria s WHERE s.kriteria_id = k.id) AS sub_count
    FROM kriteria k
    ORDER BY k.id ASC
");
$kriteriaList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalBobot = array_sum(array_column($kriteriaList, 'bobot'));
$tolerance  = 0.0001;

// Pesan redirect
if (isset($_GET['success'])) $success = htmlspecialchars($_GET['success']);
if (isset($_GET['error']))   $error   = htmlspecialchars($_GET['error']);

$messages = [];
if ($error)   $messages[] = ['type' => 'danger',  'text' => $error];
if ($success) $messages[] = ['type' => 'success', 'text' => $success];
if ($warning) $messages[] = ['type' => 'warning', 'text' => $warning];

$messages_json = json_encode($messages);
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <title>Manajemen Kriteria</title>
    <style>
        .content { margin-left:260px; padding:20px; transition:.3s; min-height: 100vh; display: flex; flex-direction: column; }
        .sidebar.collapsed ~ .content { margin-left:70px }
        .card { border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,.08) }
        .table thead th { background:#343a40; color:#fff; text-align:center }
        .table td { vertical-align:middle }
        .btn { border-radius:8px }
        #toast-container { position:fixed; top:20px; right:20px; z-index:2050; }
        .toast-custom { min-width:300px; border-radius:10px; box-shadow:0 6px 20px rgba(0,0,0,.2); margin-bottom: 10px; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div id="toast-container"></div>

<div class="content">
    <div class="container-fluid flex-grow-1">
        <h3 class="fw-bold mb-4">
            <i class="fas fa-project-diagram me-2"></i> Manajemen Kriteria (SMART)
        </h3>

        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3 text-primary">Tambah Kriteria</h5>
            <form method="post" class="row g-3 align-items-center bg-light p-3 rounded">
                <input type="hidden" name="tambah_kriteria" value="1">
                <div class="col-md-4">
                    <input type="text" name="nama" class="form-control" placeholder="Nama Kriteria" required>
                </div>
                <div class="col-md-3">
                    <input type="number" name="bobot" class="form-control" step="0.01" min="0.01" max="1" placeholder="Bobot" required>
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
        </div>

        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3 text-info">Daftar Kriteria</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-hover text-center">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Tipe</th>
                            <th>Sub Kriteria</th>
                            <th>Bobot</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kriteriaList as $i => $k): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td class="text-start"><?= htmlspecialchars($k['nama']) ?></td>
                            <td>
                                <span class="badge <?= $k['tipe']=='benefit'?'bg-success':'bg-danger' ?>">
                                    <?= ucfirst($k['tipe']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="sub_kriteria.php?kriteria_id=<?= $k['id'] ?>" class="btn btn-info btn-sm">
                                    Kelola (<?= $k['sub_count'] ?>)
                                </a>
                            </td>
                            <td><?= number_format($k['bobot'], 2) ?></td>
                            <td>
                                <a href="kriteria_edit.php?id=<?= $k['id'] ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Ubah
                                </a>
                                <button class="btn btn-danger btn-sm delete-btn" 
                                        data-id="<?= $k['id'] ?>" 
                                        data-nama="<?= htmlspecialchars($k['nama']) ?>">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$kriteriaList): ?>
                        <tr><td colspan="6" class="text-muted">Belum ada data.</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="text-end fw-bold">Total Bobot</td>
                            <td class="<?= abs($totalBobot-1)>$tolerance?'text-danger':'text-success' ?> fw-bold">
                                <?= number_format($totalBobot,2) ?>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div> <?php include __DIR__ . '/../inc/footer.php'; ?>
</div> <div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Hapus Kriteria</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Hapus kriteria <strong id="delName"></strong> beserta sub-kriterianya?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <a id="btnConfirmDelete" class="btn btn-danger">Hapus</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const messages = <?= $messages_json ?>;

    function showToast(type, text){
        const container = document.getElementById('toast-container');
        const el = document.createElement('div');
        // Gunakan warna Bootstrap standar untuk class toast
        el.className = `toast toast-custom align-items-center text-white bg-${type} border-0 show`;
        el.setAttribute('role', 'alert');
        el.setAttribute('aria-live', 'assertive');
        el.setAttribute('aria-atomic', 'true');
        
        el.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">${text}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>`;
            
        container.appendChild(el);
        // Hapus otomatis setelah 4 detik
        setTimeout(() => {
            el.remove();
        }, 4000);
    }

    messages.forEach(m => showToast(m.type, m.text));

    const deleteModalEl = document.getElementById('deleteModal');
    const modal = new bootstrap.Modal(deleteModalEl);
    
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.onclick = () => {
            document.getElementById('delName').textContent = btn.dataset.nama;
            document.getElementById('btnConfirmDelete').href = '?hapus=' + btn.dataset.id;
            modal.show();
        };
    });
</script>
</body>
</html>