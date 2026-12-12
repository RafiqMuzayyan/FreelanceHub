<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('freelancer');

$currentUser = $_SESSION['user'];
$flashSuccess = get_flash('success');

$pageTitle = 'Freelancer Dashboard — FreelanceHub';
$activeFreelancerMenu = 'dashboard';
$topbarBreadcrumb = 'Freelancer Workspace › Dashboard';
$topbarTitle = 'Freelancer Dashboard';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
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
            <p class="body-sm text-muted">Ringkasan jasa aktif, pesanan masuk, progres pengerjaan, dan status payout simulasi Anda.</p>
          </div>
          <a href="create-edit-service.php" class="btn btn-primary">Buat Jasa Baru</a>
        </div>

        <div class="grid grid-4 mb-6">
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Jasa Aktif</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg></span></div>
            <div class="kpi-number">2</div>
            <span class="caption">1 Draft di katalog</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Pesanan Masuk</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span></div>
            <div class="kpi-number">5</div>
            <span class="caption">2 perlu respons segera</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Dalam Pengerjaan</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg></span></div>
            <div class="kpi-number text-primary">2</div>
            <span class="caption">DP telah diverifikasi</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Payout Pending</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></span></div>
            <div class="kpi-number text-warning">Rp450.000</div>
            <span class="caption">Simulasi antrean Admin</span>
          </div>
        </div>

        <div class="split-main">
          <div class="card stack-md">
            <div class="card-header">
              <h2 class="h4">Aktivitas &amp; Pesanan Perlu Tindakan</h2>
              <a href="incoming-orders.php" class="btn btn-outline btn-sm">Semua Pesanan Masuk</a>
            </div>
            <div class="order-card" style="padding:16px;">
              <div class="between">
                <div><span class="caption">#FH-2045 &bull; Client: Rafiq Nababan</span><h3 class="h5">Redesain Logo Kedai Kopi Nusantara</h3></div>
                <span class="badge"><span class="badge-dot"></span>Pending Response</span>
              </div>
              <div class="between body-sm">
                <span class="text-muted">Permintaan baru menunggu respons negosiasi</span>
                <div class="cluster-sm"><a href="chat-negotiation.php" class="btn btn-outline btn-sm">Balas Chat</a><a href="order-detail.php" class="btn btn-primary btn-sm">Lihat Detail</a></div>
              </div>
            </div>
            <div class="order-card" style="padding:16px;">
              <div class="between">
                <div><span class="caption">#FH-2041 &bull; Client: Rafiq Nababan</span><h3 class="h5">Desain logo UMKM</h3></div>
                <span class="badge badge-success"><span class="badge-dot"></span>DP Verified &bull; In Progress</span>
              </div>
              <div class="between body-sm">
                <span class="text-muted">Tenggat Agreement: 5 hari kerja</span>
                <div class="cluster-sm"><a href="work-progress-update.php" class="btn btn-outline btn-sm">Update Progres</a><a href="submit-preview.php" class="btn btn-primary btn-sm">Kirim Preview</a></div>
              </div>
            </div>
          </div>

          <aside class="card stack-sm">
            <h2 class="h5">Notifikasi Terbaru (Statis)</h2>
            <div class="notif-item notif-item--unread"><strong class="caption">Order Request Baru</strong><p class="caption">Rafiq Nababan mengirim #FH-2045.</p></div>
            <div class="notif-item notif-item--unread"><strong class="caption">DP Verified</strong><p class="caption">Admin memverifikasi DP Rp200.000 untuk #FH-2041.</p></div>
            <div class="notif-item"><strong class="caption">Payout Paid (Simulasi)</strong><p class="caption">Payout Rp450.000 #FH-2028 berstatus Paid.</p></div>
            <a href="earnings-payout-history.html" class="btn btn-outline btn-sm btn-block mt-2">Lihat Penghasilan &amp; Payout</a>
          </aside>
        </div>
<?php
require_once BASE_PATH . '/app/includes/freelancer-layout-end.php';
