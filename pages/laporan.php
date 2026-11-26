<?php
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$sql = "
    SELECT
        t.id_transaksi,
        t.tanggal,
        t.total_belanja,
        p.nama_pelanggan
    FROM tbl_transaksi t
    LEFT JOIN tbl_pelanggan p ON p.id_pelanggan = t.id_pelanggan
    WHERE 1=1
";

$params = [];

if ($from !== '') {
    $sql .= " AND t.tanggal >= ?";
    $params[] = $from;
}

if ($to !== '') {
    $sql .= " AND t.tanggal < DATE_ADD(?, INTERVAL 1 DAY)";
    $params[] = $to;
}

$sql .= " ORDER BY t.tanggal DESC, t.id_transaksi DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = array_sum(array_map(
    fn($row) => (float) $row['total_belanja'],
    $rows
));

$jumlahTransaksi = count($rows);
$rataRata = $jumlahTransaksi > 0 ? $total / $jumlahTransaksi : 0;

$top = $pdo->query("
    SELECT
        p.nama_pelanggan,
        COUNT(t.id_transaksi) AS jumlah,
        SUM(t.total_belanja) AS total
    FROM tbl_pelanggan p
    JOIN tbl_transaksi t ON t.id_pelanggan = p.id_pelanggan
    GROUP BY p.id_pelanggan, p.nama_pelanggan
    ORDER BY total DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$formatRupiah = fn($angka) => 'Rp ' . number_format((float) $angka, 0, ',', '.');
?>

<div class="page-dashboard">

    <div class="page-intro">
        <div>
            <h2>Laporan Penjualan</h2>
            <p>Analisis transaksi dan performa penjualan TokoKita.</p>
        </div>

        <button type="button" onclick="window.print()" class="dashboard-button dashboard-button-primary no-print">
            <i class="bi bi-printer"></i>
            Cetak Laporan
        </button>
    </div>

    <section class="dashboard-panel no-print">
        <div class="panel-heading">
            <div>
                <h3>Filter Laporan</h3>
                <p>Pilih rentang tanggal laporan penjualan.</p>
            </div>
            <span class="panel-icon"><i class="bi bi-calendar-range"></i></span>
        </div>

        <form method="get" class="form-dashboard">
            <input type="hidden" name="page" value="laporan">

            <div class="row align-items-end">
                <div class="col-md-4">
                    <label>Dari Tanggal</label>
                    <input type="date" class="form-control" name="from" value="<?= e($from) ?>">
                </div>

                <div class="col-md-4">
                    <label>Sampai Tanggal</label>
                    <input type="date" class="form-control" name="to" value="<?= e($to) ?>">
                </div>

                <div class="col-md-4 d-flex flex-wrap gap-2 mt-3 mt-md-0">
                    <button type="submit" class="dashboard-button dashboard-button-primary">
                        <i class="bi bi-funnel"></i>
                        Terapkan
                    </button>

                    <a href="index.php?page=laporan" class="dashboard-button dashboard-button-light">
                        Reset
                    </a>
                </div>
            </div>
        </form>
    </section>

    <div class="dashboard-stats">

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon" style="background:#eaf5f3;color:#0f5f5a;">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
            <h3 style="font-size:20px;"><?= $formatRupiah($total) ?></h3>
            <p>Total Omzet</p>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon" style="background:#fff4d1;color:#8a6500;">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
            <h3><?= number_format($jumlahTransaksi) ?></h3>
            <p>Jumlah Transaksi</p>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon" style="background:#dcefec;color:#072f2e;">
                    <i class="bi bi-calculator"></i>
                </div>
            </div>
            <h3 style="font-size:20px;"><?= $formatRupiah($rataRata) ?></h3>
            <p>Rata-rata Transaksi</p>
        </div>

    </div>

    <div class="page-grid">

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Daftar Penjualan</h3>
                    <p>Data transaksi berdasarkan filter tanggal.</p>
                </div>
                <span class="dashboard-badge"><?= $jumlahTransaksi ?> Data</span>
            </div>

            <div class="table-responsive-custom">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pelanggan</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><strong>#<?= (int) $row['id_transaksi'] ?></strong></td>
                                <td><?= e($row['nama_pelanggan'] ?? '-') ?></td>
                                <td><?= e($row['tanggal']) ?></td>
                                <td><strong><?= $formatRupiah($row['total_belanja']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="4" class="dashboard-empty">
                                    <i class="bi bi-clipboard-x"></i>
                                    Tidak ada transaksi pada rentang tanggal tersebut.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Pelanggan Teratas</h3>
                    <p>Berdasarkan total belanja.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-trophy"></i></span>
            </div>

            <?php foreach ($top as $index => $row): ?>
                <div class="dashboard-ranking">
                    <span class="dashboard-rank"><?= $index + 1 ?></span>

                    <div class="dashboard-ranking-info">
                        <strong><?= e($row['nama_pelanggan']) ?></strong>
                        <small><?= (int) $row['jumlah'] ?> transaksi</small>
                    </div>

                    <span class="dashboard-ranking-total">
                        <?= $formatRupiah($row['total']) ?>
                    </span>
                </div>
            <?php endforeach; ?>

            <?php if (!$top): ?>
                <div class="dashboard-empty">
                    <i class="bi bi-trophy"></i>
                    Belum ada data pelanggan.
                </div>
            <?php endif; ?>
        </section>

    </div>

</div>