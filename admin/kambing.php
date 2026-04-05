<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/config.php';

$user_id = $_SESSION['user']['id'];

// Ambil data kriteria
$kriteria_stmt = $pdo->query("SELECT id, nama, tipe FROM kriteria ORDER BY id ASC");
$kriterias = $kriteria_stmt->fetchAll(PDO::FETCH_ASSOC);
$kriteria_names = array_column($kriterias, 'nama', 'id');
$kriteria_tipe  = array_column($kriterias, 'tipe', 'id');

// Ambil data sub_kriteria untuk label
$sub_rows = $pdo->query("SELECT kriteria_id, nilai, nama FROM sub_kriteria ORDER BY kriteria_id, nilai ASC")
                ->fetchAll(PDO::FETCH_ASSOC);

$subMap = [];
$filterOptions = [];
foreach ($sub_rows as $s) {
    $key = (int)$s['nilai'];
    $subMap[$s['kriteria_id']][$key] = $s['nama'];
    $filterOptions[$s['kriteria_id']][$key] = $s['nama'];
}
$filterOptionsJson = json_encode($filterOptions);

// Logic Search & Filter
$search             = trim($_GET['search'] ?? '');
$filter_kriteria_id = (int)($_GET['filter_kriteria'] ?? 0);
$filter_value       = trim($_GET['filter_value'] ?? '');

$sql_join = "";
$where = " WHERE k.user_id = :user_id ";
$params = ['user_id' => $user_id];
$order = " ORDER BY k.created_at DESC ";

if ($search !== '') {
    $where .= " AND (k.nama LIKE :search OR k.kode_kambing LIKE :search) ";
    $params['search'] = "%$search%";
}

if ($filter_kriteria_id > 0 && isset($kriteria_names[$filter_kriteria_id]) && $filter_value !== '') {
    $sql_join = " INNER JOIN penilaian p_filter ON p_filter.kambing_id = k.id ";
    $where .= " AND p_filter.kriteria_id = :filter_kriteria_id AND p_filter.nilai = :filter_value ";
    $params['filter_kriteria_id'] = $filter_kriteria_id;
    $params['filter_value'] = $filter_value;
}

$sql = "SELECT k.* FROM kambing k {$sql_join} {$where} {$order}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kambings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data penilaian untuk tabel
$kambingIds = array_column($kambings, 'id');
$penilaianMap = [];
if ($kambingIds) {
    $in = implode(',', array_fill(0, count($kambingIds), '?'));
    $stmt = $pdo->prepare("SELECT kambing_id, kriteria_id, nilai FROM penilaian WHERE kambing_id IN ($in)");
    $stmt->execute($kambingIds);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $penilaianMap[$r['kambing_id']][$r['kriteria_id']] = $r['nilai'];
    }
}

// Helpers
function formatRupiahDisplay($angka) {
    return 'Rp. ' . number_format((int)$angka, 0, ',', '.');
}

function renderValueDisplay($kriteriaId, $kriteriaName, $val, $subLabelMap = null) {
    if ($subLabelMap && $val !== null && $val !== '') {
        return htmlspecialchars($subLabelMap[(int)$val] ?? '-');
    }
    if ($val === null || $val === '') return '-';
    $nameLower = strtolower($kriteriaName);
    if ($nameLower === 'harga') return formatRupiahDisplay($val);
    if ($nameLower === 'berat') return (int)$val . ' Kg';
    return number_format((float)$val, 2);
}

$error   = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';
$messages = [];
if ($error)   $messages[] = ['type' => 'danger', 'text' => htmlspecialchars($error)];
if ($success) $messages[] = ['type' => 'success', 'text' => htmlspecialchars($success)];
$messages_json = json_encode($messages);
?>

<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
    <title>Manajemen Kambing</title>
    <style>
        .content { margin-left: 260px; padding: 20px; transition: margin-left 0.3s ease; min-height: 100vh; display: flex; flex-direction: column; }
        .sidebar.collapsed ~ .content { margin-left: 70px; }
        .card { border-radius: 12px; box-shadow: 0 6px 16px rgba(0,0,0,0.1); }
        .table thead th { font-size: 0.875rem; text-align: center; vertical-align: middle; background-color: #343a40; color: white; }
        .table tbody td { vertical-align: middle; font-size: 0.875rem; }
        .btn { border-radius: 8px; }
        .table-fixed-layout { table-layout: fixed; width: 100%; }
        .col-no { width: 50px; } 
        .col-kode { width: 100px; } 
        .col-aksi { width: 180px; } 
        #toast-container { position: fixed; top: 20px; right: 20px; z-index: 2050; }
        .toast-custom { min-width: 300px; border-radius: 10px; box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2); margin-bottom: 10px; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div id="toast-container"></div>

<div class="content">
    <div class="container-fluid flex-grow-1">
        <h3 class="fw-bold mb-4"><i class="fas fa-database me-2"></i> Manajemen Data Kambing</h3>
        
        <div class="card p-4">
            <form method="get" class="d-flex gap-2 mb-4 align-items-center bg-light p-3 rounded shadow-sm" style="flex-wrap:wrap;">
                <h6 class="mb-0 me-2 text-primary fw-bold">Filter Data:</h6>
                <div class="input-group input-group-sm" style="width:250px;">
                    <input type="search" name="search" placeholder="Cari nama / kode..." class="form-control" value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                </div>
                
                <select name="filter_kriteria" id="filter_kriteria" class="form-select form-select-sm" style="width:180px;">
                    <option value="0">Filter Kriteria...</option>
                    <?php foreach ($kriterias as $kr): ?>
                        <option value="<?= $kr['id'] ?>" <?= (int)$filter_kriteria_id === (int)$kr['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kr['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="filter_value" id="filter_value" class="form-select form-select-sm" style="width:150px;">
                    <option value="">Pilih Nilai</option>
                </select>

                <button class="btn btn-info btn-sm text-white" type="submit"><i class="fas fa-filter"></i> Filter</button>
                <a href="kambing_add.php" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Tambah</a>
                <a href="kambing.php" class="btn btn-secondary btn-sm"><i class="fas fa-sync"></i> Reset</a>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle text-center table-fixed-layout">
                    <thead class="table-dark">
                        <tr>
                            <th class="col-no">No</th> 
                            <th class="col-kode">Kode</th> 
                            <th>Nama Kambing</th> 
                            <?php foreach ($kriterias as $kr): ?>
                                <th><?= htmlspecialchars($kr['nama']) ?></th>
                            <?php endforeach; ?>
                            <th class="col-aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($kambings) === 0): ?>
                            <tr><td colspan="<?= 4 + count($kriterias) ?>" class="text-muted">Data tidak ditemukan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($kambings as $i => $k): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars($k['kode_kambing'] ?? '-') ?></td>
                                    <td class="text-start"><?= htmlspecialchars($k['nama']) ?></td>
                                    <?php foreach ($kriterias as $kr):
                                        $val = $penilaianMap[$k['id']][$kr['id']] ?? null;
                                        $subMapForThis = $subMap[$kr['id']] ?? null;
                                        echo '<td>' . renderValueDisplay($kr['id'], $kr['nama'], $val, $subMapForThis) . '</td>';
                                    endforeach; ?>
                                    <td>
                                        <a href="kambing_edit.php?id=<?= (int)$k['id'] ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a> 
                                        <button class="btn btn-danger btn-sm delete-btn" 
                                                data-id="<?= (int)$k['id'] ?>"
                                                data-nama="<?= htmlspecialchars($k['nama']) ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> Konfirmasi Hapus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Anda akan menghapus data kambing <strong id="kambingNama"></strong> secara permanen. Lanjutkan?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <a id="confirmDeleteButton" href="#" class="btn btn-danger">Hapus Permanen</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const messages = <?= $messages_json ?>;

    function showToast(type, text) {
        const container = document.getElementById('toast-container');
        const toastElement = document.createElement('div');
        toastElement.className = `toast toast-custom align-items-center text-white bg-${type} border-0 show`;
        toastElement.setAttribute('role', 'alert');
        
        toastElement.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">${text}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>`;

        container.appendChild(toastElement);
        setTimeout(() => toastElement.remove(), 5000);
    }

    document.addEventListener('DOMContentLoaded', function() {
        messages.forEach(msg => showToast(msg.type, msg.text));

        const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.onclick = function() {
                document.getElementById('kambingNama').textContent = this.dataset.nama;
                document.getElementById('confirmDeleteButton').href = 'kambing_delete.php?id=' + this.dataset.id;
                deleteModal.show();
            };
        });

        const kriteriaDropdown = document.getElementById('filter_kriteria');
        const valueDropdown = document.getElementById('filter_value');
        const allOptions = <?= $filterOptionsJson ?>;
        const currentVal = '<?= $filter_value ?>';

        function updateOptions() {
            const id = kriteriaDropdown.value;
            const options = allOptions[id] || {};
            valueDropdown.innerHTML = '<option value="">Pilih Nilai</option>';
            for (const val in options) {
                const opt = document.createElement('option');
                opt.value = val;
                opt.textContent = options[val];
                if (val === currentVal) opt.selected = true;
                valueDropdown.appendChild(opt);
            }
        }

        kriteriaDropdown.onchange = updateOptions;
        if (kriteriaDropdown.value !== '0') updateOptions();
    });
</script>
</body>
</html>