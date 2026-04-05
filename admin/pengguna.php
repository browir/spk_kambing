<?php
require_once __DIR__ . '/../inc/auth.php';

require_role('admin');
require_once __DIR__ . '/../inc/config.php';

$error = "";
$success = "";




if (isset($_POST['add'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];

    try {
        
        $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username=?");
        $cek->execute([$username]);
        if ($cek->fetchColumn() > 0) {
            $error = "⚠️ Nama Pengguna sudah digunakan!";
        } else {
            if ($username && $password) {
                
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                $stmt->execute([$username, $hash, $role]);
                $success = "✅ Pengguna berhasil ditambahkan.";
            } else {
                $error = "⚠️ Nama Pengguna dan password wajib diisi!";
            }
        }
    } catch (PDOException $e) {
        error_log("Error adding user: " . $e->getMessage());
        $error = "Terjadi kesalahan database saat menambahkan pengguna.";
    }
}


if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $username = trim($_POST['username']);
    $role = $_POST['role'];

    try {
        
        $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username=? AND id<>?");
        $cek->execute([$username, $id]);
        if ($cek->fetchColumn() > 0) {
            $error = "⚠️ Nama Pengguna sudah digunakan oleh pengguna lain!";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username=?, role=? WHERE id=?");
            $stmt->execute([$username, $role, $id]);
            $success = "✅ Data pengguna berhasil diperbarui.";
        }
    } catch (PDOException $e) {
        error_log("Error updating user: " . $e->getMessage());
        $error = "Terjadi kesalahan database saat memperbarui pengguna.";
    }
}

// Hapus Pengguna
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    if ($id != $_SESSION['user']['id']) { 
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
            $stmt->execute([$id]);
            $success = "✅ Pengguna berhasil dihapus.";
        } catch (PDOException $e) {
            error_log("Error deleting user: " . $e->getMessage());
            $error = "Terjadi kesalahan database saat menghapus pengguna.";
        }
    } else {
        $error = "⚠️ Anda tidak bisa menghapus akun Anda sendiri!";
    }
}


try {
    $users = $pdo->query("SELECT * FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching users: " . $e->getMessage());
    $users = []; 
    $error = "Gagal memuat daftar pengguna dari database.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php include __DIR__.'/../inc/header.php'; ?>
    <meta charset="UTF-8">
    <title>Manajemen Pengguna</title>
    
    <style>
    .content { margin-left: 260px; 
            padding: 20px; 
            transition: margin-left 0.3s ease; 
            position: relative;
        }

    .sidebar.collapsed ~ .content { 
            margin-left: 70px; 
        }
    .card {
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .btn {
        border-radius: 8px;
    }
    .table-responsive {
        border-radius: 8px;
        overflow-x: auto;
    }
    .table thead th {
        border-bottom: 2px solid #dee2e6;
    }
    </style>
</head>
<body>
<?php include __DIR__ . '/../inc/navbar.php'; ?>

<div class="content">
    <div class="container-fluid">
        
        <h3 class="fw-bold mb-4">👥 Manajemen Pengguna</h3>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white fw-bold">➕ Tambah Pengguna Baru</div>
            <div class="card-body">
                <form method="post" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Nama Pengguna</label>
                        <input type="text" name="username" class="form-control" required placeholder="Masukkan username">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kata Sandi</label>
                        <input type="password" name="password" class="form-control" required placeholder="Kata sandi awal">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Tingkat (Role)</label>
                        <select name="role" class="form-select">
                            <option value="admin">Admin</option>
                            <option value="user">User</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-primary w-100" name="add"><i class="fas fa-user-plus me-1"></i> Tambah</button>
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
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $i => $u): ?>
                            <tr>
                                <td><?= $i+1 ?></td>
                                <td><?= htmlspecialchars($u['username']) ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= $u['role']=='admin'?'bg-primary':'bg-secondary' ?>">
                                        <?= ucfirst($u['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    
                                    <button class="btn btn-warning btn-sm me-2" data-bs-toggle="modal" data-bs-target="#editModal<?= $u['id'] ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    
                                    <?php if ($u['id'] != $_SESSION['user']['id']): ?>
                                        <button class="btn btn-danger btn-sm delete-btn" 
                                                data-id="<?= $u['id'] ?>" 
                                                data-username="<?= htmlspecialchars($u['username']) ?>">
                                            <i class="fas fa-trash-alt"></i> Hapus
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-secondary btn-sm" disabled><i class="fas fa-lock me-1"></i> Akun Anda</button>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            
                            <div class="modal fade" id="editModal<?= $u['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title">Edit Pengguna: <?= htmlspecialchars($u['username']) ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="post">
                                            <div class="modal-body">
                                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Nama Pengguna</label>
                                                    <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($u['username']) ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Tingkat (Role)</label>
                                                    <select name="role" class="form-select">
                                                        <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Admin</option>
                                                        <option value="user" <?= $u['role']=='user'?'selected':'' ?>>User</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" name="update" class="btn btn-success">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($users)): ?>
                                <tr><td colspan="4" class="text-muted">Belum ada pengguna.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>


<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> Konfirmasi Penghapusan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Anda akan menghapus pengguna **<span id="usernameToDelete" class="fw-bold"></span>**. 
                Apakah Anda yakin? Tindakan ini tidak dapat dibatalkan.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <a id="confirmDeleteButton" href="#" class="btn btn-danger"><i class="fas fa-trash-alt me-1"></i> Hapus Permanen</a>
            </div>
        </div>
    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>

    document.addEventListener('DOMContentLoaded', function() {
        const deleteButtons = document.querySelectorAll('.delete-btn');
        const deleteConfirmModalElement = document.getElementById('deleteConfirmModal');

        const deleteConfirmModal = new bootstrap.Modal(deleteConfirmModalElement);
        const confirmDeleteButton = document.getElementById('confirmDeleteButton');
        const usernameDisplay = document.getElementById('usernameToDelete');

        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const userId = this.getAttribute('data-id');
                const username = this.getAttribute('data-username');
                
                
                usernameDisplay.textContent = username;
                confirmDeleteButton.href = '?delete=' + userId;

                
                deleteConfirmModal.show();
            });
        });
    });
</script>
</body>
</html>
