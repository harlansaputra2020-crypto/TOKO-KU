<?php
// =============================================
// TOKOKITA - KARTU RFID STAF (KASIR DAN ADMIN)
// Dipanggil melalui index.php. Hanya untuk admin.
// =============================================

if (strtolower(trim((string) ($rolePengguna ?? ''))) !== 'admin') {
    echo '<div class="alert alert-danger">Akses ditolak.</div>';
    return;
}

$pesan = '';
$jenisPesan = 'success';
$kolomAda = true;

// ---------------------------------------------
// PROSES FORM
// ---------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';
    $idAkun = (int) ($_POST['id_akun'] ?? 0);

    try {

        $stmt = $pdo->prepare("
            SELECT id_akun, nama, role
            FROM tbl_akun
            WHERE id_akun = ? AND role IN ('admin', 'kasir')
            LIMIT 1
        ");
        $stmt->execute([$idAkun]);
        $akun = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$akun) {
            throw new Exception('Akun tidak ditemukan.');
        }

        if ($aksi === 'pasang') {

            $uid = strtoupper(trim((string) ($_POST['rfid_uid'] ?? '')));

            if ($uid === '') {
                throw new Exception('Tempelkan kartu ke reader terlebih dahulu.');
            }
            if (strlen($uid) < 6) {
                throw new Exception('UID kartu terlalu pendek. Coba pindai ulang.');
            }

            // UID tidak boleh dipakai akun staf lain atau member
            $stmt = $pdo->prepare("SELECT nama FROM tbl_akun WHERE rfid_uid = ? AND id_akun <> ? LIMIT 1");
            $stmt->execute([$uid, $idAkun]);
            if ($pakai = $stmt->fetchColumn()) {
                throw new Exception('Kartu ini sudah dipakai akun ' . $pakai . '.');
            }

            $stmt = $pdo->prepare("SELECT nama_pelanggan FROM tbl_pelanggan WHERE rfid_uid = ? LIMIT 1");
            $stmt->execute([$uid]);
            if ($pakai = $stmt->fetchColumn()) {
                throw new Exception('Kartu ini sudah dipakai member ' . $pakai . '.');
            }

            $stmt = $pdo->prepare("UPDATE tbl_akun SET rfid_uid = ? WHERE id_akun = ?");
            $stmt->execute([$uid, $idAkun]);

            log_activity($pdo, 'Memasang kartu RFID untuk akun ' . $akun['nama']);
            $pesan = 'Kartu berhasil dipasang untuk ' . $akun['nama'] . '.';

        } elseif ($aksi === 'lepas') {

            $stmt = $pdo->prepare("UPDATE tbl_akun SET rfid_uid = NULL WHERE id_akun = ?");
            $stmt->execute([$idAkun]);

            log_activity($pdo, 'Melepas kartu RFID akun ' . $akun['nama']);
            $pesan = 'Kartu dilepas dari ' . $akun['nama'] . '.';
        }

    } catch (PDOException $e) {

        error_log('Kartu staf: ' . $e->getMessage());
        $jenisPesan = 'danger';
        $pesan = 'Gagal menyimpan. Pastikan kolom rfid_uid sudah ada di tabel tbl_akun.';

    } catch (Exception $e) {

        $jenisPesan = 'danger';
        $pesan = $e->getMessage();
    }
}

// ---------------------------------------------
// DAFTAR AKUN STAF
// ---------------------------------------------

$rows = [];

try {
    $rows = $pdo->query("
        SELECT id_akun, nama, username, role, status, rfid_uid
        FROM tbl_akun
        WHERE role IN ('admin', 'kasir')
        ORDER BY role, nama
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Daftar kartu staf: ' . $e->getMessage());
    $kolomAda = false;
}

$jumlahTerpasang = count(array_filter($rows, fn($r) => !empty($r['rfid_uid'])));
?>

<div class="page-dashboard">

    <div class="page-intro">
        <div>
            <h2>Kartu Staf</h2>
            <p>Pasang kartu RFID untuk kasir dan admin agar bisa masuk dengan menempelkan kartu.</p>
        </div>
        <span class="dashboard-badge">
            <i class="bi bi-person-badge"></i>
            <?= $jumlahTerpasang ?> dari <?= count($rows) ?> akun punya kartu
        </span>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
            <?= e($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!$kolomAda): ?>

        <section class="dashboard-panel">
            <div class="dashboard-info">
                <i class="bi bi-exclamation-circle"></i>
                <div>
                    <strong>Kolom rfid_uid belum ada</strong>
                    <p>Jalankan perintah ini di phpMyAdmin (database db_tokoku), lalu muat ulang halaman:</p>
                    <code>ALTER TABLE tbl_akun ADD COLUMN rfid_uid VARCHAR(50) NULL UNIQUE;</code>
                </div>
            </div>
        </section>

    <?php else: ?>

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Akun Admin dan Kasir</h3>
                    <p>Klik kolom kartu, lalu tempelkan kartu ke reader. Data tersimpan otomatis.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-credit-card-2-front"></i></span>
            </div>

            <div class="table-responsive-custom">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Peran</th>
                            <th>Status</th>
                            <th>Kartu RFID</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <?php $punya = !empty($r['rfid_uid']); ?>
                            <tr>
                                <td><strong><?= e($r['nama']) ?></strong></td>
                                <td><?= e($r['username']) ?></td>
                                <td>
                                    <span class="dashboard-badge <?= strtolower($r['role']) === 'admin' ? '' : 'dashboard-badge-orange' ?>">
                                        <?= e(ucfirst($r['role'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="dashboard-badge <?= strtolower(trim($r['status'])) === 'aktif' ? 'dashboard-badge-green' : 'dashboard-badge-orange' ?>">
                                        <?= e(ucfirst($r['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" action="index.php?page=kartu_staff" class="d-flex align-items-center gap-2">
                                        <input type="hidden" name="aksi" value="pasang">
                                        <input type="hidden" name="id_akun" value="<?= (int) $r['id_akun'] ?>">
                                        <input class="form-control form-control-sm" style="min-width:170px" type="text"
                                               name="rfid_uid" autocomplete="off"
                                               placeholder="<?= $punya ? 'Tempel kartu baru untuk mengganti' : 'Tempel kartu ke reader' ?>">
                                        <?php if ($punya): ?>
                                            <span class="dashboard-badge dashboard-badge-green" title="Kartu sudah terpasang">
                                                <i class="bi bi-check-circle"></i> Terpasang
                                            </span>
                                        <?php endif; ?>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <?php if ($punya): ?>
                                        <form method="post" action="index.php?page=kartu_staff" class="d-inline"
                                              onsubmit="return confirm('Lepas kartu dari akun ini?')">
                                            <input type="hidden" name="aksi" value="lepas">
                                            <input type="hidden" name="id_akun" value="<?= (int) $r['id_akun'] ?>">
                                            <button class="dashboard-button dashboard-button-danger" title="Lepas kartu">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$rows): ?>
                            <tr><td colspan="6" class="dashboard-empty">
                                <i class="bi bi-person-badge"></i>Belum ada akun admin atau kasir.
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="dashboard-panel">
            <div class="dashboard-info">
                <i class="bi bi-shield-lock"></i>
                <div>
                    <strong>Aturan keamanan</strong>
                    <p>Kasir masuk cukup dengan kartu. Admin masuk dengan kartu lalu password, karena nomor kartu bisa disalin. Simpan kartu staf di tempat aman dan lepas kartu yang hilang dari tabel ini.</p>
                </div>
            </div>
        </section>

    <?php endif; ?>

</div>