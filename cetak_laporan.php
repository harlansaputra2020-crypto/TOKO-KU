<?php
// ======================================================
// cetak_laporan.php - Tampilan cetak (A4) untuk dijadikan PDF
// ======================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/laporan_helper.php';

wajibRole(['admin']);
siapkan_kolom_kasir($pdo);

$jenis = ($_GET['jenis'] ?? '') === 'pelanggan' ? 'pelanggan' : 'kasir';
[$dari, $sampai, $kasir] = param_laporan();
$auto = ($_GET['auto'] ?? '') === '1';

$periode = 'Semua tanggal';
if ($dari !== '' || $sampai !== '') {
    $periode = ($dari !== '' ? date('d-m-Y', strtotime($dari)) : 'awal') . ' s/d ' .
               ($sampai !== '' ? date('d-m-Y', strtotime($sampai)) : 'sekarang');
}
$namaKasir = nama_filter_kasir($pdo, $kasir);

$judul = $jenis === 'kasir' ? 'Laporan Penghasilan Kasir' : 'Laporan Pelanggan';
$data = $jenis === 'kasir'
    ? data_laporan_kasir($pdo, $dari, $sampai, $kasir)
    : data_laporan_pelanggan($pdo, $dari, $sampai, $kasir);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($judul) ?> - TokoKita</title>
<style>
@page { size: A4; margin: 16mm; }
*{box-sizing:border-box}
body{font-family:Arial,sans-serif;color:#12201f;font-size:12px;margin:0;background:#eef2f1}
.kertas{max-width:210mm;margin:16px auto;background:#fff;padding:18mm 16mm;box-shadow:0 4px 20px rgba(0,0,0,.1)}
.bar{max-width:210mm;margin:16px auto 0;display:flex;gap:10px;align-items:center}
.bar button{padding:10px 18px;border:0;border-radius:8px;background:#0f5f5a;color:#fff;font-weight:bold;cursor:pointer}
.bar span{font-size:12px;color:#5d6f6d}
.kop{display:flex;justify-content:space-between;border-bottom:3px solid #0f5f5a;padding-bottom:10px;margin-bottom:14px}
.kop h1{font-size:20px;margin:0;color:#072f2e}
.kop small{color:#5d6f6d}
h2{font-size:15px;margin:0 0 8px}
.info{margin-bottom:14px;line-height:1.7}
.info b{display:inline-block;width:90px}
.ringkas{display:flex;gap:10px;margin-bottom:16px}
.ringkas div{flex:1;border:1px solid #d9e2e0;border-radius:8px;padding:9px 11px}
.ringkas small{display:block;color:#5d6f6d;font-size:10px}
.ringkas strong{font-size:14px}
table{width:100%;border-collapse:collapse;margin-bottom:16px}
th{background:#eaf5f3;text-align:left;font-size:11px;padding:7px 8px;border:1px solid #cfdad8}
td{padding:6px 8px;border:1px solid #d9e2e0;font-size:11px}
.r{text-align:right}
tfoot td{font-weight:bold;background:#f3f6f5}
.ttd{margin-top:36px;display:flex;justify-content:flex-end}
.ttd div{text-align:center;width:200px}
.ttd .garis{margin-top:56px;border-top:1px solid #12201f;padding-top:4px}
@media print{body{background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact}.bar{display:none}.kertas{box-shadow:none;margin:0;padding:0;max-width:none}}
</style>
</head>
<body>

<div class="bar">
    <button onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    <span>Di jendela cetak, ubah "Tujuan" (Destination) menjadi <b>Simpan sebagai PDF</b>.</span>
</div>

<div class="kertas">

    <div class="kop">
        <div>
            <h1>TOKOKITA</h1>
            <small>Sistem Informasi Penjualan</small>
        </div>
        <div style="text-align:right">
            <h2><?= e($judul) ?></h2>
            <small>Dicetak: <?= date('d-m-Y H:i') ?></small>
        </div>
    </div>

    <div class="info">
        <div><b>Periode</b>: <?= e($periode) ?></div>
        <div><b>Kasir</b>: <?= e($namaKasir) ?></div>
        <div><b>Dicetak oleh</b>: <?= e(namaLogin()) ?></div>
    </div>

<?php if ($jenis === 'kasir'): ?>

    <div class="ringkas">
        <div><small>Total Penghasilan</small><strong><?= rupiah($data['total']) ?></strong></div>
        <div><small>Jumlah Transaksi</small><strong><?= number_format($data['jumlah']) ?></strong></div>
        <div><small>Rata-rata Transaksi</small><strong><?= rupiah($data['rata']) ?></strong></div>
    </div>

    <h2>Penghasilan per Kasir</h2>
    <table>
        <thead><tr><th>Kasir</th><th class="r">Transaksi</th><th class="r">Total Penghasilan</th><th class="r">Rata-rata</th></tr></thead>
        <tbody>
        <?php foreach ($data['rekap'] as $r): ?>
            <tr><td><?= e($r['kasir']) ?></td><td class="r"><?= number_format((int) $r['jumlah']) ?></td>
                <td class="r"><?= rupiah($r['total']) ?></td><td class="r"><?= rupiah($r['rata']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$data['rekap']): ?><tr><td colspan="4">Tidak ada transaksi.</td></tr><?php endif; ?>
        </tbody>
        <tfoot><tr><td>Total</td><td class="r"><?= number_format($data['jumlah']) ?></td>
            <td class="r"><?= rupiah($data['total']) ?></td><td class="r"><?= rupiah($data['rata']) ?></td></tr></tfoot>
    </table>

    <h2>Rincian Transaksi</h2>
    <table>
        <thead><tr><th>ID</th><th>Tanggal</th><th>Pelanggan</th><th>Kasir</th><th class="r">Total</th></tr></thead>
        <tbody>
        <?php foreach ($data['detail'] as $r): ?>
            <tr><td>#<?= (int) $r['id_transaksi'] ?></td><td><?= e($r['tanggal']) ?></td>
                <td><?= e($r['pelanggan']) ?></td><td><?= e($r['kasir']) ?></td>
                <td class="r"><?= rupiah($r['total_belanja']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>

<?php else: ?>

    <div class="ringkas">
        <div><small>Jumlah Pelanggan</small><strong><?= number_format($data['jumlah_pelanggan']) ?></strong></div>
        <div><small>Member</small><strong><?= number_format($data['jumlah_member']) ?></strong></div>
        <div><small>Jumlah Transaksi</small><strong><?= number_format($data['jumlah_transaksi']) ?></strong></div>
        <div><small>Total Belanja</small><strong><?= rupiah($data['total']) ?></strong></div>
    </div>

    <h2>Daftar Pelanggan</h2>
    <table>
        <thead><tr><th>No.</th><th>Pelanggan</th><th>Status</th><th class="r">Transaksi</th><th class="r">Total Belanja</th><th>Terakhir Belanja</th></tr></thead>
        <tbody>
        <?php foreach ($data['rows'] as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($r['nama_pelanggan']) ?></td>
                <td><?= (int) $r['is_member'] === 1 ? 'Member ' . e($r['no_member']) : 'Non-member' ?></td>
                <td class="r"><?= number_format((int) $r['jumlah']) ?></td>
                <td class="r"><?= rupiah($r['total']) ?></td>
                <td><?= $r['terakhir'] ? e(date('d-m-Y', strtotime($r['terakhir']))) : '-' ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$data['rows']): ?><tr><td colspan="6">Tidak ada data.</td></tr><?php endif; ?>
        </tbody>
        <tfoot><tr><td colspan="3">Total</td><td class="r"><?= number_format($data['jumlah_transaksi']) ?></td>
            <td class="r"><?= rupiah($data['total']) ?></td><td></td></tr></tfoot>
    </table>

<?php endif; ?>

    <div class="ttd">
        <div>
            <?= date('d-m-Y') ?><br>Mengetahui,
            <div class="garis"><?= e(namaLogin()) ?></div>
        </div>
    </div>
</div>

<?php if ($auto): ?>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });</script>
<?php endif; ?>
</body>
</html>