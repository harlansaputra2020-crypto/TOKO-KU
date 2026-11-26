<?php
// ======================================================
// actions/kasir_tetapkan.php
// Menetapkan kasir untuk transaksi lama yang id_kasir-nya masih kosong (khusus admin).
// ======================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/laporan_helper.php';

wajibRole(['admin']);
siapkan_kolom_kasir($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/tokoku/index.php?page=laporan_kasir');
}

$tgl = static function ($v) {
    $v = trim((string) $v);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
};
$dari   = $tgl($_POST['dari'] ?? '');
$sampai = $tgl($_POST['sampai'] ?? '');
$tujuan = (int) ($_POST['kasir_tujuan'] ?? 0);

try {
    $cek = $pdo->prepare("SELECT nama FROM tbl_akun WHERE id_akun = ? AND role IN ('kasir', 'admin')");
    $cek->execute([$tujuan]);
    $namaKasir = $cek->fetchColumn();
    if (!$namaKasir) {
        throw new Exception('Kasir tujuan tidak valid.');
    }

    [$w, $p] = filter_laporan($dari, $sampai, 'none');   // id_kasir IS NULL + rentang tanggal
    $stmt = $pdo->prepare("UPDATE tbl_transaksi t SET t.id_kasir = ? WHERE " . implode(' AND ', $w));
    $stmt->execute(array_merge([$tujuan], $p));
    $jumlah = $stmt->rowCount();

    log_activity($pdo, "Menetapkan $jumlah transaksi lama ke kasir: $namaKasir");
    set_flash('success', "$jumlah transaksi berhasil ditetapkan ke $namaKasir.");

} catch (PDOException $e) {
    error_log($e->getMessage());
    set_flash('danger', 'Kesalahan database: ' . $e->getMessage());
} catch (Exception $e) {
    set_flash('danger', $e->getMessage());
}

redirect('/tokoku/index.php?page=laporan_kasir&' . http_build_query([
    'dari' => $dari, 'sampai' => $sampai, 'kasir' => $tujuan,
]));