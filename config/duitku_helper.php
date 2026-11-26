<?php
// ======================================================
// config/duitku_helper.php
// Fungsi bantu pembayaran Duitku (API v2). Tidak mengubah tabel atau file lama.
// ======================================================

function duitku_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/duitku_config.php';
        $cfg = is_file($file) ? (array) require $file : [];
        $cfg += [
            'merchant_code' => '', 'api_key' => '', 'mode' => 'sandbox', 'base_url' => '',
            'email_default' => 'kasir@tokokita.local', 'expiry_menit' => 60, 'ssl_verify' => true,
        ];
    }
    return $cfg;
}

/** True jika kode merchant dan API key sudah diisi. */
function duitku_siap(): bool
{
    $c = duitku_config();
    return $c['merchant_code'] !== '' && $c['api_key'] !== ''
        && stripos($c['merchant_code'] . $c['api_key'], 'ISI_') === false;
}

function duitku_produksi(): bool
{
    return duitku_config()['mode'] === 'production';
}

function duitku_api_base(): string
{
    return duitku_produksi()
        ? 'https://passport.duitku.com/webapi/api/merchant'
        : 'https://sandbox.duitku.com/webapi/api/merchant';
}

/** Alamat dasar situs (folder tempat halaman duitku_*.php berada). */
function duitku_url_situs(): string
{
    $c = duitku_config();
    if ($c['base_url'] !== '') {
        return rtrim($c['base_url'], '/');
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
}

/** Kirim JSON ke API Duitku. Mengembalikan ['http' => kode, 'data' => array|null]. */
function duitku_post(string $path, array $data): array
{
    if (!function_exists('curl_init')) {
        throw new Exception('Ekstensi cURL PHP belum aktif. Aktifkan extension=curl di php.ini lalu restart Apache.');
    }

    $verify = (bool) duitku_config()['ssl_verify'];
    $ch = curl_init(duitku_api_base() . $path);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => $verify,
        CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
    ]);
    $raw   = curl_exec($ch);
    $err   = curl_error($ch);
    $errno = curl_errno($ch);
    $http  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        $petunjuk = $errno === 60
            ? ' (Sertifikat SSL XAMPP belum lengkap. Untuk uji coba lokal, set ssl_verify ke false di duitku_config.php.)'
            : '';
        throw new Exception('Tidak bisa terhubung ke Duitku: ' . $err . $petunjuk);
    }

    $json = json_decode($raw, true);
    return ['http' => $http, 'data' => is_array($json) ? $json : null];
}

/** Pesan galat dari respons Duitku. */
function duitku_pesan_galat(?array $d, int $http): string
{
    if (is_array($d)) {
        foreach (['statusMessage', 'responseMessage', 'Message', 'message'] as $k) {
            if (!empty($d[$k])) return (string) $d[$k];
        }
    }
    return 'Respons tidak dikenali (HTTP ' . $http . ')';
}

/** Membuat tabel pembayaran Duitku (tabel baru, tidak menyentuh tabel lama). */
function duitku_siapkan_tabel(PDO $pdo): void
{
    static $sudah = false;
    if ($sudah) return;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tbl_pembayaran_duitku (
            id INT AUTO_INCREMENT PRIMARY KEY,
            id_transaksi INT NOT NULL,
            merchant_order_id VARCHAR(50) NOT NULL,
            reference VARCHAR(100) NULL,
            metode VARCHAR(10) NOT NULL,
            nominal DECIMAL(12,2) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'menunggu',
            payment_url TEXT NULL,
            va_number VARCHAR(60) NULL,
            dibuat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            dibayar DATETIME NULL,
            UNIQUE KEY uq_order (merchant_order_id),
            KEY idx_trx (id_transaksi)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    try {
        $ada = $pdo->query("SHOW COLUMNS FROM tbl_pembayaran_duitku LIKE 'metode_nama'")->fetch();
        if (!$ada) {
            $pdo->exec("ALTER TABLE tbl_pembayaran_duitku ADD COLUMN metode_nama VARCHAR(100) NULL AFTER metode");
        }
    } catch (Throwable $e) {
        error_log('Duitku kolom metode_nama: ' . $e->getMessage());
    }
    $sudah = true;
}

/** Daftar metode pembayaran yang aktif di akun Duitku untuk nominal tertentu. */
function duitku_metode(int $nominal): array
{
    $c  = duitku_config();
    $dt = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
    $r  = duitku_post('/paymentmethod/getpaymentmethod', [
        'merchantcode' => $c['merchant_code'],
        'amount'       => (string) $nominal,
        'datetime'     => $dt,
        'signature'    => hash('sha256', $c['merchant_code'] . $nominal . $dt . $c['api_key']),
    ]);
    $d = $r['data'];
    if (!$d || empty($d['paymentFee'])) {
        throw new Exception('Gagal mengambil metode pembayaran: ' . duitku_pesan_galat($d, $r['http'])
            . '. Periksa kode merchant, API key, dan mode (sandbox/production).');
    }
    return $d['paymentFee'];
}

/** Membuat pembayaran baru ke Duitku untuk satu transaksi. */
function duitku_buat(PDO $pdo, array $trx, string $metode, string $email, ?string $namaMetode = null): array
{
    $c = duitku_config();
    $nominal = (int) round((float) $trx['total_belanja']);
    if ($nominal < 1) {
        throw new Exception('Total transaksi tidak valid.');
    }

    $orderId = 'TRX' . (int) $trx['id_transaksi'] . '-' . time();
    $nama = trim((string) ($trx['nama_pelanggan'] ?? ''));
    $base = duitku_url_situs();

    $r = duitku_post('/v2/inquiry', [
        'merchantCode'    => $c['merchant_code'],
        'paymentAmount'   => $nominal,
        'paymentMethod'   => $metode,
        'merchantOrderId' => $orderId,
        'productDetails'  => 'Pembayaran transaksi #TRX-' . (int) $trx['id_transaksi'] . ' TokoKita',
        'email'           => $email,
        'customerVaName'  => mb_substr($nama !== '' ? $nama : 'TokoKita', 0, 20),
        'callbackUrl'     => $base . '/duitku_callback.php',
        'returnUrl'       => $base . '/duitku_return.php?merchantOrderId=' . rawurlencode($orderId),
        'signature'       => md5($c['merchant_code'] . $orderId . $nominal . $c['api_key']),
        'expiryPeriod'    => (int) $c['expiry_menit'],
    ]);

    $d = $r['data'];
    if (!$d || ($d['statusCode'] ?? '') !== '00') {
        throw new Exception('Duitku menolak permintaan: ' . duitku_pesan_galat($d, $r['http']));
    }

    $pdo->prepare("
        INSERT INTO tbl_pembayaran_duitku
            (id_transaksi, merchant_order_id, reference, metode, metode_nama, nominal, status, payment_url, va_number)
        VALUES (?, ?, ?, ?, ?, ?, 'menunggu', ?, ?)
    ")->execute([
        (int) $trx['id_transaksi'], $orderId, $d['reference'] ?? null, $metode, $namaMetode !== null ? mb_substr($namaMetode, 0, 100) : null, $nominal,
        $d['paymentUrl'] ?? null, $d['vaNumber'] ?? null,
    ]);

    return [
        'order_id'    => $orderId,
        'payment_url' => (string) ($d['paymentUrl'] ?? ''),
        'va'          => (string) ($d['vaNumber'] ?? ''),
    ];
}

/** Menanyakan status transaksi langsung ke Duitku. */
function duitku_cek_status(string $orderId): array
{
    $c = duitku_config();
    $r = duitku_post('/transactionStatus', [
        'merchantCode'    => $c['merchant_code'],
        'merchantOrderId' => $orderId,
        'signature'       => md5($c['merchant_code'] . $orderId . $c['api_key']),
    ]);
    return $r['data'] ?? [];
}

/** Menyimpan status ke database. Kode Duitku: 00 berhasil, 01 menunggu, 02 gagal/dibatalkan. */
function duitku_terapkan(PDO $pdo, string $orderId, string $kode, ?string $reference = null): string
{
    $status = $kode === '00' ? 'lunas' : ($kode === '02' ? 'gagal' : 'menunggu');

    if ($status === 'lunas') {
        $pdo->prepare("UPDATE tbl_pembayaran_duitku
                       SET status = 'lunas', dibayar = NOW(), reference = COALESCE(?, reference)
                       WHERE merchant_order_id = ? AND status <> 'lunas'")
            ->execute([$reference, $orderId]);
    } elseif ($status === 'gagal') {
        $u = $pdo->prepare("UPDATE tbl_pembayaran_duitku
                       SET status = 'gagal', reference = COALESCE(?, reference)
                       WHERE merchant_order_id = ? AND status = 'menunggu'");
        $u->execute([$reference, $orderId]);
        if ($u->rowCount() > 0) {
            duitku_kembalikan_stok($pdo, $orderId);
        }
    }

    $st = $pdo->prepare("SELECT status FROM tbl_pembayaran_duitku WHERE merchant_order_id = ?");
    $st->execute([$orderId]);
    return (string) ($st->fetchColumn() ?: $status);
}

/**
 * Mengembalikan stok pesanan pelanggan (metode_bayar = 'duitku') yang pembayarannya gagal/kedaluwarsa.
 * Transaksi kasir tidak disentuh. Stok dicocokkan lewat nama_produk karena detail transaksi tidak menyimpan id_produk.
 */
function duitku_kembalikan_stok(PDO $pdo, string $orderId): void
{
    try {
        $st = $pdo->prepare("SELECT id_transaksi FROM tbl_pembayaran_duitku WHERE merchant_order_id = ?");
        $st->execute([$orderId]);
        $idTrx = (int) $st->fetchColumn();
        if ($idTrx <= 0) return;

        $m = $pdo->prepare("SELECT metode_bayar FROM tbl_transaksi WHERE id_transaksi = ?");
        $m->execute([$idTrx]);
        if ((string) $m->fetchColumn() !== 'duitku') return;

        $aktif = $pdo->prepare("SELECT COUNT(*) FROM tbl_pembayaran_duitku WHERE id_transaksi = ? AND status IN ('menunggu','lunas')");
        $aktif->execute([$idTrx]);
        if ((int) $aktif->fetchColumn() > 0) return;

        $d = $pdo->prepare("SELECT nama_produk, jumlah FROM tbl_detail_transaksi WHERE id_transaksi = ?");
        $d->execute([$idTrx]);
        $rows = $d->fetchAll(PDO::FETCH_ASSOC);

        $punyaTrx = !$pdo->inTransaction();
        if ($punyaTrx) $pdo->beginTransaction();
        $up = $pdo->prepare("UPDATE tbl_produk SET stok = stok + ? WHERE nama_produk = ?");
        foreach ($rows as $r) {
            $up->execute([(int) $r['jumlah'], $r['nama_produk']]);
        }
        if ($punyaTrx) $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Duitku kembalikan stok: ' . $e->getMessage());
    }
}

/** True bila pesanan pelanggan sudah dibatalkan karena pembayaran gagal/kedaluwarsa (stok sudah dikembalikan). */
function duitku_pesanan_batal(PDO $pdo, array $trx): bool
{
    if (($trx['metode_bayar'] ?? '') !== 'duitku') return false;
    $st = $pdo->prepare("SELECT status FROM tbl_pembayaran_duitku WHERE id_transaksi = ?");
    $st->execute([(int) $trx['id_transaksi']]);
    $s = $st->fetchAll(PDO::FETCH_COLUMN);
    return $s && !in_array('lunas', $s, true) && !in_array('menunggu', $s, true) && in_array('gagal', $s, true);
}

/**
 * Cek ke Duitku untuk pembayaran 'menunggu' milik satu pelanggan yang sudah lewat masa berlaku.
 * Berguna karena Duitku tidak selalu mengirim callback untuk pembayaran yang kedaluwarsa.
 */
function duitku_sinkron_pelanggan(PDO $pdo, int $idPelanggan): void
{
    if (!duitku_siap()) return;
    duitku_siapkan_tabel($pdo);
    $menit = (int) duitku_config()['expiry_menit'] + 5;
    $st = $pdo->prepare("
        SELECT d.merchant_order_id, d.nominal
        FROM tbl_pembayaran_duitku d
        JOIN tbl_transaksi t ON t.id_transaksi = d.id_transaksi
        WHERE t.id_pelanggan = ? AND d.status = 'menunggu'
          AND d.dibuat < (NOW() - INTERVAL " . $menit . " MINUTE)
        LIMIT 5
    ");
    $st->execute([$idPelanggan]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        try {
            $x = duitku_cek_status($r['merchant_order_id']);
            if (!isset($x['statusCode'])) continue; // tidak ada jawaban: coba lagi nanti
            $kode = (string) $x['statusCode'];
            if ($kode === '00') {
                $amt = (int) ($x['amount'] ?? 0);
                if ($amt !== 0 && $amt !== (int) round((float) $r['nominal'])) continue;
                duitku_terapkan($pdo, $r['merchant_order_id'], '00', $x['reference'] ?? null);
            } else {
                duitku_terapkan($pdo, $r['merchant_order_id'], '02', $x['reference'] ?? null);
            }
        } catch (Throwable $e) {
            error_log('Duitku sinkron: ' . $e->getMessage());
        }
    }
}

/** Nama singkat metode untuk struk, berdasarkan kode Duitku (BR => BRI VA, I1 => BNI VA, dst). */
function duitku_nama_metode(string $kode, ?string $nama = null): string
{
    $peta = [
        'BC' => 'BCA VA',       'M2' => 'Mandiri VA',   'VA' => 'Maybank VA',
        'I1' => 'BNI VA',       'B1' => 'CIMB Niaga VA', 'BT' => 'Permata VA',
        'BR' => 'BRI VA',       'DM' => 'Danamon VA',   'BV' => 'BSI VA',
        'A1' => 'ATM Bersama VA', 'AG' => 'Artha Graha VA', 'NC' => 'Neo Commerce VA',
        'S1' => 'Sahabat Sampoerna VA',
        'OV' => 'OVO',          'SP' => 'ShopeePay',    'DA' => 'DANA',   'LA' => 'LinkAja',
        'NQ' => 'QRIS',         'GQ' => 'QRIS',         'SQ' => 'QRIS',
        'IR' => 'Indomaret',
    ];
    $kode = strtoupper(trim($kode));
    if (isset($peta[$kode])) return $peta[$kode];
    $nama = trim((string) $nama);
    return $nama !== '' ? $nama : 'Duitku (' . $kode . ')';
}

function duitku_label_status(?string $s): array
{
    switch ($s) {
        case 'lunas':    return ['Lunas', '#14532d', '#e4f5ea'];
        case 'menunggu': return ['Menunggu pembayaran', '#7a5a00', '#fff4d1'];
        case 'gagal':    return ['Gagal / dibatalkan', '#b42318', '#fdecea'];
        default:         return ['Belum dibayar online', '#5d6f6d', '#eef2f1'];
    }
}

function duitku_halaman_awal(string $judul): void
{
    $mode = duitku_produksi() ? 'PRODUCTION' : 'SANDBOX';
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
       . '<title>' . htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') . ' - TokoKita</title>'
       . '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">'
       . '<style>
*{box-sizing:border-box}body{margin:0;background:#f3f6f5;color:#12201f;font:14px/1.5 "Plus Jakarta Sans",Arial,sans-serif}
.top{background:#072f2e;color:#fff;padding:14px 24px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
.top b{font-size:17px}.top a{color:#ffc83d;text-decoration:none;font-weight:700;font-size:13px}
.mode{display:inline-block;padding:2px 10px;border-radius:99px;font-size:11px;font-weight:700;background:#ffc83d;color:#072f2e;margin-left:8px}
.wrap{max-width:900px;margin:24px auto;padding:0 16px}
.card{background:#fff;border:1px solid #d9e2e0;border-radius:18px;padding:22px;margin-bottom:18px}
h1{font-size:22px;margin:0 0 4px}h2{font-size:16px;margin:0 0 12px}.sub{color:#5d6f6d;margin:0 0 16px}
table{width:100%;border-collapse:collapse;font-size:13px}th{text-align:left;background:#f3f6f5;color:#5d6f6d;font-size:11px;text-transform:uppercase;padding:9px}
td{padding:10px 9px;border-bottom:1px solid #edf2f1}.r{text-align:right}
.btn{display:inline-block;padding:9px 16px;border-radius:10px;border:0;background:#0f5f5a;color:#fff;font:inherit;font-weight:700;cursor:pointer;text-decoration:none}
.btn.l{background:#fff;color:#12201f;border:1px solid #d9e2e0}.btn:hover{opacity:.9}
.badge{display:inline-block;padding:3px 10px;border-radius:99px;font-size:11px;font-weight:700}
.msg{padding:12px 14px;border-radius:12px;margin-bottom:16px;font-size:13px;line-height:1.5}
.err{background:#fdecea;color:#b42318}.ok{background:#e4f5ea;color:#14532d}.warn{background:#fff4d1;color:#7a5a00}
label{display:block;font-weight:700;margin:14px 0 6px}input[type=email]{width:100%;padding:11px;border:1.5px solid #d9e2e0;border-radius:10px;font:inherit}
.metode{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px}
.metode label{margin:0;font-weight:600;cursor:pointer}.metode input{position:absolute;opacity:0}
.metode span{display:flex;align-items:center;gap:10px;padding:12px;border:1.5px solid #d9e2e0;border-radius:12px;background:#fff;min-height:54px}
.metode img{width:38px;height:24px;object-fit:contain}
.metode input:checked+span{border-color:#0f5f5a;background:#eaf5f3}
.total{font-size:26px;font-weight:800;color:#0f5f5a}
dl{display:grid;grid-template-columns:150px 1fr;gap:6px 12px;margin:0}dt{color:#5d6f6d}dd{margin:0;font-weight:600}
</style></head><body>'
       . '<div class="top"><div><b>TokoKita - Pembayaran Online</b><span class="mode">' . $mode . '</span></div>'
       . '<a href="index.php">Kembali ke Dashboard</a></div><div class="wrap">';
}

function duitku_halaman_akhir(): void
{
    echo '</div></body></html>';
}