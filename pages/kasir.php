<?php
// ======================================================
// pages/kasir.php - Kelola akun kasir (khusus admin)
// ======================================================

$daftarKasir = $pdo->query("
    SELECT id_akun, nama, username, status
    FROM tbl_akun
    WHERE role = 'kasir'
    ORDER BY id_akun
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-dashboard">

    <div class="page-intro">
        <div>
            <h2>Kelola Kasir</h2>
            <p>Tambahkan akun kasir baru untuk TokoKita.</p>
        </div>
        <span class="dashboard-badge">
            <i class="bi bi-person-badge"></i>
            <?= number_format(count($daftarKasir)) ?> Kasir
        </span>
    </div>

    <div class="page-grid">

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Tambah Kasir Baru</h3>
                    <p>Kasir login memakai username dan password ini.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-person-plus-fill"></i></span>
            </div>

            <form action="actions/kasir_aksi.php" method="post" class="form-dashboard" autocomplete="off">

                <label>Nama Lengkap</label>
                <input class="form-control" type="text" name="nama" required placeholder="Contoh: Siti Aminah">

                <label>Username</label>
                <input class="form-control" type="text" name="username" required
                       pattern="[A-Za-z0-9_.]{3,30}" placeholder="Contoh: kasir2">
                <small class="text-muted">3-30 karakter: huruf, angka, titik, atau garis bawah.</small>

                <label>Password</label>
                <input class="form-control" type="password" name="password" required minlength="6"
                       placeholder="Minimal 6 karakter">

                <button class="dashboard-button dashboard-button-primary w-100 mt-3" type="submit">
                    <i class="bi bi-check-circle"></i>
                    Tambah Kasir
                </button>
            </form>
        </section>

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Daftar Kasir</h3>
                    <p>Akun kasir yang sudah terdaftar.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-people-fill"></i></span>
            </div>

            <div class="table-responsive-custom">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarKasir as $k): ?>
                            <tr>
                                <td><strong><?= e($k['nama']) ?></strong></td>
                                <td><?= e($k['username']) ?></td>
                                <td><?= e(ucfirst((string) $k['status'])) ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$daftarKasir): ?>
                            <tr><td colspan="3" class="dashboard-empty">
                                <i class="bi bi-person-badge"></i>Belum ada kasir.
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </div>
</div>