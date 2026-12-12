<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/guards/role-check.php';
require_role('client');

$currentUser = $_SESSION['user'];
$flashSuccess = get_flash('success');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Client Dashboard — FreelanceHub</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
 <link rel="stylesheet" href="<?= e(app_url('assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/reset.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/typography.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/public.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/dashboard.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/forms.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/responsive.css')) ?>">
</head>
<body>
  <a href="#main-content" class="skip-link">Lewati ke konten utama</a>
  <div class="drawer-backdrop" data-drawer-backdrop></div>
  <div class="app-shell">
    <aside id="workspace-sidebar" class="app-sidebar" data-drawer aria-label="Navigasi sidebar Client Workspace">
      <div class="between">
        <a href="../public/landing.html" class="brand">
          <span class="brand__mark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></span>
          <span>FreelanceHub</span>
        </a>
        <button type="button" class="mobile-menu-btn" data-drawer-close aria-label="Tutup menu"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
      </div>
      <div class="sidebar-role-tag">
        <span>Client Workspace</span>
        <span class="badge badge-accent">Statis</span>
      </div>
      <nav class="sidebar-nav">
        <a href="dashboard.html" class="sidebar-link is-active">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard</span></span>
        </a>
        <a href="my-orders.html" class="sidebar-link">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg><span>Pesanan Saya</span></span>
        </a>
        <a href="transaction-history-rating.html" class="sidebar-link">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg><span>Riwayat Transaksi</span></span>
        </a>
        <a href="profile.html" class="sidebar-link">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><span>Profil Saya</span></span>
        </a>
        <a href="../public/faq.html" class="sidebar-link">
          <span class="sidebar-link__left"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg><span>Bantuan / FAQ</span></span>
        </a>
      </nav>
      <div class="sidebar-footer">
        <a href="../public/explore-services.html" class="btn btn-outline btn-sm btn-block">Jelajahi Jasa Publik</a>
        <form action="<?= e(app_url('auth/logout.php')) ?>" method="POST">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="btn btn-ghost btn-sm btn-block">Keluar</button>
        </form>
      </div>
    </aside>

    <div class="app-main">
      <header class="app-topbar">
        <div class="app-topbar__left">
          <button type="button" class="mobile-menu-btn" data-drawer-toggle="workspace-sidebar" aria-label="Buka menu sidebar">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <div>
            <p class="caption">Client Workspace &rsaquo; Dashboard</p>
            <strong class="body-sm">Client Dashboard</strong>
          </div>
        </div>
        <div class="app-topbar__right">
          <span class="demo-pill">Preview UI / Data Dummy</span>
          <div class="dropdown">
          <button type="button" class="icon-btn" data-dropdown-toggle="notif-dropdown" aria-expanded="false" aria-label="Notifikasi">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <span class="icon-badge">2</span>
          </button>
          <div id="notif-dropdown" class="dropdown-menu dropdown-menu--wide is-hidden" data-dropdown-menu>
            <div class="between mb-2">
              <strong class="body-sm">Notifikasi (Dummy Statis)</strong>
              <div class="segmented">
                <button type="button" class="segmented-btn is-active" data-tab-group="notif-dd" data-tab-target="notif-dd-list">Daftar</button>
                <button type="button" class="segmented-btn" data-tab-group="notif-dd" data-tab-target="notif-dd-empty">Kosong</button>
              </div>
            </div>
            <div id="notif-dd-list" data-tab-panel-group="notif-dd" class="notif-list">
              <div class="notif-item notif-item--unread">
            <div class="between"><strong class="body-sm">Agreement Menunggu Respons</strong><span class="badge">Baru</span></div>
            <p class="caption">Dimas Pratama mengirim Agreement untuk Order #FH-2041 (batas respons 3 × 24 jam).</p>
          </div>
          <div class="notif-item notif-item--unread">
            <div class="between"><strong class="body-sm">Preview Pekerjaan Dikirim</strong><span class="badge">Baru</span></div>
            <p class="caption">Nadia Aulia mengunggah preview untuk Order #FH-2038. Silakan tinjau.</p>
          </div>
          <div class="notif-item">
            <div class="between"><strong class="body-sm">Pembayaran Akhir Verified</strong><span class="badge">Contoh</span></div>
            <p class="caption">Pelunasan Order #FH-2031 telah diverifikasi Admin. File final siap diakses.</p>
          </div>
            </div>
            <div id="notif-dd-empty" data-tab-panel-group="notif-dd" class="empty-state is-hidden" style="padding:20px;">
              <p class="body-sm text-muted">Contoh empty state: belum ada notifikasi baru.</p>
            </div>
            <p class="caption mt-2">Notifikasi ini hanya panel visual statis (tanpa mark read atau event real-time).</p>
          </div>
        </div>
          <div class="dropdown">
            <button type="button" class="btn btn-outline btn-sm" data-dropdown-toggle="role-switcher-menu" aria-expanded="false">
              <span class="avatar avatar-sm"><img src="<?= e(app_url('assets/images/avatars/rafiq.svg')) ?>" alt="<?= e($currentUser['full_name']) ?>"></span>
              <span class="truncate" style="max-width:110px;"><?= e($currentUser['full_name']) ?></span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="role-switcher-menu" class="dropdown-menu is-hidden" data-dropdown-menu>
              <a href="dashboard.html" class="dropdown-item"><strong>Mode Client</strong> (Aktif)</a>
            <a href="../freelancer/dashboard.html" class="dropdown-item">Beralih ke Mode Freelancer</a>
            <hr class="divider" style="margin:6px 0;">
            <a href="../public/landing.html" class="dropdown-item">Kembali ke Halaman Publik</a>
            </div>
          </div>
        </div>
      </header>

      <main id="main-content" class="app-content">
        <?php if ($flashSuccess): ?>
          <div class="alert alert-success mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e($flashSuccess) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <div class="between mb-6">
          <div>
            <h1 class="h2">Halo, <?= e($currentUser['full_name']) ?></h1>
            <p class="body-sm text-muted">Ringkasan pesanan, Agreement yang menunggu persetujuan, dan status pembayaran Anda.</p>
          </div>
          <a href="../public/explore-services.html" class="btn btn-primary">Jelajahi Jasa Baru</a>
        </div>

        <div class="grid grid-4 mb-6">
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Total Pesanan</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span></div>
            <div class="kpi-number">8</div>
            <span class="caption">Seluruh riwayat dummy</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Menunggu Aksi</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></span></div>
            <div class="kpi-number text-warning">3</div>
            <span class="caption">Agreement, DP, &amp; Pelunasan</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Sedang Berjalan</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg></span></div>
            <div class="kpi-number text-primary">2</div>
            <span class="caption">In Progress &amp; Preview</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Selesai</span><span class="kpi-card__icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span></div>
            <div class="kpi-number text-success">3</div>
            <span class="caption">Siap diberi rating</span>
          </div>
        </div>

        <div class="split-main">
          <div class="stack-lg">
            <div class="card">
              <div class="card-header">
                <h2 class="h4">Pesanan Terbaru</h2>
                <a href="my-orders.html" class="btn btn-outline btn-sm">Lihat Semua Pesanan</a>
              </div>
              <div class="stack-sm">
                <div class="order-card" style="padding:16px;">
                  <div class="between">
                    <div>
                      <span class="caption">#FH-2041 &bull; Nadia Aulia</span>
                      <h3 class="h5">Desain logo profesional — Brand Kopi Lokal</h3>
                    </div>
                    <span class="badge badge-warning"><span class="badge-dot"></span>Pending Agreement</span>
                  </div>
                  <div class="between body-sm">
                    <span class="text-muted">Total: <strong class="price-text">Rp500.000</strong> (DP Rp200.000)</span>
                    <div class="cluster-sm">
                      <a href="chat-negotiation.html" class="btn btn-outline btn-sm">Chat</a>
                      <a href="agreement-review.html" class="btn btn-primary btn-sm">Tinjau Agreement</a>
                    </div>
                  </div>
                </div>

                <div class="order-card" style="padding:16px;">
                  <div class="between">
                    <div>
                      <span class="caption">#FH-2038 &bull; Dimas Pratama</span>
                      <h3 class="h5">Landing page bisnis responsif</h3>
                    </div>
                    <span class="badge badge-primary"><span class="badge-dot"></span>Preview Submitted</span>
                  </div>
                  <div class="between body-sm">
                    <span class="text-muted">Total: <strong class="price-text">Rp750.000</strong> (Sisa Rp450.000)</span>
                    <div class="cluster-sm">
                      <a href="work-preview.html" class="btn btn-primary btn-sm">Lihat Preview</a>
                      <a href="final-payment.html" class="btn btn-outline btn-sm">Lanjut Pelunasan</a>
                    </div>
                  </div>
                </div>

                <div class="order-card" style="padding:16px;">
                  <div class="between">
                    <div>
                      <span class="caption">#FH-2031 &bull; Aisyah Putri</span>
                      <h3 class="h5">Paket 5 Artikel SEO Pilar</h3>
                    </div>
                    <span class="badge badge-success"><span class="badge-dot"></span>Completed</span>
                  </div>
                  <div class="between body-sm">
                    <span class="text-muted">Total: <strong class="price-text">Rp500.000</strong> (Lunas Verified)</span>
                    <div class="cluster-sm">
                      <a href="final-deliverables.html" class="btn btn-outline btn-sm">File Final</a>
                      <a href="transaction-history-rating.html" class="btn btn-primary btn-sm">Beri Rating</a>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header">
                <h2 class="h4">Contoh Variasi Status Pesanan (PRD)</h2>
                <a href="my-orders.html" class="caption text-primary">Buka Daftar Lengkap &rarr;</a>
              </div>
              <div class="chip-group">
                <span class="badge">Pending Response</span>
                <span class="badge badge-accent">Negotiation</span>
                <span class="badge badge-warning">Pending Agreement</span>
                <span class="badge badge-warning">Pending DP</span>
                <span class="badge badge-primary">In Progress</span>
                <span class="badge badge-primary">Preview Submitted</span>
                <span class="badge badge-warning">Pending Final Payment</span>
                <span class="badge badge-success">Completed</span>
                <span class="badge badge-danger">Disputed</span>
              </div>
            </div>
          </div>

          <aside class="stack-md">
            <div class="card stack-sm">
              <h2 class="h5">Agreement Menunggu Respons</h2>
              <p class="body-sm text-muted">Order <strong>#FH-2041</strong> menunggu persetujuan Agreement dalam batas contoh <strong>3 × 24 jam</strong>.</p>
              <a href="agreement-review.html" class="btn btn-primary btn-sm btn-block">Buka Agreement Review</a>
            </div>
            <div class="card stack-sm">
              <h2 class="h5">Pembayaran Perlu Dilakukan</h2>
              <p class="body-sm text-muted">Order <strong>#FH-2040</strong> (DP Rp200.000) berstatus <strong>Pending DP Payment</strong>.</p>
              <a href="dp-payment.html" class="btn btn-outline btn-sm btn-block">Bayar DP (Mockup)</a>
              <a href="dp-verification-status.html" class="btn btn-ghost btn-sm btn-block">Cek Status Verifikasi DP</a>
            </div>
            <div class="card stack-sm">
              <h2 class="h5">Notifikasi Terbaru (Statis)</h2>
              <div class="notif-item notif-item--unread">
                <strong class="caption">Agreement Diterima</strong>
                <p class="caption">Nadia Aulia mengirim Agreement #FH-2041.</p>
              </div>
              <div class="notif-item">
                <strong class="caption">Preview Diunggah</strong>
                <p class="caption">Dimas Pratama mengirim preview #FH-2038.</p>
              </div>
            </div>
          </aside>
        </div>
      </main>
    </div>
  </div>

  <nav class="mobile-bottom-nav" aria-label="Navigasi cepat mobile">
    <a href="dashboard.html" class="mobile-bottom-nav__item is-active">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard</span>
      </a>
      <a href="my-orders.html" class="mobile-bottom-nav__item">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg><span>Pesanan</span>
      </a>
      <a href="transaction-history-rating.html" class="mobile-bottom-nav__item">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg><span>Transaksi</span>
      </a>
      <a href="profile.html" class="mobile-bottom-nav__item">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><span>Profil</span>
      </a>
  </nav>

  <div id="ui-preview-toast" class="toast-container is-hidden" role="status" aria-live="polite">
    <div class="toast">
      <span id="ui-preview-toast-msg">Contoh tampilan notifikasi: mode preview UI statis.</span>
      <button type="button" class="btn btn-sm btn-ghost" style="color:#FFFFFF;min-height:30px;" data-close-toast aria-label="Tutup notifikasi">Tutup</button>
    </div>
  </div>
  <script src="<?= e(app_url('assets/js/ui.js')) ?>"></script>
</body>
</html>