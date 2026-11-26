
<?php
// ==========================================================
// TOKOKITA - PROSES TRANSAKSI PENJUALAN
// AUTO PELANGGAN UMUM + UPDATE STOK + COMMIT / ROLLBACK
// ==========================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

// ==========================================================
// 1. INISIALISASI
// ==========================================================

$transaksiBerhasil = false;
$transactionId = 0;

try {

    // ======================================================
    // 2. AMBIL DATA FORM
    // ======================================================

    $customer = (int)($_POST['id_pelanggan'] ?? 0);
    $product  = (int)($_POST['id_produk'] ?? 0);
    $qty      = (int)($_POST['jumlah'] ?? 0);
    $date     = trim($_POST['tanggal'] ?? date('Y-m-d'));

    // ======================================================
    // 3. VALIDASI PRODUK DAN JUMLAH
    // ======================================================

    if ($product <= 0) {
        throw new Exception('Silakan scan barcode atau pilih produk.');
    }

    if ($qty <= 0) {
        throw new Exception('Jumlah pembelian minimal 1.');
    }

    // Validasi tanggal
    $tanggalObj = DateTime::createFromFormat('!Y-m-d', $date);

    if (!$tanggalObj || $tanggalObj->format('Y-m-d') !== $date) {
        throw new Exception('Format tanggal transaksi tidak valid.');
    }

    // ======================================================
    // 4. PELANGGAN OTOMATIS
    // ======================================================

    if ($customer <= 0) {

        $stmtCustomer = $pdo->prepare("
            SELECT id_pelanggan
            FROM tbl_pelanggan
            WHERE nama = ?
            LIMIT 1
        ");

        $stmtCustomer->execute(['Pelanggan Umum']);

        $customer = (int)$stmtCustomer->fetchColumn();

    }

    // Jika ID pelanggan tidak ditemukan, gunakan Pelanggan Umum
    $stmtCheckCustomer = $pdo->prepare("
        SELECT id_pelanggan
        FROM tbl_pelanggan
        WHERE id_pelanggan = ?
        LIMIT 1
    ");

    $stmtCheckCustomer->execute([$customer]);

    if (!$stmtCheckCustomer->fetchColumn()) {

        $stmtCustomer = $pdo->prepare("
            SELECT id_pelanggan
            FROM tbl_pelanggan
            WHERE nama = ?
            LIMIT 1
        ");

        $stmtCustomer->execute(['Pelanggan Umum']);

        $customer = (int)$stmtCustomer->fetchColumn();

    }

    if ($customer <= 0) {
        throw new Exception(
            'Pelanggan Umum belum tersedia. Silakan buat terlebih dahulu di Data Pelanggan.'
        );
    }

    // ======================================================
    // 5. MULAI TRANSAKSI DATABASE
    // ======================================================

    $pdo->beginTransaction();

    // ======================================================
    // 6. AMBIL DATA PRODUK DAN KUNCI STOK
    // ======================================================

    $stmtProduct = $pdo->prepare("
        SELECT *
        FROM tbl_produk
        WHERE id_produk = ?
        FOR UPDATE
    ");

    $stmtProduct->execute([$product]);

    $item = $stmtProduct->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        throw new Exception('Produk tidak ditemukan.');
    }

    // ======================================================
    // 7. VALIDASI STOK
    // ======================================================

    $stokTersedia = (int)$item['stok'];

    if ($stokTersedia <= 0) {
        throw new Exception('Stok produk sudah habis.');
    }

    if ($stokTersedia < $qty) {

        throw new Exception(
            'Stok produk ' . $item['nama_produk'] .
            ' tidak mencukupi. Stok tersedia: ' .
            $stokTersedia
        );

    }

    // ======================================================
    // 8. HITUNG TOTAL BELANJA
    // ======================================================

    $namaProduk = $item['nama_produk'];
    $harga      = (float)$item['harga'];
    $total      = $harga * $qty;

    if ($harga < 0) {
        throw new Exception('Harga produk tidak valid.');
    }

    // ======================================================
    // 9. SIMPAN DATA TRANSAKSI
    // ======================================================

    $stmtTransaction = $pdo->prepare("
        INSERT INTO tbl_transaksi
        (
            tanggal,
            id_pelanggan,
            total_belanja
        )
        VALUES (?, ?, ?)
    ");

    $stmtTransaction->execute([
        $date,
        $customer,
        $total
    ]);

    $transactionId = (int)$pdo->lastInsertId();

    if ($transactionId <= 0) {
        throw new Exception('Gagal membuat nomor transaksi.');
    }

    // ======================================================
    // 10. SIMPAN DETAIL TRANSAKSI
    // Tidak menggunakan id_produk
    // ======================================================

    $stmtDetail = $pdo->prepare("
        INSERT INTO tbl_detail_transaksi
        (
            id_transaksi,
            nama_produk,
            jumlah,
            harga
        )
        VALUES (?, ?, ?, ?)
    ");

    $stmtDetail->execute([
        $transactionId,
        $namaProduk,
        $qty,
        $harga
    ]);

    // ======================================================
    // 11. KURANGI STOK PRODUK
    // ======================================================

    $stmtUpdateStock = $pdo->prepare("
        UPDATE tbl_produk
        SET stok = stok - ?
        WHERE id_produk = ?
        AND stok >= ?
    ");

    $stmtUpdateStock->execute([
        $qty,
        $product,
        $qty
    ]);

    if ($stmtUpdateStock->rowCount() !== 1) {
        throw new Exception('Gagal memperbarui stok produk.');
    }

    // ======================================================
    // 12. CATAT RIWAYAT AKTIVITAS
    // ======================================================

    log_activity(
        $pdo,
        "Transaksi #{$transactionId} dibuat, produk {$namaProduk}, jumlah {$qty}, total " .
        number_format($total, 2, '.', '')
    );

    // ======================================================
    // 13. SIMPAN PERUBAHAN
    // ======================================================

    $pdo->commit();

    $transaksiBerhasil = true;

    // ======================================================
    // 14. PESAN BERHASIL
    // ======================================================

    set_flash(
        'success',
        "Transaksi #{$transactionId} berhasil disimpan. Total: " .
        rupiah($total)
    );

} catch (Throwable $e) {

    // ======================================================
    // 15. BATALKAN SEMUA PERUBAHAN JIKA ERROR
    // ======================================================

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    set_flash(
        'danger',
        'Transaksi gagal dan perubahan dibatalkan (ROLLBACK): ' .
        $e->getMessage()
    );

}

// ==========================================================
// 16. ARAHKAN KE STRUK JIKA BERHASIL
// ==========================================================

if ($transaksiBerhasil && $transactionId > 0) {

    header(
        'Location: ../struk.php?id=' . $transactionId
    );

    exit;

}

// Jika gagal, kembali ke halaman transaksi
redirect('../index.php?page=transaksi');

