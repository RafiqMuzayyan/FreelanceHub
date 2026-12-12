<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('client');

$clientId = (int) $_SESSION['user']['id'];
$allOrders = find_orders_by_client_id($clientId);

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$sortOrder = (string) ($_GET['sort'] ?? 'newest');
if (!in_array($sortOrder, ['newest', 'oldest'], true)) {
    $sortOrder = 'newest';
}

$validStatuses = [
    'negotiation',
    'waiting_agreement',
    'awaiting_dp_payment',
    'dp_verification',
    'in_progress',
    'overdue',
    'preview_submitted',
    'awaiting_final_payment',
    'final_verification',
    'awaiting_client_approval',
    'revision_requested',
    'disputed',
    'cancellation_review',
    'completed',
    'cancelled',
];

if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = '';
}

$orders = array_values(array_filter($allOrders, static function (array $order) use ($searchQuery, $statusFilter): bool {
    if ($statusFilter !== '' && (string) $order['status'] !== $statusFilter) {
        return false;
    }

    if ($searchQuery !== '') {
        $needle = ltrim($searchQuery, '#');
        $haystack = implode(' ', [
            (string) ($order['order_code'] ?? ''),
            (string) ($order['service_title'] ?? ''),
            (string) ($order['freelancer_name'] ?? ''),
        ]);

        if (stripos($haystack, $needle) === false) {
            return false;
        }
    }

    return true;
}));

usort($orders, static function (array $a, array $b) use ($sortOrder): int {
    $timeA = strtotime((string) ($a['created_at'] ?? '')) ?: 0;
    $timeB = strtotime((string) ($b['created_at'] ?? '')) ?: 0;

    if ($timeA === $timeB) {
        return $sortOrder === 'oldest'
            ? ((int) $a['id'] <=> (int) $b['id'])
            : ((int) $b['id'] <=> (int) $a['id']);
    }

    return $sortOrder === 'oldest' ? ($timeA <=> $timeB) : ($timeB <=> $timeA);
});

$hasActiveFilter = ($searchQuery !== '' || $statusFilter !== '' || $sortOrder !== 'newest');

$pageTitle = 'Pesanan Saya — FreelanceHub';
$activeClientMenu = 'orders';
$topbarBreadcrumb = 'Client Workspace › Pesanan Saya';
$topbarTitle = 'Pesanan Saya';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Pesanan Saya</h1>
            <p class="body-sm text-muted">Daftar seluruh pesanan Client. Klik pesanan untuk melihat progres, chat, Agreement, atau pembayaran.</p>
          </div>
          <?php if ($hasActiveFilter): ?>
            <a href="my-orders.php" class="btn btn-ghost btn-sm">Reset Filter</a>
          <?php endif; ?>
        </div>

        <div class="card card-compact mb-4">
          <form class="form-grid filter-bar-4" method="GET" action="">
            <div class="form-field">
              <label for="ord-search" class="form-label">Cari Judul / ID / Freelancer</label>
              <input
                id="ord-search"
                name="q"
                type="text"
                class="input"
                placeholder="Contoh: #FH-20261212-0001 atau Nadia"
                value="<?= e($searchQuery) ?>"
              >
            </div>
            <div class="form-field">
              <label for="ord-status" class="form-label">Filter Status</label>
              <select id="ord-status" name="status" class="select">
                <option value="">Semua Status</option>
                <?php foreach ($validStatuses as $st): ?>
                  <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                    <?= e(format_order_status_label($st)) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-field">
              <label for="ord-sort" class="form-label">Urutkan</label>
              <select id="ord-sort" name="sort" class="select">
                <option value="newest" <?= $sortOrder === 'newest' ? 'selected' : '' ?>>Tanggal Terbaru</option>
                <option value="oldest" <?= $sortOrder === 'oldest' ? 'selected' : '' ?>>Tanggal Terlama</option>
              </select>
            </div>
            <button type="submit" class="btn btn-outline">Terapkan</button>
          </form>
        </div>

        <?php if ($allOrders === []): ?>
          <div class="empty-state">
            <span class="empty-state__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span>
            <h2 class="h4">Belum Ada Pesanan</h2>
            <p class="body-sm text-muted">Mulai dengan menjelajahi layanan atau mengirim Order Request kepada freelancer pilihan Anda.</p>
            <a href="../pages/service-detail.php?service_id=1" class="btn btn-primary btn-sm">Lihat Jasa</a>
          </div>
        <?php elseif ($orders === []): ?>
          <div class="empty-state">
            <span class="empty-state__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
            <h2 class="h4">Tidak Ada Pesanan yang Cocok</h2>
            <p class="body-sm text-muted">Coba ubah kata kunci pencarian atau pilih status lain.</p>
            <a href="my-orders.php" class="btn btn-outline btn-sm">Reset Filter</a>
          </div>
        <?php else: ?>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>No. Order</th>
                  <th>Jasa &amp; Freelancer</th>
                  <th>Total Harga</th>
                  <th>Status</th>
                  <th>Tanggal</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($orders as $order): ?>
                  <tr>
                    <td data-label="No. Order"><strong>#<?= e($order['order_code']) ?></strong></td>
                    <td data-label="Jasa">
                      <?= e($order['service_title']) ?>
                      <div class="caption"><?= e($order['freelancer_name']) ?></div>
                    </td>
                    <td data-label="Total">
                      <?php if ($order['agreement_total'] !== null): ?>
                        <span class="price-text">Rp<?= number_format((float) $order['agreement_total'], 0, ',', '.') ?></span>
                      <?php else: ?>
                        <span class="caption text-muted">Menunggu Agreement</span>
                      <?php endif; ?>
                    </td>
                    <td data-label="Status">
                      <span class="<?= e(get_order_status_badge_class($order['status'])) ?>">
                        <?= e(format_order_status_label($order['status'])) ?>
                      </span>
                    </td>
                    <td data-label="Tanggal"><?= e(date('d M Y', strtotime($order['created_at']))) ?></td>
                    <td data-label="Aksi">
                      <div class="cluster-sm">
                        <?php foreach (get_client_order_actions($order) as $action): ?>
                          <a href="<?= e($action['href']) ?>" class="<?= e($action['class']) ?>">
                            <?= e($action['label']) ?>
                          </a>
                        <?php endforeach; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>