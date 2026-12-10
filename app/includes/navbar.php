<?php

declare(strict_types=1);

$activeNav = $activeNav ?? '';
?>
  <header class="site-header">
    <div class="container site-header__inner">
      <a href="landing.html" class="brand">
        <span class="brand__mark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></span>
        <span>FreelanceHub</span>
        <span class="brand__badge">UI Preview</span>
      </a>
      <nav class="public-nav" aria-label="Navigasi publik">
        <a href="landing.html" class="public-nav__link<?= $activeNav === 'home' ? ' is-active' : '' ?>">Beranda</a>
        <a href="explore-services.html" class="public-nav__link<?= $activeNav === 'services' ? ' is-active' : '' ?>">Jelajahi Jasa</a>
        <a href="search-freelancers.html" class="public-nav__link<?= $activeNav === 'freelancers' ? ' is-active' : '' ?>">Cari Freelancer</a>
        <a href="landing.html#cara-kerja" class="public-nav__link">Cara Kerja</a>
        <a href="faq.html" class="public-nav__link<?= $activeNav === 'faq' ? ' is-active' : '' ?>">FAQ</a>
      </nav>
      <div class="header-actions">
        <a href="../client/dashboard.html" class="btn btn-ghost btn-sm">Demo Workspace</a>
        <a href="login.html" class="btn btn-outline btn-sm">Masuk</a>
        <a href="register.html" class="btn btn-primary btn-sm">Daftar</a>
      </div>
      <button type="button" class="mobile-menu-btn" data-drawer-toggle="public-mobile-nav" aria-label="Buka menu navigasi">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>
  </header>
  <div id="public-mobile-nav" class="public-nav-drawer" data-drawer>
    <a href="landing.html" class="public-nav__link<?= $activeNav === 'home' ? ' is-active' : '' ?>">Beranda</a>
    <a href="explore-services.html" class="public-nav__link<?= $activeNav === 'services' ? ' is-active' : '' ?>">Jelajahi Jasa</a>
    <a href="search-freelancers.html" class="public-nav__link<?= $activeNav === 'freelancers' ? ' is-active' : '' ?>">Cari Freelancer</a>
    <a href="landing.html#cara-kerja" class="public-nav__link">Cara Kerja</a>
    <a href="faq.html" class="public-nav__link<?= $activeNav === 'faq' ? ' is-active' : '' ?>">FAQ</a>
    <hr class="divider" style="margin:8px 0;">
    <a href="../client/dashboard.html" class="public-nav__link">Demo Client Workspace</a>
    <a href="../freelancer/dashboard.html" class="public-nav__link">Demo Freelancer Workspace</a>
    <a href="../admin/dashboard.html" class="public-nav__link">Demo Admin Workspace</a>
    <div class="cluster mt-2">
      <a href="login.html" class="btn btn-outline btn-sm" style="flex:1;">Masuk</a>
      <a href="register.html" class="btn btn-primary btn-sm" style="flex:1;">Daftar</a>
    </div>
  </div>