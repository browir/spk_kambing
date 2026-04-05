<?php
require_once __DIR__ . '/config.php';

function upload_photo($file) {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        // Tidak ada file diupload, return false supaya foto lama tetap dipakai
        return false;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        // Ada error saat upload
        return false;
    }

    // Batasi tipe file yang diizinkan
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowed_types)) {
        return false;
    }

    // Batasi ukuran maksimal 5MB (bisa diubah sesuai kebutuhan)
    $max_size = 5 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        return false;
    }

    // Buat folder upload jika belum ada
    $upload_dir = __DIR__ . '/../uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    // Buat nama file unik dan aman
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('foto_', true) . '.' . $ext;

    // Pindahkan file dari temp ke folder uploads
    $dest_path = $upload_dir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
        return false;
    }

    // Return path relatif yang bisa dipakai di HTML src (sesuaikan kalau folder beda)
    return 'uploads/' . $filename;
}
