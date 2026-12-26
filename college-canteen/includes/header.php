<?php
/**
 * includes/header.php
 * -------------------------------------------------------------
 * Reusable HTML head and top navigation bar for public & student pages.
 */
$basePath = $basePath ?? '';
$pageTitle = $pageTitle ?? 'CampusBite — College Canteen';
$pageDescription = $pageDescription ?? 'Order fresh, affordable college canteen meals online and skip the break-time queue.';
$activePage = $activePage ?? '';
$cartCount = getCartCount();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23d9531e'/%3E%3Cpath d='M7 18h18M9 18a7 7 0 0 1 14 0M16 9v2M10 22h12' stroke='%23fff' stroke-width='2.2' stroke-linecap='round' fill='none'/%3E%3C/svg%3E">
  <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container nav-inner">
      <a href="<?= e($basePath) ?>index.php" class="brand" aria-label="CampusBite Home">
        <span class="brand-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 13h18"></path>
            <path d="M5 13a7 7 0 0 1 14 0"></path>
            <path d="M12 4v2"></path>
            <path d="M6 17h12"></path>
          </svg>
        </span>
        <span class="brand-text">
          <strong>CampusBite</strong>
          <small>College Canteen</small>
        </span>
      </a>

      <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle navigation" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>

      <nav class="site-nav" id="siteNav">
        <a href="<?= e($basePath) ?>index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">Home</a>
        <a href="<?= e($basePath) ?>menu.php" class="<?= $activePage === 'menu' ? 'active' : '' ?>">Menu</a>

        <?php if (isStudent()): ?>
          <a href="<?= e($basePath) ?>student_dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
          <a href="<?= e($basePath) ?>my_orders.php" class="<?= $activePage === 'orders' ? 'active' : '' ?>">My Orders</a>
          <a href="<?= e($basePath) ?>cart.php" class="nav-cart <?= $activePage === 'cart' ? 'active' : '' ?>">
            Cart
            <span class="cart-badge" id="navCartCount"><?= $cartCount ?></span>
          </a>
          <a href="<?= e($basePath) ?>logout.php" class="btn btn-outline btn-sm">Logout</a>
        <?php elseif (isAdmin()): ?>
          <a href="<?= e($basePath) ?>admin/dashboard.php" class="btn btn-primary btn-sm">Admin Panel</a>
          <a href="<?= e($basePath) ?>logout.php" class="btn btn-outline btn-sm">Logout</a>
        <?php else: ?>
          <a href="<?= e($basePath) ?>login.php" class="<?= $activePage === 'login' ? 'active' : '' ?>">Login</a>
          <a href="<?= e($basePath) ?>register.php" class="btn btn-primary btn-sm <?= $activePage === 'register' ? 'active' : '' ?>">Register</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="main-content">
    <?php if ($flash): ?>
      <div class="container flash-wrap">
        <div class="alert alert-<?= e($flash['type']) ?>" role="status" data-auto-dismiss="true">
          <span><?= e($flash['message']) ?></span>
          <button type="button" class="alert-close" aria-label="Dismiss alert">&times;</button>
        </div>
      </div>
    <?php endif; ?>
