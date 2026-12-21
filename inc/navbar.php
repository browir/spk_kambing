<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current  = basename($_SERVER['PHP_SELF']);
$role     = $_SESSION['user']['role'] ?? 'user';
$username = $_SESSION['user']['username'] ?? 'Tamu';

/** Menu aktif juga untuk halaman turunannya (mis. induk_add.php → induk.php). */
$aktif = function (array $files) use ($current) {
    return in_array($current, $files, true) ? 'active' : '';
};
?>
<div class="sidebar no-print">
    <div class="toggle-btn">
        <i class="fas fa-bars"></i>
    </div>

    <div class="profile text-center py-1">
        <i class="fas fa-user-circle fa-2x"></i>
        <h5 class="mt-2"><?= htmlspecialchars($username) ?></h5>
        <small class="text-muted"><?= $role === 'admin' ? 'Admin' : 'Pembudidaya' ?></small>
    </div>

    <a href="dashboard.php" class="<?= $aktif(['dashboard.php']) ?>">
        <i class="fas fa-home"></i>
        <span>Halaman Utama</span>
    </a>

    <?php if ($role === 'admin'): ?>

        <a href="kriteria.php" class="<?= $aktif(['kriteria.php', 'kriteria_edit.php', 'sub_kriteria.php', 'sub_kriteria_edit.php']) ?>">
            <i class="fas fa-list"></i>
            <span>Kriteria</span>
        </a>

        <a href="induk.php" class="<?= $aktif(['induk.php', 'induk_add.php', 'induk_edit.php']) ?>">
            <i class="fas fa-fish"></i>
            <span>Data Induk Ikan</span>
        </a>

        <a href="perhitungan.php" class="<?= $aktif(['perhitungan.php']) ?>">
            <i class="fas fa-calculator"></i>
            <span>Perhitungan SAW</span>
        </a>

        <a href="laporan.php" class="<?= $aktif(['laporan.php']) ?>">
            <i class="fas fa-file-alt"></i>
            <span>Laporan</span>
        </a>

        <a href="riwayat_laporan.php" class="<?= $aktif(['riwayat_laporan.php']) ?>">
            <i class="fas fa-history"></i>
            <span>Riwayat Laporan</span>
        </a>

        <a href="pemijahan.php" class="<?= $aktif(['pemijahan.php', 'pemijahan_form.php', 'pemijahan_detail.php']) ?>">
            <i class="fas fa-folder-open"></i>
            <span>Folder Pemijahan</span>
        </a>

        <a href="pengguna.php" class="<?= $aktif(['pengguna.php']) ?>">
            <i class="fas fa-user"></i>
            <span>Pengguna</span>
        </a>

    <?php else: ?>

        <a href="induk.php" class="<?= $aktif(['induk.php', 'induk_nilai.php']) ?>">
            <i class="fas fa-fish"></i>
            <span>Penilaian Induk Ikan</span>
        </a>

        <a href="laporan.php" class="<?= $aktif(['laporan.php']) ?>">
            <i class="fas fa-file-alt"></i>
            <span>Laporan</span>
        </a>

        <a href="riwayat_laporan.php" class="<?= $aktif(['riwayat_laporan.php']) ?>">
            <i class="fas fa-history"></i>
            <span>Riwayat Laporan</span>
        </a>

        <a href="pemijahan.php" class="<?= $aktif(['pemijahan.php', 'pemijahan_form.php', 'pemijahan_detail.php']) ?>">
            <i class="fas fa-folder-open"></i>
            <span>Folder Pemijahan</span>
        </a>

    <?php endif; ?>

    <a href="ubah_password.php" class="<?= $aktif(['ubah_password.php']) ?>">
        <i class="fas fa-lock"></i>
        <span>Ubah Kata Sandi</span>
    </a>

    <a href="../logout.php" onclick="return confirm('Keluar dari aplikasi?');">
        <i class="fas fa-sign-out-alt"></i>
        <span>Keluar</span>
    </a>
</div>
