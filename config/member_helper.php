<?php
// ======================================================
// config/member_helper.php
// Menyiapkan kolom member di tbl_pelanggan (otomatis, aman dijalankan berulang)
// dan memastikan baris "Pelanggan Umum" tersedia.
// ======================================================

const NAMA_PELANGGAN_UMUM = 'Pelanggan Umum';

/**
 * Mengembalikan id_pelanggan untuk "Pelanggan Umum".
 */
function siapkan_member(PDO $pdo): int
{
    static $idUmum = null;
    if ($idUmum !== null) {
        return $idUmum;
    }

    $kolom = [
        'no_member'  => "ALTER TABLE tbl_pelanggan ADD COLUMN no_member VARCHAR(20) NULL",
        'rfid_uid'   => "ALTER TABLE tbl_pelanggan ADD COLUMN rfid_uid VARCHAR(50) NULL",
        'is_member'  => "ALTER TABLE tbl_pelanggan ADD COLUMN is_member TINYINT(1) NOT NULL DEFAULT 0",
        'tgl_member' => "ALTER TABLE tbl_pelanggan ADD COLUMN tgl_member DATE NULL",
    ];

    foreach ($kolom as $nama => $sql) {
        $ada = $pdo->query("SHOW COLUMNS FROM tbl_pelanggan LIKE '$nama'")->fetch();
        if (!$ada) {
            $pdo->exec($sql);
            if ($nama === 'no_member') {
                $pdo->exec("ALTER TABLE tbl_pelanggan ADD UNIQUE KEY uq_no_member (no_member)");
            }
            if ($nama === 'rfid_uid') {
                $pdo->exec("ALTER TABLE tbl_pelanggan ADD UNIQUE KEY uq_rfid_uid (rfid_uid)");
            }
        }
    }

    $stmt = $pdo->prepare("SELECT id_pelanggan FROM tbl_pelanggan WHERE nama_pelanggan = ? LIMIT 1");
    $stmt->execute([NAMA_PELANGGAN_UMUM]);
    $id = $stmt->fetchColumn();

    if (!$id) {
        // Isi kolom sesuai struktur tabel Anda (nama kolom tidak ditebak)
        $kolomTabel = $pdo->query("SHOW COLUMNS FROM tbl_pelanggan")->fetchAll(PDO::FETCH_ASSOC);
        $lewati = ['id_pelanggan', 'no_member', 'rfid_uid', 'is_member', 'tgl_member'];
        $namaKolom = [];
        $nilai = [];

        foreach ($kolomTabel as $c) {
            $f = $c['Field'];
            $extra = strtolower((string) $c['Extra']);

            if (in_array($f, $lewati, true) || strpos($extra, 'auto_increment') !== false || strpos($extra, 'generated') !== false) {
                continue;
            }

            if ($f === 'nama_pelanggan') {
                $v = NAMA_PELANGGAN_UMUM;
            } elseif ($c['Null'] === 'NO' && $c['Default'] === null) {
                $t = strtolower($c['Type']);
                if (preg_match('/int|decimal|float|double|numeric/', $t)) {
                    $v = 0;
                } elseif (strpos($t, 'datetime') !== false || strpos($t, 'timestamp') !== false) {
                    $v = date('Y-m-d H:i:s');
                } elseif (strpos($t, 'date') !== false) {
                    $v = date('Y-m-d');
                } elseif (preg_match("/enum\\('([^']*)'/i", $c['Type'], $mm)) {
                    $v = $mm[1];
                } else {
                    $v = '-';
                }
            } else {
                continue;
            }

            $namaKolom[] = '`' . $f . '`';
            $nilai[] = $v;
        }

        $ins = $pdo->prepare(
            'INSERT INTO tbl_pelanggan (' . implode(', ', $namaKolom) . ') VALUES (' .
            implode(', ', array_fill(0, count($nilai), '?')) . ')'
        );
        $ins->execute($nilai);
        $id = $pdo->lastInsertId();
    }

    return $idUmum = (int) $id;
}

/**
 * Mengambil nomor telepon dari baris pelanggan, apa pun nama kolomnya.
 */
function telepon_pelanggan(array $p): string
{
    foreach (['no_hp', 'no_telp', 'no_telepon', 'telepon', 'telp', 'hp', 'no_wa', 'whatsapp'] as $k) {
        if (!empty($p[$k])) {
            return (string) $p[$k];
        }
    }
    return '-';
}