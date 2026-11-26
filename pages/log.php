<?php
$rows = [];

try {
    $rows = $pdo->query("
        SELECT *
        FROM tbl_log
        ORDER BY id_log DESC
        LIMIT 100
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Riwayat aktivitas: ' . $e->getMessage());
}

$totalAktivitas = count($rows);
?>

<div class="page-dashboard">

    <div class="page-intro">
        <div>
            <h2>Riwayat Aktivitas</h2>
            <p>Pantau jejak aktivitas yang tercatat di aplikasi TokoKita.</p>
        </div>

        <span class="dashboard-badge dashboard-badge-green">
            <i class="bi bi-shield-check"></i>
            Audit Log
        </span>
    </div>

    <div class="dashboard-stats">

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon" style="background:#eaf5f3;color:#0f5f5a;">
                    <i class="bi bi-clock-history"></i>
                </div>
            </div>
            <h3><?= number_format($totalAktivitas) ?></h3>
            <p>Aktivitas Ditampilkan</p>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon" style="background:#fff4d1;color:#8a6500;">
                    <i class="bi bi-shield-check"></i>
                </div>
            </div>
            <h3>100</h3>
            <p>Batas Riwayat Terbaru</p>
        </div>
    </div>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div>
                <h3>Aktivitas Terbaru</h3>
                <p>Menampilkan maksimal 100 aktivitas terakhir.</p>
            </div>

            <div class="dashboard-search">
                <i class="bi bi-search"></i>
                <input type="text" id="tableSearch" placeholder="Cari aktivitas...">
            </div>
        </div>

        <div class="table-responsive-custom">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Aktivitas</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $index => $row): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <span class="dashboard-badge dashboard-badge-green">
                                    <i class="bi bi-check-circle"></i>
                                    Aktivitas
                                </span>
                                <strong class="ms-2"><?= e($row['aktivitas'] ?? '-') ?></strong>
                            </td>
                            <td>
                                <i class="bi bi-calendar3 text-muted me-1"></i>
                                <?= e($row['waktu'] ?? '-') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="3" class="dashboard-empty">
                                <i class="bi bi-clock-history"></i>
                                Belum ada aktivitas yang tercatat.
                            </td>
                        </tr>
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