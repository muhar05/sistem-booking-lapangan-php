<?php
declare(strict_types=1);

$user = current_user();
$flash = get_flash();
$pageTitle = $pageTitle ?? APP_NAME;
$pageSubtitle = $pageSubtitle ?? '';
$activeMenu = $activeMenu ?? '';

$icons = [
    'dashboard' => 'layout-dashboard',
    'fields'    => 'map-pin',
    'bookings'  => 'calendar-days',
    'users'     => 'users',
    'rbac'      => 'shield-check',
];

$navItems = [];
if (has_permission('dashboard.view')) {
    $navItems[] = ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => url('/index.php')];
}
if (has_permission('field.view')) {
    $navItems[] = ['key' => 'fields', 'label' => 'Lapangan', 'href' => url('/modules/fields/index.php')];
}
if (has_any_permission(['booking.view_all', 'booking.view_own'])) {
    $navItems[] = ['key' => 'bookings', 'label' => 'Booking', 'href' => url('/modules/bookings/index.php')];
}
if (has_permission('user.view')) {
    $navItems[] = ['key' => 'users', 'label' => 'User', 'href' => url('/modules/users/index.php')];
}
if (has_permission('rbac.manage')) {
    $navItems[] = ['key' => 'rbac', 'label' => 'RBAC', 'href' => url('/modules/rbac/index.php')];
}

$initials = 'U';
if ($user && !empty($user['name'])) {
    $parts = preg_split('/\s+/', trim($user['name']));
    $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(url('/assets/favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>">
</head>
<body>
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>
<div class="app-shell">
  <header class="site-header">
    <div class="header-inner">
      <a href="<?= e(url('/index.php')) ?>" class="brand">
        <img src="<?= e(url('/assets/logo.svg')) ?>" alt="" width="34" height="25" class="brand-logo" aria-hidden="true">
        <span class="brand-name">Arena<span class="brand-name-light">Book</span></span>
      </a>

      <nav class="nav-primary" aria-label="Navigasi utama">
        <?php foreach ($navItems as $item): ?>
          <a
            href="<?= e($item['href']) ?>"
            class="nav-link <?= $activeMenu === $item['key'] ? 'is-active' : '' ?>"
            <?= $activeMenu === $item['key'] ? 'aria-current="page"' : '' ?>
          >
            <i data-lucide="<?= e($icons[$item['key']] ?? 'circle') ?>" class="icon icon-sm" aria-hidden="true"></i>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <?php if ($user): ?>
        <div class="header-account">
          <div class="user-pill">
            <span class="user-avatar" aria-hidden="true"><?= e($initials) ?></span>
            <div class="user-pill-meta">
              <span class="account-name"><?= e($user['name']) ?></span>
              <span class="account-role-text"><?= e($user['role_name']) ?></span>
            </div>
          </div>
          <form method="post" action="<?= e(url('/modules/auth/logout.php')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-ghost btn-sm">
              <i data-lucide="log-out" class="icon icon-sm" aria-hidden="true"></i>
              <span>Keluar</span>
            </button>
          </form>
        </div>
      <?php endif; ?>

      <button type="button" class="menu-toggle" id="menu-toggle" aria-controls="mobile-drawer" aria-expanded="false">
        <i data-lucide="menu" class="icon icon-md" aria-hidden="true"></i>
        <span>Menu</span>
      </button>
    </div>

    <div class="mobile-drawer" id="mobile-drawer">
      <nav class="mobile-nav-list" aria-label="Navigasi seluler">
        <?php foreach ($navItems as $item): ?>
          <a
            href="<?= e($item['href']) ?>"
            class="mobile-nav-link <?= $activeMenu === $item['key'] ? 'is-active' : '' ?>"
            <?= $activeMenu === $item['key'] ? 'aria-current="page"' : '' ?>
          >
            <i data-lucide="<?= e($icons[$item['key']] ?? 'circle') ?>" class="icon icon-md" aria-hidden="true"></i>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <?php if ($user): ?>
        <div class="mobile-account-bar">
          <div class="user-pill">
            <span class="user-avatar" aria-hidden="true"><?= e($initials) ?></span>
            <div class="user-pill-meta">
              <span class="account-name"><?= e($user['name']) ?></span>
              <span class="account-role-text"><?= e($user['role_name']) ?></span>
            </div>
          </div>
          <form method="post" action="<?= e(url('/modules/auth/logout.php')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-ghost btn-sm">
              <i data-lucide="log-out" class="icon icon-sm" aria-hidden="true"></i>
              <span>Keluar</span>
            </button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </header>

  <main class="main-content" id="main-content" tabindex="-1">
    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>" role="status">
        <i data-lucide="<?= $flash['type'] === 'success' ? 'check-circle-2' : 'alert-circle' ?>" class="icon icon-md alert-icon" aria-hidden="true"></i>
        <span><?= e($flash['message']) ?></span>
      </div>
    <?php endif; ?>

    <div class="page-intro">
      <div>
        <h1 class="page-title"><?= e($pageTitle) ?></h1>
        <?php if ($pageSubtitle !== ''): ?>
          <p class="page-subtitle"><?= e($pageSubtitle) ?></p>
        <?php endif; ?>
      </div>
      <?php if (!empty($pageActionsHtml)): ?>
        <div class="actions-inline"><?= $pageActionsHtml ?></div>
      <?php endif; ?>
    </div>
