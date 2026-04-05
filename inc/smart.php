<?php
/**
 * SMART Calculation Engine
 * ------------------------------------
 * File ini TIDAK BOLEH menghasilkan output apa pun.
 * Hanya menghitung dan mengembalikan data dalam bentuk array.
 */

if (!isset($pdo)) {
    return [
        'is_valid' => false,
        'error'    => 'PDO tidak tersedia'
    ];
}

if (!isset($_SESSION['user']['id'])) {
    return [
        'is_valid' => false,
        'error'    => 'User belum login'
    ];
}

$user_id = (int)$_SESSION['user']['id'];

/* =========================================================
   AMBIL KRITERIA
========================================================= */
$kriteria = $pdo->query("
    SELECT id, nama, bobot, tipe
    FROM kriteria
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   AMBIL KAMBING PER USER
========================================================= */
$stmt = $pdo->prepare("
    SELECT id, kode_kambing, nama
    FROM kambing
    WHERE user_id = ?
    ORDER BY id ASC
");
$stmt->execute([$user_id]);
$kambingList = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   MAP NILAI PENILAIAN
========================================================= */
$penMap = [];
foreach ($kambingList as $k) {
    foreach ($kriteria as $kr) {
        $penMap[$k['id']][$kr['id']] = 0;
    }
}

$ids = array_column($kambingList, 'id');
if (!empty($ids)) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("
        SELECT kambing_id, kriteria_id, nilai
        FROM penilaian
        WHERE kambing_id IN ($in)
    ");
    $stmt->execute($ids);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $penMap[$r['kambing_id']][$r['kriteria_id']] = (float)$r['nilai'];
    }
}

/* =========================================================
   VALIDASI TOTAL BOBOT
========================================================= */
$bobot_asli = [];
foreach ($kriteria as $k) {
    $bobot_asli[$k['id']] = (float)$k['bobot'];
}

$total_bobot = array_sum($bobot_asli);
$is_valid    = round($total_bobot, 2) === 1.00;

/* =========================================================
   NORMALISASI BOBOT (AMANKAN DIV 0)
========================================================= */
$bobot_normal = [];
if ($total_bobot > 0) {
    foreach ($bobot_asli as $id => $b) {
        $bobot_normal[$id] = $b / $total_bobot;
    }
}

/* =========================================================
   HITUNG MAX & MIN
========================================================= */
$max = $min = [];
foreach ($kriteria as $kr) {
    $vals = [];
    foreach ($kambingList as $k) {
        $vals[] = $penMap[$k['id']][$kr['id']] ?? 0;
    }
    $max[$kr['id']] = $vals ? max($vals) : 0;
    $min[$kr['id']] = $vals ? min($vals) : 0;
}

/* =========================================================
   MATRKS & HASIL
========================================================= */
$matriks_keputusan = [];
$matriks_utilitas  = [];
$hasil             = [];

foreach ($kambingList as $k) {
    $row_keputusan = [];
    $row_utilitas  = [];
    $skor = 0;

    foreach ($kriteria as $kr) {
        $kid = $kr['id'];
        $val = $penMap[$k['id']][$kid] ?? 0;

        $row_keputusan[$kr['nama']] = $val;

        $den = $max[$kid] - $min[$kid];
        if ($den == 0) {
            $norm = 0;
        } else {
            $norm = (strtolower($kr['tipe']) === 'cost')
                ? ($max[$kid] - $val) / $den
                : ($val - $min[$kid]) / $den;
        }

        $norm = max(0, min(1, $norm));
        $row_utilitas[$kr['nama']] = round($norm, 3);

        if ($is_valid) {
            $skor += $norm * ($bobot_normal[$kid] ?? 0);
        }
    }

    $matriks_keputusan[] = array_merge(
        ['Kambing' => $k['nama']],
        $row_keputusan
    );

    $matriks_utilitas[] = array_merge(
        ['Kambing' => $k['nama']],
        $row_utilitas
    );

    $hasil[] = [
        'id'   => $k['id'],
        'kode' => $k['kode_kambing'],
        'nama' => $k['nama'],
        'skor' => round($skor, 3)
    ];
}

/* =========================================================
   SORTING & RANKING
========================================================= */
usort($hasil, fn($a, $b) => $b['skor'] <=> $a['skor']);
foreach ($hasil as $i => &$r) {
    $r['peringkat'] = $i + 1;
}
unset($r);

/* =========================================================
   RETURN FINAL (TANPA OUTPUT)
========================================================= */
return [
    'is_valid'           => $is_valid,
    'total_bobot'        => $total_bobot,
    'kriteria'           => $kriteria,
    'bobot_normal'       => $bobot_normal,
    'matriks_keputusan'  => $matriks_keputusan,
    'matriks_utilitas'   => $matriks_utilitas,
    'hasil'              => $hasil
];
