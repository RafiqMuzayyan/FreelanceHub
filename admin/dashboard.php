<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/admin-finance.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('admin');

sync_completed_orders_to_withdrawals();

$metrics = get_admin_finance_dashboard_metrics();
$recentTransactions = find_admin_recent_transactions(10);
$pendingPayments = find_admin_pending_payment_items(5);
$activeDisputes = find_admin_active_dispute_items(5);

$pageTitle = 'Dashboard Keuangan — Admin FreelanceHub';
$activeAdminMenu = 'dashboard';
$topbarBreadcrumb = 'Admin Panel › Dashboard Keuangan';
$topbarTitle = 'Dashboard Keuangan & Transaksi';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/admin-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Dashboard Keuangan &amp; Transaksi Platform</h1>
            <p class="body-sm text-muted">Ringkasan arus dana simulasi manual, dana tertahan, antrean verifikasi, sengketa aktif, refund, dan payout Freelancer.</p>
          </div>
          <div class="cluster-sm">
            <a href="<?= e(app_url('admin/payments.php?status=pending_verification')) ?>" class="btn btn-primary btn-sm">Verifikasi Pembayaran</a>
            <a href="<?= e(app_url('admin/disputes.php')) ?>" class="btn btn-outline btn-sm">Sengketa &amp; Refund</a>
            <a href="<?= e(app_url('admin/withdrawals.php')) ?>" class="btn btn-outline btn-sm">Payout Freelancer</a>
          </div>
        </div>

        <div class="grid grid-4 mb-4">
          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Pembayaran Terverifikasi</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
            </div>
            <strong class="h3 price-text"><?= e(format_rupiah($metrics['verified_total'])) ?></strong>
            <span class="caption text-muted">
              DP <?= e(format_rupiah($metrics['dp_verified_total'])) ?> &bull; Final <?= e(format_rupiah($metrics['final_verified_total'])) ?>
            </span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Dana Ditahan (Escrow)</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              </span>
            </div>
            <strong class="h3 price-text"><?= e(format_rupiah($metrics['held_escrow_total'])) ?></strong>
            <span class="caption text-muted">Order aktif &amp; sengketa sebelum selesai</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Total Payout Dibayarkan</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
              </span>
            </div>
            <strong class="h3 price-text"><?= e(format_rupiah($metrics['payout_paid_total'])) ?></strong>
            <span class="caption text-muted">
              <?= $metrics['payout_paid_count'] ?> paid &bull; Antrean: <?= e(format_rupiah($metrics['payout_queue_total'])) ?>
            </span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Total Refund Diproses</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
              </span>
            </div>
            <strong class="h3 price-text"><?= e(format_rupiah($metrics['refund_processed_total'])) ?></strong>
            <span class="caption text-muted">
              Pending: <?= $metrics['refund_pending_count'] ?> (<?= e(format_rupiah($metrics['refund_pending_total'])) ?>)
            </span>
          </div>
        </div>

        <div class="grid grid-4 mb-6">
          <a href="<?= e(app_url('admin/payments.php?status=pending_verification')) ?>" class="kpi-card">
            <div class="kpi-card__top">
              <span>Antrean Verifikasi Bayar</span>
              <span class="badge <?= $metrics['pending_verifications'] > 0 ? 'badge-warning' : '' ?>">Aksi</span>
            </div>
            <strong class="h2"><?= $metrics['pending_verifications'] ?></strong>
            <span class="caption text-primary">Periksa bukti DP &amp; pelunasan &rarr;</span>
          </a>

          <a href="<?= e(app_url('admin/disputes.php?tab=disputes&status=active')) ?>" class="kpi-card">
            <div class="kpi-card__top">
              <span>Sengketa Aktif</span>
              <span class="badge <?= $metrics['active_disputes'] > 0 ? 'badge-danger' : '' ?>">Tinjau</span>
            </div>
            <strong class="h2"><?= $metrics['active_disputes'] ?></strong>
            <span class="caption text-primary">Buka panel sengketa &rarr;</span>
          </a>

          <a href="<?= e(app_url('admin/disputes.php?tab=cancellations&status=pending')) ?>" class="kpi-card">
            <div class="kpi-card__top">
              <span>Peninjauan Pembatalan</span>
              <span class="badge <?= $metrics['pending_cancellations'] > 0 ? 'badge-warning' : '' ?>">Review</span>
            </div>
            <strong class="h2"><?= $metrics['pending_cancellations'] ?></strong>
            <span class="caption text-primary">Putuskan pembatalan &amp; refund &rarr;</span>
          </a>

          <a href="<?= e(app_url('admin/withdrawals.php?status=pending')) ?>" class="kpi-card">
            <div class="kpi-card__top">
              <span>Antrean Payout</span>
              <span class="badge <?= $metrics['payout_queue_count'] > 0 ? 'badge-primary' : '' ?>">Batch</span>
            </div>
            <strong class="h2"><?= $metrics['payout_queue_count'] ?></strong>
            <span class="caption text-primary">Proses payout Freelancer &rarr;</span>
          </a>
        </div>

        <div class="grid grid-2 mb-6">
          <div class="card stack-md">
            <div class="between">
              <h2 class="h4">Antrean Verifikasi Pembayaran Terbaru</h2>
              <a href="<?= e(app_url('admin/payments.php?status=pending_verification')) ?>" class="btn btn-outline btn-sm">Semua Antrean</a>
            </div>

            <?php if ($pendingPayments === []): ?>
              <p class="body-sm text-muted">Tidak ada bukti pembayaran yang menunggu verifikasi saat ini.</p>
            <?php else: ?>
              <div class="stack-xs">
                <?php foreach ($pendingPayments as $item): ?>
                  <div class="file-row">
                    <div>
                      <strong class="body-sm">#<?= e((string) $item['order_code']) ?> — <?= e(strtoupper((string) $item['payment_type'])) ?> (<?= e(format_rupiah($item['amount'])) ?>)</strong>
                      <p class="caption text-muted">
                        Client: <?= e((string) $item['client_name']) ?>
                        <?php if (!empty($item['verification_due_at'])): ?>
                          &bull; Target: <?= e(date('d M Y, H:i', strtotime((string) $item['verification_due_at']))) ?>
                        <?php endif; ?>
                      </p>
                    </div>
                    <a href="<?= e(app_url('admin/payments.php?payment_id=' . (int) $item['payment_id'])) ?>" class="btn btn-primary btn-sm">Periksa</a>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="card stack-md">
            <div class="between">
              <h2 class="h4">Sengketa Aktif &amp; Ringkasan Order</h2>
              <a href="<?= e(app_url('admin/disputes.php?tab=disputes&status=active')) ?>" class="btn btn-outline btn-sm">Semua Sengketa</a>
            </div>

            <div class="chip-group">
              <span class="badge">Total Order: <?= $metrics['total_orders'] ?></span>
              <span class="badge badge-primary">Aktif: <?= $metrics['active_orders'] ?></span>
              <span class="badge badge-success">Completed: <?= $metrics['completed_orders'] ?></span>
              <span class="badge badge-danger">Cancelled: <?= $metrics['cancelled_orders'] ?></span>
            </div>

            <?php if ($activeDisputes === []): ?>
              <p class="body-sm text-muted">Tidak ada sengketa aktif saat ini.</p>
            <?php else: ?>
              <div class="stack-xs">
                <?php foreach ($activeDisputes as $disp): ?>
                  <div class="file-row">
                    <div>
                      <strong class="body-sm">#<?= e((string) $disp['order_code']) ?> — <?= e((string) $disp['reason']) ?></strong>
                      <p class="caption text-muted">
                        <?= e((string) $disp['client_name']) ?> vs <?= e((string) $disp['freelancer_name']) ?>
                        &bull; <span class="<?= e(get_dispute_status_badge_class((string) $disp['status'])) ?>"><?= e(format_dispute_status_label((string) $disp['status'])) ?></span>
                      </p>
                    </div>
                    <a href="<?= e(app_url('admin/disputes.php?tab=disputes&order_id=' . (int) $disp['order_id'])) ?>" class="btn btn-outline btn-sm">Periksa</a>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="card stack-md">
          <div class="between">
            <div>
              <h2 class="h4">Laporan Transaksi Platform Terbaru</h2>
              <p class="caption text-muted">10 catatan pembayaran DP dan pelunasan terbaru pada platform (simulasi manual, tanpa potongan komisi).</p>
            </div>
            <a href="<?= e(app_url('admin/payments.php')) ?>" class="btn btn-outline btn-sm">Lihat Semua Transaksi</a>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Order &amp; Layanan</th>
                  <th>Client / Freelancer</th>
                  <th>Jenis</th>
                  <th>Nominal</th>
                  <th>Status Bayar</th>
                  <th>Status Refund</th>
                  <th>Diperbarui</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($recentTransactions === []): ?>
                  <tr>
                    <td colspan="8" class="body-sm text-muted" style="text-align:center; padding:24px;">
                      Belum ada transaksi pembayaran tercatat pada platform.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($recentTransactions as $tx): ?>
                    <?php
                      $txStatus = (string) $tx['status'];
                      $txRefundStatus = (string) ($tx['refund_status'] ?? 'none');
                    ?>
                    <tr>
                      <td data-label="Order">
                        <strong>#<?= e((string) $tx['order_code']) ?></strong>
                        <div class="caption text-muted"><?= e((string) $tx['service_title']) ?></div>
                      </td>
                      <td data-label="Pihak">
                        <div class="body-sm">Client: <?= e((string) $tx['client_name']) ?></div>
                        <div class="caption text-muted">Freelancer: <?= e((string) $tx['freelancer_name']) ?></div>
                      </td>
                      <td data-label="Jenis">
                        <span class="badge"><?= strtoupper((string) $tx['payment_type']) ?></span>
                      </td>
                      <td data-label="Nominal">
                        <strong class="price-text"><?= e(format_rupiah($tx['amount'])) ?></strong>
                      </td>
                      <td data-label="Status Bayar">
                        <span class="<?= e(get_payment_status_badge_class($txStatus)) ?>">
                          <?= e(format_payment_status_label($txStatus)) ?>
                        </span>
                      </td>
                      <td data-label="Refund">
                        <?php if ($txRefundStatus !== 'none'): ?>
                          <span class="<?= e(get_refund_status_badge_class($txRefundStatus)) ?>">
                            <?= e(format_refund_status_label($txRefundStatus)) ?>
                          </span>
                          <div class="caption text-muted"><?= e(format_rupiah($tx['refund_amount'])) ?></div>
                        <?php else: ?>
                          <span class="caption text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td data-label="Diperbarui">
                        <span class="caption text-muted"><?= e(date('d M Y, H:i', strtotime((string) $tx['updated_at']))) ?></span>
                      </td>
                      <td data-label="Aksi">
                        <a href="<?= e(app_url('admin/payments.php?payment_id=' . (int) $tx['id'])) ?>" class="btn btn-outline btn-sm">Detail</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
<?php require_once BASE_PATH . '/app/includes/admin-layout-end.php'; ?>
