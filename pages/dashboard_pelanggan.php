<?php
// =============================================
// TOKOKITA - DASHBOARD PELANGGAN
// Dipanggil melalui index.php?page=dashboard (role pelanggan)
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (strtolower(trim((string) ($_SESSION['admin_role'] ?? ''))) !== 'pelanggan') {
    echo '<div class="alert alert-danger">Akses ditolak.</div>';
    return;
}

require_once __DIR__ . '/../config/member_helper.php';

$idPelanggan = (int) ($_SESSION['id_pelanggan'] ?? 0);
$namaUser    = (string) ($_SESSION['admin_nama'] ?? 'Pelanggan');

$pelanggan = [];
$jumlahTransaksi = 0;
$totalBelanja = 0.0;
$transaksiTerakhir = [];

try {
    $stmt = $pdo->prepare("SELECT * FROM tbl_pelanggan WHERE id_pelanggan = ? LIMIT 1");
    $stmt->execute([$idPelanggan]);
    $pelanggan = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (PDOException $e) {
    error_log('Dashboard pelanggan (profil): ' . $e->getMessage());
}

try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS jumlah, COALESCE(SUM(total_belanja), 0) AS total
        FROM tbl_transaksi
        WHERE id_pelanggan = ?
    ");
    $stmt->execute([$idPelanggan]);
    $ringkas = $stmt->fetch(PDO::FETCH_ASSOC);
    $jumlahTransaksi = (int) ($ringkas['jumlah'] ?? 0);
    $totalBelanja    = (float) ($ringkas['total'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT *
        FROM tbl_transaksi
        WHERE id_pelanggan = ?
        ORDER BY tanggal DESC, id_transaksi DESC
        LIMIT 5
    ");
    $stmt->execute([$idPelanggan]);
    $transaksiTerakhir = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Dashboard pelanggan (transaksi): ' . $e->getMessage());
}

$isMember   = !empty($pelanggan['is_member']);
$noMember   = (string) ($pelanggan['no_member'] ?? '');
$isiKeranjang = is_array($_SESSION['keranjang'] ?? null) ? array_sum($_SESSION['keranjang']) : 0;
$rp = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
?>

<style>
.dp-welcome {
    position: relative;
    overflow: hidden;
    color: #fff;
    border-radius: 20px;
    padding: 28px;
    margin-bottom: 22px;
    background:
        radial-gradient(500px 220px at 90% 0, rgba(255,200,61,.22), transparent 60%),
        linear-gradient(120deg, #0f5f5a, #072f2e);
}
.dp-welcome h2 { color: #fff; font-size: 23px; font-weight: 800; margin: 0 0 8px; }
.dp-welcome p  { color: #b9d3d0; font-size: 13px; margin: 0 0 18px; max-width: 520px; }
.dp-welcome .dp-bg-icon {
    position: absolute; right: 30px; top: 14px;
    font-size: 110px; color: #ffc83d; opacity: .25;
}
.dp-cta {
    display: inline-flex; align-items: center; gap: 8px;
    background: #ffc83d; color: #072f2e; font-weight: 800; font-size: 13px;
    padding: 11px 18px; border-radius: 12px; text-decoration: none;
}
.dp-cta:hover { background: #ffd56b; color: #072f2e; }

.dp-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}
.dp-stat {
    background: #fff; border: 1px solid #d9e2e0; border-radius: 18px; padding: 20px;
    display: flex; align-items: center; gap: 14px;
}
.dp-stat-icon {
    width: 46px; height: 46px; border-radius: 13px;
    display: flex; align-items: center; justify-content: center; font-size: 21px;
    flex-shrink: 0;
}
.dp-stat strong { display: block; font-size: 20px; font-weight: 800; color: #12201f; line-height: 1.2; }
.dp-stat small  { color: #7d8f8d; font-size: 12px; }

.dp-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.6fr) minmax(260px, .9fr);
    gap: 18px;
}
.dp-panel {
    background: #fff; border: 1px solid #d9e2e0; border-radius: 18px; padding: 22px;
}
.dp-panel h3 { font-size: 16px; font-weight: 800; margin: 0 0 16px; color: #12201f; }
.dp-panel-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; }
.dp-panel-head h3 { margin: 0; }
.dp-panel-head a { font-size: 12px; font-weight: 700; color: #0f5f5a; text-decoration: none; }

.dp-table { width: 100%; border-collapse: collapse; }
.dp-table th {
    background: #f3f6f5; color: #5d6f6d; font-size: 11px; text-transform: uppercase;
    padding: 11px 12px; text-align: left;
}
.dp-table td { padding: 13px 12px; border-bottom: 1px solid #edf2f1; font-size: 12.5px; color: #475569; }
.dp-table tr:last-child td { border-bottom: 0; }
.dp-pill {
    display: inline-block; font-size: 10.5px; font-weight: 700; padding: 4px 10px;
    border-radius: 20px; background: #eaf5f3; color: #0f5f5a; text-transform: uppercase;
}

.dp-profile-top { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
.dp-avatar {
    width: 50px; height: 50px; border-radius: 50%;
    background: #dcefec; color: #0f5f5a; font-size: 20px; font-weight: 800;
    display: flex; align-items: center; justify-content: center;
}
.dp-profile-top strong { display: block; font-size: 15px; }
.dp-profile-top small { color: #0f5f5a; font-weight: 700; font-size: 11px; }
.dp-detail { display: flex; justify-content: space-between; gap: 10px; padding: 10px 0; border-bottom: 1px solid #edf2f1; font-size: 12.5px; }
.dp-detail:last-child { border-bottom: 0; }
.dp-detail span { color: #7d8f8d; }
.dp-detail b { text-align: right; color: #12201f; font-weight: 700; }

.dp-links { display: grid; gap: 10px; margin-top: 16px; }
.dp-link {
    display: flex; align-items: center; gap: 10px; padding: 12px 14px;
    border: 1px solid #d9e2e0; border-radius: 12px; text-decoration: none;
    color: #12201f; font-size: 13px; font-weight: 600; transition: .2s;
}
.dp-link:hover { border-color: #0f5f5a; background: #eaf5f3; color: #0f5f5a; }
.dp-link i { font-size: 18px; color: #0f5f5a; }

.dp-empty { text-align: center; padding: 34px 10px; color: #7d8f8d; }
.dp-empty i { display: block; font-size: 34px; margin-bottom: 8px; color: #8fb3af; }

@media (max-width: 900px) { .dp-grid { grid-template-columns: 1fr; } }
@media (max-width: 600px) { .dp-table-wrap { overflow-x: auto; } .dp-table { min-width: 460px; } }
</style>

<div class="dp-welcome">
    <i class="bi bi-bag-heart dp-bg-icon"></i>
    <h2>Halo, <?= e($namaUser) ?>!</h2>
    <p>Selamat datang di TokoKita. Pilih kebutuhan Anda di katalog, lalu bayar lewat keranjang.</p>
    <a href="index.php?page=katalog" class="dp-cta"><i class="bi bi-shop"></i> Mulai Belanja</a>
</div>

<div class="dp-stats">
    <div class="dp-stat">
        <div class="dp-stat-icon" style="background:#eaf5f3;color:#0f5f5a;"><i class="bi bi-receipt"></i></div>
        <div><strong><?= number_format($jumlahTransaksi) ?></strong><small>Total Transaksi</small></div>
    </div>
    <div class="dp-stat">
        <div class="dp-stat-icon" style="background:#fff4d1;color:#8a6500;"><i class="bi bi-cash-stack"></i></div>
        <div><strong><?= e($rp($totalBelanja)) ?></strong><small>Total Belanja</small></div>
    </div>
    <div class="dp-stat">
        <div class="dp-stat-icon" style="background:#dcefec;color:#072f2e;"><i class="bi bi-cart3"></i></div>
        <div><strong><?= (int) $isiKeranjang ?></strong><small>Isi Keranjang</small></div>
    </div>
</div>

<div class="dp-grid">

    <div class="dp-panel">
        <div class="dp-panel-head">
            <h3>Belanja Terakhir</h3>
            <a href="index.php?page=riwayat_belanja">Lihat semua <i class="bi bi-arrow-right"></i></a>
        </div>

        <?php if ($transaksiTerakhir): ?>
            <div class="dp-table-wrap">
                <table class="dp-table">
                    <thead>
                        <tr>
                            <th>No. Struk</th>
                            <th>Tanggal</th>
                            <th>Pembayaran</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksiTerakhir as $t): ?>
                            <tr>
                                <td><strong>#<?= e($t['id_transaksi'] ?? '-') ?></strong></td>
                                <td><?= !empty($t['tanggal']) ? e(date('d M Y', strtotime($t['tanggal']))) : '-' ?></td>
                                <td><span class="dp-pill"><?= e($t['metode_bayar'] ?? 'tunai') ?></span></td>
                                <td><strong><?= e($rp($t['total_belanja'] ?? 0)) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="dp-empty">
                <i class="bi bi-receipt"></i>
                Belum ada belanja. Yuk mulai dari katalog produk.
            </div>
        <?php endif; ?>
    </div>

    <div class="dp-panel">
        <h3>Profil Saya</h3>

        <div class="dp-profile-top">
            <div class="dp-avatar"><?= e(strtoupper(substr($namaUser, 0, 1))) ?></div>
            <div>
                <strong><?= e($pelanggan['nama_pelanggan'] ?? $namaUser) ?></strong>
                <small><?= $isMember ? 'MEMBER TOKOKITA' : 'PELANGGAN' ?></small>
            </div>
        </div>

        <div class="dp-detail"><span>Nomor Member</span><b><?= $noMember !== '' ? e($noMember) : '-' ?></b></div>
        <div class="dp-detail"><span>Nomor HP</span><b><?= $pelanggan ? e(telepon_pelanggan($pelanggan)) : '-' ?></b></div>
        <div class="dp-detail"><span>Kota</span><b><?= e($pelanggan['kota'] ?? '-') ?></b></div>

        <div class="dp-links">
            <a class="dp-link" href="index.php?page=katalog"><i class="bi bi-shop"></i> Katalog Produk</a>
            <a class="dp-link" href="index.php?page=keranjang"><i class="bi bi-cart3"></i> Keranjang Belanja</a>
            <a class="dp-link" href="index.php?page=riwayat_belanja"><i class="bi bi-receipt"></i> Riwayat Belanja</a>
        </div>
    </div>

</div>