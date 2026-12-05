<?php
require_once __DIR__ . '/config.php';

/* =========================================================
   UTILITAS UMUM
========================================================= */

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** Simpan pesan sekali tampil (flash) di session. */
function set_flash($type, $text) {
    $_SESSION['flash'][] = ['type' => $type, 'text' => $text];
}

/** Ambil & kosongkan pesan flash. */
function get_flash() {
    $m = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $m;
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/** Format angka gaya Indonesia tanpa nol berlebih: 535 -> "535", 1.5 -> "1,5". */
function format_angka($v, $maxDesimal = 2) {
    $v = (float)$v;
    $s = number_format($v, $maxDesimal, ',', '.');
    if (strpos($s, ',') !== false) {
        $s = rtrim(rtrim($s, '0'), ',');
    }
    return $s;
}

function tanggal_indo($tanggal) {
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($tanggal);
    if (!$t) return (string)$tanggal;
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

/* =========================================================
   ALTERNATIF
========================================================= */

/**
 * Kode alternatif (A1, A2, ...) dari angka di akhir nama:
 * "Induk Ikan Gabus Betina 1" -> "A1".
 * Bila nama tidak diakhiri angka, dipakai alternatif_id.
 */
function kode_alternatif($nama, $alternatif_id = null) {
    if (preg_match('/(\d+)\s*$/', (string)$nama, $m)) {
        return 'A' . (int)$m[1];
    }
    return $alternatif_id !== null ? 'A' . (int)$alternatif_id : (string)$nama;
}

/** Nama default alternatif ke-n. */
function nama_alternatif_default($n) {
    return "Induk Ikan Gabus Betina {$n}";
}

/* =========================================================
   KRITERIA & SUB KRITERIA
========================================================= */

/** Kode kriteria (C1, C2, ...) berdasarkan urutan kriteria_id. */
function kode_kriteria(array $kriteriaList) {
    $kode = [];
    foreach (array_values($kriteriaList) as $i => $k) {
        $kode[$k['kriteria_id']] = 'C' . ($i + 1);
    }
    return $kode;
}

function ambil_kriteria(PDO $pdo) {
    $rows = $pdo->query("SELECT kriteria_id, nama, tipe, bobot FROM kriteria ORDER BY kriteria_id ASC")
                ->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        // Kolom FLOAT: rapikan ke 4 desimal (0.300000011920929 -> 0.3)
        $r['bobot'] = round((float)$r['bobot'], 4);
        $r['tipe']  = strtolower($r['tipe']) === 'cost' ? 'cost' : 'benefit';
    }
    unset($r);
    return $rows;
}

/** [kriteria_id => [ [id_sub_kriteria, nama, nilai], ... ] ] urut nilai. */
function ambil_sub_kriteria(PDO $pdo) {
    $rows = $pdo->query("SELECT id_sub_kriteria, kriteria_id, nama, nilai
                         FROM sub_kriteria ORDER BY kriteria_id, nilai ASC")
                ->fetchAll(PDO::FETCH_ASSOC);
    $map = [];
    foreach ($rows as $s) {
        $s['nilai'] = round((float)$s['nilai'], 4);
        $map[(int)$s['kriteria_id']][] = $s;
    }
    return $map;
}

/**
 * Info input untuk kriteria bernilai aktual (tanpa sub kriteria).
 * Kisaran ideal dipakai untuk PERINGATAN saja, tidak memblokir input.
 */
function info_kriteria_aktual($nama) {
    $n = strtolower(trim($nama));
    if (strpos($n, 'berat') !== false) {
        return ['satuan' => 'g',  'min' => 200, 'max' => 600, 'label' => 'gram'];
    }
    if (strpos($n, 'panjang') !== false) {
        return ['satuan' => 'cm', 'min' => 25,  'max' => 40,  'label' => 'cm'];
    }
    return ['satuan' => '', 'min' => null, 'max' => null, 'label' => ''];
}

/** Cari sub kriteria yang nilainya sama dengan nilai tersimpan di penilaian. */
function cari_sub_dari_nilai(array $subs, $nilai) {
    foreach ($subs as $s) {
        if (abs((float)$s['nilai'] - (float)$nilai) < 0.0001) {
            return $s;
        }
    }
    return null;
}

/** Teks tampilan nilai penilaian (label sub kriteria atau angka + satuan). */
function label_nilai(array $kriteria, $nilai, array $subMap) {
    if ($nilai === null || $nilai === '') return '-';
    $kid  = (int)$kriteria['kriteria_id'];
    $subs = $subMap[$kid] ?? [];
    if ($subs) {
        $s = cari_sub_dari_nilai($subs, $nilai);
        return $s ? $s['nama'] : format_angka($nilai) . ' (?)';
    }
    $info = info_kriteria_aktual($kriteria['nama']);
    return format_angka($nilai) . ($info['satuan'] ? ' ' . $info['satuan'] : '');
}

/** Peringatan bila nilai aktual di luar kisaran ideal (null bila aman). */
function peringatan_ideal(array $kriteria, $nilai) {
    $info = info_kriteria_aktual($kriteria['nama']);
    if ($info['min'] === null) return null;
    $v = (float)$nilai;
    if ($v < $info['min'] || $v > $info['max']) {
        return "{$kriteria['nama']} " . format_angka($v) . " {$info['satuan']} di luar kisaran ideal "
             . "{$info['min']}–{$info['max']} {$info['satuan']}.";
    }
    return null;
}

/* =========================================================
   PENILAIAN
========================================================= */

/** [alternatif_id => [kriteria_id => nilai]] */
function ambil_penilaian(PDO $pdo, array $alternatifIds = null) {
    if ($alternatifIds !== null && !$alternatifIds) return [];
    $sql = "SELECT alternatif_id, kriteria_id, nilai FROM penilaian";
    $params = [];
    if ($alternatifIds !== null) {
        $sql .= " WHERE alternatif_id IN (" . implode(',', array_fill(0, count($alternatifIds), '?')) . ")";
        $params = array_values(array_map('intval', $alternatifIds));
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $map = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $map[(int)$r['alternatif_id']][(int)$r['kriteria_id']] = (float)$r['nilai'];
    }
    return $map;
}

/**
 * Validasi & simpan nilai kriteria satu induk dari $_POST['nilai'].
 *  - Kriteria dengan sub kriteria: value = id_sub_kriteria (dropdown).
 *  - Kriteria tanpa sub kriteria : value = angka aktual (> 0).
 *  - Isian kosong menghapus nilai kriteria tsb (kecuali $wajib = true → error).
 * Mengembalikan ['errors' => [], 'warnings' => []]. Tidak commit/rollback sendiri.
 */
function simpan_penilaian(PDO $pdo, $alternatif_id, array $kriteriaList, array $subMap, array $input, $user_id, $wajib = false) {
    $errors = [];
    $warnings = [];
    $simpan = [];   // kriteria_id => nilai
    $hapus  = [];   // kriteria_id

    foreach ($kriteriaList as $kr) {
        $kid = (int)$kr['kriteria_id'];
        $raw = trim((string)($input[$kid] ?? ''));

        if ($raw === '') {
            if ($wajib) {
                $errors[] = "Nilai {$kr['nama']} wajib diisi.";
            } else {
                $hapus[] = $kid;
            }
            continue;
        }

        if (!empty($subMap[$kid])) {
            $pilih = null;
            foreach ($subMap[$kid] as $s) {
                if ((int)$s['id_sub_kriteria'] === (int)$raw) { $pilih = $s; break; }
            }
            if (!$pilih) {
                $errors[] = "Pilihan {$kr['nama']} tidak valid.";
                continue;
            }
            $simpan[$kid] = (float)$pilih['nilai'];
        } else {
            $angka = str_replace(',', '.', $raw);
            if (!is_numeric($angka) || (float)$angka <= 0) {
                $errors[] = "Nilai {$kr['nama']} harus berupa angka lebih dari 0.";
                continue;
            }
            $simpan[$kid] = (float)$angka;
            $w = peringatan_ideal($kr, $angka);
            if ($w) $warnings[] = $w;
        }
    }

    if ($errors) {
        return ['errors' => $errors, 'warnings' => []];
    }

    $up = $pdo->prepare("
        INSERT INTO penilaian (alternatif_id, kriteria_id, nilai, user_id)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE nilai = VALUES(nilai), user_id = VALUES(user_id)
    ");
    foreach ($simpan as $kid => $nilai) {
        $up->execute([(int)$alternatif_id, $kid, $nilai, (int)$user_id]);
    }

    if ($hapus) {
        $del = $pdo->prepare("DELETE FROM penilaian WHERE alternatif_id = ? AND kriteria_id = ?");
        foreach ($hapus as $kid) {
            $del->execute([(int)$alternatif_id, $kid]);
        }
    }

    return ['errors' => [], 'warnings' => $warnings];
}

/* =========================================================
   SPEARMAN
========================================================= */

function interpretasi_spearman($rs) {
    // Rentang interpretasi memakai 2 desimal, sama dengan nilai rs yang dilaporkan.
    $rs = round((float)$rs, 2);
    $a  = abs($rs);
    if ($a < 0.01) $t = 'Tidak Ada Korelasi';
    elseif ($a < 0.1) $t = 'Sangat Lemah';
    elseif ($a < 0.3) $t = 'Lemah';
    elseif ($a < 0.5) $t = 'Moderat';
    elseif ($a < 0.7) $t = 'Cukup Kuat';
    elseif ($a < 0.9) $t = 'Kuat';
    else $t = 'Sangat Kuat';
    return $rs < 0 && $a >= 0.01 ? $t . ' (berlawanan arah)' : $t;
}
