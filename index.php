<?php
require_once __DIR__ . '/inc/auth.php';

if (!is_logged_in()) {
    header("Location: login.php");
    exit;
}

$user = current_user();
if ($user['role'] === 'admin') {
    header("Location: admin/dashboard.php");
} else {
    header("Location: user/dashboard.php");
}
exit;
