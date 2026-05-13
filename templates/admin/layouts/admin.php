<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle ?? 'Admin') ?> — <?= h(\KYC\Services\SettingsService::get('site_name','KYC Platform')) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg:        #0f1117;
            --bg2:       #161b27;
            --bg3:       #1e2538;
            --border:    #2a3349;
            --text:      #e2e8f0;
            --text-dim:  #8892a4;
            --text-muted:#5a6478;
            --blue:      #3b82f6;
            --blue-dk:   #2563eb;
            --blue-glow: rgba(59,130,246,.15);
            --green:     #22c55e;
            --red:       #ef4444;
            --amber:     #f59e0b;
            --purple:    #a855f7;
            --cyan:      #06b6d4;
            --radius:    8px;
            --sidebar-w: 240px;
        }
        html, body { height: 100%; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); display: flex; }

        /* SIDEBAR */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--bg2);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 50;
            overflow-y: auto;
        }
        .sidebar-brand {
            padding: 20px 18px 16px;
            border-bottom: 1px solid var(--border);
        }
        .brand-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        .brand-icon {
            width: 34px; height: 34px;
            background: var(--blue);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px;
        }
        .brand-name { font-size: 15px; font-weight: 700; color: var(--text); }
        .brand-sub  { font-size: 11px; color: var(--text-dim); }

        .sidebar-section { padding: 16px 10px 8px; }
        .sidebar-label {
            font-size: 10px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: .08em;
            padding: 0 8px;
            margin-bottom: 6px;
        }
        .nav-item {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 8px 10px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-dim);
            transition: all .15s;
            margin-bottom: 2px;
        }
        .nav-item:hover { background: var(--bg3); color: var(--text); }
        .nav-item.active { background: var(--blue-glow); color: var(--blue); }
        .nav-item .icon { width: 18px; text-align: center; font-size: 15px; flex-shrink: 0; }
        .nav-badge {
            margin-left: auto;
            background: var(--red);
            color: white;
            font-size: 11px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 99px;
            min-width: 20px;
            text-align: center;
        }
        .nav-badge.amber { background: var(--amber); }

        .sidebar-footer {
            margin-top: auto;
            padding: 12px 10px;
            border-top: 1px solid var(--border);
        }

        /* MAIN */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }

        /* TOPBAR */
        .topbar {
            background: var(--bg2);
            border-bottom: 1px solid var(--border);
            padding: 0 28px;
            height: 56px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky; top: 0; z-index: 40;
        }
        .topbar-title { font-size: 15px; font-weight: 600; color: var(--text); }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-user {
            display: flex; align-items: center; gap: 8px;
            font-size: 13px; color: var(--text-dim);
        }
        .avatar {
            width: 32px; height: 32px;
            background: var(--blue-glow);
            border: 1px solid var(--blue);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 700; color: var(--blue);
        }

        /* CONTENT */
        .content { padding: 28px; flex: 1; }

        /* CARDS */
        .card {
            background: var(--bg2);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
        }
        .card-hd {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border);
        }
        .card-title { font-size: 14px; font-weight: 600; color: var(--text); }

        /* STAT CARDS */
        .stats-row { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px,1fr)); gap: 16px; margin-bottom: 24px; }
        .stat {
            background: var(--bg2);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 18px 20px;
        }
        .stat-label { font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .06em; }
        .stat-value { font-size: 28px; font-weight: 800; margin-top: 6px; font-family: 'JetBrains Mono', monospace; line-height: 1; }
        .stat-sub { font-size: 12px; color: var(--text-dim); margin-top: 4px; }
        .stat.blue  { border-left: 3px solid var(--blue); }
        .stat.green { border-left: 3px solid var(--green); }
        .stat.amber { border-left: 3px solid var(--amber); }
        .stat.red   { border-left: 3px solid var(--red); }
        .stat.purple{ border-left: 3px solid var(--purple); }
        .stat.cyan  { border-left: 3px solid var(--cyan); }

        /* TABLE */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        thead th {
            padding: 9px 14px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: .06em;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }
        tbody td { padding: 11px 14px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        tbody tr:hover td { background: var(--bg3); }
        tbody tr:last-child td { border-bottom: none; }

        /* BADGES */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 9px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-pending    { background: rgba(245,158,11,.15); color: var(--amber); border: 1px solid rgba(245,158,11,.3); }
        .badge-approved   { background: rgba(34,197,94,.15); color: var(--green); border: 1px solid rgba(34,197,94,.3); }
        .badge-rejected   { background: rgba(239,68,68,.15); color: var(--red); border: 1px solid rgba(239,68,68,.3); }
        .badge-review     { background: rgba(59,130,246,.15); color: var(--blue); border: 1px solid rgba(59,130,246,.3); }
        .badge-draft      { background: rgba(255,255,255,.05); color: var(--text-dim); border: 1px solid var(--border); }
        .badge-resubmit   { background: rgba(168,85,247,.15); color: var(--purple); border: 1px solid rgba(168,85,247,.3); }
        .badge-completed  { background: rgba(34,197,94,.15); color: var(--green); border: 1px solid rgba(34,197,94,.3); }
        .badge-failed     { background: rgba(239,68,68,.15); color: var(--red); border: 1px solid rgba(239,68,68,.3); }
        .badge-free       { background: rgba(6,182,212,.15); color: var(--cyan); border: 1px solid rgba(6,182,212,.3); }
        .badge-high       { background: rgba(239,68,68,.15); color: var(--red); }
        .badge-very_high  { background: rgba(239,68,68,.25); color: var(--red); border: 1px solid var(--red); }
        .badge-medium     { background: rgba(245,158,11,.15); color: var(--amber); }
        .badge-low        { background: rgba(34,197,94,.15); color: var(--green); }
        .badge-aml        { background: rgba(239,68,68,.2); color: var(--red); border: 1px solid var(--red); animation: pulse 2s infinite; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.6} }

        /* BUTTONS */
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 7px 14px; border-radius: 6px;
            font-family: inherit; font-size: 13px; font-weight: 600;
            cursor: pointer; border: none; text-decoration: none;
            transition: all .15s;
        }
        .btn-primary { background: var(--blue); color: white; }
        .btn-primary:hover { background: var(--blue-dk); }
        .btn-success { background: rgba(34,197,94,.15); color: var(--green); border: 1px solid rgba(34,197,94,.3); }
        .btn-success:hover { background: rgba(34,197,94,.25); }
        .btn-danger  { background: rgba(239,68,68,.15); color: var(--red); border: 1px solid rgba(239,68,68,.3); }
        .btn-danger:hover { background: rgba(239,68,68,.25); }
        .btn-ghost   { background: transparent; color: var(--text-dim); border: 1px solid var(--border); }
        .btn-ghost:hover { background: var(--bg3); color: var(--text); }
        .btn-amber   { background: rgba(245,158,11,.15); color: var(--amber); border: 1px solid rgba(245,158,11,.3); }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .btn-lg { padding: 10px 20px; font-size: 14px; }

        /* FORMS */
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 12px; font-weight: 600; color: var(--text-dim); margin-bottom: 6px; text-transform: uppercase; letter-spacing: .05em; }
        input[type=text], input[type=email], input[type=password], input[type=number],
        input[type=tel], input[type=date], select, textarea {
            width: 100%;
            padding: 8px 12px;
            background: var(--bg3);
            border: 1px solid var(--border);
            border-radius: 6px;
            font-family: inherit;
            font-size: 13px;
            color: var(--text);
            outline: none;
            transition: border-color .15s;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--blue); }
        .toggle-wrap { display: flex; align-items: center; gap: 10px; }
        .toggle { position: relative; display: inline-block; width: 40px; height: 22px; }
        .toggle input { opacity: 0; width: 0; height: 0; }
        .toggle-slider {
            position: absolute; cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background: var(--border); border-radius: 22px;
            transition: .2s;
        }
        .toggle-slider:before {
            position: absolute; content: '';
            height: 16px; width: 16px; left: 3px; bottom: 3px;
            background: white; border-radius: 50%; transition: .2s;
        }
        input:checked + .toggle-slider { background: var(--blue); }
        input:checked + .toggle-slider:before { transform: translateX(18px); }

        /* ALERT */
        .alert { padding: 10px 14px; border-radius: 6px; font-size: 13px; margin-bottom: 16px; }
        .alert-success { background: rgba(34,197,94,.1); color: var(--green); border: 1px solid rgba(34,197,94,.2); }
        .alert-error   { background: rgba(239,68,68,.1); color: var(--red); border: 1px solid rgba(239,68,68,.2); }
        .alert-warning { background: rgba(245,158,11,.1); color: var(--amber); border: 1px solid rgba(245,158,11,.2); }
        .alert-info    { background: var(--blue-glow); color: var(--blue); border: 1px solid rgba(59,130,246,.2); }

        /* PAGINATION */
        .pagination { display: flex; gap: 4px; justify-content: center; margin-top: 20px; }
        .page-btn { padding: 5px 11px; border: 1px solid var(--border); border-radius: 5px; font-size: 13px; text-decoration: none; color: var(--text-dim); background: var(--bg2); font-family: inherit; cursor: pointer; }
        .page-btn.active { background: var(--blue); color: white; border-color: var(--blue); }
        .page-btn:hover:not(.active) { background: var(--bg3); color: var(--text); }

        /* TABS */
        .tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--border); margin-bottom: 24px; }
        .tab { padding: 8px 16px; font-size: 13px; font-weight: 500; color: var(--text-dim); text-decoration: none; border-bottom: 2px solid transparent; margin-bottom: -1px; transition: all .15s; }
        .tab:hover { color: var(--text); }
        .tab.active { color: var(--blue); border-bottom-color: var(--blue); }

        /* GRID HELPERS */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }
        .flex-between { display: flex; align-items: center; justify-content: space-between; }
        .flex-gap { display: flex; align-items: center; gap: 10px; }
        .mb-4 { margin-bottom: 16px; } .mb-6 { margin-bottom: 24px; }
        code { font-family: 'JetBrains Mono', monospace; font-size: 12px; background: var(--bg3); padding: 2px 6px; border-radius: 4px; color: var(--cyan); }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main { margin-left: 0; }
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
        }
    </style>
    <?= $extraHead ?? '' ?>
</head>
<body>

<?php
$siteName = \KYC\Services\SettingsService::get('site_name', 'KYC Platform');
$currentUser = \KYC\Middleware\Auth::user();
$currentUri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Pending count
$db = \KYC\Models\Database::getInstance();
$pendingCount = $db->fetch("SELECT COUNT(*) as cnt FROM kyc_applications WHERE status IN ('pending','under_review')")['cnt'] ?? 0;
$amlCount     = $db->fetch("SELECT COUNT(*) as cnt FROM kyc_applications WHERE aml_flag=1 AND status NOT IN ('approved','rejected')")['cnt'] ?? 0;

function isActive(string $prefix): string {
    global $currentUri;
    return str_starts_with($currentUri, $prefix) ? 'active' : '';
}
?>

<nav class="sidebar">
    <div class="sidebar-brand">
        <a href="/admin" class="brand-logo">
            <div class="brand-icon">🛡️</div>
            <div>
                <div class="brand-name"><?= h($siteName) ?></div>
                <div class="brand-sub">Admin Panel</div>
            </div>
        </a>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-label">Overview</div>
        <a href="/admin" class="nav-item <?= $currentUri === '/admin' ? 'active' : '' ?>">
            <span class="icon">📊</span> Dashboard
        </a>
        <a href="/admin/applications" class="nav-item <?= isActive('/admin/applications') ?>">
            <span class="icon">📋</span> Applications
            <?php if ($pendingCount > 0): ?>
                <span class="nav-badge amber"><?= $pendingCount ?></span>
            <?php endif; ?>
        </a>
        <?php if ($amlCount > 0): ?>
        <a href="/admin/applications?risk=high" class="nav-item">
            <span class="icon">⚠️</span> AML Flagged
            <span class="nav-badge"><?= $amlCount ?></span>
        </a>
        <?php endif; ?>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-label">Management</div>
        <a href="/admin/users" class="nav-item <?= isActive('/admin/users') ?>">
            <span class="icon">👥</span> Users
        </a>
        <a href="/admin/payments" class="nav-item <?= isActive('/admin/payments') ?>">
            <span class="icon">💳</span> Payments
        </a>
        <a href="/admin/audit-log" class="nav-item <?= isActive('/admin/audit-log') ?>">
            <span class="icon">📜</span> Audit Log
        </a>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-label">Configuration</div>
        <a href="/admin/settings" class="nav-item <?= isActive('/admin/settings') && !str_starts_with($currentUri,'/admin/settings/') ? 'active' : '' ?>">
            <span class="icon">⚙️</span> Settings
        </a>
        <a href="/admin/settings/plans" class="nav-item <?= isActive('/admin/settings/plans') ?>">
            <span class="icon">💰</span> Plans & Pricing
        </a>
        <a href="/admin/settings/compliance" class="nav-item <?= isActive('/admin/settings/compliance') ?>">
            <span class="icon">🌍</span> Country Compliance
        </a>
    </div>

    <div class="sidebar-footer">
        <a href="/dashboard" class="nav-item">
            <span class="icon">🏠</span> User Portal
        </a>
        <a href="/auth/logout" class="nav-item">
            <span class="icon">→</span> Log Out
        </a>
    </div>
</nav>

<div class="main">
    <div class="topbar">
        <div class="topbar-title"><?= h($pageTitle ?? 'Admin') ?></div>
        <div class="topbar-right">
            <div class="topbar-user">
                <div class="avatar"><?= strtoupper(substr($currentUser['first_name'] ?? 'A', 0, 1)) ?></div>
                <div>
                    <div style="font-size:13px;font-weight:600;color:var(--text)"><?= h($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?></div>
                    <div style="font-size:11px"><?= ucfirst($currentUser['role']) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="content">
