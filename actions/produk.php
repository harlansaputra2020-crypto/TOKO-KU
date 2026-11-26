<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$gambarBaru = null;

try {
    // Jika file melebihi post_max_size, PHP mengosongkan $_POST
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        throw new Exception('Ukuran data yang dikirim melebihi batas server.');
    }

    $a = $_POST['action'] ?? '';

    if ($a === 'create' || $a === 'update') {
        $n     = trim($_POST['nama_produk'] ?? '');
        $cat   = ($_POST['id_kategori'] ?? '') !== '' ? (int) $_POST['id_kategori'] : null;
        $harga = (float) ($_POST['harga'] ?? 0);
        $stok  = (int) ($_POST['stok'] ?? 0);
        $desc  = trim($_POST['deskripsi'] ?? '');
        $barcode = trim($_POST['barcode'] ?? '');
        $barcode = $barcode === '' ? null : $barcode;

        if ($barcode !== null && !preg_match('/^[A-Za-z0-9._\-]{1,50}$/', $barcode)) {
            throw new Exception('Barcode hanya boleh huruf, angka, titik, strip, atau garis bawah.');
        }

        if ($n === '' || $harga < 0 || $stok < 0) {
            throw new Exception('Periksa nama, harga, dan stok produk.');
        }

        // Validasi & simpan file dulu; null = tidak ada gambar baru
        $gambarBaru = upload_gambar($_FILES['gambar'] ?? null);

        if ($a === 'create') {
            $s = $pdo->prepare("INSERT INTO tbl_produk(id_kategori,nama_produk,harga,stok,deskripsi,gambar,barcode) VALUES(?,?,?,?,?,?,?)");
            $s->execute([$cat, $n, $harga, $stok, $desc, $gambarBaru, $barcode]);
        } else {
            $id = (int) ($_POST['id'] ?? 0);

            $s = $pdo->prepare("SELECT gambar FROM tbl_produk WHERE id_produk=?");
            $s->execute([$id]);
            $gambarLama = $s->fetchColumn() ?: null;

            // Tanpa gambar baru, pertahankan gambar lama
            $gambarSimpan = $gambarBaru ?? $gambarLama;

            $s = $pdo->prepare("UPDATE tbl_produk SET id_kategori=?,nama_produk=?,harga=?,stok=?,deskripsi=?,gambar=?,barcode=? WHERE id_produk=?");
            $s->execute([$cat, $n, $harga, $stok, $desc, $gambarSimpan, $barcode, $id]);

            if ($gambarBaru !== null) {
                hapus_gambar($gambarLama);
            }
        }

        log_activity($pdo, "Menyimpan produk: {$n}");
        set_flash('success', 'Produk berhasil disimpan.');

    } elseif ($a === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);

        $s = $pdo->prepare("SELECT gambar FROM tbl_produk WHERE id_produk=?");
        $s->execute([$id]);
        $gambarLama = $s->fetchColumn() ?: null;

        $s = $pdo->prepare("DELETE FROM tbl_produk WHERE id_produk=?");
        $s->execute([$id]);

        hapus_gambar($gambarLama);
        log_activity($pdo, 'Menghapus produk');
        set_flash('success', 'Produk berhasil dihapus.');
    }
} catch (Throwable $e) {
    // Bila database gagal setelah file terunggah, buang file yatim
    hapus_gambar($gambarBaru);
    if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
        set_flash('danger', 'Barcode itu sudah dipakai produk lain.');
    } else {
        set_flash('danger', 'Gagal memproses produk: ' . $e->getMessage());
    }
}

redirect('../index.php?page=produk');