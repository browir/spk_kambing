-- =====================================================================
-- Aplikasi Penentuan Induk Ikan Gabus dengan Metode
-- Simple Additive Weighting (SAW) - BPBAT Mandiangin, Kalimantan Selatan
-- ---------------------------------------------------------------------
-- Skema + data awal (seed). Jalankan pada MySQL 5.7+ / MariaDB 10.3+.
--   mysql -u root < database/gabus_app.sql
-- atau impor lewat phpMyAdmin.
--
-- Akun awal (WAJIB diganti setelah login pertama lewat menu Ubah Kata Sandi):
--   admin        / admin123        (role admin)
--   pembudidaya  / pembudidaya123  (role user / pembudidaya)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS gabus_app
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gabus_app;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS laporan;
DROP TABLE IF EXISTS penilaian;
DROP TABLE IF EXISTS alternatif;
DROP TABLE IF EXISTS sub_kriteria;
DROP TABLE IF EXISTS kriteria;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Tabel 3.1 users
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id   INT(11)      NOT NULL AUTO_INCREMENT,
    username  VARCHAR(50)  NOT NULL,
    password  VARCHAR(255) NOT NULL,            -- hash password_hash()
    role      ENUM('admin','user') NOT NULL DEFAULT 'user',
    PRIMARY KEY (user_id),
    UNIQUE KEY uk_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel 3.2 kriteria
-- ---------------------------------------------------------------------
CREATE TABLE kriteria (
    kriteria_id INT(11)     NOT NULL AUTO_INCREMENT,
    nama        VARCHAR(100) NOT NULL,
    tipe        VARCHAR(10)  NOT NULL DEFAULT 'benefit',   -- benefit / cost
    bobot       FLOAT        NOT NULL,
    PRIMARY KEY (kriteria_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel 3.3 sub_kriteria
-- ---------------------------------------------------------------------
CREATE TABLE sub_kriteria (
    id_sub_kriteria INT(11)      NOT NULL AUTO_INCREMENT,
    kriteria_id     INT(11)      NOT NULL,
    nama            VARCHAR(100) NOT NULL,
    nilai           FLOAT        NOT NULL,
    PRIMARY KEY (id_sub_kriteria),
    KEY idx_sub_kriteria_kriteria (kriteria_id),
    CONSTRAINT fk_sub_kriteria_kriteria FOREIGN KEY (kriteria_id)
        REFERENCES kriteria (kriteria_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel 3.4 alternatif (induk ikan gabus)
--   user_id      : pembudidaya pemilik induk (relasi users 1-N alternatif)
--   jumlah_telur : data pembanding untuk uji Spearman, BUKAN kriteria SAW
-- ---------------------------------------------------------------------
CREATE TABLE alternatif (
    alternatif_id INT(11)      NOT NULL AUTO_INCREMENT,
    nama          VARCHAR(100) NOT NULL,
    user_id       INT(11)      NULL,
    jumlah_telur  INT(11)      NULL,
    PRIMARY KEY (alternatif_id),
    UNIQUE KEY uk_alternatif_nama (nama),
    KEY idx_alternatif_user (user_id),
    CONSTRAINT fk_alternatif_users FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel 3.5 penilaian
--   nilai   : nilai aktual (C1 gram, C2 cm) atau nilai sub kriteria (C3-C5)
--   user_id : pengguna yang terakhir menginput nilai (relasi users 1-N penilaian)
-- ---------------------------------------------------------------------
CREATE TABLE penilaian (
    penilaian_id  INT(11) NOT NULL AUTO_INCREMENT,
    alternatif_id INT(11) NOT NULL,
    kriteria_id   INT(11) NOT NULL,
    nilai         FLOAT   NOT NULL,
    user_id       INT(11) NULL,
    PRIMARY KEY (penilaian_id),
    UNIQUE KEY uk_penilaian_alt_krit (alternatif_id, kriteria_id),
    KEY idx_penilaian_kriteria (kriteria_id),
    KEY idx_penilaian_user (user_id),
    CONSTRAINT fk_penilaian_alternatif FOREIGN KEY (alternatif_id)
        REFERENCES alternatif (alternatif_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_penilaian_kriteria FOREIGN KEY (kriteria_id)
        REFERENCES kriteria (kriteria_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_penilaian_users FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel 3.6 laporan
--   data : hasil peringkat dalam format JSON (TEXT), bukan FLOAT
-- ---------------------------------------------------------------------
CREATE TABLE laporan (
    id_laporan INT(11) NOT NULL AUTO_INCREMENT,
    id_user    INT(11) NOT NULL,
    data       TEXT    NOT NULL,
    tanggal    DATE    NOT NULL,
    PRIMARY KEY (id_laporan),
    KEY idx_laporan_user (id_user),
    CONSTRAINT fk_laporan_users FOREIGN KEY (id_user)
        REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SEED
-- =====================================================================

-- Pengguna (password: admin123 dan pembudidaya123)
INSERT INTO users (user_id, username, password, role) VALUES
(1, 'admin',       '$2y$10$5pvs9xxYfQ2BJ7Hb4KPJ5e9NfVu4st92Yo8h6PfsMwgEGCnw441TK', 'admin'),
(2, 'pembudidaya', '$2y$10$daK0Oh7kD0/9qEEcOxTQkOOX/cW/YDEdYM8PD/LemlyEdgo0Uf3Om', 'user');

-- Kriteria (total bobot = 1)
INSERT INTO kriteria (kriteria_id, nama, tipe, bobot) VALUES
(1, 'Berat',              'benefit', 0.30),
(2, 'Panjang',            'benefit', 0.25),
(3, 'Umur',               'benefit', 0.10),
(4, 'TKG',                'benefit', 0.20),
(5, 'Kondisi Kesehatan',  'benefit', 0.15);

-- Sub kriteria (C1 Berat & C2 Panjang memakai nilai aktual, tanpa sub kriteria)
INSERT INTO sub_kriteria (kriteria_id, nama, nilai) VALUES
(3, '1 – < 1,5 tahun', 1),
(3, '≥ 1,5 tahun',     2),
(4, 'TKG I',           1),
(4, 'TKG II',          2),
(4, 'TKG III',         3),
(5, 'Sakit',           1),
(5, 'Kurang Sehat',    2),
(5, 'Sehat',           3);

-- Alternatif: 15 induk betina, milik akun pembudidaya.
-- Kode (A1..A15) diambil dari angka di akhir nama.
INSERT INTO alternatif (alternatif_id, nama, user_id, jumlah_telur) VALUES
(1, 'Induk Ikan Gabus Betina 1',  2, 7250),
(2, 'Induk Ikan Gabus Betina 2',  2, 4450),
(3, 'Induk Ikan Gabus Betina 3',  2, 5575),
(4, 'Induk Ikan Gabus Betina 4',  2, 5625),
(5, 'Induk Ikan Gabus Betina 5',  2, 4959),
(6, 'Induk Ikan Gabus Betina 6',  2, 6796),
(7, 'Induk Ikan Gabus Betina 7',  2, 6785),
(8, 'Induk Ikan Gabus Betina 8',  2, 4245),
(9, 'Induk Ikan Gabus Betina 9',  2, 4125),
(10, 'Induk Ikan Gabus Betina 10', 2, 4050),
(11, 'Induk Ikan Gabus Betina 11', 2, 4120),
(12, 'Induk Ikan Gabus Betina 12', 2, 5998),
(13, 'Induk Ikan Gabus Betina 13', 2, 4225),
(14, 'Induk Ikan Gabus Betina 14', 2, 5760),
(15, 'Induk Ikan Gabus Betina 15', 2, 5332);

-- Penilaian: C1 berat (g), C2 panjang (cm), C3 umur (≥ 1,5 th = 2),
-- C4 TKG (I = 1, II = 2), C5 kondisi (Sehat = 3)
INSERT INTO penilaian (alternatif_id, kriteria_id, nilai, user_id) VALUES
(1, 1, 535, 2), (1, 2, 37, 2), (1, 3, 2, 2), (1, 4, 2, 2), (1, 5, 3, 2),
(2, 1, 360, 2), (2, 2, 31, 2), (2, 3, 2, 2), (2, 4, 1, 2), (2, 5, 3, 2),
(3, 1, 405, 2), (3, 2, 32, 2), (3, 3, 2, 2), (3, 4, 1, 2), (3, 5, 3, 2),
(4, 1, 425, 2), (4, 2, 36, 2), (4, 3, 2, 2), (4, 4, 2, 2), (4, 5, 3, 2),
(5, 1, 385, 2), (5, 2, 31, 2), (5, 3, 2, 2), (5, 4, 1, 2), (5, 5, 3, 2),
(6, 1, 325, 2), (6, 2, 32, 2), (6, 3, 2, 2), (6, 4, 1, 2), (6, 5, 3, 2),
(7, 1, 345, 2), (7, 2, 32, 2), (7, 3, 2, 2), (7, 4, 1, 2), (7, 5, 3, 2),
(8, 1, 275, 2), (8, 2, 29, 2), (8, 3, 2, 2), (8, 4, 1, 2), (8, 5, 3, 2),
(9, 1, 250, 2), (9, 2, 29, 2), (9, 3, 2, 2), (9, 4, 1, 2), (9, 5, 3, 2),
(10, 1, 255, 2), (10, 2, 30, 2), (10, 3, 2, 2), (10, 4, 1, 2), (10, 5, 3, 2),
(11, 1, 230, 2), (11, 2, 30, 2), (11, 3, 2, 2), (11, 4, 1, 2), (11, 5, 3, 2),
(12, 1, 260, 2), (12, 2, 31, 2), (12, 3, 2, 2), (12, 4, 1, 2), (12, 5, 3, 2),
(13, 1, 285, 2), (13, 2, 32, 2), (13, 3, 2, 2), (13, 4, 1, 2), (13, 5, 3, 2),
(14, 1, 295, 2), (14, 2, 31, 2), (14, 3, 2, 2), (14, 4, 1, 2), (14, 5, 3, 2),
(15, 1, 330, 2), (15, 2, 34, 2), (15, 3, 2, 2), (15, 4, 1, 2), (15, 5, 3, 2);
