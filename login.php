<?php
require_once __DIR__ . '/inc/config.php';

if (isset($_SESSION['user']['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT user_id, username, password, role FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        // Hash password tidak disimpan di session.
        $_SESSION['user'] = [
            'user_id'  => (int)$user['user_id'],
            'username' => $user['username'],
            'role'     => $user['role'],
        ];
        header("Location: index.php");
        exit;
    } else {
        $error = "Nama pengguna atau kata sandi salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | SPK Induk Ikan Gabus</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --accent-color: #27ae60;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .login-container {
            max-width: 450px;
            width: 100%;
            margin: auto;
            padding: 15px;
        }

        .login-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            overflow: hidden;
            transition: transform 0.3s ease;
        }

        .card-header-custom {
            background: var(--primary-color);
            padding: 30px;
            text-align: center;
            color: white;
        }

        .login-card:hover {
            transform: translateY(-5px);
        }

        .logo-img {
            max-height: 150px;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.2));
            margin-bottom: 15px;
        }

        .form-label {
            font-weight: 600;
            color: #555;
            font-size: 0.9rem;
        }

        .input-group-text {
            background-color: #f8f9fa;
            border-right: none;
            color: #888;
        }

        .form-control {
            border-left: none;
            padding: 12px;
            border-radius: 0 8px 8px 0;
        }

        .form-control:focus {
            box-shadow: none;
            border-color: #dee2e6;
        }

        .btn-login {
            background: var(--accent-color);
            border: none;
            padding: 12px;
            font-weight: bold;
            border-radius: 8px;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-login:hover {
            background: #219150;
            transform: scale(1.02);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }

        .register-link {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 600;
        }

        /* Loading Animation */
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(255,255,255,0.8);
            z-index: 9999;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .spinner-grow {
            color: var(--accent-color);
        }
    </style>
</head>
<body>

<div class="loading-overlay" id="loadingOverlay">
    <div class="spinner-grow" role="status"></div>
    <p class="mt-3 fw-bold text-dark">Menyiapkan Data...</p>
</div>

<div class="container login-container">
    <div class="text-center mb-4">
        <img src="assets/images/stmik.png" alt="Logo" class="logo-img mb-2">
    </div>

    <div class="card login-card">
        <div class="card-header-custom">
            <h4 class="mb-0"><i class="fas fa-fish me-2"></i>Penentuan Induk Ikan Gabus</h4>
            <small class="opacity-75">Metode Simple Additive Weighting (SAW) – BPBAT Mandiangin</small>
        </div>
        
        <div class="card-body p-4 p-md-5">
            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>
            

            <div id="adminAlert" class="alert alert-info d-none align-items-center mb-3" role="alert">
                <i class="fas fa-info-circle me-2"></i>
                <div>
                    Silakan hubungi <strong>Admin</strong> untuk mereset kata sandi Anda.
                </div>
            </div>

            <form method="post" id="loginForm">
                <div class="mb-4">
                    <label class="form-label">Nama Pengguna</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Nama Pengguna Anda" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Kata Sandi</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="*******" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-login btn-primary w-100 text-white mb-3">
                    Masuk <i class="fas fa-sign-in-alt ms-2"></i>
                </button>
            </form>

            <div class="text-end --primary-color mt-4">
                <a href="javascript:void(0)" id="forgotPasswordLink" class="text-decoration-none small fw-semibold text-primary">
                    <i class="fas fa-key me-1"></i> Lupa kata sandi?
                </a>
            </div>
        </div>
    </div>
    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

<script>
document.getElementById('forgotPasswordLink').addEventListener('click', function() {
    const alertBox = document.getElementById('adminAlert');
    alertBox.classList.remove('d-none'); // Menghilangkan class 'hidden'
    alertBox.classList.add('d-flex');    // Menampilkan alert
});

// Script Loading Overlay (Tetap dipertahankan)
document.getElementById('loginForm').addEventListener('submit', function() {
    document.getElementById('loadingOverlay').style.display = 'flex';
});
</script>
</body>
</html>