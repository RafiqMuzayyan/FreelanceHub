<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/functions/profile.php';

$activeFreelancerMenu = $activeFreelancerMenu ?? '';
$topbarBreadcrumb = $topbarBreadcrumb ?? 'Freelancer Workspace';
$topbarTitle = $topbarTitle ?? 'Dashboard';
$assetBase = $assetBase ?? app_url('assets');
$currentUserName = $_SESSION['user']['full_name'] ?? 'Pengguna';
$currentUserId = (int) ($_SESSION['user']['id'] ?? 0);
$currentUserRow = $currentUserId > 0 ? get_user_profile($currentUserId) : null;
$topbarAvatarUrl = $currentUserId > 0
    ? get_avatar_url($currentUserRow['avatar_path'] ?? null, $currentUserId)
    : $assetBase . '/images/avatars/nadia.svg';
?>
  <div class="drawer-backdrop" data-drawer-backdrop></div>
  <div class="app-shell">
    <aside id="workspace-sidebar" class="app-sidebar" data-drawer aria-label="Navigasi sidebar Freelancer Workspace">
      <div class="between">
        <a href="../pages/landing.html" class="brand">
          <span class="brand__mark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></span>
          <span>FreelanceHub</span>
        </a>
        <button type="button" class="mobile-menu-btn" data-drawer-close aria-label="Tutup menu"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
      </div>
      <div class="sidebar-role-tag">
        <span>Freelancer Workspace</span>
        <span class="badge badge-accent">Freelancer</span>
      </div>
      <nav class="sidebar-nav">
        <a href="dashboard.html" class="sidebar-link<?= $activeFreelancerMenu === 'dashboard' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard</span></span>
        </a>
        <a href="my-services.html" class="sidebar-link<?= $activeFreelancerMenu === 'services' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg><span>Jasa Saya</span></span>
        </a>
        <a href="incoming-orders.php" class="sidebar-link<?= $activeFreelancerMenu === 'orders' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg><span>Pesanan Masuk</span></span>
        </a>
        <a href="portfolio-management.php" class="sidebar-link<?= $activeFreelancerMenu === 'portfolio' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg><span>Portofolio</span></span>
        </a>
        <a href="earnings-payout-history.html" class="sidebar-link<?= $activeFreelancerMenu === 'earnings' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg><span>Penghasilan &amp; Payout</span></span>
        </a>
        <a href="profile-management.php" class="sidebar-link<?= $activeFreelancerMenu === 'profile' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><span>Profil Saya</span></span>
        </a>
        <a href="../pages/faq.html" class="sidebar-link<?= $activeFreelancerMenu === 'faq' ? ' is-active' : '' ?>">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg><span>Bantuan / FAQ</span></span>
        </a>
      </nav>
      <div class="sidebar-footer">
        <a href="../pages/explore-services.html" class="btn btn-outline btn-sm btn-block">Jelajahi Jasa Publik</a>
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
          <div class="dropdown">
            <button type="button" class="btn btn-outline btn-sm" data-dropdown-toggle="role-switcher-menu" aria-expanded="false">
              <span class="avatar avatar-sm"><img src="<?= e($topbarAvatarUrl) ?>" alt="<?= e($currentUserName) ?>"></span>
              <span class="truncate" style="max-width:110px;"><?= e($currentUserName) ?></span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="role-switcher-menu" class="dropdown-menu is-hidden" data-dropdown-menu>
              <a href="incoming-orders.php" class="dropdown-item"><strong>Mode Freelancer</strong> (Aktif)</a>
              <a href="../client/my-orders.php" class="dropdown-item">Beralih ke Mode Client</a>
              <hr class="divider" style="margin:6px 0;">
              <a href="../pages/landing.html" class="dropdown-item">Kembali ke Halaman Publik</a>
            </div>
          </div>
        </div>
      </header>

      <main id="main-content" class="app-content">