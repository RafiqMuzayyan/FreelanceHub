<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';

if (!is_logged_in()) {
    http_response_code(401);
    exit('Silakan login terlebih dahulu.');
}

$freelancerId = (int) $_SESSION['user']['id'];
$orders = find_orders_by_freelancer_id($freelancerId);

$pageTitle = 'Pesanan Masuk — FreelanceHub';
$activeFreelancerMenu = 'orders';
$topbarBreadcrumb = 'Freelancer Workspace › Pesanan Masuk';
$topbarTitle = 'Pesanan Masuk';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Pesanan Masuk</h1>
            <p class="body-sm text-muted">Pantau permintaan pesanan dari Client, lanjutkan negosiasi chat, dan kirim Agreement Form.</p>
          </div>
        </div>

        <div class="chip-group mb-4" aria-label="Filter status pesanan masuk">
          <button type="button" class="chip is-active">Semua (<?= count($orders) ?>)</button>
        </div>

        <?php if ($orders === []): ?>
          <div class="empty-state">
            <span class="empty-state__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span>
            <h2 class="h4">Belum Ada Pesanan Masuk</h2>
            <p class="body-sm text-muted">Pesanan baru dari Client untuk layanan Anda akan muncul di sini.</p>
          </div>
        <?php else: ?>
          <div class="stack-md">
            <?php foreach ($orders as $order): ?>
              <?php
                $shortRequirements = mb_strimwidth(
                    preg_replace('/\s+/', ' ', (string) $order['requirements']),
                    0,
                    180,
                    '...'
                );
              ?>
              <article class="order-card">
                <div class="between">
                  <div>
                    <span class="caption">
                      #<?= e($order['order_code']) ?> &bull;
                      <?= e(date('d M Y', strtotime($order['created_at']))) ?> &bull;
                      Client: <?= e($order['client_name']) ?>
                    </span>
                    <h2 class="h4"><?= e($order['service_title']) ?></h2>
                  </div>
                  <span class="<?= e(get_order_status_badge_class($order['status'])) ?>">
                    <span class="badge-dot"></span><?= e(format_order_status_label($order['status'])) ?>
                  </span>
                </div>
                <p class="body-sm text-muted">
                  <strong>Kebutuhan Client:</strong> <?= e($shortRequirements) ?>
                </p>
                <div class="cluster">
                  <?php foreach (get_freelancer_order_actions($order) as $action): ?>
                    <a href="<?= e($action['href']) ?>" class="<?= e($action['class']) ?>">
                      <?= e($action['label']) ?>
                    </a>
                  <?php endforeach; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/freelancer-layout-end.php'; ?>