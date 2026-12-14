<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('freelancer');
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/dashboard.php';

$currentUser = $_SESSION['user'];
$freelancerId = (int) $currentUser['id'];
$flashSuccess = get_flash('success');

$dashboard = get_freelancer_dashboard_data($freelancerId);
$kpis = $dashboard['kpis'];
$actionOrders = $dashboard['action_orders'];
$notifications = $dashboard['notifications'];

$pageTitle = 'Freelancer Dashboard — ' . APP_NAME;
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
            <p class="body-sm text-muted">Ringkasan jasa aktif, pesanan masuk, progres pengerjaan, dan status payout Anda.</p>
          </div>
          <a href="create-edit-service.php" class="btn btn-primary">Buat Jasa Baru</a>
        </div>

        <div class="grid grid-4 mb-6">
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Jasa Aktif</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg></span></div>
            <div class="kpi-number"><?= (int) $kpis['active_services'] ?></div>
            <span class="caption"><?= (int) $kpis['inactive_services'] ?> nonaktif di katalog</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Pesanan Masuk</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span></div>
            <div class="kpi-number"><?= (int) $kpis['incoming_orders'] ?></div>
            <span class="caption"><?= (int) $kpis['needs_response'] ?> perlu respons segera</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Dalam Pengerjaan</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg></span></div>
            <div class="kpi-number text-primary"><?= (int) $kpis['in_progress'] ?></div>
            <span class="caption">DP telah diverifikasi</span>
          </div>
          <div class="kpi-card">
            <div class="kpi-card__top"><span>Payout Pending</span><span class="kpi-card__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></span></div>
            <div class="kpi-number text-warning">Rp<?= e(number_format((float) $kpis['pending_payout_amount'], 0, ',', '.')) ?></div>
            <span class="caption">Menunggu pencairan Admin</span>
          </div>
        </div>

        <div class="split-main">
          <div class="card stack-md">
            <div class="card-header">
              <h2 class="h4">Aktivitas &amp; Pesanan Perlu Tindakan</h2>
              <a href="incoming-orders.php" class="btn btn-outline btn-sm">Semua Pesanan Masuk</a>
            </div>

            <?php if (empty($actionOrders)): ?>
              <div class="empty-state" style="padding:28px 16px;">
                <h3 class="h5">Belum Ada Pesanan Masuk</h3>
                <p class="body-sm text-muted">Pesanan baru dari Client akan tampil otomatis di sini.</p>
                <a href="my-services.php" class="btn btn-outline btn-sm">Kelola Jasa Saya</a>
              </div>
            <?php else: ?>
              <?php foreach ($actionOrders as $order): ?>
                <?php
                $ordId = (int) $order['id'];
                $ordStatus = (string) $order['status'];
                $badgeClass = get_order_status_badge_class($ordStatus);
                $statusLabel = format_order_status_label($ordStatus);
                ?>
                <div class="order-card" style="padding:16px;">
                  <div class="between">
                    <div>
                      <span class="caption">#<?= e($order['order_code']) ?> &bull; Client: <?= e($order['client_name']) ?></span>
                      <h3 class="h5"><?= e($order['service_title']) ?></h3>
                    </div>
                    <span class="<?= e($badgeClass) ?>"><span class="badge-dot"></span><?= e($statusLabel) ?></span>
                  </div>
                  <div class="between body-sm">
                    <span class="text-muted">
                      <?php if (!empty($order['work_deadline_at'])): ?>
                        Tenggat: <?= e(date('d M Y', strtotime($order['work_deadline_at']))) ?>
                      <?php elseif (!empty($order['estimated_duration_days'])): ?>
                        Estimasi Agreement: <?= (int) $order['estimated_duration_days'] ?> hari
                      <?php else: ?>
                        Diperbarui <?= e(date('d M Y, H:i', strtotime($order['updated_at']))) ?>
                      <?php endif; ?>
                    </span>
                    <div class="cluster-sm">
                      <?php if (in_array($ordStatus, ['negotiation', 'waiting_agreement'], true)): ?>
                        <a href="chat-negotiation.php?order_id=<?= $ordId ?>" class="btn btn-outline btn-sm">Balas Chat</a>
                        <a href="order-detail.php?order_id=<?= $ordId ?>" class="btn btn-primary btn-sm">Lihat Detail</a>
                      <?php elseif (in_array($ordStatus, ['in_progress', 'overdue'], true)): ?>
                        <a href="work-progress-update.php?order_id=<?= $ordId ?>" class="btn btn-outline btn-sm">Update Progres</a>
                        <a href="submit-preview.php?order_id=<?= $ordId ?>" class="btn btn-primary btn-sm">Kirim Preview</a>
                      <?php elseif ($ordStatus === 'revision_requested'): ?>
                        <a href="submit-final-work.php?order_id=<?= $ordId ?>" class="btn btn-primary btn-sm">Kirim Revisi</a>
                      <?php else: ?>
                        <a href="order-detail.php?order_id=<?= $ordId ?>" class="btn btn-outline btn-sm">Lihat Detail</a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <aside class="card stack-sm">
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
            <a href="earnings-payout-history.html" class="btn btn-outline btn-sm btn-block mt-2">Lihat Penghasilan &amp; Payout</a>
          </aside>
        </div>
<?php
require_once BASE_PATH . '/app/includes/freelancer-layout-end.php';
