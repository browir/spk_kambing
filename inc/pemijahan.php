<?php
/**
 * Fitur Folder Pemijahan: arsip pemilihan induk ikan gabus per periode.
 * ------------------------------------------------------------------
 * - Folder dibuat dengan nama, tahun periode, tanggal pelaksanaan, keterangan.
 * - Hasil SAW disimpan ke folder sebagai SNAPSHOT (nilai disalin, bukan referensi).
 * - Folder lama dapat disalin ke periode tahun berikutnya ("Gunakan untuk periode baru")
 *   dan, khusus admin, dimuat kembali ke Data Induk aktif.
 *
 * Hak akses: admin mengelola semua folder; pembudidaya hanya folder miliknya.
 * Isi snapshot mengikuti pemilik folder: folder admin berisi seluruh induk,
 * folder pembudidaya hanya induk miliknya (peringkat tetap peringkat keseluruhan).
 *
 * Fungsi hitung_saw() di inc/saw.php TIDAK diubah; file ini hanya memakai hasilnya.
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/saw.php';

/** Periode paling jauh: akhir tahun ke-5 dari tahun berjalan. */
const PEMIJAHAN_TAHUN_KE_DEPAN = 5;

/** Jenis periode folder pemijahan. */
const PEMIJAHAN_JENIS_PERIODE = [
    'mingguan' => 'Mingguan',
    'bulanan'  => 'Bulanan',
    'tahunan'  => 'Tahunan',
    'rentang'  => 'Rentang Tanggal',
];

const PEMIJAHAN_NAMA_BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function pemijahan_is_admin() {
    return ($_SESSION['user']['role'] ?? '') === 'admin';
}

/** Tanggal terakhir yang boleh dipakai periode (31 Desember tahun ke-5). */
function batas_akhir_periode() {
    return ((int)date('Y') + PEMIJAHAN_TAHUN_KE_DEPAN) . '-12-31';
}

/** Daftar tahun pada dropdown periode: tahun berjalan s.d. +5 tahun (+ tahun tersimpan). */
function daftar_tahun_periode($tahun_tetap = null) {
    $sekarang = (int)date('Y');
    $list = range($sekarang, $sekarang + PEMIJAHAN_TAHUN_KE_DEPAN);
    if ($tahun_tetap !== null && !in_array((int)$tahun_tetap, $list, true)) {
        $list[] = (int)$tahun_tetap;
        sort($list);
    }
    return $list;
}

/** Jumlah minggu ISO dalam satu tahun (52 atau 53). */
function jumlah_minggu_iso($tahun) {
    return (int)(new DateTime("{$tahun}-12-28"))->format('W');
}

/** true bila $s tanggal valid berformat Y-m-d. */
function tanggal_valid($s) {
    $d = DateTime::createFromFormat('!Y-m-d', (string)$s);
    return $d && $d->format('Y-m-d') === $s;
}

/**
 * Hitung rentang periode dari isian form.
 *  - tahunan : tahun                → 1 Jan s.d. 31 Des
 *  - bulanan : bulan + tahun        → tanggal 1 s.d. akhir bulan
 *  - mingguan: minggu ke-n + tahun  → Senin s.d. Minggu (minggu ISO)
 *  - rentang : tanggal mulai & selesai diisi sendiri
 * Mengembalikan ['mulai','selesai','tahun','error'].
 */
function hitung_rentang_periode($jenis, array $in) {
    $hasil = ['mulai' => null, 'selesai' => null, 'tahun' => null, 'error' => null];
    $tahun = trim((string)($in['tahun'] ?? ''));

    if ($jenis === 'rentang') {
        $m = trim((string)($in['tanggal_mulai'] ?? ''));
        $s = trim((string)($in['tanggal_selesai'] ?? ''));
        if (!tanggal_valid($m) || !tanggal_valid($s)) {
            $hasil['error'] = 'Tanggal mulai dan tanggal selesai periode wajib diisi dengan benar.';
        } elseif ($m > $s) {
            $hasil['error'] = 'Tanggal selesai periode tidak boleh sebelum tanggal mulai.';
        } else {
            $hasil = ['mulai' => $m, 'selesai' => $s, 'tahun' => (int)substr($m, 0, 4), 'error' => null];
        }
        return $hasil;
    }

    if (!ctype_digit($tahun) || (int)$tahun < 1901 || (int)$tahun > 2155) {
        $hasil['error'] = 'Pilih tahun periode.';
        return $hasil;
    }
    $y = (int)$tahun;

    if ($jenis === 'tahunan') {
        return ['mulai' => "$y-01-01", 'selesai' => "$y-12-31", 'tahun' => $y, 'error' => null];
    }
    if ($jenis === 'bulanan') {
        $b = trim((string)($in['bulan'] ?? ''));
        if (!ctype_digit($b) || (int)$b < 1 || (int)$b > 12) {
            $hasil['error'] = 'Pilih bulan periode.';
            return $hasil;
        }
        $awal = sprintf('%04d-%02d-01', $y, (int)$b);
        return ['mulai' => $awal, 'selesai' => date('Y-m-t', strtotime($awal)), 'tahun' => $y, 'error' => null];
    }
    if ($jenis === 'mingguan') {
        $w = trim((string)($in['minggu'] ?? ''));
        if (!ctype_digit($w) || (int)$w < 1 || (int)$w > jumlah_minggu_iso($y)) {
            $hasil['error'] = "Pilih minggu ke-1 s.d. " . jumlah_minggu_iso($y) . " untuk tahun {$y}.";
            return $hasil;
        }
        $d = (new DateTime())->setISODate($y, (int)$w, 1);
        $mulai = $d->format('Y-m-d');
        $d->modify('+6 days');
        return ['mulai' => $mulai, 'selesai' => $d->format('Y-m-d'), 'tahun' => $y, 'error' => null];
    }

    $hasil['error'] = 'Pilih jenis periode.';
    return $hasil;
}

/** Label singkat periode: "Tahun 2027", "Maret 2027", "Minggu ke-3 Tahun 2027", atau rentang tanggal. */
function label_periode(array $p) {
    $mulai = $p['tanggal_mulai'];
    switch ($p['jenis_periode']) {
        case 'tahunan':
            return 'Tahun ' . (int)$p['tahun'];
        case 'bulanan':
            return PEMIJAHAN_NAMA_BULAN[(int)substr($mulai, 5, 2)] . ' ' . substr($mulai, 0, 4);
        case 'mingguan':
            return 'Minggu ke-' . (int)(new DateTime($mulai))->format('W') . ' Tahun ' . (int)$p['tahun'];
        default:
            return rentang_periode_teks($p);
    }
}

/** "11 Januari 2027 – 17 Januari 2027" */
function rentang_periode_teks(array $p) {
    return tanggal_indo($p['tanggal_mulai']) . ' – ' . tanggal_indo($p['tanggal_selesai']);
}

/** [label, kelas badge] untuk status folder. */
function status_pemijahan($status) {
    return $status === 'selesai'
        ? ['Selesai', 'bg-success']
        : ['Rencana', 'bg-secondary'];
}

/**
 * Ambil satu folder beserta pemilik dan folder asalnya.
 * Mengembalikan null bila tidak ada ATAU bukan milik pembudidaya yang login.
 */
function ambil_pemijahan(PDO $pdo, $id) {
    $st = $pdo->prepare("
        SELECT p.*, u.username, u.role AS role_pemilik,
               s.nama_folder AS nama_sumber, s.jenis_periode AS jenis_sumber,
               s.tanggal_mulai AS mulai_sumber, s.tanggal_selesai AS selesai_sumber, s.tahun AS tahun_sumber
        FROM pemijahan p
        JOIN users u ON u.user_id = p.id_user
        LEFT JOIN pemijahan s ON s.id_pemijahan = p.id_sumber
        WHERE p.id_pemijahan = ?
    ");
    $st->execute([(int)$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    if (!pemijahan_is_admin() && (int)$row['id_user'] !== current_user_id()) return null;
    return $row;
}

/** Folder asal sebuah folder salinan, dalam bentuk yang bisa dipakai label_periode(). */
function periode_sumber(array $folder) {
    if (!$folder['id_sumber'] || $folder['nama_sumber'] === null) return null;
    return [
        'nama_folder'     => $folder['nama_sumber'],
        'jenis_periode'   => $folder['jenis_sumber'],
        'tanggal_mulai'   => $folder['mulai_sumber'],
        'tanggal_selesai' => $folder['selesai_sumber'],
        'tahun'           => $folder['tahun_sumber'],
    ];
}

/** Folder yang boleh dipakai pengguna login sebagai tujuan simpan (admin: semua). */
function daftar_folder_tujuan(PDO $pdo) {
    $sql = "SELECT p.id_pemijahan, p.nama_folder, p.jenis_periode, p.tanggal_mulai, p.tanggal_selesai,
                   p.tahun, p.status, u.username
            FROM pemijahan p JOIN users u ON u.user_id = p.id_user";
    $params = [];
    if (!pemijahan_is_admin()) {
        $sql .= " WHERE p.id_user = ?";
        $params[] = current_user_id();
    }
    $sql .= " ORDER BY p.tanggal_mulai DESC, p.id_pemijahan DESC";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Validasi isian form folder.
 * $opsi:
 *   id_kecuali   : id folder yang sedang diubah (cek nama ganda)
 *   periode_lama : ['jenis_periode','tanggal_mulai','tanggal_selesai'] folder yang diubah;
 *                  bila periode tidak diganti, aturan "periode akan datang" tidak dicek
 *   setelah      : tanggal selesai folder asal (salin): periode baru harus dimulai sesudahnya
 * Mengembalikan ['data' => [...], 'errors' => [...]].
 */
function validasi_form_pemijahan(PDO $pdo, array $input, $id_user, array $opsi = []) {
    $errors = [];
    $nama  = trim((string)($input['nama_folder'] ?? ''));
    $jenis = (string)($input['jenis_periode'] ?? '');
    $tgl   = trim((string)($input['tanggal_pelaksanaan'] ?? ''));
    $ket   = trim((string)($input['keterangan'] ?? ''));

    if ($nama === '') {
        $errors[] = 'Nama folder wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $errors[] = 'Nama folder maksimal 100 karakter.';
    }

    $r = ['mulai' => null, 'selesai' => null, 'tahun' => null, 'error' => null];
    if (!isset(PEMIJAHAN_JENIS_PERIODE[$jenis])) {
        $errors[] = 'Pilih jenis periode.';
    } else {
        $r = hitung_rentang_periode($jenis, $input);
        if ($r['error']) $errors[] = $r['error'];
    }

    if (!$r['error'] && $r['mulai'] !== null) {
        $lama = $opsi['periode_lama'] ?? null;
        $tidak_diganti = $lama
            && $lama['jenis_periode'] === $jenis
            && $lama['tanggal_mulai'] === $r['mulai']
            && $lama['tanggal_selesai'] === $r['selesai'];

        if (!$tidak_diganti) {
            if ($r['selesai'] < date('Y-m-d')) {
                $errors[] = 'Periode yang dipilih sudah berakhir. Pilih periode yang sedang berjalan atau yang akan datang.';
            } elseif ($r['selesai'] > batas_akhir_periode()) {
                $errors[] = 'Periode paling jauh berakhir pada ' . tanggal_indo(batas_akhir_periode()) . '.';
            }
        }
        if (!empty($opsi['setelah']) && $r['mulai'] <= $opsi['setelah']) {
            $errors[] = 'Periode baru harus dimulai setelah periode folder asal berakhir ('
                      . tanggal_indo($opsi['setelah']) . ').';
        }
    }

    if (!tanggal_valid($tgl)) {
        $errors[] = 'Tanggal pelaksanaan wajib diisi dengan format tanggal yang benar.';
    } elseif ($r['mulai'] !== null && ($tgl < $r['mulai'] || $tgl > $r['selesai'])) {
        $errors[] = 'Tanggal pelaksanaan harus berada di dalam periode ('
                  . tanggal_indo($r['mulai']) . ' – ' . tanggal_indo($r['selesai']) . ').';
    }

    if (mb_strlen($ket) > 1000) {
        $errors[] = 'Keterangan maksimal 1000 karakter.';
    }

    if (!$errors) {
        $cek = $pdo->prepare("SELECT COUNT(*) FROM pemijahan
                              WHERE nama_folder = ? AND tanggal_mulai = ? AND tanggal_selesai = ?
                                AND id_user = ? AND id_pemijahan != ?");
        $cek->execute([$nama, $r['mulai'], $r['selesai'], (int)$id_user, (int)($opsi['id_kecuali'] ?? 0)]);
        if ($cek->fetchColumn() > 0) {
            $errors[] = "Folder \"{$nama}\" pada periode yang sama sudah ada.";
        }
    }

    return [
        'data'   => [
            'nama_folder'         => $nama,
            'jenis_periode'       => $jenis,
            'tanggal_mulai'       => $r['mulai'],
            'tanggal_selesai'     => $r['selesai'],
            'tahun'               => $r['tahun'],
            'tanggal_pelaksanaan' => $tgl,
            'keterangan'          => $ket,
        ],
        'errors' => $errors,
    ];
}

/**
 * Simpan hasil SAW saat ini ke folder sebagai snapshot.
 * Snapshot lama di folder tsb diganti; status folder menjadi "selesai".
 * Mengembalikan ['ok' => bool, 'pesan' => string].
 */
function simpan_snapshot_saw(PDO $pdo, array $saw, array $folder) {
    if (!$saw['siap']) {
        return ['ok' => false, 'pesan' => 'Hasil belum bisa disimpan: ' . pesan_saw_belum_siap($saw)];
    }

    // Isi snapshot mengikuti pemilik folder.
    $baris = $folder['role_pemilik'] === 'admin'
        ? $saw['hasil']
        : array_values(array_filter($saw['hasil'], fn($h) => $h['user_id'] === (int)$folder['id_user']));
    if (!$baris) {
        return ['ok' => false, 'pesan' => 'Tidak ada data induk milik pemilik folder untuk disimpan.'];
    }

    $fid = (int)$folder['id_pemijahan'];
    $pdo->beginTransaction();
    try {
        // pemijahan_nilai ikut terhapus (ON DELETE CASCADE)
        $pdo->prepare("DELETE FROM pemijahan_detail WHERE id_pemijahan = ?")->execute([$fid]);

        $insDetail = $pdo->prepare("
            INSERT INTO pemijahan_detail
                (id_pemijahan, alternatif_id, kode, nama_alternatif, pemilik, nilai_preferensi, peringkat)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $insNilai = $pdo->prepare("
            INSERT INTO pemijahan_nilai
                (id_detail, kriteria_id, kode_kriteria, nama_kriteria, tipe, bobot, nilai, nilai_normalisasi)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($baris as $h) {
            $aid = $h['alternatif_id'];
            $insDetail->execute([$fid, $aid, $h['kode'], $h['nama'], $h['pemilik'], $h['nilai'], $h['peringkat']]);
            $did = (int)$pdo->lastInsertId();
            foreach ($saw['kriteria'] as $k) {
                $kid = (int)$k['kriteria_id'];
                $insNilai->execute([
                    $did, $kid, $saw['kode_kriteria'][$kid], $k['nama'], $k['tipe'], $k['bobot'],
                    $saw['X'][$aid][$kid], $saw['R'][$aid][$kid],
                ]);
            }
        }

        $pdo->prepare("UPDATE pemijahan SET status = 'selesai' WHERE id_pemijahan = ?")->execute([$fid]);
        $pdo->commit();
    } catch (PDOException $ex) {
        $pdo->rollBack();
        error_log('Simpan snapshot pemijahan gagal: ' . $ex->getMessage());
        return ['ok' => false, 'pesan' => 'Gagal menyimpan hasil ke folder pemijahan.'];
    }

    return ['ok' => true, 'pesan' => count($baris) . " induk berhasil disimpan ke folder \"{$folder['nama_folder']}\" (" . label_periode($folder) . ")."];
}

/**
 * Proses POST "simpan_folder" dari halaman Perhitungan SAW / Laporan.
 * Dipanggil sebelum output HTML; selalu redirect.
 */
function proses_simpan_ke_folder(PDO $pdo, array $saw, $kembali) {
    $folder = ambil_pemijahan($pdo, (int)($_POST['id_pemijahan'] ?? 0));
    if (!$folder) {
        set_flash('danger', 'Pilih folder pemijahan tujuan yang valid.');
        redirect($kembali);
    }
    $hasil = simpan_snapshot_saw($pdo, $saw, $folder);
    set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
    redirect($hasil['ok'] ? 'pemijahan_detail.php?id=' . (int)$folder['id_pemijahan'] : $kembali);
}

/** Jumlah induk (baris detail) dalam folder. */
function jumlah_detail_pemijahan(PDO $pdo, $id) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM pemijahan_detail WHERE id_pemijahan = ?");
    $st->execute([(int)$id]);
    return (int)$st->fetchColumn();
}

/**
 * "Gunakan untuk periode baru": buat folder baru berstatus rencana pada
 * periode yang dipilih, lalu salin data induk + nilai kriteria (tanpa hasil/peringkat).
 * Pemilik folder baru = pemilik folder asal.
 * Mengembalikan id folder baru.
 */
function salin_folder_pemijahan(PDO $pdo, array $sumber, array $data) {
    $pdo->beginTransaction();
    try {
        $pdo->prepare("
            INSERT INTO pemijahan (nama_folder, jenis_periode, tanggal_mulai, tanggal_selesai, tahun,
                                   tanggal_pelaksanaan, keterangan, status, id_sumber, id_user)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'rencana', ?, ?)
        ")->execute([
            $data['nama_folder'], $data['jenis_periode'], $data['tanggal_mulai'], $data['tanggal_selesai'],
            (int)$data['tahun'], $data['tanggal_pelaksanaan'],
            $data['keterangan'] !== '' ? $data['keterangan'] : null,
            (int)$sumber['id_pemijahan'], (int)$sumber['id_user'],
        ]);
        $baru = (int)$pdo->lastInsertId();

        $st = $pdo->prepare("SELECT * FROM pemijahan_detail WHERE id_pemijahan = ? ORDER BY id_detail");
        $st->execute([(int)$sumber['id_pemijahan']]);
        $details = $st->fetchAll(PDO::FETCH_ASSOC);

        $insDetail = $pdo->prepare("
            INSERT INTO pemijahan_detail (id_pemijahan, alternatif_id, kode, nama_alternatif, pemilik)
            VALUES (?, ?, ?, ?, ?)
        ");
        $salinNilai = $pdo->prepare("
            INSERT INTO pemijahan_nilai (id_detail, kriteria_id, kode_kriteria, nama_kriteria, tipe, bobot, nilai)
            SELECT ?, kriteria_id, kode_kriteria, nama_kriteria, tipe, bobot, nilai
            FROM pemijahan_nilai WHERE id_detail = ?
        ");
        foreach ($details as $d) {
            $insDetail->execute([$baru, $d['alternatif_id'], $d['kode'], $d['nama_alternatif'], $d['pemilik']]);
            $salinNilai->execute([(int)$pdo->lastInsertId(), (int)$d['id_detail']]);
        }

        $pdo->commit();
        return $baru;
    } catch (PDOException $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/**
 * Khusus admin: muat nilai kriteria folder ke Data Induk aktif (tabel penilaian).
 * Nilai penilaian induk yang masih ada DITIMPA. Induk/kriteria yang sudah
 * dihapus dilewati. Mengembalikan ['dimuat' => n, 'dilewati' => n].
 */
function muat_folder_ke_data_induk(PDO $pdo, array $folder, $user_id) {
    $st = $pdo->prepare("
        SELECT d.id_detail, d.alternatif_id, a.alternatif_id AS masih_ada
        FROM pemijahan_detail d
        LEFT JOIN alternatif a ON a.alternatif_id = d.alternatif_id
        WHERE d.id_pemijahan = ?
    ");
    $st->execute([(int)$folder['id_pemijahan']]);
    $details = $st->fetchAll(PDO::FETCH_ASSOC);

    $ambilNilai = $pdo->prepare("
        SELECT n.kriteria_id, n.nilai
        FROM pemijahan_nilai n
        JOIN kriteria k ON k.kriteria_id = n.kriteria_id
        WHERE n.id_detail = ?
    ");
    $up = $pdo->prepare("
        INSERT INTO penilaian (alternatif_id, kriteria_id, nilai, user_id)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE nilai = VALUES(nilai), user_id = VALUES(user_id)
    ");

    $dimuat = $dilewati = 0;
    $pdo->beginTransaction();
    try {
        foreach ($details as $d) {
            if ($d['masih_ada'] === null) { $dilewati++; continue; }
            $ambilNilai->execute([(int)$d['id_detail']]);
            foreach ($ambilNilai->fetchAll(PDO::FETCH_ASSOC) as $n) {
                $up->execute([(int)$d['alternatif_id'], (int)$n['kriteria_id'], (float)$n['nilai'], (int)$user_id]);
            }
            $dimuat++;
        }
        $pdo->commit();
    } catch (PDOException $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return ['dimuat' => $dimuat, 'dilewati' => $dilewati];
}
