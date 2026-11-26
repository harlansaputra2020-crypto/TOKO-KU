<?php
// ==================================================
// LOGIN TOKOKITA
// (username + password, atau scan kartu member RFID)
// ==================================================

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/member_helper.php';

// Jika sudah login, arahkan sesuai role
if (sudahLogin()) {
    arahkanSesuaiRole();
}

$error = '';
$username = '';

// --------------------------------------------------
// PENGATURAN LOGIN KARTU STAF
// --------------------------------------------------
$rfidAdminButuhPassword = true;   // true  = admin: kartu + password (disarankan)
                                  // false = admin cukup tempel kartu

/** Cari akun admin/kasir berdasarkan UID kartu. */
function cariAkunStaf(PDO $pdo, string $uid): ?array
{
    $stmt = $pdo->prepare("
        SELECT id_akun, nama, username, role, status
        FROM tbl_akun
        WHERE rfid_uid = ? AND role IN ('admin', 'kasir')
        LIMIT 1
    ");
    $stmt->execute([$uid]);
    $akun = $stmt->fetch(PDO::FETCH_ASSOC);

    return $akun ?: null;
}

/** Mulai sesi untuk admin/kasir lalu arahkan ke dashboard. */
function masukSebagaiStaf(PDO $pdo, array $akun, string $cara): void
{
    session_regenerate_id(true);

    $_SESSION['admin_id'] = (int) $akun['id_akun'];
    $_SESSION['admin_nama'] = $akun['nama'];
    $_SESSION['admin_username'] = $akun['username'];
    $_SESSION['admin_role'] = strtolower(trim($akun['role']));
    unset($_SESSION['id_pelanggan'], $_SESSION['rfid_pending']);

    log_activity($pdo, 'Login ' . $cara . ': ' . $akun['nama'] . ' (' . $_SESSION['admin_role'] . ')');

    arahkanSesuaiRole();
}

// ==================================================
// LOGIN DENGAN KARTU MEMBER (RFID)
// ==================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['uid'])) {

    $uid = strtoupper(trim((string) $_POST['uid']));

    try {

        siapkan_member($pdo);

        $stmt = $pdo->prepare("
            SELECT *
            FROM tbl_pelanggan
            WHERE rfid_uid = ? AND is_member = 1
            LIMIT 1
        ");
        $stmt->execute([$uid]);
        $pelanggan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pelanggan) {

            $staf = cariAkunStaf($pdo, $uid);

            if (!$staf) {

                $error = 'Kartu tidak dikenali. Daftarkan kartu di menu Member (pelanggan) atau Kartu Staf (kasir dan admin).';

            } elseif (strtolower(trim($staf['status'])) !== 'aktif') {

                $error = 'Akun tidak aktif. Hubungi admin.';

            } elseif (strtolower(trim($staf['role'])) === 'admin' && $rfidAdminButuhPassword) {

                // Admin: kartu dikenali, lanjut ke langkah password (berlaku 2 menit)
                $_SESSION['rfid_pending'] = [
                    'id'   => (int) $staf['id_akun'],
                    'nama' => $staf['nama'],
                    'exp'  => time() + 120,
                    'coba' => 0,
                ];

            } else {

                masukSebagaiStaf($pdo, $staf, 'staf via RFID');
            }

        } else {

            // Cari akun milik pelanggan ini (jika ada)
            $stmt = $pdo->prepare("
                SELECT id_akun, nama, username, status
                FROM tbl_akun
                WHERE id_pelanggan = ? AND role = 'pelanggan'
                LIMIT 1
            ");
            $stmt->execute([(int) $pelanggan['id_pelanggan']]);
            $akun = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($akun && strtolower(trim($akun['status'])) !== 'aktif') {

                $error = 'Akun member tidak aktif. Hubungi kasir.';

            } else {

                session_regenerate_id(true);

                $_SESSION['admin_id'] = $akun
                    ? (int) $akun['id_akun']
                    : (int) $pelanggan['id_pelanggan'];
                $_SESSION['admin_nama'] = $pelanggan['nama_pelanggan'];
                $_SESSION['admin_username'] = $akun['username'] ?? ('member' . $pelanggan['id_pelanggan']);
                $_SESSION['admin_role'] = 'pelanggan';
                $_SESSION['id_pelanggan'] = (int) $pelanggan['id_pelanggan'];

                log_activity($pdo, 'Login member via RFID: ' . $pelanggan['nama_pelanggan']);

                arahkanSesuaiRole();
            }
        }

    } catch (PDOException $e) {

        error_log($e->getMessage());
        $error = 'Terjadi kesalahan database. Silakan coba lagi.';

    }
}

// ==================================================
// PROSES LOGIN USERNAME + PASSWORD
// ==================================================

// --------------------------------------------------
// ADMIN: LANGKAH PASSWORD SETELAH KARTU DIKENALI
// --------------------------------------------------

if (isset($_GET['batal'])) {
    unset($_SESSION['rfid_pending']);
}

if (!empty($_SESSION['rfid_pending']) && ($_SESSION['rfid_pending']['exp'] ?? 0) < time()) {
    unset($_SESSION['rfid_pending']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rfid_password'])) {

    if (empty($_SESSION['rfid_pending'])) {

        $error = 'Waktu habis. Tempelkan kartu sekali lagi.';

    } else {

        try {

            $stmt = $pdo->prepare("
                SELECT id_akun, nama, username, password, role, status
                FROM tbl_akun
                WHERE id_akun = ? AND role = 'admin'
                LIMIT 1
            ");
            $stmt->execute([(int) $_SESSION['rfid_pending']['id']]);
            $akunAdmin = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                $akunAdmin &&
                strtolower(trim($akunAdmin['status'])) === 'aktif' &&
                password_verify((string) $_POST['rfid_password'], $akunAdmin['password'])
            ) {

                masukSebagaiStaf($pdo, $akunAdmin, 'admin via RFID + password');

            } else {

                $_SESSION['rfid_pending']['coba']++;

                if ($_SESSION['rfid_pending']['coba'] >= 3) {
                    unset($_SESSION['rfid_pending']);
                    $error = 'Password salah 3 kali. Tempelkan kartu sekali lagi.';
                } else {
                    $error = 'Password salah. Coba lagi.';
                }
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = 'Terjadi kesalahan database. Silakan coba lagi.';
        }
    }
}

$pendingRfid = $_SESSION['rfid_pending'] ?? null;
$tahap2 = $pendingRfid !== null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['uid']) && !isset($_POST['rfid_password'])) {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = 'Username dan password wajib diisi.';

    } else {

        try {

            $stmt = $pdo->prepare("
                SELECT
                    id_akun,
                    nama,
                    username,
                    password,
                    role,
                    id_pelanggan,
                    status
                FROM tbl_akun
                WHERE username = ?
                LIMIT 1
            ");

            $stmt->execute([$username]);
            $akun = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                $akun &&
                strtolower(trim($akun['status'])) === 'aktif' &&
                password_verify($password, $akun['password'])
            ) {

                // Perbarui session ID demi keamanan
                session_regenerate_id(true);

                // Simpan informasi akun
                $_SESSION['admin_id'] = (int) $akun['id_akun'];
                $_SESSION['admin_nama'] = $akun['nama'];
                $_SESSION['admin_username'] = $akun['username'];
                $_SESSION['admin_role'] = strtolower(trim($akun['role']));

                // Simpan ID pelanggan jika akun pelanggan
                if ($_SESSION['admin_role'] === 'pelanggan') {
                    $_SESSION['id_pelanggan'] = (int) ($akun['id_pelanggan'] ?? 0);
                } else {
                    unset($_SESSION['id_pelanggan']);
                }

                // Arahkan berdasarkan role
                arahkanSesuaiRole();

            } else {

                $error = 'Username atau password salah, atau akun tidak aktif.';

            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = 'Terjadi kesalahan database. Silakan coba lagi.';

        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | TokoKita</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --teal-900: #072f2e;
            --teal-700: #0f5f5a;
            --teal-500: #14857d;
            --tag: #ffc83d;
            --ink: #12201f;
            --muted: #5d6f6d;
            --line: #d9e2e0;
            --paper: #f3f6f5;
            --danger: #b42318;
            --danger-bg: #fdecea;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Arial, sans-serif;
            color: var(--ink);
            background: var(--paper);
        }

        .layout {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
        }

        /* ---------- PANEL KIRI ---------- */
        .showcase {
            position: relative;
            overflow: hidden;
            padding: 56px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 40px;
            color: #fff;
            background:
                radial-gradient(900px 500px at 85% -10%, rgba(20,133,125,.55), transparent 60%),
                var(--teal-900);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            font-size: 20px;
            letter-spacing: -.2px;
        }

        .brand-mark {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: var(--tag);
            color: var(--teal-900);
            font-weight: 800;
            font-size: 20px;
            transform: rotate(-6deg);
        }

        .headline h2 {
            font-size: clamp(30px, 3.2vw, 44px);
            line-height: 1.1;
            font-weight: 800;
            letter-spacing: -1px;
            max-width: 13ch;
        }

        .headline p {
            margin-top: 16px;
            max-width: 40ch;
            color: #b9d3d0;
            font-size: 15px;
            line-height: 1.65;
        }

        /* Struk belanja: elemen utama halaman ini */
        .receipt-wrap { perspective: 900px; }

        .receipt {
            position: relative;
            width: min(340px, 100%);
            padding: 22px 24px 30px;
            background: #fffdf6;
            color: #1c2a29;
            border-radius: 6px 6px 0 0;
            box-shadow: 0 30px 60px rgba(0,0,0,.35);
            transform: rotate(-2.5deg);
            font-family: 'Courier New', ui-monospace, monospace;
            font-size: 13px;
            animation: print .9s cubic-bezier(.2,.8,.2,1) both;
        }

        .receipt::after {
            content: "";
            position: absolute;
            left: 0; right: 0; bottom: -10px;
            height: 10px;
            background:
                linear-gradient(135deg, #fffdf6 50%, transparent 50%) 0 0 / 14px 10px,
                linear-gradient(225deg, #fffdf6 50%, transparent 50%) 0 0 / 14px 10px;
        }

        .receipt-head {
            text-align: center;
            padding-bottom: 12px;
            border-bottom: 1px dashed #b8c4c2;
            margin-bottom: 12px;
        }
        .receipt-head strong { display: block; font-size: 15px; letter-spacing: 1px; }
        .receipt-head span { font-size: 11px; color: #6b7c7a; }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 4px 0;
        }

        .receipt-total {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px dashed #b8c4c2;
            font-weight: 700;
            font-size: 15px;
        }

        .receipt-note {
            margin-top: 14px;
            text-align: center;
            font-size: 11px;
            color: #6b7c7a;
        }

        .bars {
            margin: 14px auto 0;
            height: 28px;
            width: 80%;
            background: repeating-linear-gradient(90deg,
                #1c2a29 0 2px, transparent 2px 4px,
                #1c2a29 4px 5px, transparent 5px 8px,
                #1c2a29 8px 11px, transparent 11px 13px);
        }

        @keyframes print {
            from { opacity: 0; transform: translateY(40px) rotate(-2.5deg); clip-path: inset(0 0 100% 0); }
            to   { opacity: 1; transform: translateY(0) rotate(-2.5deg); clip-path: inset(0 0 -20px 0); }
        }

        /* ---------- PANEL KANAN ---------- */
        .form-side {
            display: grid;
            place-items: center;
            padding: 40px 28px;
        }

        .card {
            width: 100%;
            max-width: 400px;
        }

        .card h1 {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -.8px;
        }

        .card .sub {
            margin: 8px 0 28px;
            color: var(--muted);
            font-size: 15px;
            line-height: 1.55;
        }

        .alert {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            padding: 13px 15px;
            margin-bottom: 20px;
            border-radius: 12px;
            background: var(--danger-bg);
            color: var(--danger);
            font-size: 14px;
            line-height: 1.5;
            font-weight: 500;
        }
        .alert svg { flex-shrink: 0; margin-top: 2px; }

        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 700;
        }

        .control { position: relative; }

        .control input {
            width: 100%;
            height: 52px;
            padding: 0 48px 0 46px;
            font: inherit;
            font-size: 15px;
            color: var(--ink);
            background: #fff;
            border: 1.5px solid var(--line);
            border-radius: 14px;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }

        .control input::placeholder { color: #93a3a1; }

        .control input:focus {
            border-color: var(--teal-500);
            box-shadow: 0 0 0 4px rgba(20,133,125,.15);
        }

        .control .icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #7d8f8d;
            pointer-events: none;
        }

        .control input:focus ~ .icon { color: var(--teal-500); }

        .toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: #7d8f8d;
            cursor: pointer;
        }
        .toggle:hover { background: var(--paper); color: var(--ink); }

        .submit {
            width: 100%;
            height: 54px;
            margin-top: 6px;
            border: 0;
            border-radius: 14px;
            background: var(--teal-700);
            color: #fff;
            font: inherit;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s, transform .1s;
        }
        .submit:hover { background: var(--teal-900); }
        .submit:active { transform: scale(.985); }
        .submit[disabled] { opacity: .75; cursor: progress; }

        .divider {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 26px 0;
            color: #8a9b99;
            font-size: 13px;
        }
        .divider::before, .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--line);
        }

        /* Petunjuk kartu member */
        .tap {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px;
            border: 1.5px dashed #9dc4c0;
            border-radius: 16px;
            background: #eaf5f3;
        }

        .tap-icon {
            position: relative;
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: var(--teal-700);
            color: #fff;
        }

        .tap-icon::before, .tap-icon::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 14px;
            border: 2px solid var(--teal-500);
            animation: ping 2.4s ease-out infinite;
        }
        .tap-icon::after { animation-delay: 1.2s; }

        @keyframes ping {
            from { transform: scale(1); opacity: .7; }
            to   { transform: scale(1.7); opacity: 0; }
        }

        .tap strong { display: block; font-size: 14px; margin-bottom: 2px; }
        .tap span { font-size: 13px; color: var(--muted); line-height: 1.45; }

        .register {
            margin-top: 26px;
            text-align: center;
            font-size: 14px;
            color: var(--muted);
        }
        .register a {
            color: var(--teal-700);
            font-weight: 700;
            text-decoration: none;
        }
        .register a:hover { text-decoration: underline; }

        .copyright {
            margin-top: 22px;
            text-align: center;
            font-size: 12px;
            color: #93a3a1;
        }

        .kartu-ok {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 22px;
            padding: 16px;
            border: 1.5px solid #9dc4c0;
            border-radius: 16px;
            background: #eaf5f3;
        }
        .kartu-ok-icon {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: var(--teal-700);
            color: #fff;
        }
        .kartu-ok strong { display: block; font-size: 15px; margin-bottom: 2px; }
        .kartu-ok span { font-size: 13px; color: var(--muted); line-height: 1.45; }

        a:focus-visible, button:focus-visible {
            outline: 3px solid var(--tag);
            outline-offset: 2px;
        }

        /* ---------- RESPONSIF ---------- */
        @media (max-width: 960px) {
            .layout { grid-template-columns: 1fr; }
            .showcase { padding: 28px 24px; gap: 0; }
            .headline, .receipt-wrap { display: none; }
            .form-side { padding: 32px 20px 40px; align-items: start; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>

<body>
<div class="layout">

    <!-- PANEL KIRI -->
    <aside class="showcase">

        <div class="brand">
            <div class="brand-mark">T</div>
            TokoKita
        </div>

        <div class="headline">
            <h2>Belanja dan kasir dalam satu tempat.</h2>
            <p>Kelola produk, transaksi, dan member toko dari satu aplikasi. Member cukup menempelkan kartu untuk masuk.</p>
        </div>

        <div class="receipt-wrap" aria-hidden="true">
            <div class="receipt">
                <div class="receipt-head">
                    <strong>TOKOKITA</strong>
                    <span>Struk belanja</span>
                </div>
                <div class="row"><span>Beras 5 kg</span><span>68.000</span></div>
                <div class="row"><span>Teh Botol x2</span><span>10.000</span></div>
                <div class="row"><span>Kopi Sachet x3</span><span>6.000</span></div>
                <div class="row receipt-total"><span>TOTAL</span><span>Rp 84.000</span></div>
                <div class="receipt-note">Terima kasih sudah berbelanja</div>
                <div class="bars"></div>
            </div>
        </div>

    </aside>

    <!-- PANEL KANAN -->
    <main class="form-side">
        <div class="card">

            <h1>Masuk ke akun Anda</h1>
            <p class="sub">Gunakan username dan password, atau tempelkan kartu member pada reader.</p>

            <?php if ($error !== ''): ?>
                <div class="alert" role="alert">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <?php if ($tahap2): ?>

                <div class="kartu-ok">
                    <div class="kartu-ok-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </div>
                    <div>
                        <strong>Kartu dikenali</strong>
                        <span><?= htmlspecialchars($pendingRfid['nama'], ENT_QUOTES, 'UTF-8') ?> (admin). Masukkan password untuk melanjutkan.</span>
                    </div>
                </div>

                <form method="POST" action="" id="stepForm">
                    <div class="field">
                        <label for="rfid_password">Password</label>
                        <div class="control">
                            <input
                                type="password"
                                id="rfid_password"
                                name="rfid_password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                                autofocus
                            >
                            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </div>
                    </div>
                    <button type="submit" class="submit">Masuk sebagai admin</button>
                </form>

                <p class="register"><a href="login.php?batal=1">Pakai kartu atau akun lain</a></p>

            <?php else: ?>

            <form method="POST" action="" id="loginForm">

                <div class="field">
                    <label for="username">Username</label>
                    <div class="control">
                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Masukkan username"
                            value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                            autocomplete="username"
                            required
                            autofocus
                        >
                        <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="control">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required
                        >
                        <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <button type="button" class="toggle" id="togglePw" aria-label="Tampilkan password">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="submit" id="submitBtn">Masuk</button>

            </form>

            <div class="divider">atau</div>

            <div class="tap">
                <div class="tap-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="3"/><line x1="2" y1="10" x2="22" y2="10"/><line x1="6" y1="15" x2="10" y2="15"/></svg>
                </div>
                <div>
                    <strong>Masuk dengan kartu</strong>
                    <span>Member, kasir, dan admin cukup menempelkan kartu pada reader. Admin diminta password.</span>
                </div>
            </div>

            <?php endif; ?>

            <?php if (!$tahap2): ?>
            <p class="register">
                Belum punya akun?
                <a href="register.php">Daftar sebagai pelanggan</a>
            </p>

            <?php endif; ?>

            <p class="copyright">&copy; <?= date('Y') ?> TokoKita</p>

        </div>
    </main>

</div>

<script>
// Tampilkan / sembunyikan password
(function () {
    var btn = document.getElementById('togglePw');
    var input = document.getElementById('password');
    if (!btn || !input) return;
    btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
})();

// Tombol menunjukkan proses saat form dikirim
(function () {
    var form = document.getElementById('loginForm');
    var btn = document.getElementById('submitBtn');
    if (!form || !btn) return;
    form.addEventListener('submit', function () {
        btn.disabled = true;
        btn.textContent = 'Memeriksa...';
    });
})();

<?php if (!$tahap2): ?>
// Login kartu RFID: reader mengetik UID dengan sangat cepat lalu menekan Enter.
(function () {
    var buffer = '';
    var lastTime = 0;

    document.addEventListener('keydown', function (e) {
        if (e.ctrlKey || e.altKey || e.metaKey) return;

        var now = Date.now();
        var gap = now - lastTime;
        lastTime = now;

        if (e.key === 'Enter') {
            if (buffer.length >= 6) {
                e.preventDefault();
                var form = document.createElement('form');
                form.method = 'post';
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'uid';
                input.value = buffer;
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
            buffer = '';
            return;
        }

        if (e.key.length !== 1) return;

        // Ketikan manusia lebih lambat dari reader, jadi mulai ulang
        if (gap > 80) buffer = '';
        buffer += e.key;
    }, true);
})();
<?php endif; ?>
</script>

</body>
</html>