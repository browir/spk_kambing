<?php

require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/config.php'; 


if (!isset($_SESSION['user']['id'])) {
   
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user']['id'];
$error = "";
$success = "";

if (isset($_POST['change'])) {
    $old_pass = $_POST['old_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    
    if (empty($old_pass) || empty($new_pass) || empty($confirm_pass)) {
        $error = "⚠️ Semua field wajib diisi!";
    } elseif ($new_pass !== $confirm_pass) {
        $error = "⚠️ Kata sandi baru dan konfirmasi tidak cocok!";
    } elseif (strlen($new_pass) < 6) {
        $error = "⚠️ Kata sandi baru minimal harus 6 karakter!";
    } else {
        
        try {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id=?");
            $stmt->execute([$user_id]);
            $hash = $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Database error in password change: " . $e->getMessage());
            $error = "Terjadi kesalahan sistem saat mengambil data user.";
            $hash = false; 
        }

        if (!$hash) {
            
            $error = "⚠️ User tidak ditemukan atau terjadi kesalahan database.";
        } elseif (!password_verify($old_pass, $hash)) {
            
            $error = "⚠️ Kata sandi lama salah!";
        } else {
            
            
            $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);

            try {
                $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
                $stmt->execute([$new_hash, $user_id]);

                if ($stmt->rowCount() > 0) {
                    $success = "✅ Kata sandi berhasil diubah.";
                } else {
                    $error = "Kata sandi gagal diubah. Mungkin sandi baru sama dengan sandi lama.";
                }
            } catch (PDOException $e) {
                error_log("Database error in password update: " . $e->getMessage());
                $error = "Terjadi kesalahan sistem saat memperbarui kata sandi.";
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <?php include __DIR__.'/../inc/header.php'; ?>
    <meta charset="utf-8">
    <title>Ubah Kata Sandi</title>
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
        max-width: 600px; 
        margin: 0 auto; 
    }
    .form-control {
        border-radius: 8px;
    }
    .btn {
        border-radius: 8px;
        padding: 10px 20px;
    }
    
    .card-header-toggle {
        cursor: pointer;
        padding: 0.5rem;
        border-radius: 8px;
        transition: background-color 0.2s;
    }
    .card-header-toggle:hover {
        background-color: rgba(255, 255, 255, 0.2);
    }
    </style>
</head>
<body>

<?php 

include __DIR__ . '/../inc/navbar.php'; 
?>

<div class="content">
    <div class="container-fluid">
        
        <h3 class="fw-bold mb-4 text-center">🔑 Ubah Kata Sandi Akun</h3>
        <p class="text-muted text-center mb-4">Gunakan kata sandi yang kuat dan unik.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mx-auto" role="alert" style="max-width: 600px;">
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show mx-auto" role="alert" style="max-width: 600px;">
                <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Form Perubahan Kata Sandi</span>
                
                <span class="card-header-toggle" onclick="toggleAllPasswordVisibility()" title="Tampilkan/Sembunyikan Kata Sandi">
                    <i class="fas fa-eye-slash" id="toggleAllPassword"></i>
                </span>
            </div>
            <div class="card-body p-4">
                <form method="post" class="row g-3">
                    
                    
                    <div class="col-12">
                        <label for="old_password" class="form-label fw-bold">Kata Sandi Lama</label>
                        
                        <input type="password" id="old_password" name="old_password" class="form-control password-input" required placeholder="Masukkan kata sandi lama Anda">
                    </div>
                    
                   
                    <div class="col-12"><hr class="my-3"></div>

                    
                    <div class="col-12">
                        <label for="new_password" class="form-label fw-bold">Kata Sandi Baru</label>
                        
                        <input type="password" id="new_password" name="new_password" class="form-control password-input" required placeholder="Masukkan kata sandi baru (min. 6 karakter)">
                    </div>
                    
                    
                    <div class="col-12">
                        <label for="confirm_password" class="form-label fw-bold">Konfirmasi Kata Sandi Baru</label>
                        
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control password-input" required placeholder="Ulangi kata sandi baru">
                    </div>
                    
                    
                    <div class="col-12 mt-4 d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-success" name="change">
                            <i class="fas fa-check-circle me-1"></i> Simpan Perubahan
                        </button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times-circle me-1"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
    </div>
    <?php include __DIR__ . '/../inc/footer.php'; ?>
</div>

<script>
 
    function toggleAllPasswordVisibility() {
        // Mendapatkan semua elemen input dengan class 'password-input'
        const passwordInputs = document.querySelectorAll('.password-input');
        const toggleIcon = document.getElementById('toggleAllPassword');
        
        // Cek tipe input pertama untuk menentukan aksi (hide/show)
        const isHidden = passwordInputs[0].type === 'password';

        passwordInputs.forEach(input => {
            if (isHidden) {
                input.type = 'text';
            } else {
                input.type = 'password';
            }
        });

        // Ubah ikon mata
        if (isHidden) {
            toggleIcon.classList.remove('fa-eye-slash');
            toggleIcon.classList.add('fa-eye'); 
        } else {
            toggleIcon.classList.remove('fa-eye');
            toggleIcon.classList.add('fa-eye-slash'); 
        }
    }
</script>

</body>
</html>
