<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


$current = basename($_SERVER['PHP_SELF']);


$role     = $_SESSION['user']['role'] ?? 'user';
$username = $_SESSION['user']['username'] ?? 'Guest';
?>
<div class="sidebar no-print">
    <div class="toggle-btn">
        <i class="fas fa-bars"></i>
    </div>

    <div class="profile text-center py-1">
        <i class="fas fa-user-circle fa-2x"></i>
        <h5 class="mt-2"><?= htmlspecialchars($username) ?></h5>
        <small class="text-muted"><?= htmlspecialchars($role) ?></small>
    </div>

    <?php if ($role === 'admin'): ?>

        <a href="dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-home"></i>
            <span>Halaman Utama</span>
        </a>

        
        <a href="kriteria.php" class="<?= $current === 'kriteria.php' ? 'active' : '' ?>">
            <i class="fas fa-list"></i>
            <span>Kriteria</span>
        </a>
        
        <a href="kambing.php" class="<?= $current === 'kambing.php' ? 'active' : '' ?>">
            <i class="fas fa-table"></i>
            <span>Data Kambing</span>
        </a>
        
        <a href="perhitungan_smart.php" class="<?= $current === 'perhitungan_smart.php' ? 'active' : '' ?>">
            <i class="fas fa-calculator"></i>
            <span>Perhitungan SMART</span>
        </a>
        
        <a href="filter_kambing.php" class="<?= $current === 'filter_kambing.php' ? 'active' : '' ?>">
            <i class="fas fa-filter"></i>
            <span>Filter Kambing</span>
        </a>
        
        <a href="laporan.php" class="<?= $current === 'laporan.php' ? 'active' : '' ?>">
            <i class="fas fa-file-alt"></i>
            <span>Laporan</span>
        </a>
        
       
        <a href="pengujian.php" class="<?= $current === 'pengujian.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i>
            <span>Pengujian Spearman</span>
        </a>
        
        <a href="pengguna.php" class="<?= $current === 'pengguna.php' ? 'active' : '' ?>">
            <i class="fas fa-user"></i>
            <span>Pengguna</span>
        </a>
        
        <?php elseif ($role === 'user'): ?>
            <a href="dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i>
                <span>Halaman Utama</span>
            </a>

            <a href="kambing.php" class="<?= $current === 'kambing.php' ? 'active' : '' ?>">
                <i class="fas fa-table"></i>
                <span>Data Kambing</span>
            </a>

            <a href="filter_kambing.php" class="<?= $current === 'filter_kambing.php' ? 'active' : '' ?>">
                <i class="fas fa-filter"></i>
                <span>Filter Kambing</span>
            </a>

            <a href="laporan.php" class="<?= $current === 'laporan.php' ? 'active' : '' ?>">
                <i class="fas fa-file-alt"></i>
                <span>Laporan</span>
            </a>            
            
    <?php endif; ?>
    
    
    <a href="ubah_password.php" class="<?= $current === 'ubah_password.php' ? 'active' : '' ?>">
        <i class="fas fa-lock"></i>
        <span>Ubah Kata Sandi</span>
    </a>

    <a href="/kambing-app/logout.php">
        <i class="fas fa-sign-out-alt"></i>
        <span>Keluar</span>
    </a>
</div>
