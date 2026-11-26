
<?php
require_once __DIR__ . '/config/database.php';

$username = 'admin';
$password = 'admin123';
$nama = 'Administrator';

$stmt = $pdo->prepare(
    "SELECT id_admin FROM tbl_admin WHERE username = ?"
);
$stmt->execute([$username]);

if ($stmt->fetch()) {
    exit('Akun admin sudah tersedia. Hapus file buat_admin.php.');
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    "INSERT INTO tbl_admin (nama_admin, username, password)
     VALUES (?, ?, ?)"
);
$stmt->execute([$nama, $username, $hash]);

echo 'Admin berhasil dibuat. Username: admin | Password: admin123';
echo '<br>Segera hapus file buat_admin.php setelah berhasil.';
