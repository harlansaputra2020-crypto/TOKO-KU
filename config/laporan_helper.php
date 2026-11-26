<?php
// ======================================================
// config/laporan_helper.php
// Fungsi bersama untuk laporan kasir dan laporan pelanggan.
// ======================================================

/** Menambah kolom id_kasir di tbl_transaksi bila belum ada (otomatis, aman diulang). */
function siapkan_kolom_kasir(PDO $pdo): void
{
    static $sudah = false;
    if ($sudah) return;

    $ada = $pdo->query("SHOW COLUMNS FROM tbl_transaksi LIKE 'id_kasir'")->fetch();
    if (!$ada) {
        $pdo->exec("ALTER TABLE tbl_transaksi ADD COLUMN id_kasir INT NULL");
        $pdo->exec("ALTER TABLE tbl_transaksi ADD INDEX idx_transaksi_kasir (id_kasir)");
    }
    $sudah = true;
}

/** Daftar akun kasir (dan admin yang ikut memproses transaksi) untuk pilihan filter. */
function daftar_kasir(PDO $pdo): array
{
    $rows = $pdo->query("
        SELECT id_akun, nama, role
        FROM tbl_akun
        WHERE role IN ('kasir', 'admin')
        ORDER BY (role = 'admin'), id_akun
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$r) {
        $r['label'] = $r['role'] === 'admin' ? $r['nama'] . ' (Admin)' : $r['nama'];
    }
    unset($r);

    return $rows;
}

/** Jumlah transaksi pada periode yang belum tercatat kasirnya. */
function hitung_belum_tercatat(PDO $pdo, string $dari, string $sampai): array
{
    siapkan_kolom_kasir($pdo);
    [$w, $p] = filter_laporan($dari, $sampai, 'none');
    $st = $pdo->prepare("
        SELECT COUNT(*) AS jumlah, COALESCE(SUM(t.total_belanja), 0) AS total
        FROM tbl_transaksi t
        WHERE " . implode(' AND ', $w));
    $st->execute($p);
    return $st->fetch(PDO::FETCH_ASSOC) ?: ['jumlah' => 0, 'total' => 0];
}

/** Membaca dan membersihkan filter dari URL: [dari, sampai, kasir]. */
function param_laporan(): array
{
    $tgl = static function ($v) {
        $v = trim((string) $v);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    };
    $kasir = trim((string) ($_GET['kasir'] ?? ''));
    if ($kasir !== 'none' && !ctype_digit($kasir)) {
        $kasir = '';
    }
    return [$tgl($_GET['dari'] ?? ''), $tgl($_GET['sampai'] ?? ''), $kasir];
}

/** Menyusun kondisi WHERE untuk filter. */
function filter_laporan(string $dari, string $sampai, string $kasir, string $a = 't'): array
{
    $w = [];
    $p = [];
    if ($dari !== '')   { $w[] = "DATE($a.tanggal) >= ?"; $p[] = $dari; }
    if ($sampai !== '') { $w[] = "DATE($a.tanggal) <= ?"; $p[] = $sampai; }
    if ($kasir === 'none') {
        $w[] = "$a.id_kasir IS NULL";
    } elseif ($kasir !== '') {
        $w[] = "$a.id_kasir = ?";
        $p[] = (int) $kasir;
    }
    return [$w, $p];
}

/** Nama kasir yang dipilih (untuk judul laporan). */
function nama_filter_kasir(PDO $pdo, string $kasir): string
{
    if ($kasir === '') return 'Semua kasir';
    if ($kasir === 'none') return 'Belum tercatat kasirnya';
    $st = $pdo->prepare("SELECT nama FROM tbl_akun WHERE id_akun = ?");
    $st->execute([(int) $kasir]);
    return (string) ($st->fetchColumn() ?: 'Kasir tidak ditemukan');
}

/** Laporan penghasilan per kasir + rincian transaksi. */
function data_laporan_kasir(PDO $pdo, string $dari, string $sampai, string $kasir): array
{
    siapkan_kolom_kasir($pdo);
    [$w, $p] = filter_laporan($dari, $sampai, $kasir);
    $where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

    $st = $pdo->prepare("
        SELECT COALESCE(a.nama, 'Belum tercatat') AS kasir,
               COUNT(*) AS jumlah,
               COALESCE(SUM(t.total_belanja), 0) AS total,
               COALESCE(AVG(t.total_belanja), 0) AS rata
        FROM tbl_transaksi t
        LEFT JOIN tbl_akun a ON a.id_akun = t.id_kasir
        $where
        GROUP BY t.id_kasir, a.nama
        ORDER BY total DESC
    ");
    $st->execute($p);
    $rekap = $st->fetchAll(PDO::FETCH_ASSOC);

    $st = $pdo->prepare("
        SELECT t.id_transaksi, t.tanggal,
               COALESCE(p.nama_pelanggan, '-') AS pelanggan,
               COALESCE(a.nama, 'Belum tercatat') AS kasir,
               t.total_belanja
        FROM tbl_transaksi t
        LEFT JOIN tbl_pelanggan p ON p.id_pelanggan = t.id_pelanggan
        LEFT JOIN tbl_akun a ON a.id_akun = t.id_kasir
        $where
        ORDER BY t.id_transaksi DESC
        LIMIT 500
    ");
    $st->execute($p);
    $detail = $st->fetchAll(PDO::FETCH_ASSOC);

    $jumlah = array_sum(array_column($rekap, 'jumlah'));
    $total  = array_sum(array_column($rekap, 'total'));

    return [
        'rekap' => $rekap, 'detail' => $detail,
        'jumlah' => (int) $jumlah, 'total' => (float) $total,
        'rata' => $jumlah > 0 ? $total / $jumlah : 0,
    ];
}

/** Laporan belanja per pelanggan. */
function data_laporan_pelanggan(PDO $pdo, string $dari, string $sampai, string $kasir): array
{
    siapkan_kolom_kasir($pdo);
    [$w, $p] = filter_laporan($dari, $sampai, $kasir);
    $syarat = $w ? ' AND ' . implode(' AND ', $w) : '';
    $filterAktif = ($dari !== '' || $sampai !== '' || $kasir !== '');

    $hanyaAda = $filterAktif ? 'HAVING COUNT(t.id_transaksi) > 0' : '';

    $st = $pdo->prepare("
        SELECT p.id_pelanggan, p.nama_pelanggan,
               COALESCE(p.is_member, 0) AS is_member, p.no_member,
               COUNT(t.id_transaksi) AS jumlah,
               COALESCE(SUM(t.total_belanja), 0) AS total,
               MAX(t.tanggal) AS terakhir
        FROM tbl_pelanggan p
        LEFT JOIN tbl_transaksi t ON t.id_pelanggan = p.id_pelanggan $syarat
        GROUP BY p.id_pelanggan, p.nama_pelanggan, p.is_member, p.no_member
        $hanyaAda
        ORDER BY total DESC, p.nama_pelanggan
    ");
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    return [
        'rows' => $rows,
        'jumlah_pelanggan' => count($rows),
        'jumlah_member' => count(array_filter($rows, fn($r) => (int) $r['is_member'] === 1)),
        'jumlah_transaksi' => (int) array_sum(array_column($rows, 'jumlah')),
        'total' => (float) array_sum(array_column($rows, 'total')),
    ];
}

/** Bagian formulir filter yang dipakai kedua halaman. */
function form_filter_laporan(string $page, string $dari, string $sampai, string $kasir, array $daftarKasir): void
{
    ?>
    <form method="get" action="index.php" class="form-dashboard">
        <input type="hidden" name="page" value="<?= e($page) ?>">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label>Dari Tanggal</label>
                <input class="form-control" type="date" name="dari" value="<?= e($dari) ?>">
            </div>
            <div class="col-md-3">
                <label>Sampai Tanggal</label>
                <input class="form-control" type="date" name="sampai" value="<?= e($sampai) ?>">
            </div>
            <div class="col-md-3">
                <label>Kasir</label>
                <select class="form-select" name="kasir">
                    <option value="">Semua kasir</option>
                    <?php foreach ($daftarKasir as $k): ?>
                        <option value="<?= (int) $k['id_akun'] ?>" <?= $kasir === (string) $k['id_akun'] ? 'selected' : '' ?>>
                            <?= e($k['label'] ?? $k['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="none" <?= $kasir === 'none' ? 'selected' : '' ?>>Belum tercatat kasirnya</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="dashboard-button dashboard-button-primary" type="submit">
                    <i class="bi bi-funnel"></i> Terapkan
                </button>
                <a class="dashboard-button dashboard-button-light" href="index.php?page=<?= e($page) ?>">Reset</a>
            </div>
        </div>
    </form>
    <?php
}