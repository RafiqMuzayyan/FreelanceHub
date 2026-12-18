<?php

declare(strict_types=1);

$activeNav = $activeNav ?? '';
?>
  <header class="site-header">
    <div class="container site-header__inner">
      <a href="<?= e(app_url('index.php')) ?>" class="brand">
        <span class="brand__mark">
          <img src="<?= e(app_url('assets/images/icon.png')) ?>" alt="FreelanceHub" class="brand__image">
        </span>
        <span>FreelanceHub</span>
      </a>
      <nav class="public-nav" aria-label="Navigasi publik">
        <a href="<?= e(app_url('index.php')) ?>" class="public-nav__link<?= $activeNav === 'home' ? ' is-active' : '' ?>">Beranda</a>
        <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="public-nav__link<?= $activeNav === 'services' ? ' is-active' : '' ?>">Jelajahi Jasa</a>
        <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="public-nav__link<?= $activeNav === 'freelancers' ? ' is-active' : '' ?>">Cari Freelancer</a>
        <a href="<?= e(app_url('index.php#cara-kerja')) ?>" class="public-nav__link">Cara Kerja</a>
        <a href="<?= e(app_url('pages/faq.php')) ?>" class="public-nav__link<?= $activeNav === 'faq' ? ' is-active' : '' ?>">FAQ</a>
      </nav>
      <div class="header-actions">
        <?php if (is_logged_in()): ?>
          <?php if (($_SESSION['user']['account_type'] ?? '') === 'admin'): ?>
            <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="btn btn-outline btn-sm">Dashboard</a>
          <?php else: ?>
            <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-outline btn-sm">Pesanan Saya</a>
          <?php endif; ?>
          <?php
          $logoutBtnClass = 'btn btn-ghost btn-sm';
          require BASE_PATH . '/app/includes/logout-button.php';
          ?>
        <?php else: ?>
          <a href="<?= e(app_url('auth/login.php')) ?>" class="btn btn-outline btn-sm">Masuk</a>
          <a href="<?= e(app_url('auth/register.php')) ?>" class="btn btn-primary btn-sm">Daftar</a>
        <?php endif; ?>
      </div>
      <button type="button" class="mobile-menu-btn" data-drawer-toggle="public-mobile-nav" aria-label="Buka menu navigasi">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>
  </header>
  <div id="public-mobile-nav" class="public-nav-drawer" data-drawer>
    <a href="<?= e(app_url('index.php')) ?>" class="public-nav__link<?= $activeNav === 'home' ? ' is-active' : '' ?>">Beranda</a>
    <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="public-nav__link<?= $activeNav === 'services' ? ' is-active' : '' ?>">Jelajahi Jasa</a>
    <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="public-nav__link<?= $activeNav === 'freelancers' ? ' is-active' : '' ?>">Cari Freelancer</a>
    <a href="<?= e(app_url('index.php#cara-kerja')) ?>" class="public-nav__link">Cara Kerja</a>
    <a href="<?= e(app_url('pages/faq.php')) ?>" class="public-nav__link<?= $activeNav === 'faq' ? ' is-active' : '' ?>">FAQ</a>
    <hr class="divider" style="margin:8px 0;">
    <div class="cluster mt-2">
     <?php if (is_logged_in()): ?>
        <?php if (($_SESSION['user']['account_type'] ?? '') === 'admin'): ?>
          <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="btn btn-outline btn-sm" style="flex:1;">Dashboard</a>
        <?php else: ?>
          <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-outline btn-sm" style="flex:1;">Pesanan Saya</a>
        <?php endif; ?>
        <?php
        $logoutBtnClass = 'btn btn-ghost btn-sm';
        require BASE_PATH . '/app/includes/logout-button.php';
        ?>
      <?php else: ?>
        <a href="<?= e(app_url('auth/login.php')) ?>" class="btn btn-outline btn-sm" style="flex:1;">Masuk</a>
        <a href="<?= e(app_url('auth/register.php')) ?>" class="btn btn-primary btn-sm" style="flex:1;">Daftar</a>
      <?php endif; ?>
    </div>
  </div>