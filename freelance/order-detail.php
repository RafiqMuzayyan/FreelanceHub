<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';

if (!is_logged_in()) {
    http_response_code(401);
    exit('Silakan login terlebih dahulu.');
}

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if ($orderId === false || $orderId === null || $orderId < 1) {
    http_response_code(404);
    exit;
}

$freelancerId = (int) $_SESSION['user']['id'];
$order = find_order_detail_for_freelancer($orderId, $freelancerId);

if ($order === null) {
    http_response_code(404);
    exit;
}

$pageTitle = 'Detail Order #' . $order['order_code'] . ' — FreelanceHub';
$activeFreelancerMenu = 'orders';
$topbarBreadcrumb = 'Freelancer Workspace › Detail Order';
$topbarTitle = 'Detail Order #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Detail Order — #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Informasi lengkap kebutuhan Client, status pesanan, Agreement, dan tenggat pengerjaan.</p>
          </div>
          <span class="<?= e(get_order_status_badge_class($order['status'])) ?>">
            <span class="badge-dot"></span><?= e(format_order_status_label($order['status'])) ?>
          </span>
        </div>

        <div class="split-main">
          <div class="stack-lg">
            <div class="card stack-md">
              <h2 class="h4">Ringkasan Kebutuhan Client</h2>
              <div class="kv-list">
                <div class="kv-row">
                  <span class="kv-label">ID Order</span>
                  <span class="kv-value">#<?= e($order['order_code']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Client</span>
                  <span class="kv-value"><?= e($order['client_name']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Layanan Dipilih</span>
                  <span class="kv-value"><?= e($order['service_title']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Harga Awal Layanan</span>
                  <span class="kv-value">
                    <?php if ($order['starting_price'] !== null): ?>
                      Rp<?= number_format((float) $order['starting_price'], 0, ',', '.') ?>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Tenggat Pengerjaan</span>
                  <span class="kv-value">
                    <?php if (!empty($order['work_deadline_at'])): ?>
                      <?= e(date('d M Y, H:i', strtotime($order['work_deadline_at']))) ?>
                    <?php else: ?>
                      Menunggu Agreement
                    <?php endif; ?>
                  </span>
                </div>
              </div>

              <div>
                <strong class="body-sm">Detail Kebutuhan Client:</strong>
                <p class="body-sm text-muted mt-1"><?= nl2br(e($order['requirements'])) ?></p>
              </div>
            </div>

            <div class="card stack-sm">
              <h2 class="h4">Riwayat Status</h2>
              <ul class="stack-xs body-sm text-muted">
                <li>&bull; <?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?>: Order Request diterima (<?= e(format_order_status_label($order['status'])) ?>)</li>
                <?php if (!empty($order['work_started_at'])): ?>
                  <li>&bull; <?= e(date('d M Y, H:i', strtotime($order['work_started_at']))) ?>: Pengerjaan dimulai</li>
                <?php endif; ?>
              </ul>
            </div>
          </div>

          <aside class="card stack-sm">
            <h2 class="h5">Tindakan Order</h2>
            <?php foreach (get_freelancer_order_actions($order) as $action): ?>
              <?php if ($action['label'] !== 'Buka Detail'): ?>
                <a href="<?= e($action['href']) ?>" class="<?= e(str_replace('btn-sm', 'btn-sm btn-block', $action['class'])) ?>">
                  <?= e($action['label']) ?>
                </a>
              <?php endif; ?>
            <?php endforeach; ?>
            <a href="incoming-orders.php" class="btn btn-outline btn-sm btn-block">Kembali ke Pesanan Masuk</a>
            <hr class="divider" style="margin:6px 0;">
            <p class="caption">Aturan pembatalan: Sebelum DP diverifikasi, pembatalan dapat dilakukan dengan alasan jelas. Setelah DP diverifikasi, pembatalan harus melalui Admin.</p>
          </aside>
        </div>
<?php require_once BASE_PATH . '/app/includes/freelancer-layout-end.php'; ?>