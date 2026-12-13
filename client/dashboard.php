<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('client');
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/dashboard.php';

$currentUser = $_SESSION['user'];
$clientId = (int) $currentUser['id'];
$flashSuccess = get_flash('success');

$dashboard = get_client_dashboard_data($clientId);
$kpis = $dashboard['kpis'];
$recentOrders = $dashboard['recent_orders'];
$pendingAgreement = $dashboard['pending_agreement'];
$pendingPayment = $dashboard['pending_payment'];
$notifications = $dashboard['notifications'];

$pageTitle = 'Client Dashboard — ' . APP_NAME;
$activeClientMenu = 'dashboard';
$topbarBreadcrumb = 'Client Workspace › Dashboard';
$topbarTitle = 'Client Dashboard';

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
          <a href="../pages/explore-services.php" class="btn btn-primary">Jelajahi Jasa Baru</a>
        </div>

        <div class="grid grid-4 mb-6">
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Total Pesanan</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span></div>
            <div class="kpi-number"><?= (int) $kpis['total_orders'] ?></div>
            <span class="caption">Seluruh pesanan akun Anda</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Menunggu Aksi</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></span></div>
            <div class="kpi-number text-warning"><?= (int) $kpis['action_needed'] ?></div>
            <span class="caption">Agreement, DP, &amp; Pelunasan</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Sedang Berjalan</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg></span></div>
            <div class="kpi-number text-primary"><?= (int) $kpis['in_progress'] ?></div>
            <span class="caption">Negosiasi &amp; Pengerjaan</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Selesai</span><span class="kpi-card__icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span></div>
            <div class="kpi-number text-success"><?= (int) $kpis['completed'] ?></div>
            <span class="caption">Pesanan tuntas</span>
          </div>
        </div>

        <div class="split-main">
          <div class="stack-lg">
            <div class="card">
              <div class="card-header">
                <h2 class="h4">Pesanan Terbaru</h2>
                <a href="my-orders.php" class="btn btn-outline btn-sm">Lihat Semua Pesanan</a>
              </div>

              <?php if (empty($recentOrders)): ?>
                <div class="empty-state" style="padding:28px 16px;">
                  <h3 class="h5">Belum Ada Pesanan</h3>
                  <p class="body-sm text-muted">Anda belum membuat pesanan jasa apa pun. Mulai cari Freelancer yang sesuai dengan kebutuhan proyek Anda.</p>
                  <a href="../pages/explore-services.php" class="btn btn-primary btn-sm">Jelajahi Jasa</a>
                </div>
              <?php else: ?>
                <div class="stack-sm">
                  <?php foreach ($recentOrders as $order): ?>
                    <?php
                    $actions = get_client_order_actions($order);
                    $badgeClass = get_order_status_badge_class((string) $order['status']);
                    $statusLabel = format_order_status_label((string) $order['status']);
                    ?>
                    <div class="order-card" style="padding:16px;">
                      <div class="between">
                        <div>
                          <span class="caption">#<?= e($order['order_code']) ?> &bull; <?= e($order['freelancer_name']) ?></span>
                          <h3 class="h5"><?= e($order['service_title']) ?></h3>
                        </div>
                        <span class="<?= e($badgeClass) ?>"><span class="badge-dot"></span><?= e($statusLabel) ?></span>
                      </div>
                      <div class="between body-sm">
                        <span class="text-muted">
                          <?php if ($order['total_amount'] !== null): ?>
                            Total: <strong class="price-text">Rp<?= e(number_format((float) $order['total_amount'], 0, ',', '.')) ?></strong>
                            <?php if ($order['dp_amount'] !== null): ?>
                              (DP Rp<?= e(number_format((float) $order['dp_amount'], 0, ',', '.')) ?>)
                            <?php endif; ?>
                          <?php else: ?>
                            Menunggu kesepakatan harga pada Agreement
                          <?php endif; ?>
                        </span>
                        <div class="cluster-sm">
                          <?php foreach ($actions as $act): ?>
                            <a href="<?= e($act['href']) ?>" class="<?= e($act['class']) ?>"><?= e($act['label']) ?></a>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <aside class="stack-md">
            <div class="card stack-sm">
              <h2 class="h5">Agreement Menunggu Respons</h2>
              <?php if ($pendingAgreement): ?>
                <p class="body-sm text-muted">
                  Order <strong>#<?= e($pendingAgreement['order_code']) ?></strong> (<?= e($pendingAgreement['service_title']) ?>) menunggu persetujuan Agreement Anda.
                </p>
                <a href="agreement-review.php?order_id=<?= (int) $pendingAgreement['id'] ?>" class="btn btn-primary btn-sm btn-block">Buka Agreement Review</a>
              <?php else: ?>
                <p class="body-sm text-muted">Tidak ada Agreement yang menunggu respons Anda saat ini.</p>
              <?php endif; ?>
            </div>

            <div class="card stack-sm">
              <h2 class="h5">Pembayaran Perlu Dilakukan</h2>
              <?php if ($pendingPayment): ?>
                <?php
                $payOrderId = (int) $pendingPayment['id'];
                $payStatus = (string) $pendingPayment['status'];
                $isDpStage = in_array($payStatus, ['awaiting_dp_payment', 'dp_verification'], true);
                ?>
                <p class="body-sm text-muted">
                  Order <strong>#<?= e($pendingPayment['order_code']) ?></strong> berstatus <strong><?= e(format_order_status_label($payStatus)) ?></strong>.
                </p>
                <?php if ($isDpStage): ?>
                  <a href="dp-payment.php?order_id=<?= $payOrderId ?>" class="btn btn-outline btn-sm btn-block">Bayar DP</a>
                  <a href="dp-verification-status.php?order_id=<?= $payOrderId ?>" class="btn btn-ghost btn-sm btn-block">Cek Status Verifikasi DP</a>
                <?php else: ?>
                  <a href="final-payment.php?order_id=<?= $payOrderId ?>" class="btn btn-outline btn-sm btn-block">Lanjut Pelunasan</a>
                <?php endif; ?>
              <?php else: ?>
                <p class="body-sm text-muted">Tidak ada tagihan DP atau pelunasan yang tertunda.</p>
              <?php endif; ?>
            </div>

            <div class="card stack-sm">
              <h2 class="h5">Notifikasi Terbaru</h2>
              <?php if (empty($notifications)): ?>
                <p class="caption text-muted">Belum ada notifikasi untuk akun Anda.</p>
              <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                  <div class="notif-item<?= empty($notif['read_at']) ? ' notif-item--unread' : '' ?>">
                    <strong class="caption"><?= e($notif['title']) ?></strong>
                    <p class="caption"><?= e($notif['body']) ?></p>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </aside>
        </div>
<?php
require_once BASE_PATH . '/app/includes/client-layout-end.php';
