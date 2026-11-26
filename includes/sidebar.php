<?php
// =============================================
// SIDEBAR TOKOKITA
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = $_GET['page'] ?? 'dashboard';

$nama = $_SESSION['admin_nama'] ?? 'Pengguna';
$role = strtolower(trim($_SESSION['admin_role'] ?? 'pengguna'));

$isAdmin = $role === 'admin';
$isKasir = $role === 'kasir';
$isPelanggan = $role === 'pelanggan';

// =============================================
// MENU BERDASARKAN ROLE
// =============================================

$menus = [];

// =============================================
// MENU ADMIN
// =============================================

if ($isAdmin) {

    $menus[] = [
        'title' => 'MENU UTAMA',
        'items' => [
            [
                'page' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'bi-grid-1x2-fill'
            ],
            [
                'page' => 'pelanggan',
                'label' => 'Data Pelanggan',
                'icon' => 'bi-people-fill'
            ],
            [
                'page' => 'transaksi',
                'label' => 'Transaksi',
                'icon' => 'bi-cart-check-fill'
            ],
            [
                'page' => 'member',
                'label' => 'Member',
                'icon' => 'bi-credit-card-2-front-fill'
            ],
        ]
    ];

    $menus[] = [
        'title' => 'MANAJEMEN TOKO',
        'items' => [
            [
                'page' => 'produk',
                'label' => 'Produk',
                'icon' => 'bi-box-seam-fill'
            ],
            [
                'page' => 'kategori',
                'label' => 'Kategori',
                'icon' => 'bi-tags-fill'
            ],
            [
                'page' => 'laporan',
                'label' => 'Laporan',
                'icon' => 'bi-bar-chart-fill'
            ],
            [
                'page' => 'log',
                'label' => 'Riwayat Aktivitas',
                'icon' => 'bi-clock-history'
            ],
            [
                'page' => 'kartu_staff',
                'label' => 'Kartu Staf',
                'icon' => 'bi-person-badge-fill'
            ],
        ]
    ];

// =============================================
// MENU KASIR
// =============================================

} elseif ($isKasir) {

    $menus[] = [
        'title' => 'MENU KASIR',
        'items' => [
            [
                'page' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'bi-grid-1x2-fill'
            ],
            [
                'page' => 'pelanggan',
                'label' => 'Data Pelanggan',
                'icon' => 'bi-people-fill'
            ],
            [
                'page' => 'transaksi',
                'label' => 'Transaksi',
                'icon' => 'bi-cart-check-fill'
            ],
            [
                'page' => 'member',
                'label' => 'Member',
                'icon' => 'bi-credit-card-2-front-fill'
            ],
        ]
    ];

// =============================================
// MENU PELANGGAN
// =============================================

} elseif ($isPelanggan) {

    $menus[] = [
        'title' => 'MENU PELANGGAN',
        'items' => [
            [
                'page' => 'dashboard',
                'label' => 'Dashboard Saya',
                'icon' => 'bi-grid-1x2-fill'
            ],
            [
                'page' => 'katalog',
                'label' => 'Katalog Produk',
                'icon' => 'bi-shop'
            ],
            [
                'page' => 'keranjang',
                'label' => 'Keranjang Belanja',
                'icon' => 'bi-cart3'
            ],
            [
                'page' => 'riwayat_belanja',
                'label' => 'Riwayat Belanja',
                'icon' => 'bi-receipt'
            ],
        ]
    ];

}

?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
/* =============================================
   SIDEBAR TOKOKITA
============================================= */

.sidebar {
    width: 260px;
    min-width: 260px;
    min-height: 100vh;
    background: #111827;
    color: #fff;
    padding: 25px 16px;
    display: flex;
    flex-direction: column;
}

/* BRAND */

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 5px 10px 28px;
}

.brand-icon {
    width: 43px;
    height: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    background: #2563eb;
    font-size: 22px;
}

.brand-name {
    font-size: 19px;
    font-weight: 800;
    letter-spacing: .5px;
}

.brand-subtitle {
    color: #9ca3af;
    font-size: 11px;
}

/* BAGIAN MENU */

.sidebar-section {
    margin: 22px 10px 10px;
    font-size: 10px;
    font-weight: 700;
    color: #6b7280;
    letter-spacing: 1.3px;
}

/* LINK MENU */

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 12px 14px;
    margin-bottom: 5px;
    color: #9ca3af;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    border-radius: 10px;
    transition: .2s;
}

.sidebar-link i {
    font-size: 17px;
}

.sidebar-link:hover {
    background: #1f2937;
    color: white;
}

.sidebar-link.active {
    background: #2563eb;
    color: white;
    box-shadow: 0 5px 15px rgba(37,99,235,.2);
}

/* PROFIL PENGGUNA */

.sidebar-bottom {
    margin-top: auto;
    padding: 15px 10px 0;
}

.sidebar-profile {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 13px 10px;
    background: #1f2937;
    border-radius: 12px;
}

.sidebar-avatar {
    width: 36px;
    height: 36px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
    background: #2563eb;
    font-weight: 700;
    flex-shrink: 0;
}

.sidebar-profile small {
    color: #9ca3af;
    display: block;
    font-size: 11px;
}

.sidebar-profile strong {
    font-size: 12px;
}

/* RESPONSIVE */

@media(max-width: 768px) {

    .sidebar {
        width: 100%;
        min-width: 100%;
        min-height: auto;
    }

    .sidebar-bottom {
        margin-top: 20px;
    }
}

/* =============================================
   TEMA TOKOKITA (sama dengan halaman login)
   Berlaku untuk Admin, Kasir, dan Pelanggan
============================================= */
/* ==========================================================
   TOKOKITA THEME  -  disamakan dengan halaman login baru
   Dipakai untuk Admin, Kasir, dan Pelanggan.
   Semua selector diawali "body" supaya menang atas CSS lama
   (style inline di index.php dan sidebar.php) tanpa !important.
========================================================== */

:root {
    --tk-900: #072f2e;
    --tk-800: #0a4240;
    --tk-700: #0f5f5a;
    --tk-500: #14857d;
    --tk-100: #dcefec;
    --tk-50:  #eaf5f3;
    --tk-tag: #ffc83d;
    --tk-tag-soft: #fff4d1;
    --tk-ink: #12201f;
    --tk-muted: #5d6f6d;
    --tk-line: #d9e2e0;
    --tk-paper: #f3f6f5;
    --tk-danger: #b42318;

    /* Bootstrap 5 */
    --bs-primary: #0f5f5a;
    --bs-primary-rgb: 15, 95, 90;
    --bs-link-color: #0f5f5a;
    --bs-link-hover-color: #072f2e;
    --bs-body-font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Arial, sans-serif;
}

body,
body button,
body input,
body select,
body textarea {
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Arial, sans-serif;
}

body {
    background: var(--tk-paper);
    color: var(--tk-ink);
}

body h1, body h2, body h3, body h4, body h5 {
    letter-spacing: -.02em;
    color: var(--tk-ink);
}

body a:focus-visible,
body button:focus-visible {
    outline: 3px solid var(--tk-tag);
    outline-offset: 2px;
}

/* ---------------- SIDEBAR ---------------- */

body .sidebar {
    background:
        radial-gradient(600px 300px at 100% 0, rgba(20,133,125,.45), transparent 60%),
        var(--tk-900);
    position: sticky;
    top: 0;
    height: 100vh;
    min-height: 100vh;
    overflow-y: auto;
    align-self: flex-start;
}

body .brand-icon {
    background: var(--tk-tag);
    color: var(--tk-900);
    transform: rotate(-6deg);
}

body .brand-name { letter-spacing: -.2px; }
body .brand-subtitle { color: #8fb3af; }
body .sidebar-section { color: #6f9b96; }

body .sidebar-link { color: #b9d3d0; }

body .sidebar-link:hover {
    background: rgba(255,255,255,.08);
    color: #fff;
}

body .sidebar-link.active {
    background: var(--tk-tag);
    color: var(--tk-900);
    font-weight: 700;
    box-shadow: none;
}

body .sidebar-profile { background: rgba(255,255,255,.07); }
body .sidebar-avatar { background: var(--tk-tag); color: var(--tk-900); }
body .sidebar-profile small { color: #8fb3af; }

/* ---------------- TOPBAR ---------------- */

body .eyebrow { color: var(--tk-500); }
body .topbar h1 { font-weight: 800; letter-spacing: -.03em; }
body .muted, body .text-muted { color: var(--tk-muted) !important; }

body .today-chip {
    border: 1px solid var(--tk-line);
    background: #fff;
    border-radius: 12px;
    color: var(--tk-ink);
}

body .avatar,
body .user-info .avatar {
    background: var(--tk-100);
    color: var(--tk-700);
}

body .role-label {
    background: var(--tk-tag-soft);
    color: #7a5a00;
}

body .logout-button {
    background: var(--tk-danger);
    border-radius: 12px;
}
body .logout-button:hover { background: #8f1c12; }

/* ---------------- DASHBOARD PELANGGAN ---------------- */

body .customer-welcome {
    background:
        radial-gradient(500px 220px at 90% 0, rgba(255,200,61,.22), transparent 60%),
        linear-gradient(120deg, var(--tk-700), var(--tk-900));
    border-radius: 20px;
}
body .customer-welcome h2 { color: #fff; }
body .customer-welcome p { color: #b9d3d0; }
body .customer-welcome .welcome-icon { color: var(--tk-tag); opacity: .35; }

body .customer-stat,
body .customer-panel {
    border: 1px solid var(--tk-line);
    border-radius: 18px;
    box-shadow: none;
}

body .blue-bg   { background: var(--tk-50);      color: var(--tk-700); }
body .green-bg  { background: var(--tk-tag-soft); color: #8a6500; }
body .purple-bg { background: var(--tk-100);     color: var(--tk-900); }

body .customer-stat small,
body .customer-detail small { color: #7d8f8d; }

body .customer-profile-icon { background: var(--tk-100); color: var(--tk-700); }
body .customer-profile-role { color: var(--tk-700); }
body .customer-detail { border-bottom-color: #edf2f1; }

body .customer-table th { background: var(--tk-paper); color: var(--tk-muted); }
body .customer-table td { border-bottom-color: #edf2f1; }
body .customer-status { background: var(--tk-50); color: var(--tk-700); }

body .customer-panel a,
body .customer-table a { color: var(--tk-700); font-weight: 600; }

/* ---------------- KOMPONEN BOOTSTRAP (semua halaman) ---------------- */

body .text-primary { color: var(--tk-700) !important; }
body .bg-primary   { background-color: var(--tk-700) !important; }
body .border-primary { border-color: var(--tk-700) !important; }

body .btn-primary {
    --bs-btn-bg: #0f5f5a;
    --bs-btn-border-color: #0f5f5a;
    --bs-btn-hover-bg: #072f2e;
    --bs-btn-hover-border-color: #072f2e;
    --bs-btn-active-bg: #072f2e;
    --bs-btn-active-border-color: #072f2e;
    --bs-btn-disabled-bg: #0f5f5a;
    --bs-btn-disabled-border-color: #0f5f5a;
    background-color: #0f5f5a;
    border-color: #0f5f5a;
    border-radius: 12px;
    font-weight: 700;
}
body .btn-primary:hover,
body .btn-primary:active { background-color: #072f2e; border-color: #072f2e; }

body .btn-outline-primary {
    --bs-btn-color: #0f5f5a;
    --bs-btn-border-color: #0f5f5a;
    --bs-btn-hover-bg: #0f5f5a;
    --bs-btn-hover-border-color: #0f5f5a;
    --bs-btn-active-bg: #0f5f5a;
    color: #0f5f5a;
    border-color: #0f5f5a;
    border-radius: 12px;
    font-weight: 600;
}
body .btn-outline-primary:hover { background-color: #0f5f5a; color: #fff; }

body .btn, body .form-control, body .form-select { border-radius: 12px; }

body .form-control,
body .form-select {
    border: 1.5px solid var(--tk-line);
}

body .form-control:focus,
body .form-select:focus,
body .form-check-input:focus {
    border-color: var(--tk-500);
    box-shadow: 0 0 0 4px rgba(20,133,125,.15);
}

body .form-check-input:checked {
    background-color: var(--tk-700);
    border-color: var(--tk-700);
}

body .card { border: 1px solid var(--tk-line); border-radius: 18px; box-shadow: none; }

body .table > thead th,
body .table thead th {
    background: var(--tk-paper);
    color: var(--tk-muted);
    border-bottom-color: var(--tk-line);
}

body .badge.bg-primary { background-color: var(--tk-700) !important; }
body .page-link { color: var(--tk-700); }
body .page-item.active .page-link { background-color: var(--tk-700); border-color: var(--tk-700); color: #fff; }
body .nav-pills .nav-link.active { background-color: var(--tk-700); }
body .progress-bar { background-color: var(--tk-700); }

body .alert { border-radius: 14px; border: 0; }
body .alert-info    { background: var(--tk-50); color: var(--tk-900); }
body .alert-success { background: #e4f5ea; color: #14532d; }
body .alert-danger  { background: #fdecea; color: var(--tk-danger); }
body .alert-warning { background: var(--tk-tag-soft); color: #7a5a00; }

body .footer-note { color: #8a9b99; }

/* ---------------- RESPONSIF ---------------- */

@media (max-width: 768px) {
    body .sidebar {
        position: static;
        height: auto;
        min-height: auto;
    }
}

@media (prefers-reduced-motion: reduce) {
    body *, body *::before, body *::after { transition: none !important; animation: none !important; }
}


/* ---- Class bersama halaman (page-dashboard, dashboard-*) ---- */
body .page-intro h2 { font-weight: 800; letter-spacing: -.03em; }
body .dashboard-panel,
body .stat-card,
body .customer-page-card,
body .katalog-card { border: 1px solid var(--tk-line); border-radius: 18px; box-shadow: none; }
body .panel-icon { background: var(--tk-50); color: var(--tk-700); border-radius: 12px; }
body .dashboard-button { border-radius: 12px; font-weight: 700; }
body .dashboard-button-primary { background: #0f5f5a; border-color: #0f5f5a; color: #fff; }
body .dashboard-button-primary:hover { background: #072f2e; border-color: #072f2e; color: #fff; }
body .dashboard-button-light { background: #fff; border: 1px solid var(--tk-line); color: var(--tk-ink); }
body .dashboard-button-light:hover { background: var(--tk-50); color: var(--tk-700); }
body .dashboard-button-danger { background: #fdecea; border-color: #fdecea; color: var(--tk-danger); }
body .dashboard-button-danger:hover { background: var(--tk-danger); color: #fff; }
body .dashboard-badge { background: var(--tk-50); color: var(--tk-700); }
body .dashboard-badge-green { background: #e4f5ea; color: #14532d; }
body .dashboard-badge-orange { background: var(--tk-tag-soft); color: #7a5a00; }
body .dashboard-table th { background: var(--tk-paper); color: var(--tk-muted); }
body .dashboard-table tbody tr:hover td { background: #f8fbfa; }
body .dashboard-metric strong { color: var(--tk-700); }
body .dashboard-info { background: var(--tk-50); color: var(--tk-900); }
body .dashboard-info i { color: var(--tk-700); }
body .dashboard-step-number,
body .dashboard-rank { background: var(--tk-tag); color: var(--tk-900); }
body .dashboard-ranking-total { color: var(--tk-700); }
body .dashboard-search input:focus { border-color: var(--tk-500); box-shadow: 0 0 0 4px rgba(20,133,125,.15); outline: none; }
body .form-dashboard label { font-weight: 700; color: var(--tk-ink); }
body .dashboard-empty, body .empty-state { color: #7d8f8d; }
body .quick-action { border-color: var(--tk-line); border-radius: 14px; }
body .quick-action:hover { border-color: var(--tk-700); background: var(--tk-50); color: var(--tk-700); }
body .quick-action i { color: var(--tk-700); }
body .katalog-price, body .keranjang-total strong { color: var(--tk-700); }
body .katalog-add button { background: var(--tk-700); }
body .katalog-add button:disabled { background: #93a3a1; }
body .customer-action-edit { background: var(--tk-50); color: var(--tk-700); }
body .customer-table-admin th { background: var(--tk-paper); }
body .customer-table-admin tr:hover td { background: #f8fbfa; }
body .dashboard-total strong { color: var(--tk-700); }
body .dashboard-total { background: var(--tk-paper); border-color: var(--tk-line); }
body .dashboard-info strong { color: var(--tk-700); }
</style>

<aside class="sidebar">

    <!-- BRAND -->
    <div class="sidebar-brand">

        <div class="brand-icon">
            <i class="bi bi-shop"></i>
        </div>

        <div>
            <div class="brand-name">TOKOKITA</div>

            <div class="brand-subtitle">
                Sistem Informasi Penjualan
            </div>
        </div>

    </div>

    <!-- MENU -->
    <?php foreach ($menus as $group): ?>

        <div class="sidebar-section">
            <?= htmlspecialchars($group['title'], ENT_QUOTES, 'UTF-8') ?>
        </div>

        <?php foreach ($group['items'] as $item): ?>

            <a
                href="index.php?page=<?= urlencode($item['page']) ?>"
                class="sidebar-link <?= $currentPage === $item['page'] ? 'active' : '' ?>"
            >

                <i class="bi <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>

                <span>
                    <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                </span>

            </a>

        <?php endforeach; ?>

    <?php endforeach; ?>

    <!-- PROFIL PENGGUNA -->
    <div class="sidebar-bottom">

        <div class="sidebar-profile">

            <div class="sidebar-avatar">
                <?= htmlspecialchars(
                    strtoupper(substr($nama, 0, 1)),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

            <div>
                <strong>
                    <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>
                </strong>

                <small>
                    <?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?>
                </small>
            </div>

        </div>

        <div class="text-center mt-3">
            <small style="color:#6b7280;">
                © <?= date('Y') ?> TokoKita
            </small>
        </div>

    </div>

</aside>