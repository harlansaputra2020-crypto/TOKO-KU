<?php
// ======================================================
// TOKOKITA - MANAJEMEN DATA PELANGGAN
// Dipanggil melalui index.php
// ======================================================

$pesan = '';
$jenisPesan = 'success';
$edit = null;

// Hanya Admin dan Kasir
if (!in_array($rolePengguna, ['admin', 'kasir'], true)) {
    echo '<div class="alert alert-danger">Anda tidak memiliki izin.</div>';
    return;
}

// ------------------------------------------------------
// PROSES FORM
// ------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    try {

        if ($aksi === 'tambah' || $aksi === 'ubah') {

            $nama = trim($_POST['nama_pelanggan'] ?? '');
            $noHp = trim($_POST['no_hp'] ?? '');
            $kota = trim($_POST['kota'] ?? '');
            $alamat = trim($_POST['alamat'] ?? '');

            if ($nama === '') {
                throw new Exception('Nama pelanggan wajib diisi.');
            }

            if ($aksi === 'tambah') {

                $stmt = $pdo->prepare("
                    INSERT INTO tbl_pelanggan
                    (nama_pelanggan, no_hp, kota, alamat)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $nama,
                    $noHp,
                    $kota,
                    $alamat
                ]);

                $pesan = 'Data pelanggan berhasil ditambahkan.';

            } else {

                $id = (int)($_POST['id_pelanggan'] ?? 0);

                if ($id <= 0) {
                    throw new Exception('ID pelanggan tidak valid.');
                }

                $stmt = $pdo->prepare("
                    UPDATE tbl_pelanggan
                    SET nama_pelanggan = ?,
                        no_hp = ?,
                        kota = ?,
                        alamat = ?
                    WHERE id_pelanggan = ?
                ");

                $stmt->execute([
                    $nama,
                    $noHp,
                    $kota,
                    $alamat,
                    $id
                ]);

                $pesan = 'Data pelanggan berhasil diperbarui.';
            }
        }

        if ($aksi === 'hapus') {

            if ($rolePengguna !== 'admin') {
                throw new Exception('Hanya Admin yang dapat menghapus pelanggan.');
            }

            $id = (int)($_POST['id_pelanggan'] ?? 0);

            if ($id <= 0) {
                throw new Exception('ID pelanggan tidak valid.');
            }

            $stmt = $pdo->prepare("
                DELETE FROM tbl_pelanggan
                WHERE id_pelanggan = ?
            ");

            $stmt->execute([$id]);

            $pesan = 'Data pelanggan berhasil dihapus.';
        }

    } catch (PDOException $e) {

        error_log('CRUD pelanggan: ' . $e->getMessage());

        $jenisPesan = 'danger';
        $pesan = 'Data gagal diproses. Periksa struktur tabel atau relasi transaksi.';

    } catch (Exception $e) {

        $jenisPesan = 'danger';
        $pesan = $e->getMessage();
    }
}

// ------------------------------------------------------
// AMBIL DATA EDIT
// ------------------------------------------------------

if (isset($_GET['edit'])) {

    $idEdit = (int)$_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT *
        FROM tbl_pelanggan
        WHERE id_pelanggan = ?
        LIMIT 1
    ");

    $stmt->execute([$idEdit]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ------------------------------------------------------
// PENCARIAN
// ------------------------------------------------------

$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {

    $stmt = $pdo->prepare("
        SELECT *
        FROM tbl_pelanggan
        WHERE nama_pelanggan LIKE ?
           OR no_hp LIKE ?
           OR kota LIKE ?
        ORDER BY id_pelanggan DESC
    ");

    $keyword = '%' . $cari . '%';

    $stmt->execute([
        $keyword,
        $keyword,
        $keyword
    ]);

    $dataPelanggan = $stmt->fetchAll(PDO::FETCH_ASSOC);

} else {

    $dataPelanggan = $pdo->query("
        SELECT *
        FROM tbl_pelanggan
        ORDER BY id_pelanggan DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<style>
.customer-page-card {
    background: #fff;
    border: 1px solid #edf0f5;
    border-radius: 16px;
    padding: 24px;
    margin-bottom: 22px;
    box-shadow: 0 4px 15px rgba(15,23,42,.03);
}
.customer-page-card h3 {
    font-size: 17px;
    font-weight: 800;
    margin-bottom: 20px;
    color: #12201f;
}
.customer-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.customer-form-grid .full {
    grid-column: 1 / -1;
}
.customer-page-card label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 7px;
    color: #475569;
}
.customer-page-card .form-control {
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    padding: 11px 13px;
    font-size: 13px;
}
.customer-page-card .form-control:focus {
    border-color: #14857d;
    box-shadow: 0 0 0 3px rgba(20,133,125,.15);
}
.customer-table-admin {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}
.customer-table-admin th {
    background: #f3f6f5;
    padding: 14px;
    font-size: 11px;
    color: #64748b;
    text-align: left;
}
.customer-table-admin td {
    padding: 14px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 12px;
    color: #475569;
}
.customer-table-admin tr:hover td {
    background: #f3f6f5;
}
.customer-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 7px 10px;
    border-radius: 8px;
    text-decoration: none;
    border: 0;
    font-size: 12px;
    cursor: pointer;
}
.customer-action-edit {
    background: #eaf5f3;
    color: #0f5f5a;
}
.customer-action-delete {
    background: #fef2f2;
    color: #dc2626;
}
.customer-search {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.customer-search input {
    flex: 1;
    min-width: 180px;
}
@media(max-width:650px) {
    .customer-form-grid {
        grid-template-columns: 1fr;
    }
    .customer-form-grid .full {
        grid-column: auto;
    }
}
</style>

<?php if ($pesan !== ''): ?>
    <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- FORM TAMBAH / EDIT -->

<div class="customer-page-card">

    <h3>
        <i class="bi bi-person-plus text-primary"></i>
        <?= $edit ? 'Edit Data Pelanggan' : 'Tambah Pelanggan Baru' ?>
    </h3>

    <form method="POST" action="index.php?page=pelanggan">

        <input type="hidden"
               name="aksi"
               value="<?= $edit ? 'ubah' : 'tambah' ?>">

        <?php if ($edit): ?>
            <input type="hidden"
                   name="id_pelanggan"
                   value="<?= (int)$edit['id_pelanggan'] ?>">
        <?php endif; ?>

        <div class="customer-form-grid">

            <div>
                <label>Nama Pelanggan *</label>
                <input type="text"
                       name="nama_pelanggan"
                       class="form-control"
                       placeholder="Masukkan nama pelanggan"
                       value="<?= e($edit['nama_pelanggan'] ?? '') ?>"
                       required>
            </div>

            <div>
                <label>Nomor HP</label>
                <input type="text"
                       name="no_hp"
                       class="form-control"
                       placeholder="Masukkan nomor HP"
                       value="<?= e($edit['no_hp'] ?? '') ?>">
            </div>

            <div>
                <label>Kota</label>
                <input type="text"
                       name="kota"
                       class="form-control"
                       placeholder="Masukkan kota"
                       value="<?= e($edit['kota'] ?? '') ?>">
            </div>

            <div>
                <label>Alamat</label>
                <input type="text"
                       name="alamat"
                       class="form-control"
                       placeholder="Masukkan alamat"
                       value="<?= e($edit['alamat'] ?? '') ?>">
            </div>

            <div class="full d-flex gap-2 flex-wrap">

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i>
                    <?= $edit ? 'Simpan Perubahan' : 'Tambah Pelanggan' ?>
                </button>

                <?php if ($edit): ?>
                    <a href="index.php?page=pelanggan"
                       class="btn btn-light">
                        Batal
                    </a>
                <?php endif; ?>

            </div>

        </div>
    </form>
</div>

<!-- DAFTAR PELANGGAN -->

<div class="customer-page-card">

    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-4">

        <h3 class="mb-0">
            <i class="bi bi-people text-primary"></i>
            Daftar Pelanggan
        </h3>

        <span class="badge bg-primary">
            <?= count($dataPelanggan) ?> Pelanggan
        </span>

    </div>

    <form method="GET"
          action="index.php"
          class="customer-search mb-4">

        <input type="hidden" name="page" value="pelanggan">

        <input type="search"
               name="cari"
               class="form-control"
               placeholder="Cari nama, nomor HP, atau kota..."
               value="<?= e($cari) ?>">

        <button type="submit" class="btn btn-primary">
            <i class="bi bi-search"></i>
            Cari
        </button>

        <a href="index.php?page=pelanggan"
           class="btn btn-light">
            Reset
        </a>

    </form>

    <div class="table-responsive">

        <table class="customer-table-admin">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Pelanggan</th>
                    <th>Nomor HP</th>
                    <th>Kota</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($dataPelanggan): ?>

                    <?php foreach ($dataPelanggan as $i => $row): ?>

                        <tr>

                            <td><?= $i + 1 ?></td>

                            <td>
                                <strong><?= e($row['nama_pelanggan'] ?? '-') ?></strong>
                            </td>

                            <td><?= e($row['no_hp'] ?? '-') ?></td>

                            <td><?= e($row['kota'] ?? '-') ?></td>

                            <td><?= e($row['alamat'] ?? '-') ?></td>

                            <td>
                                <div class="d-flex gap-2">

                                    <a class="customer-action customer-action-edit"
                                       href="index.php?page=pelanggan&edit=<?= (int)$row['id_pelanggan'] ?>"
                                       title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <?php if ($rolePengguna === 'admin'): ?>

                                        <form method="POST"
                                              action="index.php?page=pelanggan"
                                              onsubmit="return confirm('Yakin ingin menghapus pelanggan ini?')">

                                            <input type="hidden"
                                                   name="aksi"
                                                   value="hapus">

                                            <input type="hidden"
                                                   name="id_pelanggan"
                                                   value="<?= (int)$row['id_pelanggan'] ?>">

                                            <button type="submit"
                                                    class="customer-action customer-action-delete"
                                                    title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            Data pelanggan belum tersedia.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>
</div>