<?php

require_once __DIR__ . '/../inc/config.php'; 
header('Content-Type: application/json');

$kebutuhan = $_GET['kebutuhan'] ?? '';
$response = ['bobot' => [], 'nilai' => []];

if (empty($kebutuhan) || $kebutuhan === 'Global Default') {

    $stmt_b = $pdo->query("SELECT id, bobot FROM kriteria");
    $response['bobot'] = $stmt_b->fetchAll(PDO::FETCH_KEY_PAIR);
    

    $stmt_n = $pdo->query("SELECT id, nilai FROM sub_kriteria");
    $response['nilai'] = $stmt_n->fetchAll(PDO::FETCH_KEY_PAIR);

} else {
    
    $stmt_b = $pdo->prepare("SELECT kriteria_id, bobot FROM bobot_kebutuhan WHERE kebutuhan = ?");
    $stmt_b->execute([$kebutuhan]);
    $response['bobot'] = $stmt_b->fetchAll(PDO::FETCH_KEY_PAIR);
    
    
    $stmt_n = $pdo->prepare("SELECT sub_kriteria_id, nilai FROM nilai_sub_kebutuhan WHERE kebutuhan = ?");
    $stmt_n->execute([$kebutuhan]);
    $response['nilai'] = $stmt_n->fetchAll(PDO::FETCH_KEY_PAIR);
}

echo json_encode($response);
exit();