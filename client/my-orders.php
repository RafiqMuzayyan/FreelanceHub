<?php 
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';

if (!is_logged_in()) {
    http_response_code(401);
    exit('Silakan login terlebih dahulu.');
}

$clientId = (int) $_SESSION['user']['id'];
$orders = find_orders_by_client_id($clientId);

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
          <!-- <a href="order-request.html" class="btn btn-primary">Buat Order Request Contoh</a> -->
        </div>

        <div class="card card-compact mb-4">
          <form class="form-grid filter-bar-4" data-mockup-form>
            <div class="form-field">
              <label for="ord-search" class="form-label">Cari Judul / ID / Freelancer</label>
              <input id="ord-search" type="text" class="input" placeholder="Contoh: #FH-2041 atau Nadia">
            </div>
            <div class="form-field">
              <label for="ord-status" class="form-label">Filter Status</label>
              <select id="ord-status" class="select">
                <option>Semua Status</option>
                <option>Pending Response</option>
                <option>Negotiation</option>
                <option>Pending Agreement</option>
                <option>Pending DP Payment</option>
                <option>In Progress</option>
                <option>Overdue</option>
                <option>Preview Submitted</option>
                <option>Pending Final Payment</option>
                <option>Awaiting Client Approval</option>
                <option>Completed</option>
                <option>Disputed</option>
                <option>Cancelled</option>
                <option>Expired</option>
              </select>
            </div>
            <div class="form-field">
              <label for="ord-sort" class="form-label">Urutkan</label>
              <select id="ord-sort" class="select">
                <option>Tanggal Terbaru</option>
                <option>Tanggal Terlama</option>
              </select>
            </div>
            <button type="button" class="btn btn-outline" data-preview-toast="Filter & sort pada My Orders bersifat visual statis.">Terapkan</button>
          </form>
        </div>

        <?php if ($orders === []): ?>
          <div class="empty-state">
            <span class="empty-state__icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span>
            <h2 class="h4">Belum Ada Pesanan</h2>
            <p class="body-sm text-muted">Mulai dengan menjelajahi layanan atau mengirim Order Request kepada freelancer pilihan Anda.</p>
            <a href="../pages/service-detail.php?service_id=1" class="btn btn-primary btn-sm">Lihat Jasa</a>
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