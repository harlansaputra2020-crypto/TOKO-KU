<?php
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_produk WHERE id_produk = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

$cats = $pdo->query("
    SELECT * FROM tbl_kategori
    ORDER BY nama_kategori
")->fetchAll(PDO::FETCH_ASSOC);

$rows = $pdo->query("
    SELECT p.*, k.nama_kategori
    FROM tbl_produk p
    LEFT JOIN tbl_kategori k ON k.id_kategori = p.id_kategori
    ORDER BY p.id_produk DESC
")->fetchAll(PDO::FETCH_ASSOC);

$totalProduk = count($rows);
$totalStok = array_sum(array_map(fn($r) => (int) $r['stok'], $rows));
$stokRendah = count(array_filter($rows, fn($r) => (int) $r['stok'] <= 5));

$formatRupiah = fn($angka) => 'Rp ' . number_format((float) $angka, 0, ',', '.');
?>

<style>
.produk-thumb{width:48px;height:48px;object-fit:cover;border-radius:8px;flex-shrink:0}
.produk-thumb-lg{width:96px;height:96px}
.produk-thumb-kosong{display:inline-grid;place-items:center;background:#eef2f7;color:#8fa1bf;font-size:20px}
</style>

<div class="page-dashboard">

    <div class="page-intro">
        <div>
            <h2>Manajemen Produk</h2>
            <p>Kelola katalog, harga, kategori, dan persediaan produk.</p>
        </div>
        <span class="dashboard-badge">
            <i class="bi bi-box-seam"></i>
            <?= $totalProduk ?> Produk
        </span>
    </div>

    <div class="page-grid">

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3><?= $edit ? 'Edit Produk' : 'Tambah Produk' ?></h3>
                    <p>Lengkapi informasi produk toko.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-box-seam"></i></span>
            </div>

            <form action="actions/produk.php" method="post" enctype="multipart/form-data" class="form-dashboard">
                <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">

                <?php if ($edit): ?>
                    <input type="hidden" name="id" value="<?= (int) $edit['id_produk'] ?>">
                <?php endif; ?>

                <label>Nama Produk</label>
                <input class="form-control" name="nama_produk" required
                    value="<?= e($edit['nama_produk'] ?? '') ?>"
                    placeholder="Masukkan nama produk">

                <label for="barcode">Barcode Produk</label>
                <input class="form-control" id="barcode" name="barcode" maxlength="50" autocomplete="off"
                    value="<?= e($edit['barcode'] ?? '') ?>"
                    placeholder="Klik di sini lalu scan barcode kemasan">
                <small class="text-muted">Opsional. Kosongkan jika produk tidak punya barcode; sistem tetap bisa memakai label TK.</small>

                <label>Kategori</label>
                <select class="form-select" name="id_kategori">
                    <option value="">Tanpa kategori</option>
                    <?php foreach ($cats as $cat): ?>
                        <option value="<?= (int) $cat['id_kategori'] ?>"
                            <?= (string) ($edit['id_kategori'] ?? '') === (string) $cat['id_kategori'] ? 'selected' : '' ?>>
                            <?= e($cat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="row">
                    <div class="col-md-6">
                        <label>Harga (Rp)</label>
                        <input type="number" min="0" step="0.01" class="form-control"
                            name="harga" required value="<?= e($edit['harga'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label>Stok</label>
                        <input type="number" min="0" class="form-control"
                            name="stok" required value="<?= e($edit['stok'] ?? '0') ?>">
                    </div>
                </div>

                <label>Deskripsi</label>
                <textarea class="form-control" name="deskripsi" rows="3"
                    placeholder="Keterangan produk"><?= e($edit['deskripsi'] ?? '') ?></textarea>

                <label for="gambar">Gambar Produk</label>
                <?php if (!empty($edit['gambar']) && is_file(__DIR__ . '/../uploads/produk/' . basename($edit['gambar']))): ?>
                    <div class="mb-2">
                        <img src="uploads/produk/<?= e($edit['gambar']) ?>" alt="Gambar saat ini"
                            class="produk-thumb produk-thumb-lg">
                        <small class="d-block text-muted mt-1">Gambar saat ini. Pilih file baru untuk menggantinya.</small>
                    </div>
                <?php endif; ?>
                <input type="file" class="form-control" id="gambar" name="gambar"
                    accept="image/png,image/jpeg,image/webp">
                <small class="text-muted">JPG, PNG, atau WebP. Maksimal 2 MB.</small>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="dashboard-button dashboard-button-primary">
                        <i class="bi bi-check-circle"></i>
                        Simpan Produk
                    </button>

                    <?php if ($edit): ?>
                        <a href="index.php?page=produk" class="dashboard-button dashboard-button-light">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Ringkasan Persediaan</h3>
                    <p>Informasi stok produk toko.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-clipboard-data"></i></span>
            </div>

            <div class="dashboard-metric">
                <span>Total Jenis Produk</span>
                <strong><?= number_format($totalProduk) ?></strong>
            </div>

            <div class="dashboard-metric">
                <span>Total Stok Barang</span>
                <strong><?= number_format($totalStok) ?></strong>
            </div>

            <div class="dashboard-info mt-3">
                <i class="bi bi-exclamation-circle"></i>
                <div>
                    <strong>Perhatian Stok</strong>
                    <p><?= number_format($stokRendah) ?> produk memiliki stok 5 unit atau kurang. Periksa persediaan secara berkala.</p>
                </div>
            </div>
        </section>

    </div>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div>
                <h3>Daftar Produk</h3>
                <p>Seluruh produk yang tersedia di toko.</p>
            </div>

            <div class="dashboard-search">
                <i class="bi bi-search"></i>
                <input type="text" id="tableSearch" placeholder="Cari nama atau kategori...">
            </div>
        </div>

        <div class="table-responsive-custom">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <?php if (!empty($row['gambar']) && is_file(__DIR__ . '/../uploads/produk/' . basename($row['gambar']))): ?>
                                        <img src="uploads/produk/<?= e($row['gambar']) ?>"
                                            alt="<?= e($row['nama_produk']) ?>" class="produk-thumb">
                                    <?php else: ?>
                                        <span class="produk-thumb produk-thumb-kosong"><i class="bi bi-image"></i></span>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?= e($row['nama_produk']) ?></strong>
                                        <?php if (!empty($row['barcode'])): ?>
                                            <small class="d-block text-muted"><?= e($row['barcode']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($row['nama_kategori'] ?? 'Tanpa kategori') ?></td>
                            <td><strong><?= $formatRupiah($row['harga']) ?></strong></td>
                            <td>
                                <?php if ((int) $row['stok'] <= 5): ?>
                                    <span class="dashboard-badge dashboard-badge-orange">
                                        <?= (int) $row['stok'] ?> unit
                                    </span>
                                <?php else: ?>
                                    <span class="dashboard-badge dashboard-badge-green">
                                        <?= (int) $row['stok'] ?> unit
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a class="dashboard-button dashboard-button-light"
                                    href="barcode.php?id=<?= (int) $row['id_produk'] ?>"
                                    target="_blank" rel="noopener" title="Cetak label barcode">
                                    <i class="bi bi-upc"></i>
                                </a>
                                <a class="dashboard-button dashboard-button-light"
                                    href="index.php?page=produk&edit=<?= (int) $row['id_produk'] ?>">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <form class="d-inline" action="actions/produk.php" method="post"
                                    onsubmit="return confirm('Yakin ingin menghapus produk ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $row['id_produk'] ?>">
                                    <button class="dashboard-button dashboard-button-danger" type="submit">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$rows): ?>
                        <tr><td colspan="5" class="dashboard-empty">
                            <i class="bi bi-box-seam"></i>Belum ada produk.
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('tableSearch');
    if (!search) return;

    search.addEventListener('input', function () {
        const keyword = this.value.toLowerCase();

        document.querySelectorAll('.dashboard-table tbody tr').forEach(function (row) {
            row.style.display = row.innerText.toLowerCase().includes(keyword) ? '' : 'none';
        });
    });
});
</script>