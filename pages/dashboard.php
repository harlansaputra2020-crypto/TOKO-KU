<?php
// =============================================
// DASHBOARD TOKOKITA
// Halaman ini dimuat oleh index.php?page=dashboard
// =============================================

// PENGAMAN: jika dibuka langsung (tanpa lewat index.php), alihkan ke router.
if (!isset($pdo)) {
    header('Location: /tokoku/index.php?page=dashboard');
    exit;
}

$totalPelanggan = (int) $pdo
    ->query("SELECT COUNT(*) FROM tbl_pelanggan")
    ->fetchColumn();

$totalProduk = (int) $pdo
    ->query("SELECT COUNT(*) FROM tbl_produk")
    ->fetchColumn();

$totalStok = (int) $pdo
    ->query("SELECT COALESCE(SUM(stok), 0) FROM tbl_produk")
    ->fetchColumn();

$totalTransaksi = 0;
$totalPenjualan = 0;
$transaksiHariIni = 0;

// Ambil statistik jika tabel transaksi tersedia
try {
    $totalTransaksi = (int) $pdo
        ->query("SELECT COUNT(*) FROM tbl_transaksi")
        ->fetchColumn();

    $totalPenjualan = (float) $pdo
        ->query("SELECT COALESCE(SUM(total_belanja), 0) FROM tbl_transaksi")
        ->fetchColumn();

    $stmtHari = $pdo->prepare("
        SELECT COUNT(*)
        FROM tbl_transaksi
        WHERE DATE(tanggal) = CURDATE()
    ");
    $stmtHari->execute();
    $transaksiHariIni = (int) $stmtHari->fetchColumn();

} catch (PDOException $e) {
    error_log('Dashboard transaksi: ' . $e->getMessage());
}

// Ambil transaksi terbaru
$transaksiTerbaru = [];

try {
    $stmt = $pdo->query("
        SELECT *
        FROM tbl_transaksi
        ORDER BY tanggal DESC
        LIMIT 5
    ");

    $transaksiTerbaru = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('Riwayat transaksi: ' . $e->getMessage());
}

$isKasir = ($_SESSION['admin_role'] ?? '') === 'kasir';

$formatRupiah = function ($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
};
?>

<style>
.dashboard-welcome {
    background: linear-gradient(120deg, #0f5f5a, #072f2e);
    border-radius: 18px;
    padding: 27px;
    color: white;
    margin-bottom: 25px;
    position: relative;
    overflow: hidden;
}

.dashboard-welcome h2 {
    font-size: 23px;
    font-weight: 800;
    margin-bottom: 8px;
}

.dashboard-welcome p {
    color: #b9d3d0;
    margin-bottom: 0;
    font-size: 13px;
}

.dashboard-welcome i {
    position: absolute;
    right: 35px;
    top: 20px;
    font-size: 100px;
    opacity: .13;
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 17px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border: 1px solid #eef0f4;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 3px 15px rgba(15,23,42,.035);
}

.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 17px;
}

.stat-icon {
    width: 43px;
    height: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    font-size: 20px;
}

.stat-card h3 {
    font-size: 23px;
    font-weight: 800;
    color: #12201f;
    margin-bottom: 4px;
}

.stat-card p {
    font-size: 12px;
    color: #6b7280;
    margin: 0;
}

.dashboard-panel {
    background: white;
    border: 1px solid #eef0f4;
    border-radius: 15px;
    padding: 21px;
    margin-bottom: 20px;
    box-shadow: 0 3px 15px rgba(15,23,42,.035);
}

.panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
    gap: 10px;
}

.panel-heading h4 {
    font-size: 16px;
    font-weight: 750;
    margin: 0;
    color: #12201f;
}

.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 13px;
}

.quick-action {
    display: flex;
    align-items: center;
    gap: 12px;
    border: 1px solid #eef0f4;
    padding: 15px;
    border-radius: 12px;
    color: #1f2937;
    text-decoration: none;
    transition: .2s;
}

.quick-action:hover {
    border-color: #0f5f5a;
    background: #eaf5f3;
    color: #0f5f5a;
    transform: translateY(-2px);
}

.quick-action i {
    font-size: 22px;
    color: #0f5f5a;
}

.quick-action strong {
    display: block;
    font-size: 13px;
}

.quick-action small {
    color: #9ca3af;
    font-size: 11px;
}

.dashboard-table {
    width: 100%;
    border-collapse: collapse;
}

.dashboard-table th {
    background: #f3f6f5;
    color: #64748b;
    font-size: 11px;
    text-transform: uppercase;
    padding: 12px;
    text-align: left;
}

.dashboard-table td {
    padding: 13px 12px;
    font-size: 12px;
    border-bottom: 1px solid #f1f5f9;
}

.empty-state {
    padding: 30px 15px;
    text-align: center;
    color: #94a3b8;
}

@media(max-width: 600px) {
    .dashboard-welcome {
        padding: 22px;
    }

    .dashboard-welcome h2 {
        font-size: 19px;
    }

    .dashboard-table {
        min-width: 550px;
    }

    .table-responsive-custom {
        overflow-x: auto;
    }
}
</style>

<!-- SAMBUTAN -->
<div class="dashboard-welcome">

    <i class="bi bi-shop"></i>

    <h2>
        Halo, <?= htmlspecialchars($_SESSION['admin_nama'] ?? 'Pengguna') ?>!
    </h2>

    <p>
        Selamat datang di <?= $isKasir ? 'Dashboard Kasir' : 'Dashboard Admin' ?> TokoKita.
        Semoga aktivitas toko hari ini berjalan lancar.
    </p>

</div>

<!-- STATISTIK -->
<div class="dashboard-stats">

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon" style="background:#eaf5f3;color:#0f5f5a;">
                <i class="bi bi-people-fill"></i>
            </div>
        </div>

        <h3><?= number_format($totalPelanggan) ?></h3>
        <p>Total Pelanggan</p>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon" style="background:#fff4d1;color:#8a6500;">
                <i class="bi bi-receipt"></i>
            </div>
        </div>

        <h3><?= number_format($totalTransaksi) ?></h3>
        <p>Total Transaksi</p>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon" style="background:#fff7ed;color:#ea580c;">
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>

        <h3 style="font-size:19px;">
            <?= $formatRupiah($totalPenjualan) ?>
        </h3>
        <p>Total Penjualan</p>
    </div>

    <?php if (!$isKasir): ?>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon" style="background:#dcefec;color:#072f2e;">
                <i class="bi bi-box-seam"></i>
            </div>
        </div>

        <h3><?= number_format($totalProduk) ?></h3>
        <p>Total Jenis Produk</p>
    </div>
    <?php else: ?>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon" style="background:#dcefec;color:#072f2e;">
                <i class="bi bi-calendar-check"></i>
            </div>
        </div>

        <h3><?= number_format($transaksiHariIni) ?></h3>
        <p>Transaksi Hari Ini</p>
    </div>
    <?php endif; ?>

</div>

<!-- AKSES CEPAT -->
<div class="dashboard-panel">

    <div class="panel-heading">
        <h4>Akses Cepat</h4>
        <span class="text-muted" style="font-size:11px;">
            Menu utama
        </span>
    </div>

    <div class="quick-actions">

        <a href="index.php?page=pelanggan" class="quick-action">
            <i class="bi bi-person-plus-fill"></i>
            <div>
                <strong>Data Pelanggan</strong>
                <small>Kelola pelanggan</small>
            </div>
        </a>

        <a href="index.php?page=transaksi" class="quick-action">
            <i class="bi bi-cart-plus-fill"></i>
            <div>
                <strong>Buat Transaksi</strong>
                <small>Proses penjualan</small>
            </div>
        </a>

        <?php if (!$isKasir): ?>

        <a href="index.php?page=produk" class="quick-action">
            <i class="bi bi-box-seam-fill"></i>
            <div>
                <strong>Manajemen Produk</strong>
                <small>Kelola persediaan</small>
            </div>
        </a>

        <a href="index.php?page=laporan" class="quick-action">
            <i class="bi bi-bar-chart-fill"></i>
            <div>
                <strong>Laporan Penjualan</strong>
                <small>Lihat laporan toko</small>
            </div>
        </a>

        <?php endif; ?>

    </div>

</div>

<!-- TRANSAKSI TERBARU -->
<div class="dashboard-panel">

    <div class="panel-heading">
        <h4>Transaksi Terbaru</h4>

        <a href="index.php?page=transaksi"
           class="text-primary text-decoration-none"
           style="font-size:12px;">
            Lihat Transaksi
            <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <?php if (!empty($transaksiTerbaru)): ?>

        <div class="table-responsive-custom">

            <table class="dashboard-table">

                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>Tanggal</th>
                        <th>ID Pelanggan</th>
                        <th>Total Belanja</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($transaksiTerbaru as $trx): ?>

                    <tr>
                        <td>
                            <strong>
                                #<?= htmlspecialchars((string)($trx['id_transaksi'] ?? '-')) ?>
                            </strong>
                        </td>

                        <td>
                            <?= !empty($trx['tanggal'])
                                ? date('d M Y H:i', strtotime($trx['tanggal']))
                                : '-' ?>
                        </td>

                        <td>
                            <?= htmlspecialchars((string)($trx['id_pelanggan'] ?? '-')) ?>
                        </td>

                        <td>
                            <strong>
                                <?= $formatRupiah($trx['total_belanja'] ?? 0) ?>
                            </strong>
                        </td>
                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="empty-state">
            <i class="bi bi-receipt" style="font-size:35px;"></i>
            <p class="mt-2 mb-0">Belum ada transaksi penjualan.</p>
        </div>

    <?php endif; ?>

</div>