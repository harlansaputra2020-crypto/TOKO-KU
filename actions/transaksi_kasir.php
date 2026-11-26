<?php
// ======================================================
// actions/transaksi_kasir.php
// Pembungkus actions/transaksi.php: mencatat kasir yang memproses transaksi,
// lalu menjalankan proses simpan transaksi yang lama tanpa diubah.
// ======================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/laporan_helper.php';

wajibRole(['admin', 'kasir']);
siapkan_kolom_kasir($pdo);

$idTerakhirSebelum = (int) $pdo->query("SELECT COALESCE(MAX(id_transaksi), 0) FROM tbl_transaksi")->fetchColumn();
$idKasirLogin = idLogin();

// Dijalankan setelah proses simpan selesai (termasuk saat redirect/exit)
register_shutdown_function(function () use ($pdo, $idTerakhirSebelum, $idKasirLogin) {
    try {
        $pdo->prepare("UPDATE tbl_transaksi SET id_kasir = ? WHERE id_transaksi > ? AND id_kasir IS NULL")
            ->execute([$idKasirLogin, $idTerakhirSebelum]);
    } catch (Throwable $e) {
        error_log('Catat kasir: ' . $e->getMessage());
    }
});

require __DIR__ . '/transaksi.php';