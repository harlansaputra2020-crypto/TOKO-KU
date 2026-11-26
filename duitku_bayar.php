<?php
// ======================================================
// duitku_bayar.php - Buat pembayaran Duitku untuk sebuah transaksi (admin dan kasir)
// ======================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/duitku_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isPelanggan = strtolower(trim((string) ($_SESSION['admin_role'] ?? ''))) === 'pelanggan';
$idPelangganLogin = (int) ($_SESSION['id_pelanggan'] ?? 0);
if ($isPelanggan) {
    // Pelanggan hanya boleh membayar pesanannya sendiri
    if ($idPelangganLogin <= 0 || (int) ($_GET['id'] ?? $_POST['id'] ?? 0) <= 0) {
        header('Location: index.php?page=riwayat_belanja');
        exit;
    }
} else {
    wajibRole(['admin', 'kasir']);
}
duitku_siapkan_tabel($pdo);

$pesan = '';
$tipe  = '';
if (!empty($_SESSION['duitku_pesan'])) {
    $pesan = (string) $_SESSION['duitku_pesan'];
    $tipe  = 'warn';
    unset($_SESSION['duitku_pesan']);
}
$id    = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$trx   = null;

if ($id > 0) {
    $st = $pdo->prepare("
        SELECT t.*, p.nama_pelanggan
        FROM tbl_transaksi t
        LEFT JOIN tbl_pelanggan p ON p.id_pelanggan = t.id_pelanggan
        WHERE t.id_transaksi = ?" . ($isPelanggan ? " AND t.id_pelanggan = ?" : "") . "
    ");
    $st->execute($isPelanggan ? [$id, $idPelangganLogin] : [$id]);
    $trx = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if (!$trx) {
        $pesan = 'Transaksi tidak ditemukan.';
        $tipe = 'err';
    }
}

// ---------- Proses: buat pembayaran ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $trx) {
    try {
        if (!duitku_siap()) {
            throw new Exception('Kode merchant dan API key Duitku belum diisi di config/duitku_config.php.');
        }

        $metode = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) ($_POST['metode'] ?? '')));
        if ($metode === '') {
            throw new Exception('Pilih metode pembayaran dulu.');
        }

        if (duitku_pesanan_batal($pdo, $trx)) {
            throw new Exception('Pesanan ini sudah dibatalkan karena pembayaran tidak diselesaikan. Silakan buat pesanan baru.');
        }

        $sudah = $pdo->prepare("SELECT COUNT(*) FROM tbl_pembayaran_duitku WHERE id_transaksi = ? AND status = 'lunas'");
        $sudah->execute([$id]);
        if ((int) $sudah->fetchColumn() > 0) {
            throw new Exception('Transaksi ini sudah lunas lewat Duitku.');
        }

        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL)
            ?: duitku_config()['email_default'];

        $namaMetode = null;
        try {
            foreach (duitku_metode((int) round((float) $trx['total_belanja'])) as $mm) {
                if ($mm['paymentMethod'] === $metode) {
                    $namaMetode = (string) $mm['paymentName'];
                }
            }
        } catch (Exception $e) {
            // nama metode hanya untuk tampilan struk; lanjutkan tanpa nama
        }
        $hasil = duitku_buat($pdo, $trx, $metode, $email, $namaMetode);
        log_activity($pdo, 'Pembayaran Duitku dibuat: ' . $hasil['order_id']);

        if ($hasil['payment_url'] !== '') {
            header('Location: ' . $hasil['payment_url']);
            exit;
        }
        $pesan = 'Pembayaran dibuat (' . $hasil['order_id'] . ').' . ($hasil['va'] ? ' Nomor VA: ' . $hasil['va'] : '');
        $tipe = 'ok';
    } catch (Exception $e) {
        $pesan = $e->getMessage();
        $tipe = 'err';
    }
}

duitku_halaman_awal('Pembayaran Duitku');

if ($pesan !== '') {
    echo '<div class="msg ' . $tipe . '">' . e($pesan) . '</div>';
}
if (!duitku_siap()) {
    echo '<div class="msg warn"><b>Duitku belum diatur.</b> Isi <code>merchant_code</code> dan <code>api_key</code> di '
       . '<code>config/duitku_config.php</code> (ambil dari dashboard Duitku, menu Project).</div>';
}

// ======================================================
// TAMPILAN 1: pilih transaksi
// ======================================================
if (!$trx) {
    $rows = $pdo->query("
        SELECT t.id_transaksi, t.tanggal, t.total_belanja, p.nama_pelanggan,
               (SELECT d.status FROM tbl_pembayaran_duitku d
                WHERE d.id_transaksi = t.id_transaksi ORDER BY d.id DESC LIMIT 1) AS status_duitku
        FROM tbl_transaksi t
        LEFT JOIN tbl_pelanggan p ON p.id_pelanggan = t.id_pelanggan
        ORDER BY t.id_transaksi DESC
        LIMIT 30
    ")->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <div class="card">
        <h1>Pembayaran Online (Duitku)</h1>
        <p class="sub">Pilih transaksi yang akan dibayar lewat Virtual Account, QRIS, e-wallet, atau kartu. 30 transaksi terbaru.</p>
        <div style="overflow-x:auto">
        <table>
            <thead><tr><th>ID</th><th>Tanggal</th><th>Pelanggan</th><th class="r">Total</th><th>Status Duitku</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): [$lbl, $fg, $bg] = duitku_label_status($r['status_duitku']); ?>
                <tr>
                    <td><b>#TRX-<?= (int) $r['id_transaksi'] ?></b></td>
                    <td><?= e($r['tanggal']) ?></td>
                    <td><?= e($r['nama_pelanggan'] ?? '-') ?></td>
                    <td class="r"><b><?= rupiah($r['total_belanja']) ?></b></td>
                    <td><span class="badge" style="color:<?= $fg ?>;background:<?= $bg ?>"><?= e($lbl) ?></span></td>
                    <td class="r">
                        <?php if ($r['status_duitku'] !== 'lunas'): ?>
                            <a class="btn" href="duitku_bayar.php?id=<?= (int) $r['id_transaksi'] ?>">Bayar Online</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6">Belum ada transaksi.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php
    duitku_halaman_akhir();
    exit;
}

// ======================================================
// TAMPILAN 2: detail transaksi + pilih metode
// ======================================================
$nominal = (int) round((float) $trx['total_belanja']);

$riwayat = $pdo->prepare("SELECT * FROM tbl_pembayaran_duitku WHERE id_transaksi = ? ORDER BY id DESC");
$riwayat->execute([$id]);
$riwayat = $riwayat->fetchAll(PDO::FETCH_ASSOC);
$sudahLunas = (bool) array_filter($riwayat, fn($x) => $x['status'] === 'lunas');

$pesananBatal = duitku_pesanan_batal($pdo, $trx);
$metodeList = [];
$galatMetode = '';
if (!$sudahLunas && !$pesananBatal && duitku_siap()) {
    try {
        $metodeList = duitku_metode($nominal);
    } catch (Exception $e) {
        $galatMetode = $e->getMessage();
    }
}
?>
<div class="card">
    <h1>Bayar Transaksi #TRX-<?= (int) $trx['id_transaksi'] ?></h1>
    <p class="sub">Pelanggan: <?= e($trx['nama_pelanggan'] ?? '-') ?> &middot; Tanggal: <?= e($trx['tanggal']) ?></p>
    <div class="total"><?= rupiah($trx['total_belanja']) ?></div>
</div>

<?php if ($sudahLunas): ?>
    <div class="msg ok">Transaksi ini sudah <b>lunas</b> lewat Duitku.</div>
<?php elseif ($pesananBatal): ?>
    <div class="msg err">Pesanan ini dibatalkan karena pembayaran tidak diselesaikan. Stok sudah dikembalikan. Silakan buat pesanan baru dari keranjang.</div>
<?php elseif ($galatMetode !== ''): ?>
    <div class="msg err"><?= e($galatMetode) ?></div>
<?php elseif ($metodeList): ?>
    <form method="post" class="card">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <h2>Pilih Metode Pembayaran</h2>
        <div class="metode">
            <?php foreach ($metodeList as $i => $m): ?>
                <label>
                    <input type="radio" name="metode" value="<?= e($m['paymentMethod']) ?>" <?= $i === 0 ? 'checked' : '' ?>>
                    <span>
                        <?php if (!empty($m['paymentImage'])): ?>
                            <img src="<?= e($m['paymentImage']) ?>" alt="" onerror="this.style.display='none'">
                        <?php endif; ?>
                        <?= e($m['paymentName']) ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>

        <label for="email">Email pembeli (opsional)</label>
        <input type="email" id="email" name="email" placeholder="Untuk bukti pembayaran dari Duitku">

        <p class="sub" style="margin-top:14px">Setelah klik tombol, halaman pembayaran Duitku akan terbuka.</p>
        <button class="btn" type="submit">Buat Pembayaran</button>
        <a class="btn l" href="<?= $isPelanggan ? 'index.php?page=riwayat_belanja' : 'duitku_bayar.php' ?>">Kembali</a>
    </form>
<?php endif; ?>

<?php if ($riwayat): ?>
<div class="card">
    <h2>Riwayat Pembayaran Duitku</h2>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>Order ID</th><th>Metode</th><th>Waktu</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($riwayat as $x): [$lbl, $fg, $bg] = duitku_label_status($x['status']); ?>
            <tr>
                <td><?= e($x['merchant_order_id']) ?></td>
                <td><?= e($x['metode']) ?></td>
                <td><?= e($x['dibuat']) ?></td>
                <td><span class="badge" style="color:<?= $fg ?>;background:<?= $bg ?>"><?= e($lbl) ?></span></td>
                <td class="r">
                    <?php if ($x['status'] === 'menunggu'): ?>
                        <?php if (!empty($x['payment_url'])): ?>
                            <a class="btn l" href="<?= e($x['payment_url']) ?>" target="_blank" rel="noopener">Buka Halaman Bayar</a>
                        <?php endif; ?>
                        <a class="btn" href="duitku_return.php?merchantOrderId=<?= rawurlencode($x['merchant_order_id']) ?>">Cek Status</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<?php duitku_halaman_akhir();