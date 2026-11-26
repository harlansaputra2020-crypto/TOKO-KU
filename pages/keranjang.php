<?php
// =============================================
// TOKOKITA - KERANJANG BELANJA PELANGGAN
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (strtolower(trim((string) ($_SESSION['admin_role'] ?? ''))) !== 'pelanggan') {
    echo '<div class="alert alert-danger">Akses ditolak.</div>';
    return;
}

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$pesan = '';
$jenisPesan = 'success';
$idStrukBaru = 0;
$metodeBaru = 'tunai';

// Pengaturan QRIS (sama dengan halaman transaksi kasir).
// Simpan gambar QRIS toko dengan nama qris.jpeg di folder tokoku (sejajar index.php).
$qrisNamaToko = 'TokoKu, Sembako';
$qrisNmid     = 'ID1026539238448';
$qrisKota     = 'Kab. Ponorogo';
$qrisGambar   = is_file(__DIR__ . '/../qris.jpeg') ? 'qris.jpeg' : '';

// Pilihan metode tetap terpilih setelah tombol Perbarui ditekan
$metodeAwal = (($_POST['metode_bayar'] ?? 'tunai') === 'qris') ? 'qris' : 'tunai';

// =============================================
// PROSES AKSI
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = isset($_POST['hapus']) ? 'hapus' : ($_POST['aksi'] ?? '');

    try {

        if ($aksi === 'ubah') {

            foreach (($_POST['jumlah'] ?? []) as $id => $qty) {
                $id = (int) $id;
                $qty = (int) $qty;

                if (!isset($_SESSION['keranjang'][$id])) {
                    continue;
                }

                if ($qty <= 0) {
                    unset($_SESSION['keranjang'][$id]);
                } else {
                    $_SESSION['keranjang'][$id] = $qty;
                }
            }
            $pesan = 'Keranjang diperbarui.';

        } elseif ($aksi === 'hapus') {

            unset($_SESSION['keranjang'][(int) $_POST['hapus']]);
            $pesan = 'Produk dihapus dari keranjang.';

        } elseif ($aksi === 'kosongkan') {

            $_SESSION['keranjang'] = [];
            $pesan = 'Keranjang dikosongkan.';

        }

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Keranjang: ' . $e->getMessage());
        $pesan = 'Gagal memproses keranjang: ' . $e->getMessage();
        $jenisPesan = 'danger';
    }
}

// =============================================
// DATA KERANJANG UNTUK TAMPILAN
// =============================================

$items = [];
$grandTotal = 0;

if ($_SESSION['keranjang']) {
    $ids = array_map('intval', array_keys($_SESSION['keranjang']));
    $in = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("SELECT * FROM tbl_produk WHERE id_produk IN ($in)");
    $stmt->execute($ids);

    $produkMap = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $produkMap[(int) $p['id_produk']] = $p;
    }

    foreach ($_SESSION['keranjang'] as $id => $qty) {
        $id = (int) $id;
        if (!isset($produkMap[$id])) {
            unset($_SESSION['keranjang'][$id]); // produk sudah dihapus
            continue;
        }
        $p = $produkMap[$id];
        $sub = (float) $p['harga'] * (int) $qty;
        $grandTotal += $sub;
        $items[] = ['produk' => $p, 'qty' => (int) $qty, 'subtotal' => $sub];
    }
}

$formatRupiah = fn($angka) => 'Rp ' . number_format((float) $angka, 0, ',', '.');
?>

<style>
.keranjang-thumb { width: 48px; height: 48px; object-fit: cover; border-radius: 8px; flex-shrink: 0; }
.keranjang-thumb-kosong { display: inline-grid; place-items: center; background: #eef2f7; color: #8fa1bf; font-size: 20px; }
.keranjang-qty { width: 80px; }
.keranjang-total { display: flex; justify-content: space-between; align-items: center; gap: 15px;
                   flex-wrap: wrap; margin-top: 20px; padding-top: 20px; border-top: 1px solid #f1f5f9; }
.keranjang-total strong { font-size: 22px; color: #0f5f5a; }
.sr-only-btn { position: absolute; left: -9999px; }

.keranjang-aksi { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 18px; padding-top: 18px; border-top: 1px solid #f1f5f9; }
.keranjang-label { display: block; font-weight: 600; font-size: 14px; margin: 22px 0 10px; }

.metode-bayar { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 4px; }
.metode-bayar label { margin: 0; cursor: pointer; }
.metode-bayar input { position: absolute; opacity: 0; pointer-events: none; }
.metode-card {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 16px;
    border: 1.5px solid #d9e2e0; border-radius: 14px; background: #fff;
    transition: border-color .15s, background .15s;
}
.metode-card i { font-size: 22px; color: #0f5f5a; }
.metode-card strong { display: block; font-size: 14px; }
.metode-card small { color: #5d6f6d; font-size: 12px; }
.metode-bayar input:checked + .metode-card { border-color: #0f5f5a; background: #eaf5f3; }
.metode-bayar input:focus-visible + .metode-card { outline: 3px solid #ffc83d; outline-offset: 2px; }

.qris-panel {
    display: grid; grid-template-columns: auto 1fr; gap: 20px; align-items: center;
    margin: 14px 0 4px; padding: 18px;
    border: 1.5px dashed #9dc4c0; border-radius: 16px; background: #fbfdfc;
}
.qris-panel[hidden] { display: none; }
.qris-kotak {
    width: 340px; max-width: 100%; padding: 8px;
    display: grid; place-items: center;
    background: #fff; border: 1px solid #d9e2e0; border-radius: 14px;
}
.qris-kotak a { display: block; }
.qris-kotak img { width: 100%; height: auto; display: block; cursor: zoom-in; }
.qris-toko { margin: 0 0 12px; padding-bottom: 12px; border-bottom: 1px solid #e3ebe9; }
.qris-toko strong { display: block; font-size: 16px; color: #12201f; }
.qris-toko small { display: block; font-size: 12px; color: #5d6f6d; margin-top: 2px; line-height: 1.5; }
.qris-toko .qris-satu { display: inline-block; margin-top: 8px; padding: 3px 10px; font-size: 11px; font-weight: 700; letter-spacing: .3px; color: #0f5f5a; background: #eaf5f3; border-radius: 999px; }
.qris-info strong.qris-judul { display: block; font-size: 13px; color: #5d6f6d; font-weight: 600; }
.qris-info .qris-nominal { display: block; font-size: 28px; font-weight: 800; color: #0f5f5a; margin: 4px 0 10px; letter-spacing: -.5px; }
.qris-info p { font-size: 13px; color: #5d6f6d; margin: 0 0 12px; line-height: 1.5; }
.qris-konfirmasi { display: flex; align-items: flex-start; gap: 10px; font-size: 13px; font-weight: 600; cursor: pointer; }
.qris-konfirmasi input { width: 18px; height: 18px; margin-top: 1px; accent-color: #0f5f5a; flex-shrink: 0; }

.estimasi-total {
    display: flex; justify-content: space-between; align-items: center; gap: 12px;
    margin-top: 16px; padding: 16px 18px;
    background: #f3f6f5; border: 1px solid #e3ebe9; border-radius: 12px;
}
.estimasi-total span { font-size: 13px; color: #5d6f6d; }
.estimasi-total strong { font-size: 20px; color: #0f5f5a; }
.keranjang-checkout { width: 100%; justify-content: center; margin-top: 12px; padding: 12px 16px; }

@media (max-width: 600px) {
    .metode-bayar { grid-template-columns: 1fr; }
    .qris-panel { grid-template-columns: 1fr; justify-items: center; text-align: center; }
    .qris-konfirmasi { text-align: left; }
}
</style>

<div class="page-dashboard">

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
            <?= e($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($idStrukBaru > 0): ?>
        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Pembayaran Berhasil</h3>
                    <p>Nomor transaksi #<?= (int) $idStrukBaru ?> (<?= $metodeBaru === 'qris' ? 'QRIS' : 'Tunai, bayar di kasir' ?>). Cetak struk sebagai bukti pembelian.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-receipt"></i></span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="struk.php?id=<?= (int) $idStrukBaru ?>&auto=1" target="_blank" rel="noopener"
                   class="dashboard-button dashboard-button-primary">
                    <i class="bi bi-printer"></i> Cetak Struk
                </a>
                <a href="index.php?page=katalog" class="dashboard-button dashboard-button-light">
                    <i class="bi bi-shop"></i> Belanja Lagi
                </a>
            </div>
        </section>
    <?php endif; ?>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div>
                <h3>Isi Keranjang</h3>
                <p>Ubah jumlah atau hapus produk sebelum membuat pesanan.</p>
            </div>
            <span class="panel-icon"><i class="bi bi-cart3"></i></span>
        </div>

        <?php if (!$items): ?>

            <div class="dashboard-empty">
                <i class="bi bi-cart-x"></i>
                Keranjang masih kosong.
                <div class="mt-3">
                    <a href="index.php?page=katalog" class="dashboard-button dashboard-button-primary">
                        <i class="bi bi-shop"></i>
                        Lihat Katalog
                    </a>
                </div>
            </div>

        <?php else: ?>

            <form method="post" action="index.php?page=keranjang">

                <!-- Tombol bawaan saat tekan Enter di kolom jumlah -->
                <button type="submit" name="aksi" value="ubah" class="sr-only-btn" tabindex="-1" aria-hidden="true">Perbarui</button>

                <div class="table-responsive-custom">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                                <th class="text-end">Hapus</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): $p = $it['produk']; ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <?php if (!empty($p['gambar']) && is_file(__DIR__ . '/../uploads/produk/' . basename($p['gambar']))): ?>
                                                <img src="uploads/produk/<?= e($p['gambar']) ?>"
                                                     alt="<?= e($p['nama_produk']) ?>" class="keranjang-thumb">
                                            <?php else: ?>
                                                <span class="keranjang-thumb keranjang-thumb-kosong"><i class="bi bi-image"></i></span>
                                            <?php endif; ?>
                                            <div>
                                                <strong><?= e($p['nama_produk']) ?></strong>
                                                <small class="d-block text-muted">Stok: <?= (int) $p['stok'] ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= $formatRupiah($p['harga']) ?></td>
                                    <td>
                                        <input type="number" class="form-control keranjang-qty"
                                               name="jumlah[<?= (int) $p['id_produk'] ?>]"
                                               value="<?= (int) $it['qty'] ?>"
                                               min="0" max="<?= (int) $p['stok'] ?>">
                                    </td>
                                    <td><strong><?= $formatRupiah($it['subtotal']) ?></strong></td>
                                    <td class="text-end">
                                        <button type="submit" name="hapus" value="<?= (int) $p['id_produk'] ?>"
                                                class="dashboard-button dashboard-button-danger"
                                                title="Hapus dari keranjang">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="keranjang-aksi">
                    <a href="index.php?page=katalog" class="dashboard-button dashboard-button-light">
                        <i class="bi bi-plus-circle"></i> Tambah Produk
                    </a>
                    <button type="submit" name="aksi" value="ubah" class="dashboard-button dashboard-button-light">
                        <i class="bi bi-arrow-repeat"></i> Perbarui
                    </button>
                    <button type="submit" name="aksi" value="kosongkan" class="dashboard-button dashboard-button-light"
                            onclick="return confirm('Kosongkan seluruh keranjang?')">
                        <i class="bi bi-x-circle"></i> Kosongkan
                    </button>
                </div>

                <div class="estimasi-total">
                    <span>Total Belanja</span>
                    <strong><?= $formatRupiah($grandTotal) ?></strong>
                </div>

                <button type="submit" formaction="checkout.php" formmethod="post"
                        class="dashboard-button dashboard-button-primary keranjang-checkout">
                    <i class="bi bi-bag-check"></i> Buat Pesanan
                </button>

            </form>

        <?php endif; ?>
    </section>

</div>