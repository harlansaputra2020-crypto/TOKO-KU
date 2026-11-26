<?php
// FILE PEMERIKSA SEMENTARA - hapus setelah web berjalan.
// Buka: localhost/tokoku/cek.php
error_reporting(E_ALL);
ini_set('display_errors', '1');

function baris(string $label, bool $ok, string $info = ''): void
{
    echo '<tr><td>' . htmlspecialchars($label) . '</td><td style="color:' . ($ok ? 'green' : 'red') . '">'
        . ($ok ? 'OK' : 'MASALAH') . '</td><td>' . htmlspecialchars($info) . '</td></tr>';
}

echo '<h2>Pemeriksaan Tokoku</h2><table border="1" cellpadding="6" style="border-collapse:collapse;font-family:Arial">';

baris('Versi PHP (minimal 8.1)', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION);

foreach (['config/database.php', 'config/auth.php', 'config/functions.php', 'config/member_helper.php',
          'includes/header.php', 'includes/sidebar.php', 'includes/footer.php',
          'pages/dashboard.php', 'pages/dashboard_kasir.php', 'pages/katalog.php',
          'login.php', 'index.php'] as $f) {
    baris('File ' . $f, is_file(__DIR__ . '/' . $f), is_file(__DIR__ . '/' . $f) ? 'ada' : 'TIDAK ADA');
}

// Tujuan redirect di auth.php
$auth = @file_get_contents(__DIR__ . '/config/auth.php');
if ($auth !== false) {
    $lama = strpos($auth, 'pages/dashboard') !== false;
    baris('auth.php sudah versi baru (tidak menunjuk ke pages/)', !$lama,
        $lama ? 'MASIH VERSI LAMA: ganti dengan auth.php yang baru' : 'benar');
    $baris1 = ltrim(substr($auth, 0, 5)) === substr($auth, 0, 5) && substr($auth, 0, 5) === '<?php';
    baris('auth.php diawali <?php tanpa baris kosong', $baris1);
}

// Koneksi database
try {
    require_once __DIR__ . '/config/database.php';
    baris('Variabel $pdo tersedia', isset($pdo) && $pdo instanceof PDO,
        isset($pdo) ? get_class($pdo) : 'database.php tidak membuat $pdo');
    if (isset($pdo) && $pdo instanceof PDO) {
        $n = (int) $pdo->query('SELECT COUNT(*) FROM tbl_akun')->fetchColumn();
        baris('Tabel tbl_akun terbaca', true, $n . ' akun');
    }
} catch (Throwable $e) {
    baris('Koneksi database', false, $e->getMessage());
}

echo '</table>';