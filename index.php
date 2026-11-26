<?php
// ==================================================
// TOKOKITA - ROUTER UTAMA
// Dibuka lewat index.php?page=nama_halaman
// Belum login -> otomatis ke login.php
// ==================================================

require_once __DIR__ . '/config/database.php';   // harus menyediakan $pdo
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/functions.php';

wajibLogin();

$role = roleLogin();

// Variabel yang dipakai halaman di folder pages/
$rolePengguna = $role;
$idPengguna   = idLogin();
$namaPengguna = namaLogin();
$idPelanggan  = (int) ($_SESSION['id_pelanggan'] ?? 0);

// --------------------------------------------------
// Halaman yang boleh dibuka tiap role (sama dengan menu sidebar)
// --------------------------------------------------
$izin = [
    'admin'     => ['dashboard', 'pelanggan', 'transaksi', 'member', 'produk', 'kategori', 'laporan', 'log', 'kartu_staff'],
    'kasir'     => ['dashboard', 'dashboard_kasir', 'pelanggan', 'transaksi', 'member'],
    'pelanggan' => ['dashboard', 'katalog', 'keranjang', 'riwayat_belanja'],
];

// Judul halaman (tampil di topbar dan tab browser)
$judul = [
    'dashboard'       => ['Dashboard', 'Ringkasan aktivitas toko hari ini'],
    'dashboard_kasir' => ['Dashboard Kasir', 'Ringkasan aktivitas kasir'],
    'pelanggan'       => ['Data Pelanggan', 'Kelola data pelanggan toko'],
    'transaksi'       => ['Transaksi', 'Proses penjualan dan pembayaran'],
    'member'          => ['Member', 'Kelola kartu dan keanggotaan'],
    'produk'          => ['Produk', 'Kelola persediaan barang'],
    'kategori'        => ['Kategori', 'Kelola kategori produk'],
    'laporan'         => ['Laporan', 'Laporan penjualan toko'],
    'log'             => ['Riwayat Aktivitas', 'Catatan aktivitas sistem'],
    'kartu_staff'     => ['Kartu Staf', 'Kelola kartu RFID admin dan kasir'],
    'katalog'         => ['Katalog Produk', 'Pilih produk yang ingin dibeli'],
    'keranjang'       => ['Keranjang Belanja', 'Periksa belanjaan Anda'],
    'riwayat_belanja' => ['Riwayat Belanja', 'Daftar belanja sebelumnya'],
];

$page = preg_replace('/[^a-z_]/', '', strtolower((string)($_GET['page'] ?? '')));

if ($page === '' || !in_array($page, $izin[$role] ?? [], true)) {
    $page = 'dashboard';
}

// --------------------------------------------------
// Cari file halaman. Beberapa halaman punya nama cadangan.
// --------------------------------------------------
$kandidat = [$page];

if ($page === 'dashboard' && $role === 'pelanggan') {
    $kandidat = ['dashboard_pelanggan', 'katalog'];
} elseif ($page === 'kartu_staff') {
    $kandidat = ['kartu_staff', 'kartu_staf', 'kartu'];
}

$file = null;
foreach ($kandidat as $k) {
    if (is_file(__DIR__ . '/pages/' . $k . '.php')) {
        $file = __DIR__ . '/pages/' . $k . '.php';
        break;
    }
}

// Data topbar
$title    = $judul[$page][0] ?? 'TokoKita';
$subjudul = $judul[$page][1] ?? '';

$namaUser = namaLogin();
$bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$tanggalHariIni = $hari[(int) date('w')] . ', ' . date('j') . ' ' . $bulan[(int) date('n')] . ' ' . date('Y');

require __DIR__ . '/includes/header.php';
?>

<style>
    .role-label {
        display: inline-block;
        font-size: 10px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 20px;
        text-transform: capitalize;
    }
    .logout-button {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        padding: 9px 14px;
        text-decoration: none;
        background: #b42318;
    }
    .logout-button:hover { color: #fff; }
    /* Sidebar selalu tampil untuk semua role (admin, kasir, pelanggan) */
    body .app-shell { display: flex; }
    body .app-shell > .sidebar { display: flex !important; }
    @media (max-width: 768px) {
        body .app-shell { flex-direction: column; }
    }
    .topbar-right {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }
</style>

<div class="app-shell">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <!-- TOPBAR -->
        <div class="topbar">

            <div>
                <div class="eyebrow">TOKOKITA</div>
                <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if ($subjudul !== ''): ?>
                    <div class="muted"><?= htmlspecialchars($subjudul, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div class="topbar-right">

                <div class="today-chip">
                    <i class="bi bi-calendar3"></i>
                    <?= htmlspecialchars($tanggalHariIni, ENT_QUOTES, 'UTF-8') ?>
                </div>

                <div class="user-info">
                    <div class="avatar">
                        <?= htmlspecialchars(strtoupper(substr($namaUser, 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div class="user-details">
                        <strong><?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="role-label"><?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <a href="/tokoku/logout.php" class="logout-button">
                    <i class="bi bi-box-arrow-right"></i> Keluar
                </a>

            </div>

        </div>

        <!-- ISI HALAMAN -->
        <?php if ($file !== null): ?>

            <?php require $file; ?>

        <?php else: ?>

            <div class="dashboard-panel">
                <div class="empty-state">
                    <i class="bi bi-exclamation-circle" style="font-size:35px;"></i>
                    <p class="mt-2 mb-0">
                        File halaman belum ditemukan:
                        <strong>pages/<?= htmlspecialchars($kandidat[0], ENT_QUOTES, 'UTF-8') ?>.php</strong>
                    </p>
                </div>
            </div>

        <?php endif; ?>

        <div class="footer-note">
            &copy; <?= date('Y') ?> TokoKita &middot; Sistem Informasi Penjualan
        </div>

    </main>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>