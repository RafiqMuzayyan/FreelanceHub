<?php

declare(strict_types=1);

$activeAdminMenu = $activeAdminMenu ?? '';
$topbarBreadcrumb = $topbarBreadcrumb ?? 'Admin Panel';
$topbarTitle = $topbarTitle ?? 'Dashboard';
$assetBase = $assetBase ?? app_url('assets');
$currentUserName = $_SESSION['user']['full_name'] ?? 'Administrator';
?>
  <div class="drawer-backdrop" data-drawer-backdrop></div>
  <div class="app-shell">
    <aside id="workspace-sidebar" class="app-sidebar" data-drawer aria-label="Navigasi sidebar Admin Panel">
      <div class="between">
        <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="brand">
          <span class="brand__mark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></span>
          <span>FreelanceHub</span>
        </a>
        <button type="button" class="mobile-menu-btn" data-drawer-close aria-label="Tutup menu"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
      </div>
      <div class="sidebar-role-tag">
        <span>Admin Panel</span>
        <span class="badge badge-primary">Admin</span>
      </div>
      <nav class="sidebar-nav">
        <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="sidebar-link<?= $activeAdminMenu === 'dashboard' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard Keuangan</span></span>
        </a>
        <a href="<?= e(app_url('admin/payments.php')) ?>" class="sidebar-link<?= $activeAdminMenu === 'payments' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg><span>Verifikasi Pembayaran</span></span>
        </a>
        <a href="<?= e(app_url('admin/disputes.php')) ?>" class="sidebar-link<?= $activeAdminMenu === 'disputes' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg><span>Sengketa &amp; Pembatalan</span></span>
        </a>
        <a href="<?= e(app_url('admin/withdrawals.php')) ?>" class="sidebar-link<?= $activeAdminMenu === 'withdrawals' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg><span>Payout Freelancer</span></span>
        </a>
        <hr class="divider" style="margin:6px 0;">
        <a href="<?= e(app_url('admin/users.php')) ?>" class="sidebar-link<?= $activeAdminMenu === 'users' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg><span>Kelola Pengguna</span></span>
        </a>
        <a href="<?= e(app_url('admin/categories.php')) ?>" class="sidebar-link<?= $activeAdminMenu === 'categories' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg><span>Kelola Kategori</span></span>
        </a>
        <a href="<?= e(app_url('admin/services.php')) ?>" class="sidebar-link<?= $activeAdminMenu === 'services' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg><span>Moderasi Layanan</span></span>
        </a>
      </nav>
      <div class="sidebar-footer">
        <a href="<?= e(app_url('index.php')) ?>" class="btn btn-outline btn-sm btn-block">Halaman Publik</a>
        <?php require BASE_PATH . '/app/includes/logout-button.php'; ?>
      </div>
    </aside>

    <div class="app-main">
      <header class="app-topbar">
        <div class="app-topbar__left">
          <button type="button" class="mobile-menu-btn" data-drawer-toggle="workspace-sidebar" aria-label="Buka menu sidebar">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <div>
            <p class="caption"><?= e($topbarBreadcrumb) ?></p>
            <strong class="body-sm"><?= e($topbarTitle) ?></strong>
          </div>
        </div>
        <div class="app-topbar__right">
          <?php require BASE_PATH . '/app/includes/notification-dropdown.php'; ?>
          <div class="cluster-sm">
            <span class="avatar avatar-sm"><img src="<?= e($assetBase) ?>/images/avatars/admin.svg" alt="<?= e($currentUserName) ?>"></span>
            <span class="body-sm truncate" style="max-width:140px;"><?= e($currentUserName) ?></span>
          </div>
        </div>
      </header>

      <main id="main-content" class="app-content">
