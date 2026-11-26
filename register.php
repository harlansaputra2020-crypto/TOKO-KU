
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

// Jika sudah login, arahkan sesuai role
if (sudahLogin()) {
    arahkanSesuaiRole();
}

$error = '';
$nama = '';
$kota = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $kota = trim($_POST['kota'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    // Validasi formulir
    if (
        $nama === '' ||
        $kota === '' ||
        $username === '' ||
        $password === '' ||
        $konfirmasi === ''
    ) {
        $error = 'Semua kolom wajib diisi.';

    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';

    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';

    } elseif (!preg_match('/^[a-zA-Z0-9._@+-]{3,50}$/D', $username)) {
        $error = 'Username minimal 3 karakter. Gunakan huruf, angka, titik, @, _, +, atau -.';

    } else {

        try {
            // Mulai transaksi database
            $pdo->beginTransaction();

            // Periksa username apakah sudah digunakan
            $cek = $pdo->prepare("
                SELECT id_akun
                FROM tbl_akun
                WHERE username = ?
                LIMIT 1
            ");

            $cek->execute([$username]);

            if ($cek->fetch()) {

                $pdo->rollBack();
                $error = 'Username sudah digunakan. Silakan gunakan username lain.';

            } else {

                // Simpan data pelanggan
                $stmtPelanggan = $pdo->prepare("
                    INSERT INTO tbl_pelanggan
                        (nama_pelanggan, kota)
                    VALUES (?, ?)
                ");

                $stmtPelanggan->execute([
                    $nama,
                    $kota
                ]);

                // Ambil ID pelanggan yang baru dibuat
                $idPelanggan = (int) $pdo->lastInsertId();

                // Enkripsi password
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Simpan akun pelanggan
                $stmtAkun = $pdo->prepare("
                    INSERT INTO tbl_akun
                        (nama, username, password, role, id_pelanggan, status)
                    VALUES (?, ?, ?, 'pelanggan', ?, 'aktif')
                ");

                $stmtAkun->execute([
                    $nama,
                    $username,
                    $passwordHash,
                    $idPelanggan
                ]);

                // Simpan perubahan database
                $pdo->commit();

                // Tampilkan halaman berhasil
                ?>
                <!DOCTYPE html>
                <html lang="id">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1">
                    <title>Registrasi Berhasil - TokoKita</title>

                    <style>
                        * {
                            box-sizing: border-box;
                            font-family: Arial, sans-serif;
                        }

                        body {
                            min-height: 100vh;
                            display: grid;
                            place-items: center;
                            padding: 20px;
                            background: #eff6ff;
                        }

                        .card {
                            max-width: 420px;
                            width: 100%;
                            background: white;
                            padding: 35px;
                            border-radius: 18px;
                            text-align: center;
                            box-shadow: 0 10px 35px #0001;
                        }

                        h2 {
                            color: #166534;
                            margin-bottom: 15px;
                        }

                        p {
                            margin: 12px 0;
                            color: #334155;
                        }

                        a {
                            display: block;
                            margin-top: 22px;
                            padding: 13px;
                            color: white;
                            background: #2563eb;
                            border-radius: 9px;
                            text-decoration: none;
                        }
                    </style>
                </head>

                <body>
                    <div class="card">
                        <h2>Registrasi Berhasil!</h2>

                        <p>Akun Pelanggan TokoKita berhasil dibuat.</p>

                        <p>
                            Nama:
                            <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <p>
                            Username:
                            <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <p>Role: Pelanggan</p>
                        <p>Status: Aktif</p>

                        <a href="login.php">Login Sekarang</a>
                    </div>
                </body>
                </html>
                <?php
                exit;
            }

        } catch (Throwable $e) {

            // Batalkan transaksi jika terjadi kesalahan
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Catat error untuk pemeriksaan
            error_log($e->getMessage());

            // Tampilkan detail error saat pengembangan lokal
            $error = 'Kesalahan database: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Daftar Pelanggan - TokoKita</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(135deg, #102a43, #2563eb);
        }

        .container {
            width: 100%;
            max-width: 460px;
            padding: 35px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px #0003;
        }

        h1 {
            color: #172554;
            text-align: center;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #64748b;
            text-align: center;
            font-size: 14px;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin: 14px 0 7px;
            font-size: 14px;
            font-weight: bold;
            color: #334155;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
        }

        input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .10);
        }

        button {
            width: 100%;
            margin-top: 23px;
            padding: 13px;
            border: none;
            border-radius: 9px;
            color: white;
            background: #2563eb;
            font-weight: bold;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background: #1d4ed8;
        }

        .error {
            padding: 12px;
            background: #fee2e2;
            color: #991b1b;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 13px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .login {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .login a {
            color: #2563eb;
            text-decoration: none;
            font-weight: bold;
        }

        .login a:hover {
            text-decoration: underline;
        }

        .hint {
            font-size: 11px;
            color: #64748b;
            margin-top: 6px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Daftar TokoKita</h1>

    <p class="subtitle">
        Buat akun untuk menjadi pelanggan kami
    </p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label for="nama">Nama Lengkap</label>

        <input
            type="text"
            id="nama"
            name="nama"
            placeholder="Masukkan nama lengkap"
            value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>"
            maxlength="100"
            required
        >

        <label for="kota">Kota</label>

        <input
            type="text"
            id="kota"
            name="kota"
            placeholder="Masukkan kota"
            value="<?= htmlspecialchars($kota, ENT_QUOTES, 'UTF-8') ?>"
            maxlength="50"
            required
        >

        <label for="username">Username</label>

        <input
            type="text"
            id="username"
            name="username"
            placeholder="Contoh: nama@gmail.com"
            value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
            minlength="3"
            maxlength="50"
            autocomplete="username"
            required
        >

        <p class="hint">
            Boleh menggunakan huruf, angka, @, titik, _, +, dan -.
        </p>

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            placeholder="Minimal 8 karakter"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <label for="konfirmasi">Konfirmasi Password</label>

        <input
            type="password"
            id="konfirmasi"
            name="konfirmasi"
            placeholder="Ulangi password"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <button type="submit">
            Daftar Sekarang
        </button>

    </form>

    <div class="login">
        Sudah punya akun?
        <a href="login.php">Login di sini</a>
    </div>

</div>

</body>
</html>
