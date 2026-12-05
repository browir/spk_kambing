<?php
require_once __DIR__ . '/config.php';

/*
 * Semua halaman yang dilindungi berada satu tingkat di bawah root
 * (admin/ dan user/), sehingga redirect memakai path relatif "../".
 * Dengan begitu aplikasi tetap jalan di subfolder mana pun di hosting.
 */

function is_logged_in() {
    return isset($_SESSION['user']['user_id']);
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function current_user_id() {
    return (int)($_SESSION['user']['user_id'] ?? 0);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ../login.php');
        exit;
    }
}

function require_role($role) {
    require_login();
    if (($_SESSION['user']['role'] ?? '') !== $role) {
        // Arahkan ke halaman utama sesuai role yang sebenarnya.
        $tujuan = ($_SESSION['user']['role'] ?? '') === 'admin'
            ? '../admin/dashboard.php'
            : '../user/dashboard.php';
        header('Location: ' . $tujuan);
        exit;
    }
}

function role_label($role) {
    return $role === 'admin' ? 'Admin' : 'Pembudidaya';
}
