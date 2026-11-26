<?php
// ==================================================================
// DUITKU - KONFIGURASI DAN FUNGSI PEMBAYARAN
// Isi lima nilai pertama dari dashboard Duitku Anda.
// JANGAN kirim API key ke siapa pun (termasuk lewat chat).
// ==================================================================

const DUITKU_KODE_MERCHANT = 'DS38608';        // contoh: DXXXX
const DUITKU_API_KEY       = 'ISI_API_KEY';
const DUITKU_SANDBOX       = true;                       // ganti false saat sudah produksi
const DUITKU_BASE_URL      = 'http://localhost/tokoku';  // alamat web ini, tanpa "/" di akhir
const DUITKU_METODE        = ['qris' => 'SP'];           // pilihan di keranjang => kode metode Duitku
                                                         // pakai kode yang sama dengan proyek Duitku Anda yang sudah jalan
const DUITKU_EMAIL_DEFAULT = 'pelanggan@tokokita.com';   // Duitku mewajibkan email; dipakai bila pelanggan tak punya
const DUITKU_MASA_BAYAR    = 30;                         // menit
const DUITKU_VERIFIKASI_SSL = true;                      // biarkan true; lihat catatan XAMPP bila gagal terhubung

// ------------------------------------------------------------------
// KIRIM PERMINTAAN KE DUITKU
// ------------------------------------------------------------------

function duitku_host(): string
{
    return DUITKU_SANDBOX ? 'https://sandbox.duitku.com' : 'https://passport.duitku.com';
}

function duitku_kirim(string $path, array $data): array
{
    $ch = curl_init(duitku_host() . $path);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($data),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => DUITKU_VERIFIKASI_SSL,
        CURLOPT_SSL_VERIFYHOST => DUITKU_VERIFIKASI_SSL ? 2 : 0,
    ]);

    $body = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $galat = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        throw new RuntimeException('Tidak dapat terhubung ke Duitku: ' . $galat);
    }

    $json = json_decode($body, true);

    if ($http !== 200 || !is_array($json)) {
        $pesan = is_array($json) ? ($json['Message'] ?? $json['statusMessage'] ?? '') : '';
        throw new RuntimeException('Duitku menolak permintaan (HTTP ' . $http . '). ' . $pesan);
    }

    return $json;
}

/** Buat transaksi di Duitku. Mengembalikan reference, paymentUrl, qrString, vaNumber. */
function duitku_inquiry(string $orderId, int $jumlah, string $kodeMetode, string $produk, string $namaPelanggan): array
{
    $hasil = duitku_kirim('/webapi/api/merchant/v2/inquiry', [
        'merchantCode'    => DUITKU_KODE_MERCHANT,
        'paymentAmount'   => $jumlah,
        'paymentMethod'   => $kodeMetode,
        'merchantOrderId' => $orderId,
        'productDetails'  => mb_substr($produk, 0, 250),
        'customerVaName'  => mb_substr($namaPelanggan, 0, 20),
        'email'           => DUITKU_EMAIL_DEFAULT,
        'callbackUrl'     => DUITKU_BASE_URL . '/duitku_callback.php',
        'returnUrl'       => DUITKU_BASE_URL . '/bayar.php',
        'expiryPeriod'    => DUITKU_MASA_BAYAR,
        'signature'       => md5(DUITKU_KODE_MERCHANT . $orderId . $jumlah . DUITKU_API_KEY),
    ]);

    if (($hasil['statusCode'] ?? '') !== '00') {
        throw new RuntimeException('Duitku: ' . ($hasil['statusMessage'] ?? 'transaksi gagal dibuat.'));
    }

    return $hasil;
}

/** Tanya status transaksi LANGSUNG ke Duitku (tidak perlu callback). */
function duitku_status(string $orderId): array
{
    return duitku_kirim('/webapi/api/merchant/transactionStatus', [
        'merchantCode'    => DUITKU_KODE_MERCHANT,
        'merchantOrderId' => $orderId,
        'signature'       => md5(DUITKU_KODE_MERCHANT . $orderId . DUITKU_API_KEY),
    ]);
}

// ------------------------------------------------------------------
// DATA PEMBAYARAN
// ------------------------------------------------------------------

function duitku_ambil(PDO $pdo, string $orderId): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM tbl_pembayaran WHERE order_id = ? LIMIT 1");
    $stmt->execute([$orderId]);
    $baris = $stmt->fetch(PDO::FETCH_ASSOC);

    return $baris ?: null;
}

/**
 * Pembayaran lunas -> buat transaksi dan kurangi stok.
 * Aman dipanggil berkali-kali (callback dan polling bisa bersamaan):
 * baris dikunci, dan hanya diproses sekali.
 */
function duitku_selesaikan(PDO $pdo, string $orderId): array
{
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("SELECT * FROM tbl_pembayaran WHERE order_id = ? FOR UPDATE");
        $stmt->execute([$orderId]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$p) {
            $pdo->rollBack();
            return ['ok' => false, 'pesan' => 'Pesanan tidak ditemukan.'];
        }

        if ($p['status'] === 'lunas') {
            $pdo->commit();
            return ['ok' => true, 'baru' => false, 'id_transaksi' => (int) $p['id_transaksi']];
        }

        $items = json_decode((string) $p['keranjang'], true) ?: [];

        // Periksa stok (terkunci) sebelum membuat transaksi
        $kurang = '';
        foreach ($items as $it) {
            $s = $pdo->prepare("SELECT stok FROM tbl_produk WHERE id_produk = ? FOR UPDATE");
            $s->execute([(int) $it['id']]);
            $stok = $s->fetchColumn();

            if ($stok === false || (int) $stok < (int) $it['qty']) {
                $kurang = $it['nama'];
                break;
            }
        }

        if ($kurang !== '') {
            // Uang sudah masuk tetapi stok habis: tandai agar ditangani manual (refund/penyesuaian)
            $pdo->prepare("
                UPDATE tbl_pembayaran
                SET status = 'lunas', dibayar_pada = NOW(),
                    catatan = ?
                WHERE order_id = ?
            ")->execute(['Stok ' . $kurang . ' tidak cukup. Perlu penanganan manual.', $orderId]);
            $pdo->commit();

            return ['ok' => false, 'perlu_tindak' => true, 'pesan' => 'Pembayaran diterima, tetapi stok ' . $kurang . ' tidak cukup. Hubungi kasir.'];
        }

        $pdo->prepare("INSERT INTO tbl_transaksi (id_pelanggan, tanggal, total_belanja) VALUES (?, CURDATE(), ?)")
            ->execute([(int) $p['id_pelanggan'], (float) $p['jumlah']]);
        $idTransaksi = (int) $pdo->lastInsertId();

        $detail = $pdo->prepare("INSERT INTO tbl_detail_transaksi (id_transaksi, nama_produk, jumlah, harga) VALUES (?, ?, ?, ?)");
        $stok = $pdo->prepare("UPDATE tbl_produk SET stok = stok - ? WHERE id_produk = ?");

        foreach ($items as $it) {
            $detail->execute([$idTransaksi, $it['nama'], (int) $it['qty'], (float) $it['harga']]);
            $stok->execute([(int) $it['qty'], (int) $it['id']]);
        }

        $pdo->prepare("
            UPDATE tbl_pembayaran
            SET status = 'lunas', id_transaksi = ?, dibayar_pada = NOW()
            WHERE order_id = ?
        ")->execute([$idTransaksi, $orderId]);

        $pdo->commit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Duitku selesaikan ' . $orderId . ': ' . $e->getMessage());
        return ['ok' => false, 'pesan' => 'Gagal menyimpan transaksi.'];
    }

    if (function_exists('log_activity')) {
        try {
            log_activity($pdo, 'Pembayaran Duitku ' . $orderId . ' lunas, transaksi #' . $idTransaksi);
        } catch (Throwable $e) {
            error_log('log_activity: ' . $e->getMessage());
        }
    }

    return ['ok' => true, 'baru' => true, 'id_transaksi' => $idTransaksi];
}

/** Sinkronkan status pesanan dengan Duitku, lalu kembalikan data terbaru. */
function duitku_sinkron(PDO $pdo, string $orderId): ?array
{
    $p = duitku_ambil($pdo, $orderId);

    if (!$p || $p['status'] !== 'pending') {
        return $p;
    }

    try {
        $s = duitku_status($orderId);
        $kode = (string) ($s['statusCode'] ?? '');
        $umur = time() - strtotime((string) $p['dibuat_pada']);

        if ($kode === '00') {
            $nominalDuitku = (int) round((float) ($s['amount'] ?? 0));
            if ($nominalDuitku === (int) round((float) $p['jumlah'])) {
                duitku_selesaikan($pdo, $orderId);
            } else {
                error_log('Duitku ' . $orderId . ': nominal tidak cocok (' . $nominalDuitku . ' vs ' . $p['jumlah'] . ')');
            }
        } elseif ($kode === '02' && $umur > 60) {
            $pdo->prepare("UPDATE tbl_pembayaran SET status = 'gagal' WHERE order_id = ? AND status = 'pending'")
                ->execute([$orderId]);
        } elseif (time() > strtotime((string) $p['expired_at']) + 300) {
            $pdo->prepare("UPDATE tbl_pembayaran SET status = 'kedaluwarsa' WHERE order_id = ? AND status = 'pending'")
                ->execute([$orderId]);
        }
    } catch (Throwable $e) {
        error_log('Duitku sinkron ' . $orderId . ': ' . $e->getMessage());
    }

    return duitku_ambil($pdo, $orderId);
}