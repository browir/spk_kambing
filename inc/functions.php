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

function get_sub_kriteria_description($kriteria_nama, $sub_nama) {
    static $map = [
        'umur' => [
            'Muda Awal' => '4 – 6 bulan',
            'Muda Akhir' => '6 – 8 bulan',
            'Menengah' => '8 – 12 bulan',
            'Cukup Tua' => '12 – 24 bulan',
            'Tua' => '24 – 48 bulan'
        ],
        'harga' => [
            'Sangat Murah' => '1.300.000 – 1.700.000',
            'Murah' => '1.700.000 – 2.300.000',
            'Sedang' => '2.300.000 – 3.000.000',
            'Mahal' => '≥ 3.000.000'
        ],
        'berat' => [
            'Sangat Berat' => '≥ 40 kg',
            'Berat' => '30 – 39 kg',
            'Sedang' => '20 – 29 kg',
            'Ringan' => '14 – 19 kg'
        ],
        'kesehatan' => [
            'Sangat Sehat' => 'Mata jernih, bulu bersih & mengkilap, nafsu makan baik',
            'Sehat' => 'Mata agak berair, bulu kurang mengkilap, masih lincah',
            'Netral' => 'Mata agak merah, kuku pucat, nafsu makan menurun',
            'Kurang Sehat' => 'Mata merah, bulu rontok, kuku sangat pucat, terlihat lemas'
        ],
        'proporsi tubuh' => [
            'Sangat Proporsional' => 'Tubuh ideal, seimbang, otot terlihat jelas',
            'Proporsional' => 'Tubuh cukup seimbang, sedikit gemuk/kurus',
            'Netral' => 'Tubuh agak kurus/gemuk, tulang mulai terlihat',
            'Kurang Proporsional' => 'Tubuh terlalu kurus/gemuk, tidak seimbang dengan ras'
        ],
        'tingkat aktifitas' => [
            'Sangat Aktif' => 'Sangat lincah, sering bergerak, responsif',
            'Aktif' => 'Bergerak normal, cukup responsif',
            'Netral' => 'Lebih sering diam, bergerak jika perlu',
            'Kurang Aktif' => 'Pasif, sering tidur/diam, sulit bergerak'
        ],
        'ras' => [
            'PE' => 'Sesuai standar ras PE',
            'Jawa Randu' => 'Sesuai standar ras Jawa Randu'
        ],
        'jenis kelamin' => [
            'Betina' => 'Betina (diberi nilai 1)',
            'Jantan' => 'Jantan (diberi nilai 2)'
        ],
        'nafsu makan' => [
            'Sangat Baik' => 'Selalu menghabiskan pakan, aktif mencari makan',
            'Baik' => 'Makan normal dan teratur',
            'Cukup' => 'Kadang malas makan, porsi menurun',
            'Buruk' => 'Tidak mau makan atau sangat sedikit makan'
        ],
        'tingkat agresivitas' => [
            'Sangat Tenang' => 'Tidak agresif, mudah dikendalikan',
            'Tenang' => 'Sesekali defensif, tetapi masih terkendali',
            'Agresif' => 'Sering membentak/mendorong',
            'Sangat Agresif' => 'Sulit dikendalikan, sering menyerang'
        ]
    ];

    $k = strtolower(trim($kriteria_nama));
    if (isset($map[$k])) {
        $s = trim($sub_nama);
        if (isset($map[$k][$s])) {
            return $map[$k][$s];
        }
    }
    return null;
}
