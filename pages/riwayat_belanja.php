<?php
// =============================================
// TOKOKITA - RIWAYAT BELANJA PELANGGAN
// Dipanggil melalui index.php
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (strtolower(trim((string) ($_SESSION['admin_role'] ?? ''))) !== 'pelanggan') {
    echo '<div class="alert alert-danger">Akses ditolak.</div>';
    return;
}

$idPelanggan = (int) ($_SESSION['id_pelanggan'] ?? 0);

require_once __DIR__ . '/../config/duitku_helper.php';

$transaksi = [];
$detail = [];
$totalBelanja = 0;
$galat = '';

try {
    duitku_siapkan_tabel($pdo);
    duitku_sinkron_pelanggan($pdo, $idPelanggan);

    $stmt = $pdo->prepare("
        SELECT t.*,
            (SELECT d.status FROM tbl_pembayaran_duitku d WHERE d.id_transaksi = t.id_transaksi ORDER BY d.id DESC LIMIT 1) AS status_duitku,
            (SELECT d.payment_url FROM tbl_pembayaran_duitku d WHERE d.id_transaksi = t.id_transaksi ORDER BY d.id DESC LIMIT 1) AS url_duitku,
            (SELECT d.merchant_order_id FROM tbl_pembayaran_duitku d WHERE d.id_transaksi = t.id_transaksi ORDER BY d.id DESC LIMIT 1) AS order_duitku
        FROM tbl_transaksi t
        WHERE t.id_pelanggan = ?
        ORDER BY t.id_transaksi DESC
    ");
    $stmt->execute([$idPelanggan]);
    $transaksi = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($transaksi as $t) {
        $totalBelanja += (float) ($t['total_belanja'] ?? 0);
    }
} catch (PDOException $e) {
    error_log('Riwayat belanja: ' . $e->getMessage());
    $galat = 'Riwayat belanja gagal dimuat. Silakan coba lagi.';
}

// Rincian barang per transaksi (jika tabel detail dapat dibaca)
if ($transaksi) {
    try {
        $ids = array_map(fn($t) => (int) $t['id_transaksi'], $transaksi);
        $in = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $pdo->prepare("
            SELECT id_transaksi, nama_produk, jumlah, harga
            FROM tbl_detail_transaksi
            WHERE id_transaksi IN ($in)
        ");
        $stmt->execute($ids);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $d) {
            $detail[(int) $d['id_transaksi']][] = $d;
        }
    } catch (PDOException $e) {
        error_log('Rincian riwayat belanja: ' . $e->getMessage());
    }
}

$formatRupiah = fn($angka) => 'Rp ' . number_format((float) $angka, 0, ',', '.');
?>

<style>
.riwayat-detail summary {
    cursor: pointer;
    color: #0f5f5a;
    font-weight: 700;
    font-size: 12px;
    list-style: none;
}
.riwayat-detail summary::-webkit-details-marker { display: none; }
.riwayat-detail[open] summary { margin-bottom: 10px; }
.riwayat-item {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 6px 0;
    font-size: 12px;
    border-bottom: 1px dashed #d9e2e0;
}
.riwayat-item:last-child { border-bottom: 0; }
</style>

<div class="page-dashboard">

    <?php if ($galat !== ''): ?>
        <div class="alert alert-danger"><?= e($galat) ?></div>
    <?php endif; ?>

    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon" style="background:#eaf5f3;color:#0f5f5a;">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
            <h3><?= number_format(count($transaksi)) ?></h3>
            <p>Total Transaksi</p>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon" style="background:#fff4d1;color:#8a6500;">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
            <h3 style="font-size:20px;"><?= $formatRupiah($totalBelanja) ?></h3>
            <p>Total Belanja</p>
        </div>
    </div>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div>
                <h3>Riwayat Belanja</h3>
                <p>Semua pesanan Anda, dari yang terbaru.</p>
            </div>
            <span class="panel-icon"><i class="bi bi-clock-history"></i></span>
        </div>

        <?php if ($transaksi): ?>

            <div class="table-responsive-custom">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>No. Transaksi</th>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Total</th>
                            <th>Pembayaran</th>
                            <th class="text-end">Struk</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksi as $t): ?>
                            <?php $idT = (int) $t['id_transaksi']; ?>
                            <tr>
                                <td><strong>#<?= $idT ?></strong></td>
                                <td>
                                    <?= !empty($t['tanggal']) && strtotime($t['tanggal'])
                                        ? e(date('d-m-Y', strtotime($t['tanggal'])))
                                        : '-' ?>
                                </td>
                                <td>
                                    <?php if (!empty($detail[$idT])): ?>
                                        <details class="riwayat-detail">
                                            <summary><?= count($detail[$idT]) ?> jenis barang</summary>
                                            <?php foreach ($detail[$idT] as $d): ?>
                                                <div class="riwayat-item">
                                                    <span><?= e($d['nama_produk']) ?> &times; <?= (int) $d['jumlah'] ?></span>
                                                    <span><?= $formatRupiah((float) $d['harga'] * (int) $d['jumlah']) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </details>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= $formatRupiah($t['total_belanja'] ?? 0) ?></strong></td>
                                <td>
                                    <?php
                                    $metodeT = (string) ($t['metode_bayar'] ?? 'tunai');
                                    if ($metodeT === 'duitku'):
                                        [$lblS, $fgS, $bgS] = duitku_label_status($t['status_duitku'] ?? null);
                                        ?>
                                        <span style="display:inline-block;padding:3px 10px;border-radius:99px;font-size:11px;font-weight:700;color:<?= $fgS ?>;background:<?= $bgS ?>"><?= e($lblS) ?></span>
                                        <?php if (($t['status_duitku'] ?? null) === 'menunggu'): ?>
                                            <div class="mt-2 d-flex flex-wrap gap-1">
                                                <?php if (!empty($t['url_duitku'])): ?>
                                                    <a href="<?= e($t['url_duitku']) ?>" class="dashboard-button dashboard-button-primary">Bayar Sekarang</a>
                                                <?php endif; ?>
                                                <a href="duitku_return.php?merchantOrderId=<?= rawurlencode((string) $t['order_duitku']) ?>" class="dashboard-button dashboard-button-light">Cek Status</a>
                                            </div>
                                        <?php elseif (empty($t['status_duitku'])): ?>
                                            <div class="mt-2">
                                                <a href="duitku_bayar.php?id=<?= $idT ?>" class="dashboard-button dashboard-button-primary">Bayar Sekarang</a>
                                            </div>
                                        <?php endif; ?>
                                    <?php elseif ($metodeT === 'qris'): ?>
                                        <span class="text-muted">QRIS</span>
                                    <?php else: ?>
                                        <span class="text-muted">Bayar di kasir</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="struk.php?id=<?= $idT ?>" target="_blank" rel="noopener"
                                       class="dashboard-button dashboard-button-light">
                                        <i class="bi bi-printer"></i> Cetak
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="dashboard-empty">
                <i class="bi bi-receipt-cutoff"></i>
                Belum ada transaksi. Riwayat belanja Anda akan muncul di sini.
                <div class="mt-3">
                    <a href="index.php?page=katalog" class="dashboard-button dashboard-button-primary">
                        <i class="bi bi-shop"></i>
                        Lihat Katalog
                    </a>
                </div>
            </div>

        <?php endif; ?>
    </section>

</div>