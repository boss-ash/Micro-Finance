<?php
session_start();
$script = basename($_SERVER['PHP_SELF']);
if (!isset($_SESSION['user_id']) && !in_array($script, ['login.php', 'logout.php', 'setup_admin.php', 'verify_2fa.php', 'setup_2fa.php'])) {
    header('Location: login.php');
    exit;
}
if (!isset($page_title)) $page_title = 'Micro Finance';
$current_page = isset($current_page) ? $current_page : basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Unified Micro-Finance Ledger</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        (function() {
            var t = localStorage.getItem('mf-theme');
            if (t === 'dark' || (!t && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches))
                document.documentElement.setAttribute('data-theme', 'dark');
            else
                document.documentElement.setAttribute('data-theme', 'light');
        })();
    </script>
    <style>
        :root, [data-theme="light"] {
            --mf-sidebar: #0f172a;
            --mf-sidebar-hover: #1e293b;
            --mf-accent: #0ea5e9;
            --mf-accent-soft: rgba(14, 165, 233, 0.12);
            --mf-card-radius: 12px;
            --mf-bg: #f8fafc;
            --mf-text: #334155;
            --mf-card-bg: #fff;
            --mf-card-header-bg: #fff;
            --mf-card-header-border: #f1f5f9;
            --mf-heading: #0f172a;
            --mf-muted: #64748b;
            --mf-muted-2: #475569;
            --mf-border: #e2e8f0;
            --mf-shadow: 0 1px 3px rgba(0,0,0,.06);
            --mf-shadow-hover: 0 4px 12px rgba(0,0,0,.08);
            --mf-empty: #94a3b8;
            --mf-input-bg: #fff;
        }
        [data-theme="dark"] {
            --mf-bg: #0f172a;
            --mf-text: #e2e8f0;
            --mf-card-bg: #1e293b;
            --mf-card-header-bg: #1e293b;
            --mf-card-header-border: #334155;
            --mf-heading: #f8fafc;
            --mf-muted: #94a3b8;
            --mf-muted-2: #cbd5e1;
            --mf-border: #334155;
            --mf-shadow: 0 1px 3px rgba(0,0,0,.2);
            --mf-shadow-hover: 0 4px 12px rgba(0,0,0,.3);
            --mf-empty: #64748b;
            --mf-input-bg: #1e293b;
        }
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        html { transition: background-color 0.35s ease; }
        body {
            background: var(--mf-bg);
            color: var(--mf-text);
            transition: background-color 0.35s ease, color 0.35s ease;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--mf-sidebar) 0%, #0c1222 100%);
            width: 260px;
            padding: 1.5rem 0;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 100;
            transition: transform .2s ease, width .2s ease;
        }
        .sidebar-brand {
            padding: 0 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,.08);
            margin-bottom: 1rem;
        }
        .sidebar-brand h5 {
            color: #fff;
            font-weight: 700;
            font-size: 1.1rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .sidebar-brand .icon-wrap {
            width: 36px;
            height: 36px;
            background: var(--mf-accent);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.75);
            padding: .65rem 1.25rem;
            margin: 0 .5rem;
            border-radius: 10px;
            font-weight: 500;
            transition: all .2s ease;
            display: flex;
            align-items: center;
            gap: .6rem;
        }
        .sidebar .nav-link i { font-size: 1.1rem; opacity: .9; }
        .sidebar .nav-link:hover {
            color: #fff;
            background: var(--mf-sidebar-hover);
        }
        .sidebar .nav-link.active {
            color: #fff;
            background: var(--mf-accent);
        }
        .sidebar .nav { flex: 1; display: flex; flex-direction: column; }
        .sidebar .nav-item.mt-auto { margin-top: auto; }
        .main-wrap {
            margin-left: 260px;
            min-height: 100vh;
            padding: 1.5rem 2rem 2rem;
            transition: background-color 0.35s ease;
        }
        .page-head { margin-bottom: 1.5rem; }
        .page-head h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--mf-heading);
            margin: 0 0 .25rem 0;
            transition: color 0.35s ease;
        }
        .page-head .breadcrumb-text {
            color: var(--mf-muted);
            font-size: .9rem;
            transition: color 0.35s ease;
        }
        .card {
            border: none;
            border-radius: var(--mf-card-radius);
            box-shadow: var(--mf-shadow);
            background: var(--mf-card-bg);
            transition: box-shadow .2s ease, transform .2s ease, background-color 0.35s ease;
        }
        .card:hover { box-shadow: var(--mf-shadow-hover); }
        .card-header {
            background: var(--mf-card-header-bg);
            border-bottom: 1px solid var(--mf-card-header-border);
            font-weight: 600;
            color: var(--mf-heading);
            padding: 1rem 1.25rem;
            border-radius: var(--mf-card-radius) var(--mf-card-radius) 0 0;
            transition: background-color 0.35s ease, border-color 0.35s ease, color 0.35s ease;
        }
        .card-body {
            padding: 1.25rem;
            background: var(--mf-card-bg);
            color: var(--mf-text);
            transition: background-color 0.35s ease, color 0.35s ease;
        }
        .table-modern {
            --bs-table-hover-bg: rgba(14, 165, 233, 0.08);
            --bs-table-hover-color: inherit;
            --bs-table-bg: var(--mf-card-bg);
            --bs-table-color: var(--mf-text);
            --bs-table-border-color: var(--mf-border);
        }
        .table-modern thead th {
            font-weight: 600;
            color: var(--mf-muted-2);
            font-size: .8rem;
            text-transform: uppercase;
            letter-spacing: .03em;
            border-bottom: 1px solid var(--mf-border);
            padding: .85rem 1rem;
            background: var(--mf-card-header-bg);
            transition: color 0.35s ease, border-color 0.35s ease, background 0.35s ease;
        }
        .table-modern tbody td {
            padding: .9rem 1rem;
            vertical-align: middle;
            color: var(--mf-text);
            transition: color 0.35s ease;
        }
        .table-modern tbody tr { transition: background .15s ease; }
        .client-list-name { color: var(--mf-heading) !important; font-weight: 600; transition: color 0.35s ease; }
        .form-control, .form-select {
            border-radius: 8px;
            border-color: var(--mf-border);
            background: var(--mf-input-bg);
            color: var(--mf-text);
            padding: .5rem .75rem;
            transition: border-color 0.2s ease, background 0.35s ease, color 0.35s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--mf-accent);
            box-shadow: 0 0 0 3px var(--mf-accent-soft);
        }
        .form-label {
            font-weight: 500;
            color: var(--mf-muted-2);
            transition: color 0.35s ease;
        }
        .btn {
            border-radius: 8px;
            font-weight: 600;
            padding: .5rem 1rem;
        }
        .alert { border: none; border-radius: 10px; }
        .stat-card {
            border-radius: var(--mf-card-radius);
            border: none;
            padding: 1.25rem;
            background: var(--mf-card-bg);
            transition: transform .2s ease, box-shadow .2s ease, background-color 0.35s ease;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: var(--mf-shadow-hover); }
        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }
        .stat-card .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--mf-heading);
            transition: color 0.35s ease;
        }
        .stat-card .stat-label {
            font-size: .85rem;
            color: var(--mf-muted);
            font-weight: 500;
            transition: color 0.35s ease;
        }
        .quick-action-card {
            display: block;
            text-decoration: none;
            color: var(--mf-text);
            border-radius: var(--mf-card-radius);
            padding: 1.25rem;
            border: 1px solid var(--mf-border);
            background: var(--mf-card-bg);
            transition: all .25s ease;
        }
        .quick-action-card:hover {
            border-color: var(--mf-accent);
            background: var(--mf-accent-soft);
            color: var(--mf-accent);
        }
        .empty-state {
            padding: 2.5rem 1rem;
            text-align: center;
            color: var(--mf-empty);
            transition: color 0.35s ease;
        }
        .empty-state i { font-size: 2.5rem; margin-bottom: .5rem; opacity: .6; }
        .text-muted { color: var(--mf-muted) !important; }
        [data-theme="dark"] .bg-white { background-color: var(--mf-card-bg) !important; }
        [data-theme="dark"] .bg-light { background-color: rgba(255,255,255,.06) !important; }
        .main-top-bar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding: 0.25rem 0 0.75rem 0;
            margin-bottom: 0.25rem;
        }
        .theme-switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 26px;
        }
        .theme-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .theme-switch .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--mf-border);
            border-radius: 26px;
            transition: background 0.25s ease, box-shadow 0.25s ease;
        }
        .theme-switch .slider::before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            background: #fff;
            border-radius: 50%;
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 2px 4px rgba(0,0,0,.2);
        }
        .theme-switch:hover .slider {
            box-shadow: 0 0 0 3px var(--mf-accent-soft);
        }
        .theme-switch input:checked + .slider {
            background: var(--mf-accent);
        }
        .theme-switch input:checked + .slider::before {
            transform: translateX(22px);
        }
        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); }
            .main-wrap { margin-left: 0; }
        }
        @media print {
            .sidebar, .main-top-bar { display: none !important; }
            .main-wrap { margin-left: 0 !important; padding: 0 !important; }
            body { background: #fff; }
        }
        #page-loading {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s ease, visibility 0.2s ease;
        }
        #page-loading.show {
            opacity: 1;
            visibility: visible;
        }
        #page-loading .spinner {
            width: 48px;
            height: 48px;
            border: 4px solid rgba(255,255,255,0.2);
            border-top-color: #0ea5e9;
            border-radius: 50%;
            animation: mf-spin 0.8s linear infinite;
        }
        @keyframes mf-spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div id="page-loading" aria-hidden="true">
        <div class="spinner"></div>
    </div>
    <nav class="sidebar">
        <div class="sidebar-brand">
            <h5><span class="icon-wrap"><i class="bi bi-bank2 text-white"></i></span> Micro-Finance Ledger</h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'index' ? 'active' : ''; ?>" href="index.php">
                    <i class="bi bi-grid-1x2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'clients' ? 'active' : ''; ?>" href="clients.php">
                    <i class="bi bi-people"></i> Clients
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'loans' ? 'active' : ''; ?>" href="loans.php">
                    <i class="bi bi-cash-stack"></i> Loans
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'payments' ? 'active' : ''; ?>" href="payments.php">
                    <i class="bi bi-wallet2"></i> Payments
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'reports' ? 'active' : ''; ?>" href="reports.php">
                    <i class="bi bi-graph-up"></i> Reports
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'ledger' ? 'active' : ''; ?>" href="ledger.php">
                    <i class="bi bi-journal-bookmark-fill"></i> Unified Ledger
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'debt_monitoring' ? 'active' : ''; ?>" href="debt_monitoring.php">
                    <i class="bi bi-exclamation-triangle"></i> Debt Monitoring
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'collection_monitoring' ? 'active' : ''; ?>" href="collection_monitoring.php">
                    <i class="bi bi-wallet2"></i> Collection Monitoring
                </a>
            </li>
            <li class="nav-item mt-auto">
                <a class="nav-link text-warning" href="logout.php" onclick="return confirm('Are you sure you want to log out?');">
                    <i class="bi bi-box-arrow-right"></i> Logout (<?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>)
                </a>
            </li>
        </ul>
    </nav>
    <div class="main-wrap">
        <div class="main-top-bar">
            <label class="theme-switch" for="themeToggle" aria-label="Toggle dark mode">
                <input type="checkbox" id="themeToggle">
                <span class="slider"></span>
            </label>
        </div>
