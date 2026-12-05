<?php
/**
 * Mesin perhitungan Simple Additive Weighting (SAW) + uji Spearman.
 * ------------------------------------------------------------------
 * File ini TIDAK menghasilkan output apa pun; hanya fungsi yang
 * mengembalikan array.
 *
 * SAW selalu dihitung dari SELURUH alternatif, karena normalisasi
 * membagi dengan max/min dari semua alternatif. Laporan pembudidaya
 * hanya menyaring baris miliknya dari hasil keseluruhan ini.
 *
 * Tidak ada pembulatan antara: pembulatan hanya saat ditampilkan
 * (r = 3 desimal, Vi = 4 desimal).
 */
require_once __DIR__ . '/functions.php';

const SAW_TOLERANSI_BOBOT = 0.0001;

function hitung_saw(PDO $pdo) {
    $kriteria = ambil_kriteria($pdo);

    $alternatif = $pdo->query("
        SELECT a.alternatif_id, a.nama, a.user_id, a.jumlah_telur, u.username AS pemilik
        FROM alternatif a
        LEFT JOIN users u ON u.user_id = a.user_id
        ORDER BY a.alternatif_id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($alternatif as &$a) {
        $a['kode'] = kode_alternatif($a['nama'], $a['alternatif_id']);
    }
    unset($a);

    $penilaian = ambil_penilaian($pdo);

    /* ---------- Validasi bobot ---------- */
    $total_bobot = 0.0;
    foreach ($kriteria as $k) $total_bobot += $k['bobot'];
    $bobot_valid = count($kriteria) > 0 && abs($total_bobot - 1.0) < SAW_TOLERANSI_BOBOT;

    /* ---------- Kelengkapan nilai ---------- */
    $belum_lengkap = [];   // alternatif_id => [nama kriteria yang kosong]
    foreach ($alternatif as $a) {
        foreach ($kriteria as $k) {
            if (!isset($penilaian[$a['alternatif_id']][$k['kriteria_id']])) {
                $belum_lengkap[$a['alternatif_id']][] = $k['nama'];
            }
        }
    }
    $nilai_lengkap = empty($belum_lengkap);

    /* ---------- 1. Matriks keputusan X + Max/Min ---------- */
    $X = [];
    foreach ($alternatif as $a) {
        foreach ($kriteria as $k) {
            $X[$a['alternatif_id']][$k['kriteria_id']] =
                $penilaian[$a['alternatif_id']][$k['kriteria_id']] ?? 0.0;
        }
    }

    $max = $min = [];
    foreach ($kriteria as $k) {
        $kol = array_map(fn($a) => $X[$a['alternatif_id']][$k['kriteria_id']], $alternatif);
        $max[$k['kriteria_id']] = $kol ? max($kol) : 0.0;
        $min[$k['kriteria_id']] = $kol ? min($kol) : 0.0;
    }

    /* ---------- 2. Normalisasi R ---------- */
    $R = [];
    foreach ($alternatif as $a) {
        foreach ($kriteria as $k) {
            $kid = $k['kriteria_id'];
            $x   = $X[$a['alternatif_id']][$kid];
            if ($k['tipe'] === 'cost') {
                $r = $x > 0 ? $min[$kid] / $x : 0.0;          // r = min(x) / x
            } else {
                $r = $max[$kid] > 0 ? $x / $max[$kid] : 0.0;  // r = x / max(x)
            }
            $R[$a['alternatif_id']][$kid] = $r;
        }
    }

    /* ---------- 3. Preferensi Vi = Σ wj × rij ---------- */
    $terbobot = [];
    $V = [];
    foreach ($alternatif as $a) {
        $aid = $a['alternatif_id'];
        $V[$aid] = 0.0;
        foreach ($kriteria as $k) {
            $wr = $k['bobot'] * $R[$aid][$k['kriteria_id']];
            $terbobot[$aid][$k['kriteria_id']] = $wr;
            $V[$aid] += $wr;
        }
    }

    /* ---------- 4. Peringkat ---------- */
    $hasil = [];
    foreach ($alternatif as $a) {
        $hasil[] = [
            'alternatif_id' => (int)$a['alternatif_id'],
            'kode'          => $a['kode'],
            'nama'          => $a['nama'],
            'user_id'       => $a['user_id'] !== null ? (int)$a['user_id'] : null,
            'pemilik'       => $a['pemilik'],
            'jumlah_telur'  => $a['jumlah_telur'] !== null ? (int)$a['jumlah_telur'] : null,
            'nilai'         => $V[$a['alternatif_id']],
        ];
    }
    usort($hasil, function ($p, $q) {
        if ($p['nilai'] == $q['nilai']) return $p['alternatif_id'] <=> $q['alternatif_id'];
        return $q['nilai'] <=> $p['nilai'];
    });
    foreach ($hasil as $i => &$h) {
        $h['peringkat'] = $i + 1;
    }
    unset($h);

    return [
        'kriteria'      => $kriteria,
        'kode_kriteria' => kode_kriteria($kriteria),
        'alternatif'    => $alternatif,
        'total_bobot'   => $total_bobot,
        'bobot_valid'   => $bobot_valid,
        'nilai_lengkap' => $nilai_lengkap,
        'belum_lengkap' => $belum_lengkap,
        'ada_data'      => count($alternatif) > 0,
        'siap'          => $bobot_valid && $nilai_lengkap && count($alternatif) > 0,
        'X'             => $X,
        'max'           => $max,
        'min'           => $min,
        'R'             => $R,
        'terbobot'      => $terbobot,
        'V'             => $V,
        'hasil'         => $hasil,
    ];
}

/** Pesan alasan perhitungan belum bisa dipakai (null bila siap). */
function pesan_saw_belum_siap(array $saw) {
    if (!$saw['bobot_valid']) {
        return 'Total bobot kriteria wajib = 1 (saat ini: ' . format_angka($saw['total_bobot'], 4) . ').';
    }
    if (!$saw['ada_data']) {
        return 'Data induk ikan belum tersedia.';
    }
    if (!$saw['nilai_lengkap']) {
        return 'Masih ada ' . count($saw['belum_lengkap']) . ' induk ikan dengan nilai kriteria belum lengkap.';
    }
    return null;
}

/** Peringkat dengan nilai sama → rata-rata peringkat. $nilai: [id => angka], urut menurun. */
function peringkat_rata_rata(array $nilai) {
    arsort($nilai);
    $ids  = array_keys($nilai);
    $vals = array_values($nilai);
    $rank = [];
    $n = count($vals);
    for ($i = 0; $i < $n; ) {
        $j = $i;
        while ($j + 1 < $n && $vals[$j + 1] == $vals[$i]) $j++;
        $rata = (($i + 1) + ($j + 1)) / 2;
        for ($k = $i; $k <= $j; $k++) $rank[$ids[$k]] = $rata;
        $i = $j + 1;
    }
    return $rank;
}

/**
 * Uji korelasi Spearman antara peringkat SAW dan peringkat aktual
 * (jumlah telur terbesar → terkecil). Induk tanpa data jumlah telur
 * tidak diikutkan; peringkat SAW diurutkan ulang di antara induk yang diuji.
 */
function hitung_spearman(array $saw) {
    $uji = array_values(array_filter($saw['hasil'], fn($h) => $h['jumlah_telur'] !== null));
    $tanpa_telur = count($saw['hasil']) - count($uji);

    $nilai_saw = $telur = [];
    foreach ($uji as $h) {
        $nilai_saw[$h['alternatif_id']] = $h['nilai'];
        $telur[$h['alternatif_id']]     = $h['jumlah_telur'];
    }
    $rank_saw    = peringkat_rata_rata($nilai_saw);
    $rank_aktual = peringkat_rata_rata($telur);

    $baris = [];
    $sum_d2 = 0.0;
    foreach ($uji as $h) {
        $aid = $h['alternatif_id'];
        $d   = $rank_saw[$aid] - $rank_aktual[$aid];
        $d2  = $d * $d;
        $sum_d2 += $d2;
        $baris[] = [
            'alternatif_id' => $aid,
            'kode'          => $h['kode'],
            'nama'          => $h['nama'],
            'nilai'         => $h['nilai'],
            'jumlah_telur'  => $h['jumlah_telur'],
            'rank_saw'      => $rank_saw[$aid],
            'rank_aktual'   => $rank_aktual[$aid],
            'd'             => $d,
            'd2'            => $d2,
        ];
    }

    $n  = count($baris);
    $rs = $n > 1 ? 1 - (6 * $sum_d2) / ($n * ($n * $n - 1)) : null;

    return [
        'baris'        => $baris,
        'n'            => $n,
        'sum_d2'       => $sum_d2,
        'rs'           => $rs,
        'interpretasi' => $rs !== null ? interpretasi_spearman($rs) : '-',
        'tanpa_telur'  => $tanpa_telur,
    ];
}

/** Ringkasan hasil untuk disimpan ke laporan.data (JSON). */
function data_laporan_json(array $saw, array $hasil) {
    return json_encode([
        'metode'          => 'SAW',
        'total_alternatif'=> count($saw['hasil']),
        'kriteria'        => array_map(fn($k) => [
            'kode'  => $saw['kode_kriteria'][$k['kriteria_id']],
            'nama'  => $k['nama'],
            'tipe'  => $k['tipe'],
            'bobot' => $k['bobot'],
        ], $saw['kriteria']),
        'hasil'           => array_map(fn($h) => [
            'peringkat'     => $h['peringkat'],
            'alternatif_id' => $h['alternatif_id'],
            'kode'          => $h['kode'],
            'nama'          => $h['nama'],
            'nilai'         => round($h['nilai'], 6),
        ], array_values($hasil)),
    ], JSON_UNESCAPED_UNICODE);
}
