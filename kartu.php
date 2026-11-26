<?php
// ======================================================
// kartu.php - Cetak kartu member (ukuran kartu ATM)
// ======================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/member_helper.php';

wajibRole(['admin', 'kasir']);
siapkan_member($pdo);

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tbl_pelanggan WHERE id_pelanggan = ? AND is_member = 1");
$stmt->execute([$id]);
$m = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$m) {
    http_response_code(404);
    exit('Member tidak ditemukan.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kartu Member <?= e($m['no_member']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
body{margin:0;padding:30px;background:#eef1f6;font-family:Inter,Arial,sans-serif;display:flex;flex-direction:column;align-items:center;gap:22px}
.kartu{width:428px;height:270px;border-radius:18px;padding:24px;color:#fff;position:relative;overflow:hidden;
  box-shadow:0 12px 30px rgba(15,23,42,.25);-webkit-print-color-adjust:exact;print-color-adjust:exact}
.depan{background:linear-gradient(135deg,#1d4ed8,#4f46e5)}
.depan::after{content:"";position:absolute;right:-60px;top:-60px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.1)}
.brand{display:flex;align-items:center;gap:10px;font-weight:800;letter-spacing:.6px;font-size:18px}
.brand i{background:rgba(255,255,255,.2);width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center}
.label{position:absolute;right:24px;top:30px;font-size:11px;letter-spacing:2px;font-weight:700;opacity:.85;z-index:1}
.chip{position:absolute;left:24px;top:92px;width:50px;height:38px;border-radius:8px;background:linear-gradient(135deg,#fde68a,#f59e0b)}
.rfid{position:absolute;left:92px;top:96px;font-size:28px;transform:rotate(90deg);opacity:.85}
.no{position:absolute;left:24px;top:150px;font:700 24px "Courier New",monospace;letter-spacing:3px}
.nama{position:absolute;left:24px;bottom:42px;font-size:17px;font-weight:700;text-transform:uppercase;max-width:380px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sejak{position:absolute;left:24px;bottom:20px;font-size:11px;opacity:.85}
.belakang{background:#111827}
.strip{position:absolute;left:0;right:0;top:34px;height:44px;background:#000}
.syarat{position:absolute;left:24px;right:24px;top:100px;font-size:11px;line-height:1.7;color:#cbd5e1}
.syarat b{color:#fff}
.foot{position:absolute;left:24px;right:24px;bottom:18px;font-size:10px;color:#94a3b8;display:flex;justify-content:space-between}
.aksi{display:flex;gap:10px}
.aksi button,.aksi a{font:600 13px Inter,Arial,sans-serif;padding:10px 18px;border-radius:10px;border:0;cursor:pointer;text-decoration:none}
.aksi button{background:#2563eb;color:#fff}.aksi a{background:#fff;color:#334155}
@media print{body{background:#fff;padding:0;gap:14px}.aksi{display:none}.kartu{box-shadow:none}}
</style>
</head>
<body>

<div class="kartu depan">
    <div class="brand"><i class="bi bi-shop"></i> TOKOKITA</div>
    <div class="label">KARTU MEMBER</div>
    <div class="chip"></div>
    <i class="bi bi-wifi rfid"></i>
    <div class="no"><?= e($m['no_member']) ?></div>
    <div class="nama"><?= e($m['nama_pelanggan']) ?></div>
    <div class="sejak">
        Member sejak <?= !empty($m['tgl_member']) ? e(date('m/Y', strtotime($m['tgl_member']))) : '-' ?>
    </div>
</div>

<div class="kartu belakang">
    <div class="strip"></div>
    <div class="syarat">
        <b>Ketentuan</b><br>
        1. Kartu ini milik <b><?= e($m['nama_pelanggan']) ?></b> dan tidak dapat dipindahtangankan.<br>
        2. Tempelkan kartu pada reader untuk login atau transaksi.<br>
        3. Jika kartu hilang, segera laporkan ke kasir TokoKita.
    </div>
    <div class="foot"><span>TokoKita - Sistem Informasi Penjualan</span><span><?= e($m['no_member']) ?></span></div>
</div>

<div class="aksi">
    <button onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
    <a href="javascript:window.close()">Tutup</a>
</div>

</body>
</html>