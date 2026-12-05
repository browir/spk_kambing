<?php
/**
 * Konfigurasi aplikasi & koneksi database.
 * Sesuaikan $DB_* dengan server/hosting yang dipakai.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const APP_NAME   = 'Aplikasi Penentuan Induk Ikan Gabus';
const APP_METODE = 'Simple Additive Weighting (SAW)';
const APP_LOKASI = 'BPBAT Mandiangin, Kalimantan Selatan';

$DB_HOST = 'localhost';
$DB_PORT = '3306';
$DB_NAME = 'gabus_app';
$DB_USER = 'root';
$DB_PASS = '';

if (!isset($pdo)) {
    try {
        $pdo = new PDO(
            "mysql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME;charset=utf8mb4",
            $DB_USER,
            $DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        error_log('Koneksi database gagal: ' . $e->getMessage());
        http_response_code(500);
        die('Koneksi database gagal. Periksa pengaturan di inc/config.php.');
    }
}
