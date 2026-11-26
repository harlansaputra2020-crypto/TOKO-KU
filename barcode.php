<?php
// =============================================
// TOKOKITA - CETAK LABEL BARCODE PRODUK
// Format kode: TK + ID produk 6 digit (contoh: TK000012)
// =============================================

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth.php';

wajibRole(['admin', 'kasir']);

$idFilter = (int) ($_GET['id'] ?? 0);

try {
    if ($idFilter > 0) {
        $stmt = $pdo->prepare("SELECT * FROM tbl_produk WHERE id_produk = ?");
        $stmt->execute([$idFilter]);
    } else {
        $stmt = $pdo->query("SELECT * FROM tbl_produk ORDER BY nama_produk");
    }
    $produk = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Barcode: ' . $e->getMessage());
    http_response_code(500);
    exit('Data produk gagal dimuat.');
}

$rp = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$kodeLabel = fn($p) => !empty($p['barcode'])
    ? (string) $p['barcode']
    : 'TK' . str_pad((string) (int) $p['id_produk'], 6, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Label Barcode Produk - TokoKita</title>
<style>
  * { box-sizing: border-box; }
  body { margin: 0; padding: 20px; background: #f1f5f9; color: #111827;
         font-family: system-ui, "Segoe UI", Roboto, sans-serif; }
  .bar { max-width: 960px; margin: 0 auto 16px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
  .bar h1 { font-size: 18px; margin: 0; flex: 1 1 200px; }
  .bar input { padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; min-width: 220px; }
  .bar button, .bar a { padding: 9px 16px; border: 0; border-radius: 8px; background: #2563eb; color: #fff;
         font: 700 13px system-ui, sans-serif; cursor: pointer; text-decoration: none; }
  .bar a.alt { background: #fff; color: #111827; border: 1px solid #cbd5e1; }
  .note { max-width: 960px; margin: 0 auto 16px; font-size: 12px; color: #64748b; }
  .grid { max-width: 960px; margin: 0 auto; display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
  .label { background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px;
           text-align: center; break-inside: avoid; }
  .label .nama { font-size: 12px; font-weight: 700; line-height: 1.25; min-height: 30px;
                 display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .label .harga { font-size: 13px; font-weight: 800; margin: 2px 0 4px; }
  .label .kode { font: 11px "Courier New", monospace; letter-spacing: 1.5px; margin-top: 2px; }
  .kosong { max-width: 960px; margin: 40px auto; text-align: center; color: #64748b; }
  @media (max-width: 700px) { .grid { grid-template-columns: repeat(2, 1fr); } }
  @page { margin: 8mm; }
  @media print {
    body { background: #fff; padding: 0; }
    .bar, .note { display: none; }
    .grid { max-width: none; gap: 4mm; }
    .label { border: 1px dashed #999; border-radius: 0; }
  }
</style>
</head>
<body>

<div class="bar">
  <h1><?= $idFilter > 0 ? 'Label Barcode Produk' : 'Label Barcode Semua Produk' ?></h1>
  <?php if ($idFilter <= 0): ?>
    <input type="search" id="cari" placeholder="Cari nama produk...">
  <?php else: ?>
    <a class="alt" href="barcode.php">Semua Produk</a>
  <?php endif; ?>
  <button type="button" onclick="window.print()">Cetak Label</button>
</div>

<p class="note">
  Tempel label pada produk. Saat transaksi, arahkan scanner ke label; kode dikenali di kolom
  <strong>Scan Barcode</strong> pada halaman Transaksi.
</p>

<?php if (!$produk): ?>
  <div class="kosong">Belum ada produk.</div>
<?php else: ?>
  <div class="grid" id="grid">
    <?php foreach ($produk as $p): ?>
      <div class="label" data-nama="<?= e(mb_strtolower($p['nama_produk'])) ?>">
        <div class="nama"><?= e($p['nama_produk']) ?></div>
        <div class="harga"><?= $rp($p['harga']) ?></div>
        <div class="kode-svg" data-kode="<?= e($kodeLabel($p)) ?>"></div>
        <div class="kode"><?= e($kodeLabel($p)) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script src="assets/js/code128.js"></script>
<script>
document.querySelectorAll('.kode-svg').forEach(function (el) {
  el.innerHTML = Code128.svg(el.dataset.kode, { module: 2, height: 60, cssHeight: '52px' });
});

var cari = document.getElementById('cari');
if (cari) {
  cari.addEventListener('input', function () {
    var q = this.value.toLowerCase().trim();
    document.querySelectorAll('#grid .label').forEach(function (l) {
      l.style.display = l.dataset.nama.indexOf(q) !== -1 ? '' : 'none';
    });
  });
}
</script>

</body>
</html>