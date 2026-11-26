<?php
// ============================================================
// TOKOKITA - STRUK BELANJA THERMAL 58 MM
// ============================================================

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/duitku_helper.php';

wajibLogin();

// ============================================================
// FUNGSI
// ============================================================

function strukEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function strukRupiah($value): string
{
    return 'Rp ' . number_format((float)$value, 0, ',', '.');
}

// ============================================================
// ID TRANSAKSI
// ============================================================

$idTransaksi = (int)($_GET['id'] ?? 0);

if ($idTransaksi <= 0) {
    exit('ID transaksi tidak valid.');
}

// ============================================================
// DATA TRANSAKSI
// ============================================================

$stmt = $pdo->prepare("
    SELECT
        t.*,
        p.nama_pelanggan,
        p.kota
    FROM tbl_transaksi t
    LEFT JOIN tbl_pelanggan p
        ON t.id_pelanggan = p.id_pelanggan
    WHERE t.id_transaksi = ?
");

$stmt->execute([$idTransaksi]);
$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaksi) {
    exit('Transaksi tidak ditemukan.');
}

// Pelanggan hanya boleh melihat struk miliknya sendiri
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$strukPelanggan = strtolower(trim((string)($_SESSION['admin_role'] ?? ''))) === 'pelanggan';
if ($strukPelanggan && (int)$transaksi['id_pelanggan'] !== (int)($_SESSION['id_pelanggan'] ?? 0)) {
    exit('Akses ditolak.');
}

// ============================================================
// METODE PEMBAYARAN
// ============================================================

$metodeBayarLabel = 'Tunai';
if (($transaksi['metode_bayar'] ?? 'tunai') === 'qris') {
    $metodeBayarLabel = 'QRIS';
}
try {
    duitku_siapkan_tabel($pdo);
    $stmtBayar = $pdo->prepare("
        SELECT metode, metode_nama, status
        FROM tbl_pembayaran_duitku
        WHERE id_transaksi = ?
        ORDER BY (status = 'lunas') DESC, id DESC
        LIMIT 1
    ");
    $stmtBayar->execute([$idTransaksi]);
    $bayar = $stmtBayar->fetch(PDO::FETCH_ASSOC);
    if ($bayar) {
        $namaBayar = duitku_nama_metode((string)$bayar['metode'], $bayar['metode_nama'] ?? null);
        if ($bayar['status'] === 'lunas') {
            $metodeBayarLabel = $namaBayar;
        } elseif ($bayar['status'] === 'menunggu') {
            $metodeBayarLabel = $namaBayar . ' (belum lunas)';
        }
    }
} catch (Throwable $e) {
    error_log('Struk metode bayar: ' . $e->getMessage());
}

// ============================================================
// DETAIL TRANSAKSI
// TIDAK MENGGUNAKAN d.id_produk
// ============================================================

$stmtDetail = $pdo->prepare("
    SELECT *
    FROM tbl_detail_transaksi
    WHERE id_transaksi = ?
");

$stmtDetail->execute([$idTransaksi]);
$detail = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

// ============================================================
// NOMOR STRUK
// ============================================================

$nomorStruk = 'TRX-' . str_pad(
    $idTransaksi,
    5,
    '0',
    STR_PAD_LEFT
);

$namaToko = 'TOKOKITA';
$subToko = 'SISTEM INFORMASI PENJUALAN';

$totalItem = 0;

foreach ($detail as $item) {
    $totalItem += (int)($item['jumlah'] ?? $item['qty'] ?? 0);
}

$totalBelanja = (float)(
    $transaksi['total_belanja']
    ?? $transaksi['total']
    ?? 0
);

$tanggalTransaksi = $transaksi['tanggal'] ?? date('Y-m-d');

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Struk <?= strukEscape($nomorStruk) ?></title>

<style>

/* ============================================================
   RESET
============================================================ */

* {
    box-sizing: border-box;
}

html,
body {
    margin: 0;
    padding: 0;
}

body {
    font-family: "Courier New", monospace;
    color: #111;
    background: #e9edf2;
}

/* ============================================================
   TOMBOL
============================================================ */

.toolbar {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin: 20px auto;
}

.toolbar a,
.toolbar button {
    border: 0;
    border-radius: 7px;
    padding: 11px 15px;
    font-family: Arial, sans-serif;
    font-size: 13px;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
}

.btn-back {
    background: #64748b;
    color: #fff;
}

.btn-print {
    background: #2563eb;
    color: #fff;
}

/* ============================================================
   KERTAS STRUK
============================================================ */

.receipt {
    width: 58mm;
    max-width: 58mm;
    margin: 0 auto 30px;
    padding: 3mm;
    background: white;
    box-shadow: 0 3px 15px rgba(0, 0, 0, .08);
}

/* ============================================================
   HEADER
============================================================ */

.header {
    text-align: center;
    padding-bottom: 7px;
}

.logo {
    width: 34px;
    height: 34px;
    margin: 0 auto 6px;
    border: 1px solid #111;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: Arial, sans-serif;
    font-size: 20px;
    font-weight: 900;
}

.store-name {
    font-family: Arial, sans-serif;
    font-size: 18px;
    font-weight: 900;
    letter-spacing: 2px;
    margin: 0;
}

.store-description {
    font-size: 9px;
    margin-top: 4px;
}

.receipt-title {
    font-size: 10px;
    font-weight: bold;
    letter-spacing: 1px;
    margin-top: 10px;
}

/* ============================================================
   GARIS
============================================================ */

.dash {
    border-top: 1px dashed #111;
    margin: 7px 0;
}

/* ============================================================
   INFORMASI
============================================================ */

.info {
    font-size: 9px;
    line-height: 1.5;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 4px;
    margin: 3px 0;
}

.info-row span:last-child {
    text-align: right;
    overflow-wrap: anywhere;
}

/* ============================================================
   ITEM PRODUK
============================================================ */

.item {
    padding: 5px 0;
}

.item-name {
    font-size: 10px;
    font-weight: bold;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.item-detail {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 3px;
    margin-top: 4px;
    font-size: 9px;
}

.item-calculation {
    flex: 1;
    line-height: 1.4;
}

.item-subtotal {
    font-weight: bold;
    text-align: right;
    white-space: nowrap;
}

/* ============================================================
   TOTAL
============================================================ */

.total {
    font-size: 10px;
}

.total-row {
    display: flex;
    justify-content: space-between;
    gap: 4px;
    margin: 5px 0;
}

.total-title {
    font-weight: 900;
    font-size: 12px;
}

.total-amount {
    font-size: 13px;
    font-weight: 900;
    text-align: right;
    white-space: nowrap;
}

/* ============================================================
   FOOTER
============================================================ */

.footer {
    text-align: center;
    padding-top: 5px;
    font-size: 9px;
    line-height: 1.5;
}

.footer-title {
    font-size: 12px;
    font-weight: 900;
    margin-bottom: 5px;
}

.footer p {
    margin: 3px 0;
}

.footer-code {
    margin-top: 9px;
    font-weight: bold;
    font-size: 10px;
}

/* ============================================================
   PREVIEW
============================================================ */

@media screen and (max-width: 500px) {
    .receipt {
        margin-bottom: 10px;
    }
}

/* ============================================================
   PRINT THERMAL 58 MM
============================================================ */

@media print {

    html,
    body {
        width: 58mm !important;
        margin: 0 !important;
        padding: 0 !important;
        background: white !important;
    }

    body {
        overflow: visible !important;
    }

    .toolbar {
        display: none !important;
    }

    .receipt {
        width: 58mm !important;
        max-width: 58mm !important;
        margin: 0 !important;
        padding: 2mm 3mm !important;
        box-shadow: none !important;
        background: white !important;
    }

    .item,
    .info,
    .header,
    .total,
    .footer {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    @page {
        size: 58mm 297mm;
        margin: 0;
    }
}

</style>
</head>

<body>

<!-- ==========================================================
     TOOLBAR
========================================================== -->

<div class="toolbar">

    <a href="<?= $strukPelanggan ? 'index.php?page=riwayat_belanja' : 'index.php?page=transaksi' ?>" class="btn-back">
        ← Kembali
    </a>

    <button type="button" class="btn-print" onclick="window.print()">
        Cetak Struk
    </button>

</div>

<!-- ==========================================================
     STRUK
========================================================== -->

<div class="receipt">

    <!-- HEADER -->

    <div class="header">

        <div class="logo">T</div>

        <h1 class="store-name">
            <?= strukEscape($namaToko) ?>
        </h1>

        <div class="store-description">
            <?= strukEscape($subToko) ?>
        </div>

        <div class="receipt-title">
            NOTA PEMBELIAN
        </div>

    </div>

    <div class="dash"></div>

    <!-- INFORMASI TRANSAKSI -->

    <div class="info">

        <div class="info-row">
            <span>No. Transaksi</span>
            <span><?= strukEscape($nomorStruk) ?></span>
        </div>

        <div class="info-row">
            <span>Tanggal</span>
            <span>
                <?= date('d/m/Y', strtotime($tanggalTransaksi)) ?>
            </span>
        </div>

        <div class="info-row">
            <span>Pelanggan</span>
            <span>
                <?= strukEscape($transaksi['nama_pelanggan'] ?? 'Umum') ?>
            </span>
        </div>

        <?php if (!empty($transaksi['kota'])): ?>

        <div class="info-row">
            <span>Kota</span>
            <span><?= strukEscape($transaksi['kota']) ?></span>
        </div>

        <?php endif; ?>

        <div class="info-row">
            <span>Metode Bayar</span>
            <span><?= strukEscape($metodeBayarLabel) ?></span>
        </div>

    </div>

    <div class="dash"></div>

    <!-- DETAIL PRODUK -->

    <?php foreach ($detail as $item): ?>

        <?php

        // Nama produk dari detail transaksi
        $namaProduk = $item['nama_produk']
            ?? $item['produk']
            ?? $item['nama_barang']
            ?? 'Produk';

        $jumlah = (int)(
            $item['jumlah']
            ?? $item['qty']
            ?? 0
        );

        $harga = (float)(
            $item['harga']
            ?? $item['harga_satuan']
            ?? 0
        );

        $subtotal = (float)(
            $item['subtotal']
            ?? $item['total_harga']
            ?? ($harga * $jumlah)
        );

        ?>

        <div class="item">

            <div class="item-name">
                <?= strukEscape($namaProduk) ?>
            </div>

            <div class="item-detail">

                <div class="item-calculation">
                    <?= $jumlah ?> x <?= strukRupiah($harga) ?>
                </div>

                <div class="item-subtotal">
                    <?= strukRupiah($subtotal) ?>
                </div>

            </div>

        </div>

    <?php endforeach; ?>

    <div class="dash"></div>

    <!-- TOTAL -->

    <div class="total">

        <div class="total-row">
            <span>Total item</span>
            <span><?= $totalItem ?></span>
        </div>

        <div class="total-row total-title">
            <span>TOTAL</span>

            <span class="total-amount">
                <?= strukRupiah($totalBelanja) ?>
            </span>
        </div>

    </div>

    <div class="dash"></div>

    <!-- FOOTER -->

    <div class="footer">

        <div class="footer-title">
            TERIMA KASIH
        </div>

        <p>Telah berbelanja di TOKOKITA</p>

        <p>Semoga Anda puas dengan pelayanan kami.</p>

        <p>Barang yang sudah dibeli<br>
        tidak dapat ditukar.</p>

        <div class="footer-code">
            <?= strukEscape($nomorStruk) ?>
        </div>

    </div>

</div>

<?php if (($_GET['auto'] ?? '') === '1'): ?>
<script>
window.addEventListener('load', function () {
    setTimeout(function () { window.print(); }, 400);
});
</script>
<?php endif; ?>

</body>
</html>