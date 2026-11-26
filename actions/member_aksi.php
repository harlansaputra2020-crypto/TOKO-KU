<?php
// ======================================================
// actions/member_aksi.php
// Proses: jadikan member, simpan/ubah kartu RFID, cabut member.
// ======================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/member_helper.php';

wajibRole(['admin', 'kasir']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/tokoku/index.php?page=member');
}

$idUmum = siapkan_member($pdo);
$aksi   = $_POST['aksi'] ?? '';
$id     = (int) ($_POST['id_pelanggan'] ?? 0);
$uid    = strtoupper(trim((string) ($_POST['rfid_uid'] ?? '')));
$uidDb  = $uid === '' ? null : $uid;

try {
    if ($id <= 0 || $id === $idUmum) {
        throw new Exception('Pelanggan tidak valid.');
    }

    $stmt = $pdo->prepare("SELECT * FROM tbl_pelanggan WHERE id_pelanggan = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p) {
        throw new Exception('Data pelanggan tidak ditemukan.');
    }

    if ($aksi === 'jadikan') {
        $no = 'MBR' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
        $pdo->prepare("
            UPDATE tbl_pelanggan
            SET is_member = 1, no_member = ?, tgl_member = IFNULL(tgl_member, CURDATE()), rfid_uid = ?
            WHERE id_pelanggan = ?
        ")->execute([$no, $uidDb, $id]);
        log_activity($pdo, 'Pelanggan dijadikan member: ' . $p['nama_pelanggan'] . ' (' . $no . ')');
        set_flash('success', $p['nama_pelanggan'] . ' sekarang menjadi member (' . $no . ').');

    } elseif ($aksi === 'rfid') {
        $pdo->prepare("UPDATE tbl_pelanggan SET rfid_uid = ? WHERE id_pelanggan = ? AND is_member = 1")
            ->execute([$uidDb, $id]);
        log_activity($pdo, 'Kartu RFID member diperbarui: ' . $p['nama_pelanggan']);
        set_flash('success', $uidDb ? 'Kartu RFID tersimpan untuk ' . $p['nama_pelanggan'] . '.' : 'Kartu RFID dilepas dari ' . $p['nama_pelanggan'] . '.');

    } elseif ($aksi === 'cabut') {
        $pdo->prepare("UPDATE tbl_pelanggan SET is_member = 0, rfid_uid = NULL WHERE id_pelanggan = ?")
            ->execute([$id]);
        log_activity($pdo, 'Status member dicabut: ' . $p['nama_pelanggan']);
        set_flash('success', 'Status member ' . $p['nama_pelanggan'] . ' dicabut.');

    } else {
        throw new Exception('Aksi tidak dikenali.');
    }

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        set_flash('danger', 'UID kartu itu sudah dipakai member lain.');
    } else {
        error_log('member_aksi: ' . $e->getMessage());
        set_flash('danger', 'Kesalahan database: ' . $e->getMessage());
    }
} catch (Exception $e) {
    set_flash('danger', $e->getMessage());
}

redirect('/tokoku/index.php?page=member');