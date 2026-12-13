<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/withdrawal.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('freelancer');

$freelancerId = (int) $_SESSION['user']['id'];

sync_completed_orders_to_withdrawals($freelancerId);

$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
if (!in_array($statusFilter, ['all', 'pending', 'processing', 'paid', 'failed'], true)) {
    $statusFilter = 'all';
}

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($currentPage !== false && $currentPage !== null && $currentPage > 0) ? $currentPage : 1;

$summary = get_freelancer_earnings_summary($freelancerId);
$bankAccount = find_freelancer_bank_account($freelancerId);
$missingBankOrders = find_completed_orders_missing_bank_details($freelancerId);
$heldOrders = find_freelancer_held_orders($freelancerId);
$allWithdrawals = find_withdrawals_by_freelancer($freelancerId, $statusFilter);

$perPage = 10;
$totalItems = count($allWithdrawals);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$withdrawalsPage = array_slice($allWithdrawals, $offset, $perPage);

$hasCompleteBank = $bankAccount !== null
    && trim((string) ($bankAccount['bank_name'] ?? '')) !== ''
    && trim((string) ($bankAccount['bank_account_holder'] ?? '')) !== ''
    && trim((string) ($bankAccount['bank_account_number'] ?? '')) !== '';

$buildFilterUrl = static function (array $overrides = []) use ($statusFilter, $currentPage): string {
    $params = [
        'status' => $statusFilter,
        'page' => $currentPage,
    ];

    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }

    if (($params['status'] ?? 'all') === 'all') {
        unset($params['status']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }

    $query = http_build_query($params);

    return app_url('freelance/earnings-payout-history.php' . ($query !== '' ? '?' . $query : ''));
};

$pageTitle = 'Penghasilan & Riwayat Payout — FreelanceHub';
$activeFreelancerMenu = 'earnings';
$topbarBreadcrumb = 'Freelancer Workspace › Penghasilan & Payout';
$topbarTitle = 'Penghasilan & Riwayat Payout';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Penghasilan &amp; Riwayat Payout</h1>
            <p class="body-sm text-muted">Pantau penghasilan yang sudah dibayarkan, antrean payout Admin, serta dana terverifikasi pada pesanan yang masih berjalan.</p>
          </div>
          <a href="<?= e(app_url('freelance/incoming-orders.php')) ?>" class="btn btn-outline btn-sm">Lihat Pesanan Masuk</a>
        </div>

        <?php if ($missingBankOrders !== []): ?>
          <div class="alert alert-danger mb-4">
            <div class="alert-content">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <div class="stack-xs">
                <strong class="body-sm">Data Rekening Payout Belum Lengkap</strong>
                <p class="body-sm">
                  Ada <strong><?= count($missingBankOrders) ?></strong> pesanan berstatus Selesai (Completed) yang belum dapat masuk antrean payout karena nama bank, nama pemilik, atau nomor rekening pada profil Freelancer Anda masih kosong.
                </p>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <div class="grid grid-4 mb-6">
          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Total Payout Diterima</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
            </div>
            <strong class="h3 price-text"><?= e(format_rupiah($summary['total_paid'])) ?></strong>
            <span class="caption text-muted">Status Paid oleh Admin</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Antrean Payout</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              </span>
            </div>
            <strong class="h3 price-text"><?= e(format_rupiah($summary['pending_payout'])) ?></strong>
            <span class="caption text-muted">Menunggu / sedang diproses Admin</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Dana Tertahan</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              </span>
            </div>
            <strong class="h3 price-text"><?= e(format_rupiah($summary['held_escrow'])) ?></strong>
            <span class="caption text-muted">Dana terverifikasi di order aktif</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Pesanan Selesai</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['completed_orders_count'] ?></strong>
            <span class="caption text-muted">Total order berstatus Completed</span>
          </div>
        </div>

        <div class="card stack-md mb-6">
          <div class="between">
            <div>
              <h2 class="h4">Rekening Payout Utama</h2>
              <p class="caption text-muted">Rekening diambil sebagai snapshot saat payout dibuat dari pesanan yang selesai.</p>
            </div>
            <span class="badge <?= $hasCompleteBank ? 'badge-success' : 'badge-warning' ?>">
              <?= $hasCompleteBank ? 'Rekening Tersedia' : 'Belum Lengkap' ?>
            </span>
          </div>

          <?php if ($hasCompleteBank): ?>
            <div class="kv-list">
              <div class="kv-row">
                <span class="kv-label">Nama Bank</span>
                <span class="kv-value"><?= e((string) $bankAccount['bank_name']) ?></span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Atas Nama</span>
                <span class="kv-value"><?= e((string) $bankAccount['bank_account_holder']) ?></span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Nomor Rekening</span>
                <span class="kv-value"><code><?= e(mask_bank_account_number((string) $bankAccount['bank_account_number'])) ?></code></span>
              </div>
            </div>
          <?php else: ?>
            <p class="body-sm text-muted">
              Data rekening payout pada profil Freelancer Anda belum lengkap. Lengkapi rekening bank pada menu Profil Freelancer agar payout dari pesanan yang selesai otomatis masuk antrean Admin.
            </p>
          <?php endif; ?>
        </div>

        <div class="card card-compact mb-4">
          <div class="between">
            <strong class="body-sm">Filter Riwayat Payout</strong>
            <div class="chip-group" aria-label="Filter status payout">
              <?php
                $chips = [
                    'all' => 'Semua',
                    'pending' => 'Pending',
                    'processing' => 'Processing',
                    'paid' => 'Paid',
                    'failed' => 'Failed',
                ];
                foreach ($chips as $key => $label):
              ?>
                <a
                  href="<?= e($buildFilterUrl(['status' => $key, 'page' => 1])) ?>"
                  class="chip<?= $statusFilter === $key ? ' is-active' : '' ?>"
                >
                  <?= e($label) ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="table-wrap mb-6">
          <table class="data-table">
            <thead>
              <tr>
                <th>Order &amp; Layanan</th>
                <th>Client</th>
                <th>Nominal Payout</th>
                <th>Rekening Tujuan</th>
                <th>Batch &amp; Referensi</th>
                <th>Status &amp; Waktu</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($withdrawalsPage === []): ?>
                <tr>
                  <td colspan="6" class="body-sm text-muted" style="text-align:center; padding:28px;">
                    Belum ada catatan payout pada filter ini. Payout otomatis dibuat saat pesanan selesai (Completed).
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($withdrawalsPage as $w): ?>
                  <?php $wStatus = (string) $w['status']; ?>
                  <tr>
                    <td data-label="Order & Layanan">
                      <a href="<?= e(app_url('freelance/order-detail.php?order_id=' . (int) $w['order_id'])) ?>" class="text-primary">
                        <strong>#<?= e((string) $w['order_code']) ?></strong>
                      </a>
                      <div class="caption text-muted"><?= e((string) $w['service_title']) ?></div>
                    </td>
                    <td data-label="Client">
                      <span class="body-sm"><?= e((string) $w['client_name']) ?></span>
                    </td>
                    <td data-label="Nominal">
                      <strong class="price-text"><?= e(format_rupiah($w['amount'])) ?></strong>
                    </td>
                    <td data-label="Rekening">
                      <div class="body-sm"><?= e((string) $w['bank_name']) ?></div>
                      <div class="caption text-muted">
                        <?= e((string) $w['bank_account_holder']) ?> &bull;
                        <code><?= e(mask_bank_account_number((string) $w['bank_account_number'])) ?></code>
                      </div>
                    </td>
                    <td data-label="Batch & Ref">
                      <?php if (!empty($w['batch_code'])): ?>
                        <span class="badge"><?= e((string) $w['batch_code']) ?></span>
                      <?php else: ?>
                        <span class="caption text-muted">-</span>
                      <?php endif; ?>
                      <?php if (!empty($w['transfer_reference'])): ?>
                        <div class="caption text-muted">Ref: <?= e((string) $w['transfer_reference']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td data-label="Status">
                      <span class="<?= e(get_withdrawal_status_badge_class($wStatus)) ?>">
                        <?= e(format_withdrawal_status_label($wStatus)) ?>
                      </span>
                      <div class="caption text-muted">
                        <?php if (!empty($w['processed_at'])): ?>
                          Diproses: <?= e(date('d M Y, H:i', strtotime((string) $w['processed_at']))) ?>
                        <?php else: ?>
                          Masuk antrean: <?= e(date('d M Y, H:i', strtotime((string) $w['created_at']))) ?>
                        <?php endif; ?>
                      </div>
                      <?php if ($wStatus === 'failed' && !empty($w['failure_reason'])): ?>
                        <div class="caption text-danger">Alasan: <?= e((string) $w['failure_reason']) ?></div>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination mb-6" aria-label="Navigasi halaman payout">
            <a href="<?= e($buildFilterUrl(['page' => max(1, $currentPage - 1)])) ?>" class="page-link<?= $currentPage <= 1 ? ' is-disabled' : '' ?>">&laquo; Sebelumnya</a>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a href="<?= e($buildFilterUrl(['page' => $p])) ?>" class="page-link<?= $p === $currentPage ? ' is-active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a href="<?= e($buildFilterUrl(['page' => min($totalPages, $currentPage + 1)])) ?>" class="page-link<?= $currentPage >= $totalPages ? ' is-disabled' : '' ?>">Berikutnya &raquo;</a>
          </nav>
        <?php endif; ?>

        <?php if ($heldOrders !== []): ?>
          <div class="card stack-md">
            <div class="between">
              <div>
                <h2 class="h4">Dana Tertahan pada Pesanan Aktif</h2>
                <p class="caption text-muted">Pembayaran terverifikasi Client yang sedang ditahan platform hingga pesanan disetujui (Completed).</p>
              </div>
              <span class="badge badge-primary"><?= count($heldOrders) ?> Pesanan</span>
            </div>
            <div class="stack-xs">
              <?php foreach ($heldOrders as $ho): ?>
                <div class="file-row">
                  <div>
                    <strong class="body-sm">#<?= e((string) $ho['order_code']) ?> — <?= e((string) $ho['service_title']) ?></strong>
                    <p class="caption text-muted">
                      Client: <?= e((string) $ho['client_name']) ?> &bull;
                      Status: <?= e(format_order_status_label((string) $ho['order_status'])) ?>
                    </p>
                  </div>
                  <div class="cluster-sm">
                    <strong class="price-text"><?= e(format_rupiah($ho['held_amount'])) ?></strong>
                    <a href="<?= e(app_url('freelance/order-detail.php?order_id=' . (int) $ho['order_id'])) ?>" class="btn btn-outline btn-sm">Detail Order</a>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/freelancer-layout-end.php'; ?>
