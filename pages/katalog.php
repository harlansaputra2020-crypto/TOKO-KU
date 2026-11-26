<?php
// =============================================
// TOKOKITA - KATALOG PRODUK PELANGGAN
// Dipanggil melalui index.php?page=katalog
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (strtolower(trim((string) ($_SESSION['admin_role'] ?? ''))) !== 'pelanggan') {
    echo '<div class="alert alert-danger">Akses ditolak.</div>';
    return;
}

// Keranjang belanja menggunakan session: [id_produk => jumlah]
if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$pesan = '';
$jenisPesan = 'success';

// =============================================
// TAMBAHKAN PRODUK KE KERANJANG
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['aksi'] ?? '') === 'tambah_keranjang') {

    $idProduk = (int) ($_POST['id_produk'] ?? 0);
    $jumlah   = (int) ($_POST['jumlah'] ?? 1);

    if ($idProduk <= 0 || $jumlah <= 0) {
        $pesan = 'Produk atau jumlah tidak valid.';
        $jenisPesan = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT id_produk, nama_produk, stok
                FROM tbl_produk
                WHERE id_produk = ?
                LIMIT 1
            ");
            $stmt->execute([$idProduk]);
            $produkDipilih = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$produkDipilih) {
                $pesan = 'Produk tidak ditemukan.';
                $jenisPesan = 'danger';
            } else {
                $jumlahLama = (int) ($_SESSION['keranjang'][$idProduk] ?? 0);
                $jumlahBaru = $jumlahLama + $jumlah;

                if ($jumlahBaru > (int) $produkDipilih['stok']) {
                    $pesan = 'Jumlah melebihi stok produk yang tersedia.';
                    $jenisPesan = 'danger';
                } else {
                    $_SESSION['keranjang'][$idProduk] = $jumlahBaru;
                    $pesan = $produkDipilih['nama_produk'] . ' berhasil ditambahkan ke keranjang.';
                }
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $pesan = 'Gagal menambahkan produk.';
            $jenisPesan = 'danger';
        }
    }
}

// =============================================
// PENCARIAN DAN URUTAN
// =============================================

$keyword = trim((string) ($_GET['cari'] ?? ''));

$urutanPilihan = [
    'terbaru'  => ['Terbaru',          'id_produk DESC'],
    'termurah' => ['Harga terendah',   'harga ASC'],
    'termahal' => ['Harga tertinggi',  'harga DESC'],
    'nama'     => ['Nama A-Z',         'nama_produk ASC'],
];
$urut = (string) ($_GET['urut'] ?? 'terbaru');
if (!isset($urutanPilihan[$urut])) {
    $urut = 'terbaru';
}
$orderBy = $urutanPilihan[$urut][1];   // dari daftar tetap, aman dari injeksi

try {
    if ($keyword !== '') {
        $stmt = $pdo->prepare("
            SELECT *
            FROM tbl_produk
            WHERE nama_produk LIKE ?
            ORDER BY $orderBy
        ");
        $stmt->execute(['%' . $keyword . '%']);
        $produkList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $produkList = $pdo->query("
            SELECT *
            FROM tbl_produk
            ORDER BY $orderBy
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $produkList = [];
    $pesan = 'Data produk gagal dimuat. Periksa database.';
    $jenisPesan = 'danger';
}

$totalKeranjang = array_sum($_SESSION['keranjang']);
?>

<style>
/* ===== KATALOG PRODUK ===== */
.kt-wrap { color: #12201f; }

.kt-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}
.kt-top h2 {
    font-size: 20px;
    font-weight: 800;
    margin: 0 0 4px;
}
.kt-top p {
    margin: 0;
    color: #5d6f6d;
    font-size: 13px;
}

.kt-cart-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #0f5f5a;
    color: #fff;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    padding: 11px 18px;
    border-radius: 12px;
    transition: .2s;
}
.kt-cart-btn:hover { background: #072f2e; color: #fff; }
.kt-cart-count {
    background: #ffc83d;
    color: #072f2e;
    font-size: 11px;
    font-weight: 800;
    min-width: 22px;
    height: 22px;
    padding: 0 6px;
    border-radius: 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

/* Bilah cari dan urutan */
.kt-toolbar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
    background: #fff;
    border: 1px solid #d9e2e0;
    border-radius: 16px;
    padding: 12px;
    margin-bottom: 20px;
}
.kt-search {
    position: relative;
    flex: 1 1 260px;
    min-width: 200px;
}
.kt-search i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #8a9b99;
}
.kt-search input {
    width: 100%;
    height: 44px;
    border: 1.5px solid #d9e2e0;
    border-radius: 12px;
    padding: 0 14px 0 40px;
    font-size: 14px;
    outline: none;
    background: #fff;
}
.kt-search input:focus {
    border-color: #14857d;
    box-shadow: 0 0 0 4px rgba(20,133,125,.15);
}
.kt-select {
    height: 44px;
    border: 1.5px solid #d9e2e0;
    border-radius: 12px;
    padding: 0 12px;
    font-size: 13px;
    background: #fff;
    color: #12201f;
    outline: none;
}
.kt-btn {
    height: 44px;
    border: 0;
    border-radius: 12px;
    padding: 0 20px;
    background: #0f5f5a;
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}
.kt-btn:hover { background: #072f2e; }
.kt-reset {
    color: #5d6f6d;
    font-size: 13px;
    text-decoration: none;
    padding: 0 6px;
}
.kt-count {
    margin: 0 0 14px;
    font-size: 12px;
    color: #5d6f6d;
}

/* Grid produk: kolom menyesuaikan lebar layar */
.kt-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
    gap: 20px;
}

.kt-card {
    display: flex;
    flex-direction: column;
    background: #fff;
    border: 1px solid #d9e2e0;
    border-radius: 18px;
    overflow: hidden;
    transition: transform .2s, box-shadow .2s, border-color .2s;
}
.kt-card:hover {
    transform: translateY(-4px);
    border-color: #14857d;
    box-shadow: 0 14px 30px rgba(7,47,46,.10);
}

/* Bingkai foto: ukuran sama untuk semua produk, foto tampil utuh */
.kt-media {
    position: relative;
    aspect-ratio: 4 / 3;
    background: #f3f6f5;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 14px;
    border-bottom: 1px solid #edf2f1;
}
.kt-media img {
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: auto;
    object-fit: contain;
    border-radius: 8px;
}
.kt-noimg {
    color: #8fb3af;
    font-size: 52px;
}

.kt-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    font-size: 10.5px;
    font-weight: 800;
    padding: 5px 10px;
    border-radius: 20px;
    background: #fff;
    color: #0f5f5a;
    border: 1px solid #d9e2e0;
}
.kt-badge.low   { background: #fff4d1; color: #7a5a00; border-color: #fff4d1; }
.kt-badge.empty { background: #fdecea; color: #b42318; border-color: #fdecea; }

.kt-card.is-empty .kt-media img,
.kt-card.is-empty .kt-noimg { opacity: .45; filter: grayscale(1); }

.kt-body {
    display: flex;
    flex-direction: column;
    flex: 1;
    padding: 16px 16px 18px;
}
.kt-name {
    font-size: 15px;
    font-weight: 800;
    line-height: 1.35;
    margin: 0 0 6px;
    min-height: 40px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.kt-desc {
    color: #7d8f8d;
    font-size: 12px;
    line-height: 1.5;
    min-height: 36px;
    margin: 0 0 12px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.kt-price {
    color: #0f5f5a;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -.02em;
    margin-bottom: 14px;
}

/* Bagian bawah selalu menempel di dasar kartu */
.kt-add {
    margin-top: auto;
    display: flex;
    gap: 8px;
}
.kt-qty {
    display: flex;
    align-items: center;
    border: 1.5px solid #d9e2e0;
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
    flex: 0 0 auto;
}
.kt-qty button {
    width: 30px;
    height: 42px;
    border: 0;
    background: #f3f6f5;
    color: #0f5f5a;
    font-size: 16px;
    font-weight: 800;
    cursor: pointer;
}
.kt-qty button:hover:not(:disabled) { background: #dcefec; }
.kt-qty input {
    width: 38px;
    height: 42px;
    border: 0;
    text-align: center;
    font-size: 14px;
    font-weight: 700;
    outline: none;
    -moz-appearance: textfield;
}
.kt-qty input::-webkit-outer-spin-button,
.kt-qty input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

.kt-submit {
    flex: 1;
    height: 45px;
    border: 0;
    border-radius: 12px;
    background: #0f5f5a;
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    cursor: pointer;
    transition: .2s;
}
.kt-submit:hover:not(:disabled) { background: #072f2e; }
.kt-submit:disabled,
.kt-qty button:disabled { background: #cfd8d6; color: #7d8f8d; cursor: not-allowed; }
.kt-qty input:disabled { background: #f3f6f5; color: #9aa9a7; }

.kt-empty {
    grid-column: 1 / -1;
    background: #fff;
    border: 1px dashed #c4d2cf;
    border-radius: 18px;
    padding: 50px 20px;
    text-align: center;
    color: #7d8f8d;
}
.kt-empty i { display: block; font-size: 42px; margin-bottom: 10px; color: #8fb3af; }

@media (max-width: 560px) {
    .kt-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .kt-body { padding: 12px; }
    .kt-name { font-size: 13px; min-height: 36px; }
    .kt-price { font-size: 16px; }
    .kt-add { flex-direction: column; }
    .kt-qty { width: 100%; justify-content: space-between; }
    .kt-qty input { flex: 1; width: auto; }
}
</style>

<div class="kt-wrap">

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
            <?= e($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="kt-top">
        <div>
            <h2><i class="bi bi-shop"></i> Pilih Produk</h2>
            <p>Temukan produk yang ingin Anda beli.</p>
        </div>

        <a href="index.php?page=keranjang" class="kt-cart-btn">
            <i class="bi bi-cart3"></i>
            Keranjang
            <span class="kt-cart-count"><?= (int) $totalKeranjang ?></span>
        </a>
    </div>

    <form method="GET" action="index.php" class="kt-toolbar">
        <input type="hidden" name="page" value="katalog">

        <div class="kt-search">
            <i class="bi bi-search"></i>
            <input type="search" name="cari" placeholder="Cari nama produk..." value="<?= e($keyword) ?>">
        </div>

        <select name="urut" class="kt-select" onchange="this.form.submit()" aria-label="Urutkan produk">
            <?php foreach ($urutanPilihan as $kunci => $opsi): ?>
                <option value="<?= e($kunci) ?>" <?= $urut === $kunci ? 'selected' : '' ?>>
                    <?= e($opsi[0]) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="kt-btn">Cari</button>

        <?php if ($keyword !== '' || $urut !== 'terbaru'): ?>
            <a href="index.php?page=katalog" class="kt-reset">Reset</a>
        <?php endif; ?>
    </form>

    <p class="kt-count">
        <?= count($produkList) ?> produk<?= $keyword !== '' ? ' untuk &ldquo;' . e($keyword) . '&rdquo;' : '' ?>
    </p>

    <div class="kt-grid">

        <?php if (!$produkList): ?>

            <div class="kt-empty">
                <i class="bi bi-box-seam"></i>
                <strong>Produk belum tersedia</strong>
                <p class="mb-0 mt-2">Belum ada produk yang cocok dengan pencarian Anda.</p>
            </div>

        <?php else: ?>

            <?php foreach ($produkList as $produk): ?>
                <?php
                    $stok = (int) ($produk['stok'] ?? 0);
                    $habis = $stok <= 0;
                    $menipis = !$habis && $stok <= 10;
                    $adaGambar = !empty($produk['gambar'])
                        && is_file(__DIR__ . '/../uploads/produk/' . basename((string) $produk['gambar']));
                    $deskripsi = trim((string) ($produk['deskripsi'] ?? ''));
                ?>

                <div class="kt-card <?= $habis ? 'is-empty' : '' ?>">

                    <div class="kt-media">
                        <?php if ($adaGambar): ?>
                            <img src="uploads/produk/<?= e(basename((string) $produk['gambar'])) ?>"
                                 alt="<?= e($produk['nama_produk']) ?>" loading="lazy">
                        <?php else: ?>
                            <i class="bi bi-box-seam kt-noimg"></i>
                        <?php endif; ?>

                        <?php if ($habis): ?>
                            <span class="kt-badge empty">Stok habis</span>
                        <?php elseif ($menipis): ?>
                            <span class="kt-badge low">Tersisa <?= $stok ?></span>
                        <?php else: ?>
                            <span class="kt-badge">Stok <?= $stok ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="kt-body">

                        <h3 class="kt-name"><?= e($produk['nama_produk']) ?></h3>

                        <p class="kt-desc">
                            <?= e($deskripsi !== '' ? $deskripsi : 'Tidak ada deskripsi produk.') ?>
                        </p>

                        <div class="kt-price">
                            Rp <?= number_format((float) $produk['harga'], 0, ',', '.') ?>
                        </div>

                        <form method="POST" action="index.php?page=katalog" class="kt-add">
                            <input type="hidden" name="aksi" value="tambah_keranjang">
                            <input type="hidden" name="id_produk" value="<?= (int) $produk['id_produk'] ?>">

                            <div class="kt-qty">
                                <button type="button" data-step="-1" aria-label="Kurangi" <?= $habis ? 'disabled' : '' ?>>&minus;</button>
                                <input type="number" name="jumlah" value="1" min="1"
                                       max="<?= max(1, $stok) ?>" <?= $habis ? 'disabled' : '' ?>>
                                <button type="button" data-step="1" aria-label="Tambah" <?= $habis ? 'disabled' : '' ?>>+</button>
                            </div>

                            <button type="submit" class="kt-submit" <?= $habis ? 'disabled' : '' ?>>
                                <i class="bi bi-cart-plus"></i>
                                <?= $habis ? 'Habis' : 'Tambah' ?>
                            </button>
                        </form>

                    </div>
                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>
</div>

<script>
// Tombol + dan - pada jumlah beli (tidak melebihi stok)
document.querySelectorAll('.kt-qty').forEach(function (box) {
    var input = box.querySelector('input');
    box.querySelectorAll('button[data-step]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var min = parseInt(input.min, 10) || 1;
            var max = parseInt(input.max, 10) || 1;
            var val = (parseInt(input.value, 10) || min) + parseInt(btn.dataset.step, 10);
            input.value = Math.min(max, Math.max(min, val));
        });
    });
});
</script>