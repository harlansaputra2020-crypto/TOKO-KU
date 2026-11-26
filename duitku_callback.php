<?php
// ======================================================
// duitku_callback.php - Dipanggil oleh SERVER Duitku saat status pembayaran berubah.
// Alamat ini harus bisa dibuka dari internet. Tidak butuh login.
// Daftarkan juga callback URL ini di dashboard Duitku (menu Project).
// ======================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/duitku_helper.php';

header('Content-Type: text/plain; charset=utf-8');

$c      = duitku_config();
$kode   = (string) ($_POST['merchantCode'] ?? '');
$amount = (string) ($_POST['amount'] ?? '');
$order  = (string) ($_POST['merchantOrderId'] ?? '');
$result = (string) ($_POST['resultCode'] ?? '');
$sig    = strtolower((string) ($_POST['signature'] ?? ''));
$ref    = (string) ($_POST['reference'] ?? '');

if ($kode === '' || $amount === '' || $order === '' || $sig === '') {
    http_response_code(400);
    exit('Bad Request');
}

// Tanda tangan: MD5(merchantCode + amount + merchantOrderId + apiKey)
$hitung = md5($kode . $amount . $order . $c['api_key']);
if (!duitku_siap() || $kode !== $c['merchant_code'] || !hash_equals($hitung, $sig)) {
    error_log('Duitku callback: tanda tangan tidak cocok untuk ' . $order);
    http_response_code(400);
    exit('Bad Signature');
}

try {
    duitku_siapkan_tabel($pdo);

    $st = $pdo->prepare("SELECT * FROM tbl_pembayaran_duitku WHERE merchant_order_id = ?");
    $st->execute([$order]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        exit('Unknown Order');
    }
    if ((int) $amount !== (int) round((float) $row['nominal'])) {
        error_log('Duitku callback: nominal tidak cocok untuk ' . $order);
        http_response_code(400);
        exit('Amount Mismatch');
    }

    // Catat metode yang benar-benar dipakai pembeli (dikirim Duitku sebagai paymentCode)
    $kodeBayar = strtoupper((string) ($_POST['paymentCode'] ?? ''));
    if ($result === '00' && preg_match('/^[A-Z0-9]{1,10}$/', $kodeBayar) && $kodeBayar !== $row['metode']) {
        $pdo->prepare("UPDATE tbl_pembayaran_duitku SET metode = ?, metode_nama = ? WHERE merchant_order_id = ?")
            ->execute([$kodeBayar, duitku_nama_metode($kodeBayar, null), $order]);
    }

    $sebelum = $row['status'];
    $sesudah = duitku_terapkan($pdo, $order, $result === '00' ? '00' : '02', $ref !== '' ? $ref : null);

    if ($sebelum !== 'lunas' && $sesudah === 'lunas') {
        log_activity($pdo, 'Pembayaran Duitku lunas: ' . $order);
    }
    echo 'OK';
} catch (Throwable $e) {
    error_log('Duitku callback: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error';
}