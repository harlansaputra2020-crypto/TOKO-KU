<?php
// ======================================================
// actions/kasir_aksi.php - Proses tambah akun kasir (khusus admin)
// ======================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth.php';

wajibRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/tokoku/index.php?page=kasir');
}

$nama     = trim($_POST['nama'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = (string) ($_POST['password'] ?? '');

try {
    if ($nama === '' || $username === '' || $password === '') {
        throw new Exception('Nama, username, dan password wajib diisi.');
    }
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
        throw new Exception('Username 3-30 karakter: huruf, angka, titik, atau garis bawah.');
    }
    if (strlen($password) < 6) {
        throw new Exception('Password minimal 6 karakter.');
    }

    $cek = $pdo->prepare("SELECT COUNT(*) FROM tbl_akun WHERE username = ?");
    $cek->execute([$username]);
    if ((int) $cek->fetchColumn() > 0) {
        throw new Exception('Username "' . $username . '" sudah dipakai. Pilih username lain.');
    }

    $stmt = $pdo->prepare("
        INSERT INTO tbl_akun (nama, username, password, role, status)
        VALUES (?, ?, ?, 'kasir', 'aktif')
    ");
    $stmt->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT)]);

    log_activity($pdo, 'Akun kasir ditambahkan: ' . $username);
    set_flash('success', 'Kasir "' . $nama . '" berhasil ditambahkan. Username: ' . $username);

} catch (PDOException $e) {
    error_log($e->getMessage());
    set_flash('danger', 'Kesalahan database: ' . $e->getMessage());
} catch (Exception $e) {
    set_flash('danger', $e->getMessage());
}

redirect('/tokoku/index.php?page=kasir');