<?php
// ======================================================
// checkout.php - Checkout pelanggan: pengiriman, alamat, metode bayar (Duitku), buat pesanan.
// Letakkan di folder utama tokoku (sejajar index.php dan duitku_bayar.php).
// ======================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/duitku_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (strtolower(trim((string) ($_SESSION['admin_role'] ?? ''))) !== 'pelanggan'
    || (int) ($_SESSION['id_pelanggan'] ?? 0) <= 0) {
    header('Location: index.php');
    exit;
}

$idPelanggan = (int) $_SESSION['id_pelanggan'];

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}
if (empty($_SESSION['csrf_checkout'])) {
    $_SESSION['csrf_checkout'] = bin2hex(random_bytes(16));
}

/** Tambah kolom yang dibutuhkan di tbl_transaksi bila belum ada. */
function checkout_siapkan_kolom(PDO $pdo): void
{
    $kolom = [
        'metode_bayar'  => "VARCHAR(10) NOT NULL DEFAULT 'tunai'",
        'pengiriman'    => "VARCHAR(10) NOT NULL DEFAULT 'ambil'",
        'nama_penerima' => "VARCHAR(100) NULL",
        'no_hp'         => "VARCHAR(20) NULL",
        'alamat_kirim'  => "TEXT NULL",
        'catatan'       => "VARCHAR(255) NULL",
    ];
    foreach ($kolom as $nama => $definisi) {
        $ada = $pdo->query("SHOW COLUMNS FROM tbl_transaksi LIKE '" . $nama . "'")->fetch();
        if (!$ada) {
            $pdo->exec("ALTER TABLE tbl_transaksi ADD COLUMN " . $nama . " " . $definisi);
        }
    }
}

// Jumlah dari halaman keranjang (tombol "Buat Pesanan") diterapkan dulu ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['langkah'] ?? '') !== 'bayar'
    && isset($_POST['jumlah']) && is_array($_POST['jumlah'])) {
    foreach ($_POST['jumlah'] as $id => $qty) {
        $id = (int) $id;
        $qty = (int) $qty;
        if (!isset($_SESSION['keranjang'][$id])) {
            continue;
        }
        if ($qty <= 0) {
            unset($_SESSION['keranjang'][$id]);
        } else {
            $_SESSION['keranjang'][$id] = $qty;
        }
    }
}

if (!$_SESSION['keranjang']) {
    header('Location: index.php?page=keranjang');
    exit;
}

// ---------- Data keranjang ----------
$ids = array_map('intval', array_keys($_SESSION['keranjang']));
$in  = implode(',', array_fill(0, count($ids), '?'));
$st  = $pdo->prepare("SELECT * FROM tbl_produk WHERE id_produk IN ($in)");
$st->execute($ids);
$produkMap = [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
    $produkMap[(int) $p['id_produk']] = $p;
}

$items = [];
$total = 0;
foreach ($_SESSION['keranjang'] as $id => $qty) {
    $id = (int) $id;
    if (!isset($produkMap[$id])) {
        unset($_SESSION['keranjang'][$id]);
        continue;
    }
    $sub = (float) $produkMap[$id]['harga'] * (int) $qty;
    $total += $sub;
    $items[] = ['produk' => $produkMap[$id], 'qty' => (int) $qty, 'subtotal' => $sub];
}
if (!$items) {
    header('Location: index.php?page=keranjang');
    exit;
}
$nominal = (int) round($total);

// ---------- Metode pembayaran Duitku ----------
$metodeList  = [];
$galatMetode = '';
if (duitku_siap()) {
    try {
        $metodeList = duitku_metode($nominal);
    } catch (Exception $e) {
        $galatMetode = $e->getMessage();
    }
} else {
    $galatMetode = 'Pembayaran online belum diaktifkan oleh toko.';
}
$kodeValid = array_column($metodeList, 'paymentMethod');

// ---------- Nilai form ----------
$f = [
    'pengiriman'    => (($_POST['pengiriman'] ?? 'kirim') === 'ambil') ? 'ambil' : 'kirim',
    'nama_penerima' => trim((string) ($_POST['nama_penerima'] ?? ($_SESSION['nama'] ?? ''))),
    'no_hp'         => trim((string) ($_POST['no_hp'] ?? '')),
    'alamat'        => trim((string) ($_POST['alamat'] ?? '')),
    'catatan'       => trim((string) ($_POST['catatan'] ?? '')),
    'email'         => trim((string) ($_POST['email'] ?? '')),
    'metode'        => (string) ($_POST['metode'] ?? ($metodeList ? 'TUNAI' : 'TUNAI')),
];
$pesan = '';

// ======================================================
// PROSES: buat pesanan
// ======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['langkah'] ?? '') === 'bayar') {
    try {
        if (!hash_equals((string) $_SESSION['csrf_checkout'], (string) ($_POST['csrf'] ?? ''))) {
            throw new Exception('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        // Validasi pengiriman
        if ($f['pengiriman'] === 'kirim') {
            if (mb_strlen($f['nama_penerima']) < 2 || mb_strlen($f['nama_penerima']) > 100) {
                throw new Exception('Isi nama penerima (2-100 karakter).');
            }
            $hp = preg_replace('/[^0-9]/', '', $f['no_hp']);
            if (strlen($hp) < 9 || strlen($hp) > 15) {
                throw new Exception('Nomor HP penerima tidak valid.');
            }
            $f['no_hp'] = $hp;
            if (mb_strlen($f['alamat']) < 10) {
                throw new Exception('Alamat pengiriman terlalu singkat. Tulis jalan, RT/RW, desa/kelurahan, kecamatan, dan kota.');
            }
        }
        if (mb_strlen($f['catatan']) > 255) {
            throw new Exception('Catatan maksimal 255 karakter.');
        }

        // Validasi metode pembayaran
        $kodeMetode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $f['metode']));
        $pakaiDuitku = ($kodeMetode !== 'TUNAI');
        if ($pakaiDuitku) {
            if (!duitku_siap() || !in_array($kodeMetode, $kodeValid, true)) {
                throw new Exception('Pilih metode pembayaran yang tersedia.');
            }
        }
        $email = filter_var($f['email'], FILTER_VALIDATE_EMAIL) ?: duitku_config()['email_default'];

        checkout_siapkan_kolom($pdo);

        // Simpan pesanan + kurangi stok (semua atau tidak sama sekali)
        $pdo->beginTransaction();

        $idUrut = $ids;
        sort($idUrut); // urutan tetap agar tidak saling mengunci
        $total = 0;
        $baris = [];
        $kunci = $pdo->prepare("SELECT id_produk, nama_produk, harga, stok FROM tbl_produk WHERE id_produk = ? FOR UPDATE");
        foreach ($idUrut as $id) {
            if (!isset($_SESSION['keranjang'][$id])) {
                continue;
            }
            $qty = (int) $_SESSION['keranjang'][$id];
            $kunci->execute([$id]);
            $p = $kunci->fetch(PDO::FETCH_ASSOC);
            if (!$p) {
                throw new Exception('Ada produk di keranjang yang sudah tidak tersedia.');
            }
            if ($qty < 1 || $qty > (int) $p['stok']) {
                throw new Exception('Stok ' . $p['nama_produk'] . ' tidak cukup (tersisa ' . (int) $p['stok'] . ').');
            }
            $total += (float) $p['harga'] * $qty;
            $baris[] = ['id' => (int) $p['id_produk'], 'nama' => (string) $p['nama_produk'],
                        'qty' => $qty, 'harga' => (float) $p['harga']];
        }
        if (!$baris || $total < 1) {
            throw new Exception('Keranjang kosong atau total tidak valid.');
        }

        $dikirim = ($f['pengiriman'] === 'kirim');
        $pdo->prepare("
            INSERT INTO tbl_transaksi
                (id_pelanggan, tanggal, total_belanja, metode_bayar, pengiriman, nama_penerima, no_hp, alamat_kirim, catatan)
            VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $idPelanggan, $total, $pakaiDuitku ? 'duitku' : 'tunai', $f['pengiriman'],
            $dikirim ? $f['nama_penerima'] : null,
            $dikirim ? $f['no_hp'] : null,
            $dikirim ? $f['alamat'] : null,
            $f['catatan'] !== '' ? $f['catatan'] : null,
        ]);
        $idTrx = (int) $pdo->lastInsertId();

        $detail = $pdo->prepare("INSERT INTO tbl_detail_transaksi (id_transaksi, nama_produk, jumlah, harga) VALUES (?, ?, ?, ?)");
        $stok   = $pdo->prepare("UPDATE tbl_produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?");
        foreach ($baris as $b) {
            $detail->execute([$idTrx, $b['nama'], $b['qty'], $b['harga']]);
            $stok->execute([$b['qty'], $b['id'], $b['qty']]);
            if ($stok->rowCount() !== 1) {
                throw new Exception('Gagal memperbarui stok ' . $b['nama'] . '.');
            }
        }
        $pdo->commit();
        $_SESSION['keranjang'] = [];
        unset($_SESSION['csrf_checkout']);
        log_activity($pdo, "Pelanggan #{$idPelanggan} membuat pesanan #{$idTrx} (" . ($pakaiDuitku ? 'Duitku ' . $kodeMetode : 'tunai') . ')');

        // --- Bayar di kasir ---
        if (!$pakaiDuitku) {
            set_flash('success', "Pesanan #{$idTrx} berhasil dibuat. Silakan bayar di kasir.");
            header('Location: index.php?page=riwayat_belanja');
            exit;
        }

        // --- Bayar online lewat Duitku ---
        duitku_siapkan_tabel($pdo);
        $n = $pdo->prepare("SELECT nama_pelanggan FROM tbl_pelanggan WHERE id_pelanggan = ?");
        $n->execute([$idPelanggan]);
        $trx = [
            'id_transaksi'   => $idTrx,
            'total_belanja'  => $total,
            'nama_pelanggan' => (string) $n->fetchColumn(),
        ];
        try {
            $namaMetode = null;
            foreach ($metodeList as $mm) {
                if ($mm['paymentMethod'] === $kodeMetode) {
                    $namaMetode = (string) $mm['paymentName'];
                }
            }
            $h = duitku_buat($pdo, $trx, $kodeMetode, $email, $namaMetode);
            if ($h['payment_url'] !== '') {
                header('Location: ' . $h['payment_url']);
            } else {
                header('Location: duitku_return.php?merchantOrderId=' . rawurlencode($h['order_id']));
            }
            exit;
        } catch (Throwable $e) {
            // Pesanan sudah tersimpan; pelanggan bisa mencoba bayar lagi dari halaman berikut
            error_log('Checkout Duitku: ' . $e->getMessage());
            $_SESSION['duitku_pesan'] = 'Pesanan #' . $idTrx . ' sudah dibuat, tetapi pembayaran online belum terbentuk: ' . $e->getMessage();
            header('Location: duitku_bayar.php?id=' . $idTrx);
            exit;
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Checkout: ' . $e->getMessage());
        $pesan = $e->getMessage();
    }
}

// ======================================================
// TAMPILAN
// ======================================================
duitku_halaman_awal('Checkout');
?>
<style>
input[type=text],input[type=tel],input[type=email],textarea{width:100%;padding:11px;border:1.5px solid #d9e2e0;border-radius:10px;font:inherit;background:#fff}
textarea{min-height:84px;resize:vertical}
.pilih{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.pilih label,.metode label{margin:0;font-weight:600;cursor:pointer}
.pilih input{position:absolute;opacity:0}
.pilih span{display:block;padding:12px 14px;border:1.5px solid #d9e2e0;border-radius:12px;background:#fff}
.pilih small{display:block;color:#5d6f6d;font-weight:400}
.pilih input:checked+span{border-color:#0f5f5a;background:#eaf5f3}
.item{display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px dashed #d9e2e0}
.item:last-child{border-bottom:0}
.baris-total{display:flex;justify-content:space-between;align-items:center;margin-top:12px}
@media(max-width:600px){.pilih{grid-template-columns:1fr}}
</style>

<?php if ($pesan !== ''): ?><div class="msg err"><?= e($pesan) ?></div><?php endif; ?>

<form method="post" action="checkout.php" id="formCheckout">
    <input type="hidden" name="langkah" value="bayar">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_checkout']) ?>">

    <div class="card">
        <h1>Checkout</h1>
        <p class="sub">Lengkapi pengiriman dan pilih cara pembayaran.</p>

        <h2>1. Pengiriman</h2>
        <div class="pilih">
            <label><input type="radio" name="pengiriman" value="kirim" <?= $f['pengiriman'] === 'kirim' ? 'checked' : '' ?>>
                <span>Dikirim ke alamat<small>Isi alamat penerima</small></span></label>
            <label><input type="radio" name="pengiriman" value="ambil" <?= $f['pengiriman'] === 'ambil' ? 'checked' : '' ?>>
                <span>Ambil di toko<small>Tidak perlu alamat</small></span></label>
        </div>

        <div id="boxAlamat">
            <label for="nama_penerima">Nama penerima</label>
            <input type="text" id="nama_penerima" name="nama_penerima" maxlength="100" value="<?= e($f['nama_penerima']) ?>">
            <label for="no_hp">Nomor HP</label>
            <input type="tel" id="no_hp" name="no_hp" maxlength="20" placeholder="08xxxxxxxxxx" value="<?= e($f['no_hp']) ?>">
            <label for="alamat">Alamat lengkap</label>
            <textarea id="alamat" name="alamat" placeholder="Jalan, RT/RW, desa/kelurahan, kecamatan, kota, kode pos"><?= e($f['alamat']) ?></textarea>
        </div>

        <label for="catatan">Catatan untuk penjual (opsional)</label>
        <input type="text" id="catatan" name="catatan" maxlength="255" value="<?= e($f['catatan']) ?>">
    </div>

    <div class="card">
        <h2>2. Ringkasan Pesanan</h2>
        <?php foreach ($items as $it): ?>
            <div class="item">
                <span><?= e($it['produk']['nama_produk']) ?> &times; <?= (int) $it['qty'] ?></span>
                <b><?= rupiah($it['subtotal']) ?></b>
            </div>
        <?php endforeach; ?>
        <div class="baris-total"><span>Total</span><span class="total"><?= rupiah($total) ?></span></div>
        <p class="sub" style="margin:8px 0 0">Ongkos kirim belum dihitung otomatis. Toko akan menginformasikan jika ada.</p>
    </div>

    <div class="card">
        <h2>3. Metode Pembayaran</h2>
        <div class="metode">
            <label>
                <input type="radio" name="metode" value="TUNAI" <?= $f['metode'] === 'TUNAI' || !in_array($f['metode'], $kodeValid, true) ? 'checked' : '' ?>>
                <span>Bayar di kasir (tunai)</span>
            </label>
            <?php foreach ($metodeList as $m): ?>
                <label>
                    <input type="radio" name="metode" value="<?= e($m['paymentMethod']) ?>" <?= $f['metode'] === $m['paymentMethod'] ? 'checked' : '' ?>>
                    <span>
                        <?php if (!empty($m['paymentImage'])): ?>
                            <img src="<?= e($m['paymentImage']) ?>" alt="" onerror="this.style.display='none'">
                        <?php endif; ?>
                        <?= e($m['paymentName']) ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if ($galatMetode !== ''): ?>
            <div class="msg warn" style="margin-top:12px">Pembayaran online tidak tersedia saat ini: <?= e($galatMetode) ?></div>
        <?php endif; ?>

        <?php if ($metodeList): ?>
            <label for="email">Email (opsional, untuk bukti pembayaran)</label>
            <input type="email" id="email" name="email" value="<?= e($f['email']) ?>">
        <?php endif; ?>

        <p style="margin-top:18px">
            <button class="btn" type="submit" id="btnBayar">Buat Pesanan</button>
            <a class="btn l" href="index.php?page=keranjang">Kembali ke Keranjang</a>
        </p>
    </div>
</form>

<script>
(function () {
    var box = document.getElementById('boxAlamat');
    function sinkron() {
        var r = document.querySelector('input[name="pengiriman"]:checked');
        box.style.display = (r && r.value === 'ambil') ? 'none' : 'block';
    }
    document.querySelectorAll('input[name="pengiriman"]').forEach(function (r) { r.addEventListener('change', sinkron); });
    sinkron();
    document.getElementById('formCheckout').addEventListener('submit', function () {
        var b = document.getElementById('btnBayar');
        b.disabled = true; b.textContent = 'Memproses...';
    });
})();
</script>
<?php duitku_halaman_akhir();