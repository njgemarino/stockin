<?php
requireLogin();
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DNN Gas Station — <?= ucfirst($current_page) ?></title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
  *, *::before, *::after {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
  }

  :root {
    --bg: #fff8fa;
    --panel: #ffffff;
    --card: #ffffff;
    --soft: #fff1f5;
    --soft-2: #f7e6ec;
    --border: #efd6df;
    --text: #3b2730;
    --sub: #8b6f78;
    --muted: #b897a3;
    --accent: #b76e85;
    --accent-dark: #96546a;
    --danger: #b85c6c;
    --success: #5d8b69;
    --sidebar-w: 250px;
    --shadow: 0 12px 30px rgba(183, 110, 133, 0.12);
  }

  body {
    background: var(--bg);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    min-height: 100vh;
    display: flex;
  }

  .sidebar {
    width: var(--sidebar-w);
    background: var(--panel);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 100;
  }

  .sidebar-brand {
    padding: 26px 22px 22px;
    border-bottom: 1px solid var(--border);
    background: linear-gradient(135deg, #ffffff, #fff1f5);
  }

  .logo-tag {
    display: block;
    font-size: 11px;
    letter-spacing: 2px;
    color: var(--accent);
    text-transform: uppercase;
    font-weight: 800;
    margin-bottom: 8px;
  }

  .logo-name {
    font-size: 22px;
    line-height: 1.2;
    color: var(--text);
    font-weight: 800;
  }

  .logo-sub {
    font-size: 12px;
    color: var(--sub);
    margin-top: 8px;
  }

  .sidebar-nav {
    flex: 1;
    padding: 18px 14px;
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  .nav-section {
    font-size: 10px;
    letter-spacing: 1.8px;
    color: var(--muted);
    text-transform: uppercase;
    padding: 16px 10px 7px;
    font-weight: 800;
  }

  .nav-link {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px 14px;
    color: var(--sub);
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
    border-radius: 14px;
    transition: 0.2s ease;
    position: relative;
  }

  .nav-link:hover {
    color: var(--accent-dark);
    background: var(--soft);
  }

  .nav-link.active {
    color: var(--accent-dark);
    background: var(--soft-2);
  }

  .nav-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 24%;
    bottom: 24%;
    width: 4px;
    background: var(--accent);
    border-radius: 999px;
  }

  .nav-icon {
    width: 24px;
    height: 24px;
    border-radius: 10px;
    background: #fff6f8;
    border: 1px solid var(--border);
    color: var(--accent-dark);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 800;
    flex-shrink: 0;
  }

  .sidebar-footer {
    padding: 18px 14px;
    border-top: 1px solid var(--border);
  }

  .admin-badge {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: var(--soft);
    border: 1px solid var(--border);
    border-radius: 16px;
    margin-bottom: 10px;
  }

  .admin-avatar {
    width: 36px;
    height: 36px;
    background: var(--accent);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 14px;
    font-weight: 800;
    flex-shrink: 0;
  }

  .admin-name {
    font-size: 13px;
    font-weight: 800;
    color: var(--text);
  }

  .admin-role {
    font-size: 10px;
    color: var(--sub);
    letter-spacing: 1px;
    text-transform: uppercase;
    font-weight: 700;
  }

  .btn-logout {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    padding: 11px 14px;
    background: #ffffff;
    border: 1px solid var(--border);
    color: var(--accent-dark);
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    border-radius: 14px;
    transition: 0.2s ease;
    text-decoration: none;
  }

  .btn-logout:hover {
    background: #fff2f5;
    border-color: #e7bcc9;
  }

  .main {
    margin-left: var(--sidebar-w);
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
  }

  .topbar {
    padding: 20px 32px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(12px);
    position: sticky;
    top: 0;
    z-index: 50;
  }

  .topbar-title {
    font-size: 22px;
    font-weight: 800;
    color: var(--text);
  }

  .topbar-date {
    font-size: 13px;
    color: var(--sub);
    font-weight: 600;
  }

  .page-content {
    padding: 32px;
    flex: 1;
  }

  .card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 24px;
    box-shadow: var(--shadow);
  }

  .card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
  }

  .card-title {
    font-size: 18px;
    font-weight: 800;
    color: var(--text);
  }

  .card-sub {
    font-size: 13px;
    color: var(--sub);
    margin-top: 4px;
  }

  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 11px 16px;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    font-weight: 800;
    border-radius: 12px;
    cursor: pointer;
    border: none;
    transition: 0.2s ease;
    text-decoration: none;
  }

  .btn-primary {
    background: var(--accent);
    color: #ffffff;
  }

  .btn-primary:hover {
    background: var(--accent-dark);
  }

  .btn-outline {
    background: #ffffff;
    border: 1px solid var(--border);
    color: var(--accent-dark);
  }

  .btn-outline:hover {
    background: #fff2f5;
    border-color: #e7bcc9;
  }

  .table-wrap {
    width: 100%;
    overflow-x: auto;
  }

  table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
  }

  th {
    text-align: left;
    padding: 15px 18px;
    font-size: 12px;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    color: var(--sub);
    background: #fff6f8;
    font-weight: 800;
  }

  td {
    padding: 16px 18px;
    border-top: 1px solid var(--border);
    color: var(--text);
    vertical-align: middle;
  }

  tbody tr:hover td {
    background: #fff8fa;
  }

  .badge {
    display: inline-flex;
    align-items: center;
    padding: 7px 11px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 800;
  }

  .badge-premium {
    background: #f5dce5;
    color: #8d4f64;
  }

  .badge-diesel {
    background: #ead4dc;
    color: #6f4051;
  }

  .badge-unleaded {
    background: #fae9ee;
    color: #9d5e72;
  }

  .form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
  }

  .form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .form-group label {
    font-size: 13px;
    color: var(--text);
    font-weight: 800;
  }

  .form-group input,
  .form-group select {
    background: #ffffff;
    border: 1px solid var(--border);
    color: var(--text);
    padding: 13px 14px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    border-radius: 14px;
    outline: none;
    transition: 0.2s ease;
    width: 100%;
  }

  .form-group input:focus,
  .form-group select:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 4px rgba(183, 110, 133, 0.12);
  }

  .full-col {
    grid-column: 1 / -1;
  }

  .alert {
    padding: 14px 16px;
    border-radius: 14px;
    font-size: 14px;
    margin-bottom: 20px;
    border: 1px solid var(--border);
  }

  .alert-success {
    background: #fff4f7;
    color: #7c4054;
  }

  .alert-error {
    background: #fff0f2;
    color: #9b3f50;
  }

  .stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 28px;
  }

  .stat-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 22px;
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
  }

  .stat-card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: var(--accent);
  }

  .stat-label {
    font-size: 12px;
    letter-spacing: 0.7px;
    text-transform: uppercase;
    color: var(--sub);
    margin-bottom: 12px;
    font-weight: 800;
  }

  .stat-value {
    font-size: 34px;
    line-height: 1;
    color: var(--text);
    font-weight: 800;
  }

  .stat-unit {
    font-size: 13px;
    color: var(--sub);
    margin-top: 8px;
  }

  .empty-state {
    text-align: center;
    padding: 52px 20px;
    color: var(--sub);
    font-size: 14px;
  }

  .empty-state p {
    font-size: 14px;
  }

  .filter-bar {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
  }

  .filter-bar input,
  .filter-bar select {
    background: #ffffff;
    border: 1px solid var(--border);
    color: var(--text);
    padding: 11px 14px;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    border-radius: 14px;
    outline: none;
  }

  .filter-bar input:focus,
  .filter-bar select:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 4px rgba(183, 110, 133, 0.12);
  }

  .filter-bar input {
    min-width: 240px;
  }

  @media (max-width: 768px) {
    .sidebar {
      transform: translateX(-100%);
    }

    .main {
      margin-left: 0;
    }

    .topbar {
      padding: 18px 20px;
    }

    .page-content {
      padding: 20px;
    }

    .form-grid {
      grid-template-columns: 1fr;
    }

    .card-header {
      flex-direction: column;
      align-items: flex-start;
    }
  }
</style>
</head>

<body>

<aside class="sidebar">
  <div class="sidebar-brand">
    <span class="logo-tag">DNN Gas Station</span>
    <div class="logo-name">Stock-In Monitor</div>
    <div class="logo-sub">Inventory Management System</div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>

    <a href="dashboard.php" class="nav-link <?= $current_page === 'dashboard' ? 'active' : '' ?>">
      <span class="nav-icon">D</span> Dashboard
    </a>

    <a href="stockin.php" class="nav-link <?= $current_page === 'stockin' ? 'active' : '' ?>">
      <span class="nav-icon">S</span> Stock-In
    </a>

    <a href="records.php" class="nav-link <?= $current_page === 'records' ? 'active' : '' ?>">
      <span class="nav-icon">R</span> Records
    </a>

    <a href="inventory.php" class="nav-link <?= $current_page === 'inventory' ? 'active' : '' ?>">
      <span class="nav-icon">I</span> Inventory
    </a>

    <div class="nav-section">Manage</div>

    <a href="suppliers.php" class="nav-link <?= $current_page === 'suppliers' ? 'active' : '' ?>">
      <span class="nav-icon">SP</span> Suppliers
    </a>

    <a href="employees.php" class="nav-link <?= $current_page === 'employees' ? 'active' : '' ?>">
      <span class="nav-icon">E</span> Employees
    </a>

    <a href="products.php" class="nav-link <?= $current_page === 'products' ? 'active' : '' ?>">
      <span class="nav-icon">P</span> Products
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="admin-badge">
      <div class="admin-avatar">A</div>
      <div class="admin-info">
        <div class="admin-name"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></div>
        <div class="admin-role">Administrator</div>
      </div>
    </div>

    <a href="logout.php" class="btn-logout">Sign Out</a>
  </div>
</aside>

<main class="main">
  <div class="topbar">
    <div class="topbar-title"><?= strtoupper(str_replace('_', ' ', $current_page)) ?></div>
    <div class="topbar-date"><?= date('l, F j, Y') ?></div>
  </div>

  <div class="page-content">