<?php
// ==================================================
// DAFTAR KARTU RFID UNTUK ADMIN & KASIR
// Hanya bisa dibuka oleh admin.
// Simpan di: pages/rfid_staf.php
// ==================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

wajibRole(['admin']);

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {

        $error = 'Sesi form tidak valid. Muat ulang halaman.';

    } else {

        $idAkun = (int) ($_POST['id_akun'] ?? 0);
        $uid = strtoupper(trim((string) ($_POST['uid'] ?? '')));
        $hapus = isset($_POST['hapus']);

        try {

            if ($idAkun <= 0) {

                $error = 'Pilih akun terlebih dahulu.';

            } elseif ($hapus) {

                $stmt = $pdo->prepare("UPDATE tbl_akun SET rfid_uid = NULL WHERE id_akun = ? AND role IN ('admin','kasir')");
                $stmt->execute([$idAkun]);
                log_activity($pdo, 'Kartu RFID dilepas dari akun #' . $idAkun);
                $pesan = 'Kartu berhasil dilepas dari akun.';

            } elseif (strlen($uid) < 6) {

                $error = 'Tempelkan kartu pada reader sampai nomor kartu muncul.';

            } else {

                // Satu kartu tidak boleh dipakai akun lain atau member.
                $cek = $pdo->prepare("SELECT 1 FROM tbl_akun WHERE rfid_uid = ? AND id_akun <> ? LIMIT 1");
                $cek->execute([$uid, $idAkun]);
                $dipakaiAkun = (bool) $cek->fetchColumn();

                $dipakaiMember = false;
                try {
                    $cek = $pdo->prepare("SELECT 1 FROM tbl_pelanggan WHERE rfid_uid = ? LIMIT 1");
                    $cek->execute([$uid]);
                    $dipakaiMember = (bool) $cek->fetchColumn();
                } catch (PDOException $e) {
                    // kolom member belum ada, abaikan
                }

                if ($dipakaiAkun || $dipakaiMember) {

                    $error = 'Kartu ini sudah dipakai akun atau member lain.';

                } else {

                    $stmt = $pdo->prepare("UPDATE tbl_akun SET rfid_uid = ? WHERE id_akun = ? AND role IN ('admin','kasir')");
                    $stmt->execute([$uid, $idAkun]);
                    log_activity($pdo, 'Kartu RFID dipasang ke akun #' . $idAkun);
                    $pesan = 'Kartu berhasil dihubungkan ke akun.';
                }
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = 'Terjadi kesalahan database. Pastikan rfid_staf.sql sudah dijalankan.';
        }
    }
}

$daftar = [];
try {
    $daftar = $pdo->query("
        SELECT id_akun, nama, username, role, status, rfid_uid
        FROM tbl_akun
        WHERE role IN ('admin', 'kasir')
        ORDER BY role, nama
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = $error ?: 'Kolom rfid_uid belum ada. Jalankan rfid_staf.sql terlebih dahulu.';
}

function h($t): string { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu RFID Staf | TokoKita</title>
    <style>
        body { font-family: system-ui, Arial, sans-serif; background: #f3f6f5; color: #12201f; margin: 0; padding: 24px; }
        .wrap { max-width: 760px; margin: 0 auto; }
        h1 { font-size: 22px; margin: 0 0 6px; }
        p.sub { color: #5d6f6d; margin: 0 0 20px; }
        .card { background: #fff; border: 1px solid #d9e2e0; border-radius: 12px; padding: 20px; margin-bottom: 20px; }
        label { display: block; font-weight: 600; margin: 12px 0 6px; }
        select, input[type=text] { width: 100%; padding: 10px 12px; border: 1px solid #d9e2e0; border-radius: 8px; font-size: 15px; }
        button { padding: 10px 18px; border: 0; border-radius: 8px; background: #0f5f5a; color: #fff; font-weight: 700; cursor: pointer; margin-top: 14px; }
        button.lepas { background: #b42318; margin-top: 0; padding: 6px 12px; font-size: 13px; }
        .ok { background: #e7f6ee; color: #146c43; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; }
        .err { background: #fdecea; color: #b42318; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #d9e2e0; }
        .tag { font-size: 12px; background: #eef3f2; border-radius: 6px; padding: 2px 8px; }
        a { color: #0f5f5a; }
    </style>
</head>
<body>
<div class="wrap">

    <h1>Kartu RFID Admin &amp; Kasir</h1>
    <p class="sub">Pilih akun, klik kolom kartu, lalu tempelkan kartu pada reader. <a href="/tokoku/index.php">Kembali</a></p>

    <?php if ($pesan): ?><div class="ok"><?= h($pesan) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>

    <div class="card">
        <form method="POST" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">

            <label for="id_akun">Akun</label>
            <select name="id_akun" id="id_akun" required>
                <option value="">-- pilih akun --</option>
                <?php foreach ($daftar as $a): ?>
                    <option value="<?= (int) $a['id_akun'] ?>"><?= h($a['nama']) ?> (<?= h($a['role']) ?>)</option>
                <?php endforeach; ?>
            </select>

            <label for="uid">Nomor kartu</label>
            <input type="text" name="uid" id="uid" placeholder="Klik di sini, lalu tempelkan kartu" autofocus>

            <button type="submit">Simpan kartu</button>
        </form>
    </div>

    <div class="card">
        <table>
            <thead><tr><th>Nama</th><th>Peran</th><th>Kartu</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $a): ?>
                <tr>
                    <td><?= h($a['nama']) ?><br><small><?= h($a['username']) ?></small></td>
                    <td><span class="tag"><?= h($a['role']) ?></span></td>
                    <td><?= $a['rfid_uid'] ? h(substr($a['rfid_uid'], 0, 2) . '••••' . substr($a['rfid_uid'], -2)) : 'Belum ada' ?></td>
                    <td>
                        <?php if ($a['rfid_uid']): ?>
                            <form method="POST" onsubmit="return confirm('Lepas kartu dari akun ini?');">
                                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                <input type="hidden" name="id_akun" value="<?= (int) $a['id_akun'] ?>">
                                <button type="submit" name="hapus" value="1" class="lepas">Lepas</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

<script>
// Reader mengetik nomor kartu lalu menekan Enter. Cegah Enter mengirim form
// sebelum admin memilih akun, supaya tidak salah simpan.
document.getElementById('uid').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        if (!document.getElementById('id_akun').value) {
            alert('Pilih akun terlebih dahulu, lalu tempelkan kartu lagi.');
            this.value = '';
        }
    }
});
</script>
</body>
</html>