<?php
// ======================================================
// duitku_return.php - Tujuan setelah pembayaran di halaman Duitku, dan tombol "Cek Status".
// Status dicek langsung ke Duitku (bukan dari alamat di browser), jadi aman dan bekerja di localhost.
// ======================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/duitku_helper.php';

duitku_siapkan_tabel($pdo);

$order = (string) ($_GET['merchantOrderId'] ?? '');
$row = null;
$galat = '';

if (preg_match('/^[A-Za-z0-9_\-]{1,50}$/', $order)) {
    $st = $pdo->prepare("SELECT * FROM tbl_pembayaran_duitku WHERE merchant_order_id = ?");
    $st->execute([$order]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($row && $row['status'] === 'menunggu' && duitku_siap()) {
    try {
        $d = duitku_cek_status($order);
        if (isset($d['statusCode'])) {
            $nominalDuitku = (int) ($d['amount'] ?? 0);
            // Terima hanya bila nominal sama dengan yang kita buat
            if ($nominalDuitku === 0 || $nominalDuitku === (int) round((float) $row['nominal'])) {
                $baru = duitku_terapkan($pdo, $order, (string) $d['statusCode'], $d['reference'] ?? null);
                if ($baru === 'lunas') {
                    log_activity($pdo, 'Pembayaran Duitku lunas: ' . $order);
                }
                $row['status'] = $baru;
            }
        }
    } catch (Exception $e) {
        $galat = $e->getMessage();
    }
}

// Pembayaran lunas: langsung buka struk untuk dicetak
if ($row && $row['status'] === 'lunas') {
    header('Location: struk.php?id=' . (int) $row['id_transaksi'] . '&auto=1');
    exit;
}

duitku_halaman_awal('Status Pembayaran');

if (!$row): ?>
    <div class="card"><h1>Pembayaran tidak ditemukan</h1>
    <p class="sub">Nomor pesanan tidak dikenali.</p></div>
<?php else:
    [$lbl, $fg, $bg] = duitku_label_status($row['status']); ?>
    <div class="card">
        <h1>Status Pembayaran</h1>
        <p><span class="badge" style="font-size:14px;padding:6px 16px;color:<?= $fg ?>;background:<?= $bg ?>"><?= e($lbl) ?></span></p>
        <?php if ($galat !== ''): ?><div class="msg err"><?= e($galat) ?></div><?php endif; ?>
        <?php if ($row['status'] === 'menunggu'): ?>
            <div class="msg warn">Pembayaran belum diterima. Jika Anda sudah membayar, tunggu sebentar lalu muat ulang halaman ini.</div>
        <?php endif; ?>
        <dl>
            <dt>Nomor pesanan</dt><dd><?= e($row['merchant_order_id']) ?></dd>
            <dt>Transaksi</dt><dd>#TRX-<?= (int) $row['id_transaksi'] ?></dd>
            <dt>Nominal</dt><dd><?= rupiah($row['nominal']) ?></dd>
            <dt>Metode</dt><dd><?= e($row['metode']) ?></dd>
            <?php if (!empty($row['reference'])): ?><dt>Referensi Duitku</dt><dd><?= e($row['reference']) ?></dd><?php endif; ?>
        </dl>
        <p style="margin-top:18px">
            <?php if (sudahLogin() && in_array(roleLogin(), ['admin', 'kasir'], true)): ?>
                <a class="btn l" href="duitku_bayar.php?id=<?= (int) $row['id_transaksi'] ?>">Kembali ke Pembayaran</a>
                <a class="btn" href="struk.php?id=<?= (int) $row['id_transaksi'] ?>" target="_blank" rel="noopener">Cetak Struk</a>
            <?php else: ?>
                <?php if (strtolower((string) ($_SESSION['admin_role'] ?? '')) === 'pelanggan'): ?>
                    <a class="btn l" href="index.php?page=riwayat_belanja">Kembali ke Riwayat Belanja</a>
                <?php else: ?>
                    <a class="btn l" href="login.php">Kembali ke TokoKita</a>
                <?php endif; ?>
            <?php endif; ?>
        </p>
    </div>
<?php endif;

duitku_halaman_akhir();