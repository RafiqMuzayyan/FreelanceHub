<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('freelancer');

$freelancerId = (int) $_SESSION['user']['id'];
$allOrders = find_orders_by_freelancer_id($freelancerId);

$filterGroups = [
    'all' => [
        'label' => 'Semua',
        'statuses' => null,
    ],
    'negotiation' => [
        'label' => 'Negosiasi & DP',
        'statuses' => ['negotiation', 'waiting_agreement', 'awaiting_dp_payment', 'dp_verification'],
    ],
    'active' => [
        'label' => 'Dikerjakan & Revisi',
        'statuses' => ['in_progress', 'overdue', 'revision_requested'],
    ],
    'delivery' => [
        'label' => 'Preview & Final',
        'statuses' => ['preview_submitted', 'awaiting_final_payment', 'final_verification', 'awaiting_client_approval'],
    ],
    'completed' => [
        'label' => 'Selesai',
        'statuses' => ['completed'],
    ],
    'issue' => [
        'label' => 'Dispute / Batal',
        'statuses' => ['disputed', 'cancellation_review', 'cancelled'],
    ],
];

$activeGroup = (string) ($_GET['group'] ?? 'all');
if (!isset($filterGroups[$activeGroup])) {
    $activeGroup = 'all';
}

$groupCounts = [];
foreach ($filterGroups as $key => $cfg) {
    if ($cfg['statuses'] === null) {
        $groupCounts[$key] = count($allOrders);
    } else {
        $groupCounts[$key] = count(array_filter(
            $allOrders,
            static fn (array $o): bool => in_array((string) $o['status'], $cfg['statuses'], true)
        ));
    }
}

$allowedStatuses = $filterGroups[$activeGroup]['statuses'];
$orders = $allowedStatuses === null
    ? $allOrders
    : array_values(array_filter(
        $allOrders,
        static fn (array $o): bool => in_array((string) $o['status'], $allowedStatuses, true)
    ));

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
          <?php foreach ($filterGroups as $key => $cfg): ?>
            <a
              href="incoming-orders.php<?= $key === 'all' ? '' : '?group=' . e($key) ?>"
              class="chip<?= $activeGroup === $key ? ' is-active' : '' ?>"
            >
              <?= e($cfg['label']) ?> (<?= (int) $groupCounts[$key] ?>)
            </a>
          <?php endforeach; ?>
        </div>

        <?php if ($allOrders === []): ?>
          <div class="empty-state">
            <span class="empty-state__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span>
            <h2 class="h4">Belum Ada Pesanan Masuk</h2>
            <p class="body-sm text-muted">Pesanan baru dari Client untuk layanan Anda akan muncul di sini.</p>
          </div>
        <?php elseif ($orders === []): ?>
          <div class="empty-state">
            <span class="empty-state__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
            <h2 class="h4">Tidak Ada Pesanan di Kategori Ini</h2>
            <p class="body-sm text-muted">Belum ada pesanan dengan status <strong><?= e($filterGroups[$activeGroup]['label']) ?></strong>.</p>
            <a href="incoming-orders.php" class="btn btn-outline btn-sm">Lihat Semua Pesanan</a>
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