<?php
require_once __DIR__ . '/../inc/auth.php';
require_role(role: 'admin');
require_once __DIR__ . '/../inc/config.php';


$user_id = $_SESSION['user']['id'] ?? 0;


$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {


    $stmt = $pdo->prepare("
        DELETE FROM kambing 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$id, $user_id]);
}


header('Location: kambing.php');
exit;
