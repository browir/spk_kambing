-- =====================================================================
-- MIGRASI: Folder Pemijahan (revisi dosen penguji)
-- ---------------------------------------------------------------------
-- Menambah 3 tabel baru tanpa mengubah tabel/data yang sudah ada:
--   pemijahan         : folder (periode) pemilihan induk untuk pemijahan
--   pemijahan_detail  : snapshot hasil SAW per alternatif dalam folder
--   pemijahan_nilai   : snapshot nilai kriteria per alternatif dalam folder
--
-- Jalankan SEKALI pada database yang sudah berjalan:
--   mysql -u root < database/migrasi_pemijahan.sql
-- atau impor lewat phpMyAdmin. Aman dijalankan ulang (IF NOT EXISTS).
-- =====================================================================

USE gabus_app;

-- ---------------------------------------------------------------------
-- Tabel 3.7 pemijahan
--   jenis_periode       : mingguan / bulanan / tahunan / rentang (tanggal bebas)
--   tanggal_mulai/selesai: rentang periode (dihitung otomatis dari jenis periode,
--                         atau diisi manual untuk jenis "rentang")
--   tahun               : tahun periode, untuk pengelompokan & filter
--                         (mingguan memakai tahun minggu ISO)
--   tanggal_pelaksanaan : kapan pemilihan/pemijahan dilakukan (di dalam periode)
--   status              : rencana = belum ada hasil SAW tersimpan; selesai = sudah ada
--   id_sumber           : folder asal bila folder ini dibuat dengan
--                         "Gunakan untuk periode baru" (relasi pemijahan 1-N pemijahan)
--   id_user             : pemilik folder (relasi users 1-N pemijahan)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pemijahan (
    id_pemijahan        INT(11)      NOT NULL AUTO_INCREMENT,
    nama_folder         VARCHAR(100) NOT NULL,
    jenis_periode       ENUM('mingguan','bulanan','tahunan','rentang') NOT NULL DEFAULT 'tahunan',
    tanggal_mulai       DATE         NOT NULL,
    tanggal_selesai     DATE         NOT NULL,
    tahun               YEAR(4)      NOT NULL,
    tanggal_pelaksanaan DATE         NOT NULL,
    keterangan          TEXT         NULL,
    status              ENUM('rencana','selesai') NOT NULL DEFAULT 'rencana',
    id_sumber           INT(11)      NULL,
    id_user             INT(11)      NOT NULL,
    created_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pemijahan),
    KEY idx_pemijahan_tahun (tahun),
    KEY idx_pemijahan_periode (tanggal_mulai, tanggal_selesai),
    KEY idx_pemijahan_user (id_user),
    KEY idx_pemijahan_sumber (id_sumber),
    CONSTRAINT fk_pemijahan_users FOREIGN KEY (id_user)
        REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pemijahan_sumber FOREIGN KEY (id_sumber)
        REFERENCES pemijahan (id_pemijahan) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel 3.8 pemijahan_detail
--   Snapshot per alternatif: kode, nama, pemilik disalin (bukan referensi)
--   agar arsip tetap utuh walau data induk diubah/dihapus.
--   alternatif_id    : referensi ke induk asal (NULL bila induk dihapus)
--   nilai_preferensi : Vi hasil SAW (NULL pada folder berstatus rencana)
--   peringkat        : peringkat keseluruhan (NULL pada folder rencana)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pemijahan_detail (
    id_detail        INT(11)      NOT NULL AUTO_INCREMENT,
    id_pemijahan     INT(11)      NOT NULL,
    alternatif_id    INT(11)      NULL,
    kode             VARCHAR(20)  NOT NULL,
    nama_alternatif  VARCHAR(100) NOT NULL,
    pemilik          VARCHAR(50)  NULL,
    nilai_preferensi DOUBLE       NULL,
    peringkat        INT(11)      NULL,
    PRIMARY KEY (id_detail),
    KEY idx_detail_pemijahan (id_pemijahan),
    KEY idx_detail_alternatif (alternatif_id),
    CONSTRAINT fk_detail_pemijahan FOREIGN KEY (id_pemijahan)
        REFERENCES pemijahan (id_pemijahan) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_detail_alternatif FOREIGN KEY (alternatif_id)
        REFERENCES alternatif (alternatif_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel 3.9 pemijahan_nilai
--   Snapshot nilai kriteria satu alternatif dalam folder.
--   kode/nama/tipe/bobot kriteria disalin agar arsip tidak berubah
--   bila kriteria atau bobot diubah pada periode berikutnya.
--   nilai             : nilai matriks keputusan (X)
--   nilai_normalisasi : nilai ternormalisasi (R), NULL pada folder rencana
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pemijahan_nilai (
    id_nilai          INT(11)      NOT NULL AUTO_INCREMENT,
    id_detail         INT(11)      NOT NULL,
    kriteria_id       INT(11)      NULL,
    kode_kriteria     VARCHAR(10)  NOT NULL,
    nama_kriteria     VARCHAR(100) NOT NULL,
    tipe              VARCHAR(10)  NOT NULL DEFAULT 'benefit',
    bobot             DOUBLE       NOT NULL,
    nilai             DOUBLE       NOT NULL,
    nilai_normalisasi DOUBLE       NULL,
    PRIMARY KEY (id_nilai),
    KEY idx_nilai_detail (id_detail),
    KEY idx_nilai_kriteria (kriteria_id),
    CONSTRAINT fk_nilai_detail FOREIGN KEY (id_detail)
        REFERENCES pemijahan_detail (id_detail) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_nilai_kriteria FOREIGN KEY (kriteria_id)
        REFERENCES kriteria (kriteria_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
