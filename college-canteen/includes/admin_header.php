<?php
/**
 * includes/admin_header.php
 * -------------------------------------------------------------
 * Reusable sidebar + topbar shell for all Admin pages.
 */
$basePath = '../';
$pageTitle = $pageTitle ?? 'Admin Panel — CampusBite';
$activeAdmin = $activeAdmin ?? 'dashboard';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23d9531e'/%3E%3Cpath d='M7 18h18M9 18a7 7 0 0 1 14 0M16 9v2M10 22h12' stroke='%23fff' stroke-width='2.2' stroke-linecap='round' fill='none'/%3E%3C/svg%3E">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">
  <div class="admin-layout">
    <aside class="admin-sidebar" id="adminSidebar">
      <div class="admin-sidebar-head">
        <a href="dashboard.php" class="brand brand-light">
          <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 13h18"></path>
              <path d="M5 13a7 7 0 0 1 14 0"></path>
              <path d="M12 4v2"></path>
              <path d="M6 17h12"></path>
            </svg>
          </span>
          <span class="brand-text">
            <strong>CampusBite</strong>
            <small>Admin Console</small>
          </span>
        </a>
        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close sidebar">&times;</button>
      </div>

      <nav class="admin-nav" aria-label="Admin Navigation">
        <a href="dashboard.php" class="<?= $activeAdmin === 'dashboard' ? 'active' : '' ?>">
          <span class="nav-icon" aria-hidden="true">&#9638;</span>
          Dashboard
        </a>
        <a href="foods.php" class="<?= $activeAdmin === 'foods' ? 'active' : '' ?>">
          <span class="nav-icon" aria-hidden="true">&#127836;</span>
          Food Items
        </a>
        <a href="categories.php" class="<?= $activeAdmin === 'categories' ? 'active' : '' ?>">
          <span class="nav-icon" aria-hidden="true">&#9776;</span>
          Categories
        </a>
        <a href="orders.php" class="<?= $activeAdmin === 'orders' ? 'active' : '' ?>">
          <span class="nav-icon" aria-hidden="true">&#128203;</span>
          Orders
        </a>
        <a href="sales.php" class="<?= $activeAdmin === 'sales' ? 'active' : '' ?>">
          <span class="nav-icon" aria-hidden="true">&#128200;</span>
          Sales Reports
        </a>
      </nav>

      <div class="admin-sidebar-foot">
        <a href="../menu.php" class="admin-foot-link">View Public Menu &rarr;</a>
        <a href="../logout.php" class="admin-foot-link admin-logout-link">Sign Out</a>
      </div>
    </aside>

    <div class="admin-main">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Open menu">
            <span></span><span></span><span></span>
          </button>
          <span class="admin-page-kicker">Canteen Management</span>
        </div>
        <div class="admin-topbar-right">
          <span class="admin-user-pill">
            <span class="user-dot"></span>
            <?= e($_SESSION['full_name'] ?? 'Admin') ?>
          </span>
        </div>
      </header>

      <main class="admin-content">
        <?php if ($flash): ?>
          <div class="alert alert-<?= e($flash['type']) ?>" role="status" data-auto-dismiss="true">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Dismiss alert">&times;</button>
          </div>
        <?php endif; ?>
