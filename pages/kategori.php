<?php
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_kategori WHERE id_kategori = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

$rows = $pdo->query("
    SELECT k.*, COUNT(p.id_produk) AS jumlah_produk
    FROM tbl_kategori k
    LEFT JOIN tbl_produk p ON p.id_kategori = k.id_kategori
    GROUP BY k.id_kategori
    ORDER BY k.id_kategori DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-dashboard">

    <div class="page-intro">
        <div>
            <h2>Kategori Produk</h2>
            <p>Kelompokkan produk agar inventaris toko lebih teratur.</p>
        </div>
        <span class="dashboard-badge">
            <i class="bi bi-tags-fill"></i>
            <?= count($rows) ?> Kategori
        </span>
    </div>

    <div class="page-grid">

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></h3>
                    <p><?= $edit ? 'Perbarui informasi kategori.' : 'Buat kategori produk baru.' ?></p>
                </div>
                <span class="panel-icon"><i class="bi bi-tags-fill"></i></span>
            </div>

            <form action="actions/kategori.php" method="post" class="form-dashboard">
                <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">

                <?php if ($edit): ?>
                    <input type="hidden" name="id" value="<?= (int) $edit['id_kategori'] ?>">
                <?php endif; ?>

                <label>Nama Kategori</label>
                <input
                    class="form-control"
                    name="nama_kategori"
                    maxlength="100"
                    required
                    value="<?= e($edit['nama_kategori'] ?? '') ?>"
                    placeholder="Contoh: Elektronik"
                >

                <label>Deskripsi</label>
                <textarea
                    class="form-control"
                    name="deskripsi"
                    rows="3"
                    placeholder="Keterangan kategori"
                ><?= e($edit['deskripsi'] ?? '') ?></textarea>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="dashboard-button dashboard-button-primary">
                        <i class="bi bi-check-circle"></i>
                        Simpan Kategori
                    </button>

                    <?php if ($edit): ?>
                        <a href="index.php?page=kategori" class="dashboard-button dashboard-button-light">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Ringkasan Kategori</h3>
                    <p>Informasi pengelompokan produk.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-bar-chart-line"></i></span>
            </div>

            <div class="dashboard-metric">
                <span>Total Kategori</span>
                <strong><?= number_format(count($rows)) ?></strong>
            </div>

            <div class="dashboard-info mt-3">
                <i class="bi bi-info-circle"></i>
                <div>
                    <strong>Tips Pengelolaan</strong>
                    <p>Gunakan nama kategori yang jelas agar produk lebih mudah dicari dan laporan lebih teratur.</p>
                </div>
            </div>
        </section>

    </div>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div>
                <h3>Daftar Kategori</h3>
                <p>Semua kategori produk yang telah dibuat.</p>
            </div>

            <div class="dashboard-search">
                <i class="bi bi-search"></i>
                <input type="text" id="tableSearch" placeholder="Cari kategori...">
            </div>
        </div>

        <div class="table-responsive-custom">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th>Jumlah Produk</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><strong>#<?= (int) $row['id_kategori'] ?></strong></td>
                            <td><strong><?= e($row['nama_kategori']) ?></strong></td>
                            <td><?= e($row['deskripsi'] ?? '-') ?></td>
                            <td>
                                <span class="dashboard-badge">
                                    <?= (int) $row['jumlah_produk'] ?> Produk
                                </span>
                            </td>
                            <td class="text-end">
                                <a class="dashboard-button dashboard-button-light"
                                    href="index.php?page=kategori&edit=<?= (int) $row['id_kategori'] ?>">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <form class="d-inline" action="actions/kategori.php" method="post"
                                    onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $row['id_kategori'] ?>">
                                    <button type="submit" class="dashboard-button dashboard-button-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$rows): ?>
                        <tr><td colspan="5" class="dashboard-empty">
                            <i class="bi bi-tags"></i>Belum ada kategori produk.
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