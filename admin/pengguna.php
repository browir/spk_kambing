<?php
require_once __DIR__ . '/../inc/auth.php';
require_role('admin');
require_once __DIR__ . '/../inc/functions.php';

$self_id = current_user_id();
$role_ok = fn($r) => in_array($r, ['admin', 'user'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    /* ---------- Tambah ---------- */
    if ($aksi === 'tambah') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? 'user';

        $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $cek->execute([$username]);
        if ($username === '' || $password === '') {
            set_flash('danger', 'Nama pengguna dan kata sandi wajib diisi.');
        } elseif (strlen($password) < 6) {
            set_flash('danger', 'Kata sandi minimal 6 karakter.');
        } elseif (!$role_ok($role)) {
            set_flash('danger', 'Role tidak valid.');
        } elseif ($cek->fetchColumn() > 0) {
            set_flash('danger', 'Nama pengguna sudah digunakan.');
        } else {
            $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)")
                ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
            set_flash('success', "Pengguna {$username} berhasil ditambahkan.");
        }
        redirect('pengguna.php');
    }

    /* ---------- Ubah (opsional reset kata sandi) ---------- */
    if ($aksi === 'ubah') {
        $id       = (int)($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $role     = $_POST['role'] ?? 'user';
        $password = $_POST['password'] ?? '';

        $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND user_id <> ?");
        $cek->execute([$username, $id]);
        if ($username === '' || !$role_ok($role)) {
            set_flash('danger', 'Data pengguna tidak valid.');
        } elseif ($cek->fetchColumn() > 0) {
            set_flash('danger', 'Nama pengguna sudah digunakan oleh pengguna lain.');
        } elseif ($id === $self_id && $role !== 'admin') {
            set_flash('danger', 'Anda tidak bisa menurunkan role akun Anda sendiri.');
        } elseif ($password !== '' && strlen($password) < 6) {
            set_flash('danger', 'Kata sandi baru minimal 6 karakter.');
        } else {
            $pdo->prepare("UPDATE users SET username = ?, role = ? WHERE user_id = ?")->execute([$username, $role, $id]);
            if ($password !== '') {
                $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            if ($id === $self_id) $_SESSION['user']['username'] = $username;
            set_flash('success', 'Data pengguna berhasil diperbarui' . ($password !== '' ? ' (kata sandi direset).' : '.'));
        }
        redirect('pengguna.php');
    }

    /* ---------- Hapus ---------- */
    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $self_id) {
            set_flash('danger', 'Anda tidak bisa menghapus akun Anda sendiri.');
        } else {
            // Induk milik pengguna ini tetap ada (user_id menjadi kosong); laporannya ikut terhapus.
            $pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$id]);
            set_flash('success', 'Pengguna berhasil dihapus.');
        }
        redirect('pengguna.php');
    }
}

$users = $pdo->query("
    SELECT u.user_id, u.username, u.role,
           (SELECT COUNT(*) FROM alternatif a WHERE a.user_id = u.user_id) AS jml_induk
    FROM users u ORDER BY u.user_id ASC
")->fetchAll(PDO::FETCH_ASSOC);

$title = 'Manajemen Pengguna';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php include __DIR__ . '/../inc/header.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div id="toast-container"></div>

<div class="content">
    <div class="container-fluid">

        <h3 class="fw-bold mb-4">👥 Manajemen Pengguna</h3>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white fw-bold">➕ Tambah Pengguna Baru</div>
            <div class="card-body">
                <form method="post" class="row g-3">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="col-md-4">
                        <label class="form-label">Nama Pengguna</label>
                        <input type="text" name="username" class="form-control" required maxlength="50" placeholder="Masukkan nama pengguna">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kata Sandi</label>
                        <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min. 6 karakter">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tingkat (Role)</label>
                        <select name="role" class="form-select">
                            <option value="user">Pembudidaya</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-primary w-100"><i class="fas fa-user-plus me-1"></i> Tambah</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-info text-white fw-bold">📋 Daftar Pengguna Sistem</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama Pengguna</th>
                                <th>Tingkat</th>
                                <th>Jumlah Induk</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $i => $u): $id = (int)$u['user_id']; ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($u['username']) ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= $u['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>">
                                        <?= role_label($u['role']) ?>
                                    </span>
                                </td>
                                <td><?= $u['role'] === 'user' ? (int)$u['jml_induk'] : '-' ?></td>
                                <td class="text-nowrap">
                                    <button class="btn btn-warning btn-sm me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $id ?>">
                                        <i class="fas fa-edit"></i> Ubah
                                    </button>
                                    <?php if ($id !== $self_id): ?>
                                        <button type="button" class="btn btn-danger btn-sm btn-hapus"
                                                data-action="pengguna.php" data-id="<?= $id ?>"
                                                data-pesan="Hapus pengguna <?= e($u['username']) ?>? Induk miliknya tetap tersimpan tanpa pemilik, riwayat laporannya ikut terhapus.">
                                            <i class="fas fa-trash-alt"></i> Hapus
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-secondary btn-sm" disabled><i class="fas fa-lock me-1"></i> Akun Anda</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$users): ?>
                                <tr><td colspan="5" class="text-muted">Belum ada pengguna.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php foreach ($users as $u): $id = (int)$u['user_id']; ?>
        <div class="modal fade" id="editModal<?= $id ?>" tabindex="-1">
            <div class="modal-dialog">
                <form method="post" class="modal-content">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title">Ubah Pengguna: <?= e($u['username']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="aksi" value="ubah">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Pengguna</label>
                            <input type="text" name="username" class="form-control" maxlength="50" value="<?= e($u['username']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Tingkat (Role)</label>
                            <select name="role" class="form-select">
                                <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>Pembudidaya</option>
                                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                        </div>
                        <div class="mb-1">
                            <label class="form-label fw-bold">Reset Kata Sandi <small class="text-muted fw-normal">(kosongkan bila tidak diubah)</small></label>
                            <input type="password" name="password" class="form-control" minlength="6" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endforeach; ?>

    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<?php include __DIR__ . '/../inc/scripts.php'; ?>
</body>
</html>
