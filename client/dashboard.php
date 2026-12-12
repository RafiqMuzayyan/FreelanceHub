<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/guards/role-check.php';
require_role('client');

$currentUser = $_SESSION['user'];
$flashSuccess = get_flash('success');
require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>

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
          <a href="../pages/explore-services.html" class="btn btn-primary">Jelajahi Jasa Baru</a>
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
                <a href="my-orders.php" class="btn btn-outline btn-sm">Lihat Semua Pesanan</a>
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
                      <a href="chat-negotiation.php" class="btn btn-outline btn-sm">Chat</a>
                      <a href="agreement-review.php" class="btn btn-primary btn-sm">Tinjau Agreement</a>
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
                      <a href="work-preview.php" class="btn btn-primary btn-sm">Lihat Preview</a>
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
                      <a href="final-deliverables.php" class="btn btn-outline btn-sm">File Final</a>
                      <a href="transaction-history-rating.php" class="btn btn-primary btn-sm">Beri Rating</a>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header">
                <h2 class="h4">Contoh Variasi Status Pesanan (PRD)</h2>
                <a href="my-orders.php" class="caption text-primary">Buka Daftar Lengkap &rarr;</a>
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
              <a href="agreement-review.php" class="btn btn-primary btn-sm btn-block">Buka Agreement Review</a>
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
    <a href="dashboard.php" class="mobile-bottom-nav__item is-active">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard</span>
    </a>
    <a href="my-orders.php" class="mobile-bottom-nav__item">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg><span>Pesanan</span>
    </a>
    <a href="transaction-history-rating.php" class="mobile-bottom-nav__item">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg><span>Transaksi</span>
    </a>
    <a href="profile.php" class="mobile-bottom-nav__item">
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