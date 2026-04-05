<?php

require_once __DIR__ . '/../inc/config.php'; 


if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action_mapping'])) {
    
    header("Location: kriteria.php");
    exit;
}

$action_mapping = $_POST['action_mapping'];
$kebutuhan_managed = trim($_POST['kebutuhan_managed'] ?? '');
$redirect_to = "kriteria.php";

if ($kebutuhan_managed === '' || $kebutuhan_managed === 'Global Default') {
    $redirect_url = $redirect_to . "?bobot_error=" . urlencode("Pilih kebutuhan terlebih dahulu atau nama 'Global Default' tidak diizinkan.");
    header("Location: " . $redirect_url);
    exit();
}


if ($action_mapping === 'delete_mapping') {
    try {
        $pdo->beginTransaction();
        
        // 1. Hapus Bobot Kriteria
        $stmt_del_bobot = $pdo->prepare("DELETE FROM bobot_kebutuhan WHERE kebutuhan = ?");
        $stmt_del_bobot->execute([$kebutuhan_managed]);
        
        // 2. Hapus Nilai Sub-Kriteria
        $stmt_del_nilai = $pdo->prepare("DELETE FROM nilai_sub_kebutuhan WHERE kebutuhan = ?");
        $stmt_del_nilai->execute([$kebutuhan_managed]);
        
        $pdo->commit();
        $redirect_url = $redirect_to . "?bobot_info=" . urlencode("Mapping Bobot Kriteria dan Nilai Sub-Kriteria untuk '{$kebutuhan_managed}' berhasil dihapus.");
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Gagal hapus mapping: " . $e->getMessage());
        $redirect_url = $redirect_to . "?bobot_error=" . urlencode("Gagal hapus mapping: Terjadi kesalahan database.");
    }
    header("Location: " . $redirect_url);
    exit();
}


if ($action_mapping === 'save_mapping') {
    $bobot_input = $_POST['bobot'] ?? [];
    $nilai_input = $_POST['nilai'] ?? [];
    $apply_global = isset($_POST['apply_global']) && $_POST['apply_global'] === '1';
    $ok = true;
    $err = '';
    
    
    $total_input = 0.0;
    foreach($bobot_input as $val){
        $v = (float)$val;
        $total_input += $v;
    }
    $total_input = round($total_input, 4); 
    $epsilon = 0.0001;

    if (abs($total_input - 1.0) > $epsilon) {
        $err = "Total bobot kriteria harus mendekati 1.00 (saat ini: {$total_input})";
        $ok = false;
    }

    if (!$ok) {
        $redirect_url = $redirect_to . "?bobot_error=" . urlencode($err);
        header("Location: " . $redirect_url);
        exit();
    }
    
    
    try {
        $pdo->beginTransaction();

        
        $stmt_bobot = $pdo->prepare("INSERT INTO bobot_kebutuhan(kebutuhan, kriteria_id, bobot) VALUES(?, ?, ?) ON DUPLICATE KEY UPDATE bobot=VALUES(bobot), updated_at=NOW()");
        foreach($bobot_input as $idk => $val){
            $id = (int)$idk;
            $v = round((float)$val, 4);
            $stmt_bobot->execute([$kebutuhan_managed, $id, $v]);
        }
        
        
        $stmt_nilai = $pdo->prepare("INSERT INTO nilai_sub_kebutuhan(kebutuhan, sub_kriteria_id, nilai) VALUES(?, ?, ?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai), updated_at=NOW()");
        foreach($nilai_input as $idsub => $val){
            $id = (int)$idsub;
            $v = round((float)$val, 0); 
            $stmt_nilai->execute([$kebutuhan_managed, $id, $v]);
        }

        
        $global_applied = false;
        if ($apply_global) {
            $stmt_global = $pdo->prepare("UPDATE kriteria SET bobot=? WHERE id=?");
            foreach($bobot_input as $idk => $val){
                $id = (int)$idk;
                $v = round((float)$val, 4);
                $stmt_global->execute([$v, $id]);
            }
            $global_applied = true;
        }

        $pdo->commit();
        $info_msg = "Mapping Bobot & Nilai Sub untuk '{$kebutuhan_managed}' berhasil disimpan." . ($global_applied ? " Bobot Kriteria juga diterapkan ke Global." : "");
        $redirect_url = $redirect_to . "?bobot_info=" . urlencode($info_msg);

    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Gagal simpan mapping: " . $e->getMessage());
        $redirect_url = $redirect_to . "?bobot_error=" . urlencode("Gagal simpan mapping: Terjadi kesalahan database.");
    }
    header("Location: " . $redirect_url);
    exit();
}
