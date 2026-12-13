<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/withdrawal.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('admin');

$currentAdminId = (int) $_SESSION['user']['id'];
$errors = [];
$oldBatchCode = '';
$oldTransferRef = '';
$oldFailureReason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/admin/process-withdrawal.php';
}

sync_completed_orders_to_withdrawals();

$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
if (!in_array($statusFilter, ['all', 'pending', 'processing', 'paid', 'failed'], true)) {
    $statusFilter = 'all';
}

$batchFilter = trim((string) ($_GET['batch'] ?? ''));
$searchQuery = trim((string) ($_GET['q'] ?? ''));

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($currentPage !== false && $currentPage !== null && $currentPage > 0) ? $currentPage : 1;

$summary = get_admin_withdrawal_summary_counts();
$missingBankOrders = find_completed_orders_missing_bank_details();
$batchCodes = find_admin_batch_codes();
$allWithdrawals = find_admin_withdrawals($statusFilter, $batchFilter, $searchQuery);

$perPage = 10;
$totalItems = count($allWithdrawals);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$withdrawalsPage = array_slice($allWithdrawals, $offset, $perPage);

$flashSuccess = get_flash('success');
$flashWarning = get_flash('warning');
$flashError = get_flash('error');

$buildFilterUrl = static function (array $overrides = []) use ($statusFilter, $batchFilter, $searchQuery, $currentPage): string {
    $params = [
        'status' => $statusFilter,
        'batch' => $batchFilter,
        'q' => $searchQuery,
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
    if (($params['batch'] ?? '') === '') {
        unset($params['batch']);
    }
    if (($params['q'] ?? '') === '') {
        unset($params['q']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }

    $query = http_build_query($params);

    return app_url('admin/withdrawals.php' . ($query !== '' ? '?' . $query : ''));
};

$hasActiveFilter = ($statusFilter !== 'all' || $batchFilter !== '' || $searchQuery !== '');

$pageTitle = 'Payout Freelancer — Admin FreelanceHub';
$activeAdminMenu = 'withdrawals';
$topbarBreadcrumb = 'Admin Panel › Payout Freelancer';
$topbarTitle = 'Antrean & Batch Payout Freelancer';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/admin-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Payout Freelancer &amp; Batch Transfer</h1>
            <p class="body-sm text-muted">Kelola antrean payout dari pesanan yang sudah selesai (Completed) dan proses pembayaran secara satuan atau batch menggunakan <code>batch_code</code>.</p>
          </div>
          <?php if ($hasActiveFilter): ?>
            <a href="<?= e(app_url('admin/withdrawals.php')) ?>" class="btn btn-ghost btn-sm">Reset Filter</a>
          <?php endif; ?>
        </div>

        <?php if ($flashSuccess): ?>
          <div class="alert alert-success mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashSuccess) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($flashWarning): ?>
          <div class="alert alert-warning mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashWarning) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
          <div class="alert alert-danger mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashError) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
          <div class="alert alert-danger mb-4">
            <div class="alert-content">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <ul class="body-sm" style="margin:0; padding-left:18px;">
                <?php foreach ($errors as $error): ?>
                  <li><?= e($error) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($missingBankOrders !== []): ?>
          <div class="alert alert-warning mb-4">
            <div class="alert-content">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <div class="stack-xs">
                <strong class="body-sm">Ada <?= count($missingBankOrders) ?> Order Completed Menunggu Data Rekening Freelancer</strong>
                <span class="caption text-muted">
                  Order belum masuk antrean payout karena Freelancer terkait belum melengkapi bank pada profilnya:
                  <?php
                    $codes = array_map(
                        static fn (array $o): string => '#' . $o['order_code'] . ' (' . $o['freelancer_name'] . ')',
                        array_slice($missingBankOrders, 0, 5)
                    );
                    echo e(implode(', ', $codes));
                    if (count($missingBankOrders) > 5) {
                        echo ' dan lainnya';
                    }
                  ?>.
                </span>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <div class="grid grid-4 mb-6">
          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Antrean Pending</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['pending_count'] ?></strong>
            <span class="caption text-muted">Total: <?= e(format_rupiah($summary['pending_amount'])) ?></span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Sedang Diproses</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['processing_count'] ?></strong>
            <span class="caption text-muted">Total: <?= e(format_rupiah($summary['processing_amount'])) ?></span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Sudah Dibayarkan</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['paid_count'] ?></strong>
            <span class="caption text-muted">Total: <?= e(format_rupiah($summary['paid_amount'])) ?></span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Payout Gagal</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summary['failed_count'] ?></strong>
            <span class="caption text-muted">Perlu cek rekening / ulangi</span>
          </div>
        </div>

        <div class="card card-compact mb-4 stack-md">
          <form class="form-grid filter-bar-4" method="GET" action="">
            <div class="form-field">
              <label for="wd-search" class="form-label">Cari Order / Freelancer / Batch</label>
              <input
                id="wd-search"
                name="q"
                type="search"
                class="input"
                placeholder="Contoh: FH-2026, Nadia, BATCH-..."
                value="<?= e($searchQuery) ?>"
              >
            </div>

            <div class="form-field">
              <label for="wd-status" class="form-label">Status Payout</label>
              <select id="wd-status" name="status" class="select">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Processing</option>
                <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
                <option value="failed" <?= $statusFilter === 'failed' ? 'selected' : '' ?>>Failed</option>
              </select>
            </div>

            <div class="form-field">
              <label for="wd-batch" class="form-label">Kode Batch</label>
              <select id="wd-batch" name="batch" class="select">
                <option value="">Semua Batch</option>
                <?php foreach ($batchCodes as $code): ?>
                  <option value="<?= e($code) ?>" <?= $batchFilter === $code ? 'selected' : '' ?>><?= e($code) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="cluster-sm">
              <button type="submit" class="btn btn-primary">Terapkan</button>
            </div>
          </form>

          <div class="chip-group" aria-label="Filter cepat status payout">
            <?php
              $chips = [
                  'all' => 'Semua (' . $summary['total_count'] . ')',
                  'pending' => 'Pending (' . $summary['pending_count'] . ')',
                  'processing' => 'Processing (' . $summary['processing_count'] . ')',
                  'paid' => 'Paid (' . $summary['paid_count'] . ')',
                  'failed' => 'Failed (' . $summary['failed_count'] . ')',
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

        <form method="POST" action="" id="batch-payout-form" class="stack-md">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="process_batch_payout">

          <div class="card card-compact">
            <div class="between mb-3">
              <div>
                <h2 class="h5">Pemrosesan Batch Payout</h2>
                <p class="caption text-muted">Centang satu atau beberapa item berstatus Pending/Processing di tabel lalu jalankan batch payout.</p>
              </div>
              <span class="badge badge-accent">Simulasi Manual Transfer</span>
            </div>

            <div class="form-grid filter-bar-4">
              <div class="form-field">
                <label for="batch-target-status" class="form-label">Tindakan Batch</label>
                <select id="batch-target-status" name="target_status" class="select">
                  <option value="paid">Tandai Sudah Dibayarkan (Paid)</option>
                  <option value="processing">Tandai Sedang Diproses (Processing)</option>
                </select>
              </div>

              <div class="form-field">
                <label for="batch-code-input" class="form-label">Kode Batch (Opsional)</label>
                <input
                  id="batch-code-input"
                  name="batch_code"
                  type="text"
                  class="input"
                  maxlength="50"
                  placeholder="Otomatis jika dikosongkan"
                  value="<?= e($oldBatchCode) ?>"
                >
              </div>

              <div class="form-field">
                <label for="transfer-ref-input" class="form-label">Referensi Transfer (Opsional)</label>
                <input
                  id="transfer-ref-input"
                  name="transfer_reference"
                  type="text"
                  class="input"
                  maxlength="100"
                  placeholder="Contoh: TRF-BCA-20261212"
                  value="<?= e($oldTransferRef) ?>"
                >
              </div>

              <div class="cluster-sm">
                <button type="submit" class="btn btn-primary">Proses Payout Terpilih</button>
              </div>
            </div>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th style="width:42px;">
                    <input type="checkbox" id="select-all-payouts" aria-label="Pilih semua payout yang memenuhi syarat">
                  </th>
                  <th>Order &amp; Layanan</th>
                  <th>Freelancer &amp; Rekening</th>
                  <th>Nominal</th>
                  <th>Batch &amp; Referensi</th>
                  <th>Status</th>
                  <th>Aksi Baris</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($withdrawalsPage === []): ?>
                  <tr>
                    <td colspan="7" class="body-sm text-muted" style="text-align:center; padding:28px;">
                      Belum ada data payout Freelancer yang cocok dengan filter saat ini.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($withdrawalsPage as $w): ?>
                    <?php
                      $wId = (int) $w['id'];
                      $wStatus = (string) $w['status'];
                      $isSelectable = in_array($wStatus, ['pending', 'processing'], true);
                    ?>
                    <tr>
                      <td data-label="Pilih">
                        <?php if ($isSelectable): ?>
                          <input
                            type="checkbox"
                            name="withdrawal_ids[]"
                            value="<?= $wId ?>"
                            class="payout-row-checkbox"
                            aria-label="Pilih payout #<?= e((string) $w['order_code']) ?>"
                          >
                        <?php else: ?>
                          <span class="caption text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td data-label="Order & Layanan">
                        <strong>#<?= e((string) $w['order_code']) ?></strong>
                        <div class="caption text-muted"><?= e((string) $w['service_title']) ?></div>
                        <div class="caption text-muted">Client: <?= e((string) $w['client_name']) ?></div>
                      </td>
                      <td data-label="Freelancer & Rekening">
                        <strong class="body-sm"><?= e((string) $w['freelancer_name']) ?></strong>
                        <div class="caption text-muted">
                          <?= e((string) $w['bank_name']) ?> &bull; <?= e((string) $w['bank_account_holder']) ?>
                        </div>
                        <div class="caption"><code><?= e((string) $w['bank_account_number']) ?></code></div>
                      </td>
                      <td data-label="Nominal">
                        <strong class="price-text text-primary"><?= e(format_rupiah($w['amount'])) ?></strong>
                      </td>
                      <td data-label="Batch & Ref">
                        <?php if (!empty($w['batch_code'])): ?>
                          <span class="badge"><?= e((string) $w['batch_code']) ?></span>
                        <?php else: ?>
                          <span class="caption text-muted">Belum di-batch</span>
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
                            <?= e(date('d M Y, H:i', strtotime((string) $w['processed_at']))) ?>
                            <?= !empty($w['processor_name']) ? ' (' . e((string) $w['processor_name']) . ')' : '' ?>
                          <?php else: ?>
                            <?= e(date('d M Y, H:i', strtotime((string) $w['created_at']))) ?>
                          <?php endif; ?>
                        </div>
                        <?php if ($wStatus === 'failed' && !empty($w['failure_reason'])): ?>
                          <div class="caption text-danger"><?= e((string) $w['failure_reason']) ?></div>
                        <?php endif; ?>
                      </td>
                      <td data-label="Aksi">
                        <?php if ($isSelectable): ?>
                          <button
                            type="button"
                            class="btn btn-danger-outline btn-sm"
                            data-modal-open="fail-withdrawal-modal-<?= $wId ?>"
                          >
                            Tandai Gagal
                          </button>
                        <?php elseif ($wStatus === 'failed'): ?>
                          <button
                            type="submit"
                            form="retry-withdrawal-form-<?= $wId ?>"
                            class="btn btn-outline btn-sm"
                          >
                            Ulangi Antrean
                          </button>
                        <?php else: ?>
                          <span class="caption text-muted">Selesai</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </form>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination mt-6" aria-label="Navigasi halaman payout Admin">
            <a href="<?= e($buildFilterUrl(['page' => max(1, $currentPage - 1)])) ?>" class="page-link<?= $currentPage <= 1 ? ' is-disabled' : '' ?>">&laquo; Sebelumnya</a>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a href="<?= e($buildFilterUrl(['page' => $p])) ?>" class="page-link<?= $p === $currentPage ? ' is-active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a href="<?= e($buildFilterUrl(['page' => min($totalPages, $currentPage + 1)])) ?>" class="page-link<?= $currentPage >= $totalPages ? ' is-disabled' : '' ?>">Berikutnya &raquo;</a>
          </nav>
        <?php endif; ?>

        <?php foreach ($withdrawalsPage as $w): ?>
          <?php $wId = (int) $w['id']; ?>
          <?php if (in_array((string) $w['status'], ['pending', 'processing'], true)): ?>
            <div id="fail-withdrawal-modal-<?= $wId ?>" class="modal-backdrop is-hidden" aria-hidden="true">
              <div class="modal" role="dialog" aria-modal="true" aria-labelledby="fail-wd-title-<?= $wId ?>">
                <div class="modal-header">
                  <h2 id="fail-wd-title-<?= $wId ?>" class="h4">Tandai Payout Gagal — #<?= e((string) $w['order_code']) ?></h2>
                  <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  </button>
                </div>
                <form class="stack-md" method="POST" action="">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mark_withdrawal_failed">
                  <input type="hidden" name="withdrawal_id" value="<?= $wId ?>">

                  <p class="body-sm text-muted">
                    Payout sebesar <strong><?= e(format_rupiah($w['amount'])) ?></strong> untuk <strong><?= e((string) $w['freelancer_name']) ?></strong> akan ditandai gagal sehingga Freelancer mendapat notifikasi untuk memeriksa rekeningnya.
                  </p>

                  <div class="form-field">
                    <label for="fail-reason-<?= $wId ?>" class="form-label">Alasan Kegagalan <span class="form-required">*</span></label>
                    <textarea
                      id="fail-reason-<?= $wId ?>"
                      name="failure_reason"
                      class="textarea"
                      minlength="10"
                      maxlength="500"
                      placeholder="Contoh: Nomor rekening tujuan tidak ditemukan atau nama pemilik rekening tidak cocok."
                      required
                    ><?= e($oldFailureReason) ?></textarea>
                  </div>

                  <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger">Tandai Gagal</button>
                  </div>
                </form>
              </div>
            </div>
          <?php elseif ((string) $w['status'] === 'failed'): ?>
            <form id="retry-withdrawal-form-<?= $wId ?>" method="POST" action="" style="display:none;">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="retry_failed_withdrawal">
              <input type="hidden" name="withdrawal_id" value="<?= $wId ?>">
            </form>
          <?php endif; ?>
        <?php endforeach; ?>

        <script>
          (function () {
            var selectAll = document.getElementById('select-all-payouts');
            if (!selectAll) return;
            selectAll.addEventListener('change', function () {
              document.querySelectorAll('.payout-row-checkbox').forEach(function (cb) {
                cb.checked = selectAll.checked;
              });
            });
          })();
        </script>
<?php require_once BASE_PATH . '/app/includes/admin-layout-end.php'; ?>
