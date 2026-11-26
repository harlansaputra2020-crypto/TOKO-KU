<?php
// ======================================================
// pages/member.php - Kelola member dan kartu member
// ======================================================
require_once __DIR__ . '/../config/member_helper.php';

$idUmum = siapkan_member($pdo);

$members = $pdo->query("
    SELECT * FROM tbl_pelanggan
    WHERE is_member = 1
    ORDER BY nama_pelanggan
")->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT *
    FROM tbl_pelanggan
    WHERE is_member = 0 AND id_pelanggan <> ?
    ORDER BY nama_pelanggan
");
$stmt->execute([$idUmum]);
$bukanMember = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-dashboard">

    <div class="page-intro">
        <div>
            <h2>Member dan Kartu Member</h2>
            <p>Daftarkan pelanggan menjadi member, pasang kartu RFID, lalu cetak kartunya.</p>
        </div>
        <span class="dashboard-badge">
            <i class="bi bi-credit-card-2-front"></i>
            <?= number_format(count($members)) ?> Member
        </span>
    </div>

    <div class="page-grid">

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Daftarkan Member Baru</h3>
                    <p>Pilih pelanggan, lalu tempelkan kartu RFID ke reader (boleh dikosongkan dulu).</p>
                </div>
                <span class="panel-icon"><i class="bi bi-person-plus-fill"></i></span>
            </div>

            <?php if (!$bukanMember): ?>
                <div class="dashboard-info">
                    <i class="bi bi-info-circle"></i>
                    <div>
                        <strong>Tidak ada pelanggan lain</strong>
                        <p>Semua pelanggan sudah menjadi member. Tambah pelanggan baru di menu Data Pelanggan.</p>
                    </div>
                </div>
            <?php else: ?>
                <form action="actions/member_aksi.php" method="post" class="form-dashboard">
                    <input type="hidden" name="aksi" value="jadikan">

                    <label>Pelanggan</label>
                    <select class="form-select" name="id_pelanggan" required>
                        <option value="">Pilih pelanggan</option>
                        <?php foreach ($bukanMember as $p): ?>
                            <option value="<?= (int) $p['id_pelanggan'] ?>">
                                <?= e($p['nama_pelanggan']) ?> — <?= e(telepon_pelanggan($p)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label>UID Kartu RFID (opsional)</label>
                    <input class="form-control" type="text" name="rfid_uid" autocomplete="off"
                           placeholder="Klik di sini lalu tempelkan kartu ke reader">

                    <button class="dashboard-button dashboard-button-primary w-100 mt-3" type="submit">
                        <i class="bi bi-check-circle"></i>
                        Jadikan Member
                    </button>
                </form>
            <?php endif; ?>
        </section>

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Cara Pakai Kartu</h3>
                    <p>Alur kartu member.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-list-check"></i></span>
            </div>

            <div class="dashboard-steps">
                <div class="dashboard-step"><span class="dashboard-step-number">1</span>
                    <div><strong>Jadikan member</strong><small>Nomor member dibuat otomatis.</small></div></div>
                <div class="dashboard-step"><span class="dashboard-step-number">2</span>
                    <div><strong>Pasang kartu RFID</strong><small>Klik kolom RFID lalu tempelkan kartu.</small></div></div>
                <div class="dashboard-step"><span class="dashboard-step-number">3</span>
                    <div><strong>Cetak kartu member</strong><small>Tombol Cetak Kartu pada tabel.</small></div></div>
                <div class="dashboard-step"><span class="dashboard-step-number">4</span>
                    <div><strong>Login dan transaksi</strong><small>Member login dengan menempelkan kartu di halaman login, atau dipindai di kasir.</small></div></div>
            </div>
        </section>

    </div>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div>
                <h3>Daftar Member</h3>
                <p>Reader RFID bekerja seperti keyboard. Klik kolom RFID lalu tempelkan kartu, data tersimpan otomatis.</p>
            </div>
        </div>

        <div class="table-responsive-custom">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>No. Member</th>
                        <th>Nama</th>
                        <th>No. HP</th>
                        <th>Kartu RFID</th>
                        <th>Sejak</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><strong><?= e($m['no_member']) ?></strong></td>
                            <td><?= e($m['nama_pelanggan']) ?></td>
                            <td><?= e(telepon_pelanggan($m)) ?></td>
                            <td>
                                <form action="actions/member_aksi.php" method="post" class="d-flex gap-1">
                                    <input type="hidden" name="aksi" value="rfid">
                                    <input type="hidden" name="id_pelanggan" value="<?= (int) $m['id_pelanggan'] ?>">
                                    <input class="form-control form-control-sm" style="min-width:150px" type="text"
                                           name="rfid_uid" value="<?= e($m['rfid_uid'] ?? '') ?>"
                                           autocomplete="off" placeholder="Belum ada kartu">
                                </form>
                            </td>
                            <td><?= !empty($m['tgl_member']) ? e(date('d-m-Y', strtotime($m['tgl_member']))) : '-' ?></td>
                            <td class="text-end">
                                <a href="kartu.php?id=<?= (int) $m['id_pelanggan'] ?>" target="_blank" rel="noopener"
                                   class="dashboard-button dashboard-button-light">
                                    <i class="bi bi-printer"></i> Cetak Kartu
                                </a>
                                <form action="actions/member_aksi.php" method="post" class="d-inline"
                                      onsubmit="return confirm('Cabut status member?')">
                                    <input type="hidden" name="aksi" value="cabut">
                                    <input type="hidden" name="id_pelanggan" value="<?= (int) $m['id_pelanggan'] ?>">
                                    <button class="dashboard-button dashboard-button-danger" title="Cabut member">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$members): ?>
                        <tr><td colspan="6" class="dashboard-empty">
                            <i class="bi bi-credit-card-2-front"></i>Belum ada member.
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>