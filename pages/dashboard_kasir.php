<?php
// ======================================================
// pages/dashboard_kasir.php
// Dashboard kasir. Dipanggil dari index.php, jadi variabel $pdo,
// $namaPengguna, $rolePengguna dan semua class CSS customer-* sudah tersedia.
// ======================================================

$idKasir = idLogin();

$totalTransaksi = 0;
$omzetHariIni = 0;
$transaksiHariIni = 0;
$stokMenipis = 0;
$transaksiTerbaru = [];

try {
    $ringkas = $pdo->query("
        SELECT
            COUNT(*) AS total_transaksi,
            COALESCE(SUM(CASE WHEN tanggal = CURDATE() THEN total_belanja END), 0) AS omzet_hari_ini,
            COALESCE(SUM(CASE WHEN tanggal = CURDATE() THEN 1 ELSE 0 END), 0) AS transaksi_hari_ini
        FROM tbl_transaksi
    ")->fetch(PDO::FETCH_ASSOC);

    $totalTransaksi = (int) ($ringkas['total_transaksi'] ?? 0);
    $omzetHariIni = (float) ($ringkas['omzet_hari_ini'] ?? 0);
    $transaksiHariIni = (int) ($ringkas['transaksi_hari_ini'] ?? 0);

    $stokMenipis = (int) $pdo->query("
        SELECT COUNT(*) FROM tbl_produk WHERE stok <= 10
    ")->fetchColumn();

    $transaksiTerbaru = $pdo->query("
        SELECT t.*, p.nama_pelanggan
        FROM tbl_transaksi t
        LEFT JOIN tbl_pelanggan p ON p.id_pelanggan = t.id_pelanggan
        ORDER BY t.id_transaksi DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Dashboard kasir: ' . $e->getMessage());
}

$inisial = strtoupper(substr($namaPengguna, 0, 2));

$detailProfil = [
    'ID Kasir'            => '#' . $idKasir,
    'Nama Lengkap'        => $namaPengguna,
    'Hak Akses'           => ucfirst($rolePengguna),
    'Transaksi Hari Ini'  => number_format($transaksiHariIni) . ' transaksi',
    'Produk Stok Menipis' => number_format($stokMenipis) . ' produk',
];
?>

<section class="customer-welcome">
    <h2>
        Halo, <?= e($namaPengguna) ?>!
        <i class="bi bi-hand-thumbs-up"></i>
    </h2>
    <p>
        Selamat datang di TokoKita.
        Kelola pelanggan dan proses transaksi penjualan dari sini.
    </p>
    <i class="bi bi-shop welcome-icon"></i>
</section>

<section class="customer-stats">

    <div class="customer-stat">
        <div class="customer-stat-icon blue-bg">
            <i class="bi bi-receipt"></i>
        </div>
        <div>
            <small>Total Transaksi</small>
            <strong><?= number_format($totalTransaksi) ?></strong>
        </div>
    </div>

    <div class="customer-stat">
        <div class="customer-stat-icon green-bg">
            <i class="bi bi-wallet2"></i>
        </div>
        <div>
            <small>Omzet Hari Ini</small>
            <strong><?= rupiah($omzetHariIni) ?></strong>
        </div>
    </div>

    <div class="customer-stat">
        <div class="customer-stat-icon purple-bg">
            <i class="bi bi-person-vcard"></i>
        </div>
        <div>
            <small>ID Kasir</small>
            <strong>#<?= e($idKasir) ?></strong>
        </div>
    </div>

</section>

<section class="customer-content">

    <div class="customer-panel">
        <h3>
            <i class="bi bi-person-circle text-primary"></i>
            Profil Saya
        </h3>

        <div class="customer-profile-icon"><?= e($inisial) ?></div>

        <div class="customer-profile-name"><?= e($namaPengguna) ?></div>

        <div class="customer-profile-role">
            <i class="bi bi-patch-check-fill"></i>
            Akun Kasir
        </div>

        <?php foreach ($detailProfil as $label => $nilai): ?>
            <div class="customer-detail">
                <small><?= e($label) ?></small>
                <strong><?= e((string) $nilai) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="customer-panel">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h3 class="mb-0">
                <i class="bi bi-clock-history text-primary"></i>
                Transaksi Terbaru
            </h3>
            <a href="index.php?page=transaksi" class="dashboard-button dashboard-button-primary">
                <i class="bi bi-cart-plus-fill"></i>
                Transaksi Baru
            </a>
        </div>

        <?php if ($transaksiTerbaru): ?>

            <div class="table-responsive">
                <table class="customer-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Total Belanja</th>
                            <th>Status</th>
                            <th>Struk</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksiTerbaru as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <?php
                                    $tanggal = $item['tanggal'] ?? '';
                                    echo $tanggal && strtotime($tanggal)
                                        ? e(date('d-m-Y', strtotime($tanggal)))
                                        : '-';
                                    ?>
                                </td>
                                <td><?= e($item['nama_pelanggan'] ?? '-') ?></td>
                                <td><strong><?= rupiah($item['total_belanja'] ?? 0) ?></strong></td>
                                <td>
                                    <span class="customer-status">
                                        <?= e(ucfirst($item['status'] ?? 'Selesai')) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="struk.php?id=<?= (int) $item['id_transaksi'] ?>"
                                       target="_blank" rel="noopener">
                                        <i class="bi bi-printer"></i> Cetak
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="customer-empty">
                <i class="bi bi-receipt-cutoff"></i>
                <strong>Belum Ada Transaksi</strong>
                <p class="mb-0 mt-2">Transaksi yang Anda proses akan muncul di sini.</p>
            </div>

        <?php endif; ?>
    </div>

</section>