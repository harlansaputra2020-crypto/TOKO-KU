<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
function rupiah($value): string {
    return 'Rp ' . number_format((float)$value, 0, ',', '.');
}
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function log_activity(PDO $pdo, string $activity): void {
    try {
        $stmt = $pdo->prepare("INSERT INTO tbl_log (aktivitas) VALUES (?)");
        $stmt->execute([$activity]);
    } catch (Throwable $e) {
        // Aktivitas tetap tidak boleh menggagalkan proses utama.
    }
}

// ---------- Upload gambar produk ----------
function gambar_dir(): string {
    return dirname(__DIR__) . '/uploads/produk/';
}

/**
 * Memproses upload gambar. Mengembalikan nama file baru,
 * atau null jika tidak ada file yang dipilih.
 * Melempar Exception bila file tidak valid.
 */
function upload_gambar(?array $file): ?string {
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new Exception('Ukuran gambar terlalu besar. Maksimal 2 MB.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Gagal mengunggah gambar.');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new Exception('Ukuran gambar maksimal 2 MB.');
    }

    // Periksa tipe asli file, bukan hanya ekstensinya
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $boleh = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($boleh[$mime])) {
        throw new Exception('Format gambar harus JPG, PNG, atau WebP.');
    }

    $dir = gambar_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new Exception('Folder uploads/produk tidak dapat dibuat.');
    }

    $nama = bin2hex(random_bytes(8)) . '.' . $boleh[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $nama)) {
        throw new Exception('Gagal menyimpan gambar ke server.');
    }
    return $nama;
}

function hapus_gambar(?string $nama): void {
    if (!$nama) return;
    $path = gambar_dir() . basename($nama); // basename mencegah path traversal
    if (is_file($path)) {
        @unlink($path);
    }
}