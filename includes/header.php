
<?php
error_log('HIT ' . basename(__FILE__) . ' | ' . ($_SERVER['REQUEST_URI'] ?? '') . ' | sesi=' . (isset($_SESSION['admin_id']) ? 'ada' : 'kosong'));
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($title ?? 'TokoKita') ?> - TokoKita</title>

    <!-- BOOTSTRAP -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>
    /* =========================================
       TOKOKITA GLOBAL DESIGN
    ========================================= */

    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        background: #f5f7fb;
        font-family: Inter, Arial, sans-serif;
        color: #1f2937;
    }

    .app-shell {
        display: flex;
        min-height: 100vh;
    }

    .main-content {
        flex: 1;
        min-width: 0;
        padding: 28px;
        overflow-x: hidden;
    }

    /* TOPBAR */

    .topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 28px;
    }

    .topbar h1 {
        font-size: 25px;
        font-weight: 800;
        margin: 7px 0;
        color: #111827;
    }

    .eyebrow {
        font-size: 10px;
        color: #64748b;
        font-weight: 700;
        letter-spacing: 1.2px;
    }

    .muted {
        color: #94a3b8;
        font-size: 13px;
    }

    .today-chip {
        background: white;
        border: 1px solid #e5e7eb;
        padding: 10px 13px;
        border-radius: 10px;
        font-size: 12px;
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .avatar {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #dbeafe;
        color: #2563eb;
        border-radius: 50%;
        font-weight: 800;
    }

    .user-details strong {
        display: block;
        font-size: 12px;
    }

    .user-details small {
        color: #64748b;
        font-size: 11px;
    }

    .footer-note {
        text-align: center;
        color: #94a3b8;
        font-size: 11px;
        padding: 25px 0 5px;
    }

    /* =========================================
       DASHBOARD WELCOME
    ========================================= */

    .dashboard-welcome {
        background: linear-gradient(120deg, #1d4ed8, #2563eb, #3b82f6);
        border-radius: 18px;
        padding: 27px;
        color: white;
        margin-bottom: 25px;
        position: relative;
        overflow: hidden;
    }

    .dashboard-welcome h2 {
        font-size: 23px;
        font-weight: 800;
        margin-bottom: 8px;
    }

    .dashboard-welcome p {
        color: #dbeafe;
        margin-bottom: 0;
        font-size: 13px;
    }

    .dashboard-welcome i {
        position: absolute;
        right: 35px;
        top: 20px;
        font-size: 100px;
        opacity: .13;
    }

    /* =========================================
       STATISTIK DASHBOARD
    ========================================= */

    .dashboard-stats,
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 17px;
        margin-bottom: 25px;
    }

    .stat-card {
        background: white;
        border: 1px solid #eef0f4;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 3px 15px rgba(15,23,42,.035);
        min-width: 0;
    }

    .stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 17px;
    }

    .stat-icon {
        width: 43px;
        height: 43px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 20px;
        background: #eff6ff;
        color: #2563eb;
    }

    .stat-icon.blue {
        background: #eff6ff;
        color: #2563eb;
    }

    .stat-icon.green {
        background: #ecfdf5;
        color: #059669;
    }

    .stat-icon.purple {
        background: #f5f3ff;
        color: #7c3aed;
    }

    .stat-card h3,
    .stat-value {
        font-size: 23px;
        font-weight: 800;
        color: #111827;
        margin-bottom: 4px;
        overflow-wrap: anywhere;
    }

    .stat-card p {
        font-size: 12px;
        color: #6b7280;
        margin: 0;
    }

    /* =========================================
       PANEL UTAMA
    ========================================= */

    .dashboard-panel,
    .panel {
        background: white;
        border: 1px solid #eef0f4;
        border-radius: 15px;
        padding: 21px;
        margin-bottom: 20px;
        box-shadow: 0 3px 15px rgba(15,23,42,.035);
        min-width: 0;
    }

    .panel-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 18px;
        gap: 10px;
        flex-wrap: wrap;
    }

    .panel-heading h3,
    .panel-heading h4 {
        font-size: 16px;
        font-weight: 750;
        margin: 0 0 5px;
        color: #111827;
    }

    .panel-heading p {
        color: #94a3b8;
        font-size: 12px;
        margin: 0;
    }

    .panel-symbol,
    .panel-icon {
        width: 43px;
        height: 43px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eff6ff;
        color: #2563eb;
        border-radius: 12px;
        font-size: 20px;
    }

    /* =========================================
       STRUKTUR HALAMAN
    ========================================= */

    .page-dashboard {
        color: #1f2937;
    }

    .page-intro,
    .page-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 22px;
    }

    .page-intro h2,
    .page-actions h2 {
        color: #111827;
        font-size: 21px;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .page-intro p,
    .page-actions p {
        color: #94a3b8;
        font-size: 13px;
        margin: 0;
    }

    .page-grid,
    .content-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.5fr) minmax(250px, .8fr);
        gap: 18px;
        margin-bottom: 20px;
    }

    .form-list-grid {
        grid-template-columns: minmax(0, 1.3fr) minmax(250px, .8fr);
    }

    .content-grid > *,
    .page-grid > * {
        min-width: 0;
    }

    /* =========================================
       FORMULIR
    ========================================= */

    .form-dashboard label,
    .form-modern label,
    .filter-form label {
        display: block;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        margin: 14px 0 7px;
    }

    .form-dashboard .form-control,
    .form-dashboard .form-select,
    .form-modern .form-control,
    .form-modern .form-select,
    .filter-form .form-control {
        min-height: 43px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 13px;
        box-shadow: none;
    }

    .form-dashboard textarea.form-control,
    .form-modern textarea.form-control {
        min-height: 85px;
    }

    .form-dashboard .form-control:focus,
    .form-dashboard .form-select:focus,
    .form-modern .form-control:focus,
    .form-modern .form-select:focus {
        border-color: #60a5fa;
        box-shadow: 0 0 0 3px rgba(37,99,235,.09);
    }

    /* =========================================
       TABEL
    ========================================= */

    .dashboard-table,
    .modern-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 600px;
        margin-bottom: 0;
    }

    .dashboard-table th,
    .modern-table th {
        background: #f8fafc;
        color: #64748b;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .5px;
        text-transform: uppercase;
        padding: 13px 14px;
        text-align: left;
        white-space: nowrap;
        border: 0;
    }

    .dashboard-table td,
    .modern-table td {
        padding: 13px 14px;
        color: #475569;
        font-size: 12px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .dashboard-table tbody tr:hover,
    .modern-table tbody tr:hover {
        background: #f8fbff;
    }

    .dashboard-table tbody tr:last-child td,
    .modern-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .dashboard-table strong,
    .modern-table strong {
        color: #1e293b;
    }

    .table-responsive,
    .table-responsive-custom {
        width: 100%;
        overflow-x: auto;
    }

    /* =========================================
       TOMBOL
    ========================================= */

    .dashboard-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        border: 0;
        border-radius: 9px;
        padding: 9px 14px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        transition: .2s;
        cursor: pointer;
    }

    .dashboard-button-primary {
        color: white;
        background: #2563eb;
    }

    .dashboard-button-primary:hover {
        color: white;
        background: #1d4ed8;
        transform: translateY(-1px);
    }

    .dashboard-button-light {
        color: #475569;
        background: #f1f5f9;
    }

    .dashboard-button-light:hover {
        color: #1d4ed8;
        background: #eff6ff;
    }

    .dashboard-button-danger {
        color: #dc2626;
        background: #fef2f2;
    }

    .dashboard-button-danger:hover {
        color: white;
        background: #dc2626;
    }

    .btn-primary {
        background: #2563eb;
        border-color: #2563eb;
    }

    .btn-primary:hover {
        background: #1d4ed8;
        border-color: #1d4ed8;
    }

    /* =========================================
       BADGE
    ========================================= */

    .dashboard-badge,
    .soft-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 10px;
        border-radius: 20px;
        background: #eff6ff;
        color: #2563eb;
        font-size: 11px;
        font-weight: 700;
    }

    .dashboard-badge-green,
    .stock-ok {
        background: #ecfdf5;
        color: #059669;
    }

    .dashboard-badge-orange,
    .stock-low {
        background: #fff7ed;
        color: #ea580c;
    }

    .dashboard-badge-red {
        background: #fef2f2;
        color: #dc2626;
    }

    /* =========================================
       PENCARIAN
    ========================================= */

    .dashboard-search,
    .search-box {
        position: relative;
        min-width: 210px;
    }

    .dashboard-search i,
    .search-box i {
        position: absolute;
        left: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
    }

    .dashboard-search input,
    .search-box input {
        width: 100%;
        min-height: 39px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 8px 12px 8px 36px;
        outline: none;
        font-size: 12px;
    }

    .dashboard-search input:focus,
    .search-box input:focus {
        border-color: #60a5fa;
    }

    /* =========================================
       INFORMASI
    ========================================= */

    .dashboard-info,
    .info-callout {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 15px;
        border: 1px solid #dbeafe;
        border-radius: 12px;
        background: #f8fbff;
        color: #2563eb;
    }

    .dashboard-info > i,
    .info-callout > i {
        font-size: 19px;
    }

    .dashboard-info strong,
    .info-callout strong {
        display: block;
        color: #1e40af;
        font-size: 12px;
        margin-bottom: 4px;
    }

    .dashboard-info p,
    .info-callout p {
        color: #64748b;
        font-size: 11px;
        line-height: 1.6;
        margin: 0;
    }

    .dashboard-metric,
    .mini-metric {
        padding: 17px;
        border-radius: 12px;
        background: #f8fafc;
        margin-top: 15px;
    }

    .dashboard-metric span,
    .mini-metric span {
        display: block;
        color: #64748b;
        font-size: 12px;
    }

    .dashboard-metric strong,
    .mini-metric strong {
        display: block;
        color: #111827;
        font-size: 25px;
        font-weight: 800;
        margin-top: 5px;
    }

    .big-number {
        color: #2563eb;
        font-size: 38px;
        font-weight: 800;
    }

    /* =========================================
       AKSES CEPAT
    ========================================= */

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 13px;
    }

    .quick-action {
        display: flex;
        align-items: center;
        gap: 12px;
        border: 1px solid #eef0f4;
        padding: 15px;
        border-radius: 12px;
        color: #1f2937;
        text-decoration: none;
        transition: .2s;
    }

    .quick-action:hover {
        border-color: #2563eb;
        background: #f8faff;
        color: #2563eb;
        transform: translateY(-2px);
    }

    .quick-action i {
        font-size: 22px;
        color: #2563eb;
    }

    .quick-action strong {
        display: block;
        font-size: 13px;
    }

    .quick-action small {
        color: #9ca3af;
        font-size: 11px;
    }

    /* =========================================
       RINGKASAN DAN ALUR
    ========================================= */

    .dashboard-total,
    .total-preview {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: #f8fafc;
        border: 1px solid #eef0f4;
        border-radius: 12px;
        padding: 16px;
        margin-top: 15px;
    }

    .dashboard-total span,
    .total-preview span {
        color: #64748b;
        font-size: 12px;
    }

    .dashboard-total strong,
    .total-preview strong {
        color: #2563eb;
        font-size: 18px;
        font-weight: 800;
    }

    .dashboard-steps,
    .steps {
        display: grid;
        gap: 17px;
    }

    .dashboard-step,
    .step {
        display: flex;
        gap: 12px;
        align-items: flex-start;
    }

    .dashboard-step-number,
    .step > span {
        flex: 0 0 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        color: #2563eb;
        background: #eff6ff;
        font-size: 12px;
        font-weight: 800;
    }

    .dashboard-step strong,
    .step strong {
        display: block;
        color: #334155;
        font-size: 12px;
    }

    .dashboard-step small,
    .step small {
        display: block;
        color: #94a3b8;
        font-size: 11px;
        margin-top: 3px;
    }

    .dashboard-ranking,
    .ranking-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .dashboard-ranking:last-child,
    .ranking-row:last-child {
        border-bottom: 0;
    }

    .dashboard-rank,
    .rank-number {
        width: 29px;
        height: 29px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: #eff6ff;
        color: #2563eb;
        font-size: 12px;
        font-weight: 800;
    }

    .dashboard-ranking-info,
    .rank-info {
        flex: 1;
        min-width: 0;
    }

    .dashboard-ranking-info strong,
    .rank-info strong {
        display: block;
        font-size: 12px;
        color: #334155;
    }

    .dashboard-ranking-info small,
    .rank-info small {
        color: #94a3b8;
        font-size: 10px;
    }

    .dashboard-ranking-total {
        color: #1e293b;
        font-size: 11px;
        font-weight: 800;
    }

    /* =========================================
       KOSONG
    ========================================= */

    .dashboard-empty,
    .empty-state {
        padding: 35px 15px !important;
        text-align: center;
        color: #94a3b8 !important;
    }

    .dashboard-empty i {
        display: block;
        font-size: 30px;
        margin-bottom: 8px;
    }

    /* =========================================
       PRODUK
    ========================================= */

    .product-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .product-thumb {
        width: 35px;
        height: 35px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eff6ff;
        color: #2563eb;
        border-radius: 9px;
    }

    /* =========================================
       RESPONSIVE
    ========================================= */

    @media(max-width: 900px) {
        .page-grid,
        .content-grid,
        .form-list-grid {
            grid-template-columns: 1fr;
        }
    }

    @media(max-width: 768px) {
        .app-shell {
            flex-direction: column;
        }

        .main-content {
            padding: 17px;
        }

        .topbar {
            align-items: flex-start;
        }
    }

    @media(max-width: 600px) {
        .dashboard-welcome {
            padding: 22px;
        }

        .dashboard-welcome h2 {
            font-size: 19px;
        }

        .dashboard-panel,
        .panel {
            padding: 15px;
        }

        .page-intro h2,
        .page-actions h2 {
            font-size: 19px;
        }

        .panel-heading {
            align-items: flex-start;
        }

        .dashboard-search,
        .search-box {
            width: 100%;
        }

        .dashboard-table,
        .modern-table {
            min-width: 550px;
        }
    }

    @media print {
        .no-print,
        .sidebar,
        .topbar {
            display: none !important;
        }

        .dashboard-panel,
        .panel {
            box-shadow: none;
            break-inside: avoid;
        }

        .main-content {
            padding: 0;
        }
    }
    </style>
</head>
<body>
