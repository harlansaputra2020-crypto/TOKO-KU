
<?php
require_once __DIR__ . '/config/database.php';

try {
    // Periksa apakah username sudah digunakan
    $cek = $pdo->prepare("
        SELECT id_akun
        FROM tbl_akun
        WHERE username = ?
        LIMIT 1
    ");

    $cek->execute(['kasir']);

    if ($cek->fetch()) {
        exit('Username kasir sudah tersedia. Tidak ada akun yang diubah.');
    }

    // Buat password menggunakan password_hash
    $passwordHash = password_hash('kasir123', PASSWORD_DEFAULT);

    // Simpan akun Kasir
    $stmt = $pdo->prepare("
        INSERT INTO tbl_akun
            (nama, username, password, role, status)
        VALUES
            (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        'Kasir Toko',
        'kasir',
        $passwordHash,
        'kasir',
        'aktif'
    ]);

    echo '<h2>Akun Kasir berhasil dibuat!</h2>';
    echo '<p>Username: kasir</p>';
    echo '<p>Password: kasir123</p>';
    echo '<p>Role: Kasir</p>';
    echo '<p>Status: Aktif</p>';
    echo '<p>Silakan hapus file buat_kasir.php setelah selesai.</p>';

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo 'Gagal membuat akun Kasir. Periksa konfigurasi database.';
}
