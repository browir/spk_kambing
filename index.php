<?php
require_once __DIR__ . '/inc/config.php';

if (!isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['user']['role'] === 'admin') {
    header("Location: admin/dashboard.php");
} else {
    header("Location: user/dashboard.php");
}
exit;
