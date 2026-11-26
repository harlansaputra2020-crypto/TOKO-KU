<?php
// ======================================================
// pages/laporan_pelanggan.php - Laporan belanja pelanggan
// ======================================================
require_once __DIR__ . '/../config/laporan_helper.php';

siapkan_kolom_kasir($pdo);
[$dari, $sampai, $kasir] = param_laporan();
$data = data_laporan_pelanggan($pdo, $dari, $sampai, $kasir);
$daftarKasir = daftar_kasir($pdo);

$linkCetak = 'cetak_laporan.php?' . http_build_query([
    'jenis' => 'pelanggan', 'dari' => $dari, 'sampai' => $sampai, 'kasir' => $kasir, 'auto' => 1,
]);
?>

<style>
.lp-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:20px}
.lp-stat{background:#fff;border:1px solid #d9e2e0;border-radius:18px;padding:20px}
.lp-stat small{color:#5d6f6d;display:block;font-size:12px}
.lp-stat strong{font-size:22px;font-weight:800;color:#12201f}
</style>

<div class="page-dashboard">

    <div class="page-intro">
        <div>
            <h2>Laporan Pelanggan</h2>
            <p>Total belanja tiap pelanggan. Bisa dicetak atau disimpan sebagai PDF.</p>
        </div>
        <a href="<?= e($linkCetak) ?>" target="_blank" rel="noopener" class="dashboard-button dashboard-button-primary">
            <i class="bi bi-file-earmark-pdf"></i> Cetak / PDF
        </a>
    </div>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div><h3>Filter Laporan</h3><p>Pilih rentang tanggal dan kasir.</p></div>
            <span class="panel-icon"><i class="bi bi-funnel-fill"></i></span>
        </div>
        <?php form_filter_laporan('laporan_pelanggan', $dari, $sampai, $kasir, $daftarKasir); ?>
    </section>

    <div class="lp-stats">
        <div class="lp-stat"><small>Jumlah Pelanggan</small><strong><?= number_format($data['jumlah_pelanggan']) ?></strong></div>
        <div class="lp-stat"><small>Member</small><strong><?= number_format($data['jumlah_member']) ?></strong></div>
        <div class="lp-stat"><small>Jumlah Transaksi</small><strong><?= number_format($data['jumlah_transaksi']) ?></strong></div>
        <div class="lp-stat"><small>Total Belanja</small><strong><?= rupiah($data['total']) ?></strong></div>
    </div>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div><h3>Daftar Pelanggan</h3><p>Diurutkan dari total belanja terbesar.</p></div>
            <span class="dashboard-badge"><?= number_format(count($data['rows'])) ?> Data</span>
        </div>
        <div class="table-responsive-custom">
            <table class="dashboard-table">
                <thead>
                    <tr><th>No.</th><th>Pelanggan</th><th>Status</th><th>Transaksi</th><th>Total Belanja</th><th>Terakhir Belanja</th></tr>
                </thead>
                <tbody>
                <?php foreach ($data['rows'] as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><strong><?= e($r['nama_pelanggan']) ?></strong></td>
                        <td><?= (int) $r['is_member'] === 1 ? 'Member ' . e($r['no_member']) : 'Non-member' ?></td>
                        <td><?= number_format((int) $r['jumlah']) ?></td>
                        <td><strong><?= rupiah($r['total']) ?></strong></td>
                        <td><?= $r['terakhir'] ? e(date('d-m-Y', strtotime($r['terakhir']))) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$data['rows']): ?>
                    <tr><td colspan="6" class="dashboard-empty"><i class="bi bi-people"></i>Tidak ada data pada filter ini.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>