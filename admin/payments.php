<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/payment.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('admin');

$currentAdminId = (int) $_SESSION['user']['id'];
$errors = [];
$oldRejectionReason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/admin/verify-payment.php';
}

$validStatusFilters = [
    'all',
    'pending_verification',
    'verified',
    'awaiting_payment',
    'expired',
    'cancelled',
    'refund_pending',
    'refund_processed',
];
$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
if (!in_array($statusFilter, $validStatusFilters, true)) {
    $statusFilter = 'all';
}

$typeFilter = trim((string) ($_GET['type'] ?? 'all'));
if (!in_array($typeFilter, ['all', 'dp', 'final'], true)) {
    $typeFilter = 'all';
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($currentPage !== false && $currentPage !== null && $currentPage > 0) ? $currentPage : 1;

$selectedPaymentId = filter_input(INPUT_GET, 'payment_id', FILTER_VALIDATE_INT);
$selectedPaymentId = ($selectedPaymentId !== false && $selectedPaymentId !== null && $selectedPaymentId > 0) ? $selectedPaymentId : 0;

$requestedOrderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
$requestedOrderId = ($requestedOrderId !== false && $requestedOrderId !== null && $requestedOrderId > 0) ? $requestedOrderId : 0;

$selectedPayment = null;

if ($selectedPaymentId > 0) {
    $selectedPayment = find_payment_by_id($selectedPaymentId);
} elseif ($requestedOrderId > 0) {
    $orderPayments = find_payments_by_order($requestedOrderId);
    if ($orderPayments !== []) {
        $chosenRow = null;
        foreach ($orderPayments as $row) {
            if ((string) $row['status'] === 'pending_verification') {
                $chosenRow = $row;
                break;
            }
        }
        if ($chosenRow === null) {
            $chosenRow = end($orderPayments);
        }
        if (is_array($chosenRow)) {
            $selectedPayment = find_payment_by_id((int) $chosenRow['id']);
        }
    }
}

if (
    $selectedPayment !== null
    && (string) $selectedPayment['payment_type'] === 'dp'
    && (string) $selectedPayment['status'] === 'awaiting_payment'
) {
    check_and_expire_dp_payment((int) $selectedPayment['order_id']);
    $selectedPayment = find_payment_by_id((int) $selectedPayment['id']);
}

$selectedProofs = ($selectedPayment !== null) ? find_payment_proofs_by_payment((int) $selectedPayment['id']) : [];
$latestProof = $selectedProofs[0] ?? null;

$canAdminVerify = $selectedPayment !== null
    && (string) $selectedPayment['status'] === 'pending_verification'
    && $latestProof !== null
    && (string) $latestProof['status'] === 'pending';

$imageMimes = ['image/jpeg', 'image/png', 'image/webp'];
$isLatestProofImage = $latestProof !== null
    && in_array((string) ($latestProof['mime_type'] ?? ''), $imageMimes, true);
$latestProofUrl = $latestProof !== null
    ? app_url('pages/download-payment-proof.php?id=' . (int) $latestProof['id'])
    : '';
$latestProofDownloadUrl = $latestProof !== null
    ? app_url('pages/download-payment-proof.php?id=' . (int) $latestProof['id'] . '&download=1')
    : '';

$summaryCounts = get_admin_payment_summary_counts();
$allPayments = find_admin_payments($statusFilter, $typeFilter, $searchQuery);

$perPage = 10;
$totalItems = count($allPayments);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$paymentsPage = array_slice($allPayments, $offset, $perPage);

$flashSuccess = get_flash('success');
$flashWarning = get_flash('warning');
$flashError = get_flash('error');

$buildFilterUrl = static function (array $overrides = []) use ($statusFilter, $typeFilter, $searchQuery, $currentPage): string {
    $params = [
        'status' => $statusFilter,
        'type' => $typeFilter,
        'q' => $searchQuery,
        'page' => $currentPage,
    ];

    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }

    if (($params['status'] ?? 'all') === 'all') {
        unset($params['status']);
    }
    if (($params['type'] ?? 'all') === 'all') {
        unset($params['type']);
    }
    if (($params['q'] ?? '') === '') {
        unset($params['q']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }

    $query = http_build_query($params);

    return app_url('admin/payments.php' . ($query !== '' ? '?' . $query : ''));
};

$hasActiveFilter = ($statusFilter !== 'all' || $typeFilter !== 'all' || $searchQuery !== '');

$pageTitle = 'Verifikasi Pembayaran — Admin FreelanceHub';
$activeAdminMenu = 'payments';
$topbarBreadcrumb = 'Admin Panel › Verifikasi Pembayaran';
$topbarTitle = 'Verifikasi & Monitoring Pembayaran';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/admin-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Verifikasi &amp; Monitoring Pembayaran</h1>
            <p class="body-sm text-muted">Periksa bukti transfer DP dan pelunasan (target maksimal 1 × 24 jam). Penolakan wajib disertai alasan.</p>
          </div>
          <?php if ($hasActiveFilter): ?>
            <a href="<?= e(app_url('admin/payments.php')) ?>" class="btn btn-ghost btn-sm">Reset Filter</a>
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

        <div class="grid grid-4 mb-6">
          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Menunggu Verifikasi</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summaryCounts['pending_verification'] ?></strong>
            <span class="caption text-muted">Antrean bukti transfer aktif</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Terverifikasi</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summaryCounts['verified'] ?></strong>
            <span class="caption text-muted">Pembayaran DP &amp; pelunasan valid</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Menunggu Bayar</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summaryCounts['awaiting_payment'] ?></strong>
            <span class="caption text-muted">Belum upload / butuh upload ulang</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Refund Pending</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summaryCounts['refund_pending'] ?></strong>
            <span class="caption text-muted">Menunggu proses pencairan refund</span>
          </div>
        </div>

        <?php if ($selectedPayment !== null): ?>
          <div class="split-main mb-6">
            <div class="stack-md">
              <div class="card stack-md">
                <div class="between">
                  <div>
                    <span class="caption text-muted">
                      Pemeriksaan Bukti &bull; <?= e(format_payment_type_label((string) $selectedPayment['payment_type'])) ?>
                    </span>
                    <h2 class="h3">Order #<?= e((string) $selectedPayment['order_code']) ?> — <?= e(format_rupiah($selectedPayment['amount'])) ?></h2>
                  </div>
                  <span class="<?= e(get_payment_status_badge_class((string) $selectedPayment['status'])) ?>">
                    <?= e(format_payment_status_label((string) $selectedPayment['status'])) ?>
                  </span>
                </div>

                <?php if ($latestProof === null): ?>
                  <div class="card-muted stack-xs">
                    <strong class="body-sm">Belum Ada Bukti Transfer Diunggah</strong>
                    <p class="body-sm text-muted">
                      Client belum mengunggah bukti transfer untuk tagihan ini.
                      <?= !empty($selectedPayment['due_at']) ? 'Batas waktu saat ini: <strong>' . e(date('d M Y, H:i', strtotime((string) $selectedPayment['due_at']))) . '</strong>.' : '' ?>
                    </p>
                  </div>
                <?php else: ?>
                  <?php
                    $isPastSla = (string) $latestProof['status'] === 'pending'
                        && !empty($latestProof['verification_due_at'])
                        && strtotime((string) $latestProof['verification_due_at']) <= time();
                  ?>
                  <?php if ($isPastSla): ?>
                    <div class="alert alert-danger">
                      <div class="alert-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span class="body-sm">
                          <strong>Melewati Target 1 × 24 Jam</strong> (batas: <?= e(date('d M Y, H:i', strtotime((string) $latestProof['verification_due_at']))) ?>). Sesuai aturan sistem, pembayaran tetap berstatus menunggu verifikasi hingga Admin mengambil keputusan.
                        </span>
                      </div>
                    </div>
                  <?php elseif ((string) $latestProof['status'] === 'pending' && !empty($latestProof['verification_due_at'])): ?>
                    <div class="alert alert-warning">
                      <div class="alert-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span class="body-sm">
                          <strong>Target Verifikasi Admin (maks. 1 × 24 jam):</strong> sebelum <strong><?= e(date('d M Y, H:i', strtotime((string) $latestProof['verification_due_at']))) ?></strong>.
                        </span>
                      </div>
                    </div>
                  <?php endif; ?>

                  <div class="between">
                    <div class="cluster-sm">
                      <strong class="body-sm">Bukti Terbaru: <?= e((string) ($latestProof['original_file_name'] ?: 'bukti-transfer')) ?></strong>
                      <span class="<?= e(get_proof_status_badge_class((string) $latestProof['status'])) ?>">
                        <?= e(format_proof_status_label((string) $latestProof['status'])) ?>
                      </span>
                    </div>
                    <span class="caption text-muted">
                      <?= e(format_payment_file_size($latestProof['file_size'] !== null ? (int) $latestProof['file_size'] : null)) ?>
                      &bull; Diunggah <?= e(date('d M Y, H:i', strtotime((string) $latestProof['submitted_at']))) ?>
                    </span>
                  </div>

                  <?php if ($isLatestProofImage): ?>
                    <img
                      src="<?= e($latestProofUrl) ?>"
                      alt="Bukti transfer Order #<?= e((string) $selectedPayment['order_code']) ?>"
                      style="border-radius:12px;border:1px solid var(--color-border);width:100%;max-height:420px;object-fit:contain;background:var(--color-bg);"
                    >
                  <?php else: ?>
                    <div class="file-row">
                      <div>
                        <strong class="body-sm"><?= e((string) ($latestProof['original_file_name'] ?: 'Dokumen Bukti (PDF)')) ?></strong>
                        <p class="caption text-muted"><?= e(format_payment_file_size($latestProof['file_size'] !== null ? (int) $latestProof['file_size'] : null)) ?></p>
                      </div>
                      <a href="<?= e($latestProofUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Buka PDF</a>
                    </div>
                  <?php endif; ?>

                  <?php if ((string) $latestProof['status'] === 'rejected' && !empty($latestProof['rejection_reason'])): ?>
                    <div class="alert alert-danger">
                      <div class="alert-content">
                        <div class="stack-xs">
                          <strong class="body-sm">Alasan Penolakan Tercatat:</strong>
                          <p class="body-sm"><?= nl2br(e((string) $latestProof['rejection_reason'])) ?></p>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <div class="cluster">
                    <?php if ($isLatestProofImage): ?>
                      <button type="button" class="btn btn-outline" data-modal-open="admin-proof-zoom-modal">Perbesar Bukti</button>
                    <?php endif; ?>
                    <a href="<?= e($latestProofDownloadUrl) ?>" class="btn btn-outline">Unduh Bukti</a>

                    <?php if ($canAdminVerify): ?>
                      <button type="button" class="btn btn-primary" data-modal-open="approve-proof-modal">Verifikasi Pembayaran</button>
                      <button type="button" class="btn btn-danger-outline" data-modal-open="reject-proof-modal">Tolak Bukti</button>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>

              <?php if ($selectedProofs !== []): ?>
                <div class="card stack-md">
                  <div class="between">
                    <h3 class="h5">Riwayat Semua Percobaan Bukti Pembayaran</h3>
                    <span class="badge"><?= count($selectedProofs) ?> Percobaan</span>
                  </div>
                  <div class="stack-xs">
                    <?php $attemptNo = count($selectedProofs); ?>
                    <?php foreach ($selectedProofs as $proof): ?>
                      <div class="card-muted stack-xs">
                        <div class="between">
                          <div class="cluster-sm">
                            <strong class="body-sm">Percobaan #<?= $attemptNo-- ?> — <?= e((string) ($proof['original_file_name'] ?: 'bukti-transfer')) ?></strong>
                            <span class="<?= e(get_proof_status_badge_class((string) $proof['status'])) ?>">
                              <?= e(format_proof_status_label((string) $proof['status'])) ?>
                            </span>
                          </div>
                          <a href="<?= e(app_url('pages/download-payment-proof.php?id=' . (int) $proof['id'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat File</a>
                        </div>
                        <p class="caption text-muted">
                          <?= e(format_payment_file_size($proof['file_size'] !== null ? (int) $proof['file_size'] : null)) ?>
                          &bull; Dikirim <?= e(date('d M Y, H:i', strtotime((string) $proof['submitted_at']))) ?>
                          <?php if (!empty($proof['reviewed_at'])): ?>
                            &bull; Diperiksa <?= e(date('d M Y, H:i', strtotime((string) $proof['reviewed_at']))) ?>
                            <?= !empty($proof['reviewer_name']) ? ' oleh ' . e((string) $proof['reviewer_name']) : '' ?>
                          <?php endif; ?>
                        </p>
                        <?php if ((string) $proof['status'] === 'rejected' && !empty($proof['rejection_reason'])): ?>
                          <p class="body-sm text-danger">
                            <strong>Alasan Ditolak:</strong> <?= nl2br(e((string) $proof['rejection_reason'])) ?>
                          </p>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>

            <aside class="card stack-md">
              <div class="between">
                <h3 class="h5">Detail Transaksi &amp; Order</h3>
                <a href="<?= e($buildFilterUrl(['payment_id' => null, 'order_id' => null])) ?>" class="btn btn-ghost btn-sm">Tutup</a>
              </div>
              <div class="kv-list">
                <div class="kv-row">
                  <span class="kv-label">Order Code</span>
                  <span class="kv-value">#<?= e((string) $selectedPayment['order_code']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Layanan</span>
                  <span class="kv-value"><?= e((string) $selectedPayment['service_title']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Client</span>
                  <span class="kv-value"><?= e((string) $selectedPayment['client_name']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Freelancer</span>
                  <span class="kv-value"><?= e((string) $selectedPayment['freelancer_name']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Jenis Bayar</span>
                  <span class="kv-value"><?= e(format_payment_type_label((string) $selectedPayment['payment_type'])) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Nominal Tagihan</span>
                  <span class="kv-value price-text text-primary"><?= e(format_rupiah($selectedPayment['amount'])) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Total Agreement</span>
                  <span class="kv-value price-text"><?= e(format_rupiah($selectedPayment['total_amount'])) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Durasi Kerja</span>
                  <span class="kv-value"><?= (int) $selectedPayment['estimated_duration_days'] ?> hari</span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Status Bayar</span>
                  <span class="kv-value">
                    <span class="<?= e(get_payment_status_badge_class((string) $selectedPayment['status'])) ?>">
                      <?= e(format_payment_status_label((string) $selectedPayment['status'])) ?>
                    </span>
                  </span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Status Order</span>
                  <span class="kv-value">
                    <span class="<?= e(get_order_status_badge_class((string) $selectedPayment['order_status'])) ?>">
                      <?= e(format_order_status_label((string) $selectedPayment['order_status'])) ?>
                    </span>
                  </span>
                </div>
                <?php if (!empty($selectedPayment['verified_at'])): ?>
                  <div class="kv-row">
                    <span class="kv-label">Diverifikasi</span>
                    <span class="kv-value">
                      <?= e(date('d M Y, H:i', strtotime((string) $selectedPayment['verified_at']))) ?>
                      <?= !empty($selectedPayment['verifier_name']) ? ' (' . e((string) $selectedPayment['verifier_name']) . ')' : '' ?>
                    </span>
                  </div>
                <?php endif; ?>
                <?php if ((string) ($selectedPayment['refund_status'] ?? 'none') !== 'none'): ?>
                  <div class="kv-row">
                    <span class="kv-label">Refund</span>
                    <span class="kv-value">
                      <span class="<?= e(get_refund_status_badge_class((string) $selectedPayment['refund_status'])) ?>">
                        <?= e(format_refund_status_label((string) $selectedPayment['refund_status'])) ?>
                      </span>
                      (<?= e(format_rupiah($selectedPayment['refund_amount'])) ?>)
                    </span>
                  </div>
                <?php endif; ?>
              </div>

              <?php if ((string) ($selectedPayment['refund_status'] ?? 'none') === 'pending' || (string) $selectedPayment['order_status'] === 'disputed' || (string) $selectedPayment['order_status'] === 'cancellation_review'): ?>
                <hr class="divider" style="margin:4px 0;">
                <a href="<?= e(app_url('admin/disputes.php?order_id=' . (int) $selectedPayment['order_id'])) ?>" class="btn btn-outline btn-sm btn-block">
                  Buka Panel Sengketa / Refund
                </a>
              <?php endif; ?>
            </aside>
          </div>
        <?php endif; ?>

        <div class="card card-compact mb-4 stack-md">
          <form class="form-grid filter-bar-4" method="GET" action="">
            <div class="form-field">
              <label for="pay-search" class="form-label">Cari Order / Layanan / Nama</label>
              <input
                id="pay-search"
                name="q"
                type="search"
                class="input"
                placeholder="Contoh: FH-2026, Logo, Aisyah..."
                value="<?= e($searchQuery) ?>"
              >
            </div>

            <div class="form-field">
              <label for="pay-type" class="form-label">Jenis Pembayaran</label>
              <select id="pay-type" name="type" class="select">
                <option value="all" <?= $typeFilter === 'all' ? 'selected' : '' ?>>Semua Jenis</option>
                <option value="dp" <?= $typeFilter === 'dp' ? 'selected' : '' ?>>Down Payment (DP)</option>
                <option value="final" <?= $typeFilter === 'final' ? 'selected' : '' ?>>Pelunasan (Final)</option>
              </select>
            </div>

            <div class="form-field">
              <label for="pay-status" class="form-label">Status Pembayaran</label>
              <select id="pay-status" name="status" class="select">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="pending_verification" <?= $statusFilter === 'pending_verification' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                <option value="verified" <?= $statusFilter === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
                <option value="awaiting_payment" <?= $statusFilter === 'awaiting_payment' ? 'selected' : '' ?>>Menunggu Bayar</option>
                <option value="expired" <?= $statusFilter === 'expired' ? 'selected' : '' ?>>Kedaluwarsa</option>
                <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option>
                <option value="refund_pending" <?= $statusFilter === 'refund_pending' ? 'selected' : '' ?>>Refund Pending</option>
                <option value="refund_processed" <?= $statusFilter === 'refund_processed' ? 'selected' : '' ?>>Refund Diproses</option>
              </select>
            </div>

            <div class="cluster-sm">
              <button type="submit" class="btn btn-primary">Terapkan</button>
            </div>
          </form>

          <div class="chip-group" aria-label="Filter cepat status pembayaran">
            <?php
              $statusChips = [
                  'all' => 'Semua (' . $summaryCounts['total'] . ')',
                  'pending_verification' => 'Menunggu Verifikasi (' . $summaryCounts['pending_verification'] . ')',
                  'verified' => 'Terverifikasi (' . $summaryCounts['verified'] . ')',
                  'awaiting_payment' => 'Menunggu Bayar (' . $summaryCounts['awaiting_payment'] . ')',
                  'refund_pending' => 'Refund Pending (' . $summaryCounts['refund_pending'] . ')',
              ];
              foreach ($statusChips as $chipKey => $chipLabel):
                  $isActiveChip = ($statusFilter === $chipKey);
            ?>
              <a
                href="<?= e($buildFilterUrl(['status' => $chipKey, 'page' => 1])) ?>"
                class="chip<?= $isActiveChip ? ' is-active' : '' ?>"
              >
                <?= e($chipLabel) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Order &amp; Layanan</th>
                <th>Client / Freelancer</th>
                <th>Jenis</th>
                <th>Nominal</th>
                <th>Status Pembayaran</th>
                <th>Target / Waktu</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($paymentsPage === []): ?>
                <tr>
                  <td colspan="7" class="body-sm text-muted" style="text-align:center; padding:28px;">
                    Tidak ada data pembayaran yang cocok dengan filter saat ini.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($paymentsPage as $row): ?>
                  <?php
                    $rowPayStatus = (string) $row['status'];
                    $rowProofStatus = (string) ($row['latest_proof_status'] ?? '');
                    $rowRefundStatus = (string) ($row['refund_status'] ?? 'none');
                    $isRowSelected = ($selectedPayment !== null && (int) $selectedPayment['id'] === (int) $row['id']);
                  ?>
                  <tr<?= $isRowSelected ? ' style="background-color: var(--color-primary-tint);"' : '' ?>>
                    <td data-label="Order & Layanan">
                      <strong>#<?= e((string) $row['order_code']) ?></strong>
                      <div class="caption text-muted"><?= e((string) $row['service_title']) ?></div>
                    </td>
                    <td data-label="Pihak">
                      <div class="body-sm">Client: <?= e((string) $row['client_name']) ?></div>
                      <div class="caption text-muted">Freelancer: <?= e((string) $row['freelancer_name']) ?></div>
                    </td>
                    <td data-label="Jenis">
                      <span class="badge"><?= strtoupper((string) $row['payment_type']) ?></span>
                    </td>
                    <td data-label="Nominal">
                      <strong class="price-text"><?= e(format_rupiah($row['amount'])) ?></strong>
                      <?php if ($rowRefundStatus !== 'none'): ?>
                        <div class="caption">
                          <span class="<?= e(get_refund_status_badge_class($rowRefundStatus)) ?>">
                            <?= e(format_refund_status_label($rowRefundStatus)) ?>
                          </span>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td data-label="Status">
                      <span class="<?= e(get_payment_status_badge_class($rowPayStatus)) ?>">
                        <?= e(format_payment_status_label($rowPayStatus)) ?>
                      </span>
                      <?php if ($rowProofStatus !== ''): ?>
                        <div class="caption text-muted">Bukti: <?= e(format_proof_status_label($rowProofStatus)) ?></div>
                      <?php endif; ?>
                    </td>
                    <td data-label="Target / Waktu">
                      <?php if ($rowPayStatus === 'pending_verification' && !empty($row['latest_proof_due_at'])): ?>
                        <?php $rowPastSla = strtotime((string) $row['latest_proof_due_at']) <= time(); ?>
                        <span class="caption<?= $rowPastSla ? ' text-danger' : ' text-muted' ?>">
                          Target: <?= e(date('d M Y, H:i', strtotime((string) $row['latest_proof_due_at']))) ?>
                        </span>
                      <?php elseif (!empty($row['verified_at'])): ?>
                        <span class="caption text-muted">
                          Verified: <?= e(date('d M Y, H:i', strtotime((string) $row['verified_at']))) ?>
                        </span>
                      <?php elseif (!empty($row['due_at'])): ?>
                        <span class="caption text-muted">
                          Batas: <?= e(date('d M Y, H:i', strtotime((string) $row['due_at']))) ?>
                        </span>
                      <?php else: ?>
                        <span class="caption text-muted"><?= e(date('d M Y, H:i', strtotime((string) $row['created_at']))) ?></span>
                      <?php endif; ?>
                    </td>
                    <td data-label="Aksi">
                      <a
                        href="<?= e($buildFilterUrl(['payment_id' => (int) $row['id']])) ?>"
                        class="btn <?= $rowPayStatus === 'pending_verification' ? 'btn-primary' : 'btn-outline' ?> btn-sm"
                      >
                        <?= $rowPayStatus === 'pending_verification' ? 'Periksa Bukti' : 'Lihat Detail' ?>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Navigasi halaman pembayaran">
            <a
              href="<?= e($buildFilterUrl(['page' => max(1, $currentPage - 1)])) ?>"
              class="page-link<?= $currentPage <= 1 ? ' is-disabled' : '' ?>"
            >
              &laquo; Sebelumnya
            </a>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a
                href="<?= e($buildFilterUrl(['page' => $p])) ?>"
                class="page-link<?= $p === $currentPage ? ' is-active' : '' ?>"
              >
                <?= $p ?>
              </a>
            <?php endfor; ?>
            <a
              href="<?= e($buildFilterUrl(['page' => min($totalPages, $currentPage + 1)])) ?>"
              class="page-link<?= $currentPage >= $totalPages ? ' is-disabled' : '' ?>"
            >
              Berikutnya &raquo;
            </a>
          </nav>
        <?php endif; ?>

        <?php if ($canAdminVerify && $latestProof !== null): ?>
          <div id="approve-proof-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="approve-proof-title">
              <div class="modal-header">
                <h2 id="approve-proof-title" class="h4">Konfirmasi Verifikasi Pembayaran</h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <p class="body-sm text-muted">
                Anda akan menyetujui bukti <?= e(format_payment_type_label((string) $selectedPayment['payment_type'])) ?> sebesar
                <strong><?= e(format_rupiah($selectedPayment['amount'])) ?></strong> untuk Order <strong>#<?= e((string) $selectedPayment['order_code']) ?></strong>.
                <?php if ((string) $selectedPayment['payment_type'] === 'dp'): ?>
                  Status order akan otomatis menjadi <strong>Sedang Dikerjakan (In Progress)</strong> dengan durasi kerja <strong><?= (int) $selectedPayment['estimated_duration_days'] ?> hari</strong>.
                <?php else: ?>
                  Status order akan otomatis menjadi <strong>Menunggu Persetujuan Client</strong> sehingga link hasil final terbuka untuk Client.
                <?php endif; ?>
              </p>
              <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <form method="POST" action="">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="approve_proof">
                  <input type="hidden" name="proof_id" value="<?= (int) $latestProof['id'] ?>">
                  <button type="submit" class="btn btn-primary">Ya, Verifikasi Pembayaran</button>
                </form>
              </div>
            </div>
          </div>

          <div id="reject-proof-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="reject-proof-title">
              <div class="modal-header">
                <h2 id="reject-proof-title" class="h4">Tolak Bukti Pembayaran</h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <form class="stack-md" method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="reject_proof">
                <input type="hidden" name="proof_id" value="<?= (int) $latestProof['id'] ?>">

                <div class="alert alert-warning">
                  <div class="alert-content">
                    <span class="body-sm">Bukti lama tetap tersimpan sebagai riwayat. Client akan diberi tenggat <strong>1 × 24 jam</strong> untuk mengunggah ulang bukti transfer.</span>
                  </div>
                </div>

                <div class="form-field">
                  <label for="reject-reason-input" class="form-label">Alasan Penolakan <span class="form-required">*</span></label>
                  <textarea
                    id="reject-reason-input"
                    name="rejection_reason"
                    class="textarea"
                    minlength="10"
                    maxlength="1000"
                    placeholder="Contoh: Nominal transfer tidak sesuai tagihan atau foto bukti transfer buram / tidak terbaca."
                    required
                  ><?= e($oldRejectionReason) ?></textarea>
                  <p class="form-hint">Minimal 10 karakter, maksimal 1000 karakter.</p>
                </div>

                <div class="modal-footer">
                  <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                  <button type="submit" class="btn btn-danger">Tolak Bukti Pembayaran</button>
                </div>
              </form>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($selectedPayment !== null && $latestProof !== null && $isLatestProofImage): ?>
          <div id="admin-proof-zoom-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="admin-proof-zoom-title">
              <div class="modal-header">
                <h2 id="admin-proof-zoom-title" class="h4">Bukti Pembayaran — #<?= e((string) $selectedPayment['order_code']) ?></h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <img
                src="<?= e($latestProofUrl) ?>"
                alt="Perbesaran bukti pembayaran #<?= e((string) $selectedPayment['order_code']) ?>"
                style="border-radius:10px;border:1px solid var(--color-border);width:100%;max-height:70vh;object-fit:contain;"
              >
              <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Tutup</button>
                <a href="<?= e($latestProofDownloadUrl) ?>" class="btn btn-primary">Unduh File</a>
              </div>
            </div>
          </div>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/admin-layout-end.php'; ?>
