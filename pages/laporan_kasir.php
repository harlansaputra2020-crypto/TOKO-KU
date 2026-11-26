<?php
// ======================================================
// pages/laporan_kasir.php - Laporan penghasilan kasir
// ======================================================
require_once __DIR__ . '/../config/laporan_helper.php';

siapkan_kolom_kasir($pdo);
[$dari, $sampai, $kasir] = param_laporan();
$data = data_laporan_kasir($pdo, $dari, $sampai, $kasir);
$daftarKasir = daftar_kasir($pdo);
$belum = hitung_belum_tercatat($pdo, $dari, $sampai);

$linkCetak = 'cetak_laporan.php?' . http_build_query([
    'jenis' => 'kasir', 'dari' => $dari, 'sampai' => $sampai, 'kasir' => $kasir, 'auto' => 1,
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
            <h2>Laporan Penghasilan Kasir</h2>
            <p>Total penjualan yang diproses tiap kasir. Bisa dicetak atau disimpan sebagai PDF.</p>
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
        <?php form_filter_laporan('laporan_kasir', $dari, $sampai, $kasir, $daftarKasir); ?>
    </section>

    <?php if ((int) $belum['jumlah'] > 0): ?>
    <section class="dashboard-panel">
        <div class="dashboard-info">
            <i class="bi bi-exclamation-triangle"></i>
            <div>
                <strong><?= number_format((int) $belum['jumlah']) ?> transaksi (<?= rupiah($belum['total']) ?>) pada periode ini belum tercatat kasirnya</strong>
                <p>
                    Transaksi yang dibuat sebelum pencatatan kasir aktif tidak punya data kasir, jadi tidak muncul
                    di filter kasir mana pun. Transaksi baru otomatis tercatat. Untuk transaksi lama, pilih kasirnya
                    di bawah, lalu tetapkan.
                </p>
            </div>
        </div>

        <form action="actions/kasir_tetapkan.php" method="post" class="form-dashboard mt-3"
              onsubmit="return confirm('Tetapkan <?= (int) $belum['jumlah'] ?> transaksi ke kasir yang dipilih? Ini mengubah data riwayat.');">
            <input type="hidden" name="dari" value="<?= e($dari) ?>">
            <input type="hidden" name="sampai" value="<?= e($sampai) ?>">
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label>Tetapkan transaksi yang belum tercatat ke kasir</label>
                    <select class="form-select" name="kasir_tujuan" required>
                        <option value="">Pilih kasir</option>
                        <?php foreach ($daftarKasir as $k): ?>
                            <option value="<?= (int) $k['id_akun'] ?>"><?= e($k['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="dashboard-button dashboard-button-primary" type="submit">
                        <i class="bi bi-check2-circle"></i> Tetapkan
                    </button>
                </div>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <div class="lp-stats">
        <div class="lp-stat"><small>Total Penghasilan</small><strong><?= rupiah($data['total']) ?></strong></div>
        <div class="lp-stat"><small>Jumlah Transaksi</small><strong><?= number_format($data['jumlah']) ?></strong></div>
        <div class="lp-stat"><small>Rata-rata Transaksi</small><strong><?= rupiah($data['rata']) ?></strong></div>
    </div>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div><h3>Penghasilan per Kasir</h3><p>Diurutkan dari penghasilan tertinggi.</p></div>
        </div>
        <div class="table-responsive-custom">
            <table class="dashboard-table">
                <thead><tr><th>Kasir</th><th>Jumlah Transaksi</th><th>Total Penghasilan</th><th>Rata-rata</th></tr></thead>
                <tbody>
                <?php foreach ($data['rekap'] as $r): ?>
                    <tr>
                        <td><strong><?= e($r['kasir']) ?></strong></td>
                        <td><?= number_format((int) $r['jumlah']) ?></td>
                        <td><strong><?= rupiah($r['total']) ?></strong></td>
                        <td><?= rupiah($r['rata']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$data['rekap']): ?>
                    <tr><td colspan="4" class="dashboard-empty"><i class="bi bi-receipt"></i>Tidak ada transaksi pada filter ini.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div><h3>Rincian Transaksi</h3><p>Maksimal 500 transaksi terbaru.</p></div>
            <span class="dashboard-badge"><?= number_format(count($data['detail'])) ?> Data</span>
        </div>
        <div class="table-responsive-custom">
            <table class="dashboard-table">
                <thead><tr><th>ID</th><th>Tanggal</th><th>Pelanggan</th><th>Kasir</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($data['detail'] as $r): ?>
                    <tr>
                        <td><strong>#<?= (int) $r['id_transaksi'] ?></strong></td>
                        <td><?= e($r['tanggal']) ?></td>
                        <td><?= e($r['pelanggan']) ?></td>
                        <td><?= e($r['kasir']) ?></td>
                        <td><strong><?= rupiah($r['total_belanja']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <p class="text-muted" style="font-size:12px">
        Catatan: transaksi lama yang dibuat sebelum fitur ini aktif tampil sebagai "Belum tercatat".
    </p>
</div>