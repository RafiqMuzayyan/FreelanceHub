<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/payment.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('client');

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if ($orderId === false || $orderId === null || $orderId < 1) {
    redirect('client/my-orders.php');
}

$currentUserId = (int) $_SESSION['user']['id'];
$order = find_order_for_participant($orderId, $currentUserId);

if ($order === null || (int) $order['client_id'] !== $currentUserId) {
    abort_forbidden();
}

$agreement = find_approved_agreement_by_order($orderId);
$payment = ($agreement !== null) ? ensure_dp_payment_for_order($orderId) : null;
$order = find_order_for_participant($orderId, $currentUserId) ?? $order;

$proofs = ($payment !== null) ? find_payment_proofs_by_payment((int) $payment['id']) : [];
$latestProof = $proofs[0] ?? null;

$flashSuccess = get_flash('success');
$isUploadedNow = (($_GET['uploaded'] ?? '') === '1');

$orderStatus = (string) $order['status'];
$paymentStatus = (string) ($payment['status'] ?? '');
$refundStatus = (string) ($payment['refund_status'] ?? 'none');

$imageMimes = ['image/jpeg', 'image/png', 'image/webp'];
$isLatestProofImage = $latestProof !== null
    && in_array((string) ($latestProof['mime_type'] ?? ''), $imageMimes, true);
$latestProofUrl = $latestProof !== null
    ? app_url('pages/download-payment-proof.php?id=' . (int) $latestProof['id'])
    : '';
$latestProofDownloadUrl = $latestProof !== null
    ? app_url('pages/download-payment-proof.php?id=' . (int) $latestProof['id'] . '&download=1')
    : '';

$pageTitle = 'Status Verifikasi DP #' . $order['order_code'] . ' — FreelanceHub';
$activeClientMenu = 'orders';
$topbarBreadcrumb = 'Client Workspace › Status Verifikasi DP';
$topbarTitle = 'Status Verifikasi DP #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Status Verifikasi DP — Order #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Pantau pemeriksaan bukti pembayaran DP oleh Admin serta riwayat percobaan upload Anda.</p>
          </div>
          <span class="<?= e(get_order_status_badge_class($orderStatus)) ?>">
            <span class="badge-dot"></span><?= e(format_order_status_label($orderStatus)) ?>
          </span>
        </div>

        <?php if ($flashSuccess): ?>
          <div class="alert alert-success mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashSuccess) ?></span>
            </div>
          </div>
        <?php elseif ($isUploadedNow): ?>
          <div class="alert alert-success mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm">Bukti pembayaran DP berhasil dikirim dan masuk antrean verifikasi Admin.</span>
            </div>
          </div>
        <?php endif; ?>

        <div class="split-main">
          <div class="stack-md">
            <?php if ($agreement === null || $payment === null): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Belum Ada Tagihan DP</h2>
                  <span class="badge badge-warning">Menunggu Agreement</span>
                </div>
                <p class="body-sm text-muted">Tagihan DP belum dibuat karena Agreement Form belum disetujui.</p>
                <div class="cluster">
                  <a href="<?= e(app_url('client/agreement-review.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm">Buka Agreement Review</a>
                </div>
              </div>

            <?php elseif ($paymentStatus === 'pending_verification'): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Menunggu Verifikasi Admin</h2>
                  <span class="badge badge-warning">Pending Verification</span>
                </div>
                <div class="alert alert-warning">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div class="stack-xs">
                      <span class="body-sm">
                        Admin memiliki waktu maksimal <strong>1 × 24 jam</strong> untuk memeriksa bukti transfer DP Anda<?= ($latestProof !== null && !empty($latestProof['verification_due_at'])) ? ' (target verifikasi sebelum <strong>' . e(date('d M Y, H:i', strtotime((string) $latestProof['verification_due_at']))) . '</strong>)' : '' ?>.
                      </span>
                      <span class="caption text-muted">
                        Catatan: Keterlambatan pemeriksaan Admin <strong>tidak</strong> membuat pembayaran otomatis terverifikasi. Pengerjaan dimulai setelah Admin menyatakan bukti valid.
                      </span>
                    </div>
                  </div>
                </div>
                <div class="cluster">
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Lihat Progres Pesanan</a>
                  <a href="<?= e(app_url('client/chat-negotiation.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost btn-sm">Chat Order</a>
                </div>
              </div>

            <?php elseif ($paymentStatus === 'verified'): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Pembayaran DP Terverifikasi</h2>
                  <span class="badge badge-success">Verified</span>
                </div>
                <div class="alert alert-success">
                  <div class="alert-content">
                    <span class="body-sm">
                      DP sebesar <strong><?= e(format_rupiah($payment['amount'])) ?></strong> telah diverifikasi<?= !empty($payment['verified_at']) ? ' pada <strong>' . e(date('d M Y, H:i', strtotime((string) $payment['verified_at']))) . '</strong>' : '' ?>. Pengerjaan oleh Freelancer <strong><?= e($order['freelancer_name']) ?></strong> sudah berjalan.
                    </span>
                  </div>
                </div>
                <div class="cluster">
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm">Lihat Progres Pesanan</a>
                  <a href="<?= e(app_url('client/chat-negotiation.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Chat Order</a>
                </div>
              </div>

            <?php elseif ($paymentStatus === 'awaiting_payment' && $latestProof !== null && (string) $latestProof['status'] === 'rejected'): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Bukti DP Ditolak — Perlu Upload Ulang</h2>
                  <span class="badge badge-danger">Ditolak Admin</span>
                </div>
                <div class="alert alert-danger">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div class="stack-xs">
                      <strong class="body-sm">Alasan Penolakan Admin:</strong>
                      <p class="body-sm"><?= nl2br(e((string) ($latestProof['rejection_reason'] ?? 'Bukti tidak valid.'))) ?></p>
                      <?php $reuploadDue = (string) ($latestProof['resubmit_due_at'] ?: ($payment['due_at'] ?? '')); ?>
                      <?php if ($reuploadDue !== ''): ?>
                        <span class="caption">
                          Batas upload ulang (1 × 24 jam): <strong><?= e(date('d M Y, H:i', strtotime($reuploadDue))) ?></strong>.
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
                <div class="cluster">
                  <a href="<?= e(app_url('client/dp-payment.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary">Upload Ulang Bukti DP</a>
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline">Lihat Progres</a>
                </div>
              </div>

            <?php elseif ($paymentStatus === 'awaiting_payment'): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Menunggu Upload Bukti DP</h2>
                  <span class="badge badge-warning">Awaiting Payment</span>
                </div>
                <p class="body-sm text-muted">
                  Anda belum mengunggah bukti pembayaran DP sebesar <strong><?= e(format_rupiah($payment['amount'])) ?></strong>.
                  <?= !empty($payment['due_at']) ? 'Harap unggah sebelum <strong>' . e(date('d M Y, H:i', strtotime((string) $payment['due_at']))) . '</strong>.' : '' ?>
                </p>
                <div class="cluster">
                  <a href="<?= e(app_url('client/dp-payment.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm">Bayar &amp; Upload Bukti DP</a>
                </div>
              </div>

            <?php else: ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Pembayaran DP <?= $paymentStatus === 'expired' ? 'Kedaluwarsa' : 'Dibatalkan' ?></h2>
                  <span class="badge badge-danger"><?= e(format_payment_status_label($paymentStatus)) ?></span>
                </div>
                <p class="body-sm text-muted">
                  <?= $paymentStatus === 'expired'
                      ? 'Tenggat waktu 1 × 24 jam pembayaran DP telah berakhir dan pesanan dibatalkan otomatis.'
                      : 'Pembayaran DP dibatalkan sesuai status pesanan saat ini.' ?>
                </p>
                <div class="cluster">
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Lihat Detail Pesanan</a>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($payment !== null && $refundStatus !== 'none'): ?>
              <div class="card stack-sm">
                <div class="between">
                  <h2 class="h4">Informasi Refund DP</h2>
                  <span class="<?= e(get_refund_status_badge_class($refundStatus)) ?>">
                    <?= e(format_refund_status_label($refundStatus)) ?>
                  </span>
                </div>
                <div class="kv-list">
                  <div class="kv-row">
                    <span class="kv-label">Nominal Refund</span>
                    <span class="kv-value price-text"><?= e(format_rupiah($payment['refund_amount'])) ?></span>
                  </div>
                  <?php if (!empty($payment['refund_reason'])): ?>
                    <div class="kv-row">
                      <span class="kv-label">Catatan Refund</span>
                      <span class="kv-value"><?= e((string) $payment['refund_reason']) ?></span>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($payment['refund_processed_at'])): ?>
                    <div class="kv-row">
                      <span class="kv-label">Diproses Pada</span>
                      <span class="kv-value"><?= e(date('d M Y, H:i', strtotime((string) $payment['refund_processed_at']))) ?></span>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($latestProof !== null): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Bukti Transfer DP Terbaru</h2>
                  <span class="<?= e(get_proof_status_badge_class((string) $latestProof['status'])) ?>">
                    <?= e(format_proof_status_label((string) $latestProof['status'])) ?>
                  </span>
                </div>

                <?php if ($isLatestProofImage): ?>
                  <img
                    src="<?= e($latestProofUrl) ?>"
                    alt="Bukti pembayaran DP Order #<?= e($order['order_code']) ?>"
                    style="border-radius:12px;border:1px solid var(--color-border);width:100%;max-height:420px;object-fit:contain;background:var(--color-bg);"
                  >
                <?php else: ?>
                  <div class="file-row">
                    <div>
                      <strong class="body-sm"><?= e((string) ($latestProof['original_file_name'] ?: 'Bukti DP (PDF)')) ?></strong>
                      <p class="caption text-muted">
                        <?= e(format_payment_file_size($latestProof['file_size'] !== null ? (int) $latestProof['file_size'] : null)) ?>
                        &bull; Diunggah <?= e(date('d M Y, H:i', strtotime((string) $latestProof['submitted_at']))) ?>
                      </p>
                    </div>
                    <a href="<?= e($latestProofUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat PDF</a>
                  </div>
                <?php endif; ?>

                <div class="cluster">
                  <?php if ($isLatestProofImage): ?>
                    <button type="button" class="btn btn-outline btn-sm" data-modal-open="dp-proof-zoom-modal">Perbesar Bukti</button>
                  <?php endif; ?>
                  <a href="<?= e($latestProofDownloadUrl) ?>" class="btn btn-outline btn-sm">Unduh Bukti</a>
                  <?php if ($paymentStatus === 'awaiting_payment'): ?>
                    <a href="<?= e(app_url('client/dp-payment.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm">Upload Ulang Bukti</a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($proofs !== []): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h5">Riwayat Semua Percobaan Upload</h2>
                  <span class="badge"><?= count($proofs) ?> Percobaan</span>
                </div>
                <div class="stack-xs">
                  <?php $attemptNo = count($proofs); ?>
                  <?php foreach ($proofs as $proof): ?>
                    <div class="card-muted stack-xs">
                      <div class="between">
                        <div class="cluster-sm">
                          <strong class="body-sm">Percobaan #<?= $attemptNo-- ?> — <?= e((string) ($proof['original_file_name'] ?: 'bukti-dp')) ?></strong>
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
                        <?php endif; ?>
                      </p>
                      <?php if ((string) $proof['status'] === 'rejected' && !empty($proof['rejection_reason'])): ?>
                        <p class="body-sm text-danger">
                          <strong>Alasan Penolakan:</strong> <?= nl2br(e((string) $proof['rejection_reason'])) ?>
                        </p>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <aside class="card stack-md">
            <h2 class="h5">Ringkasan Verifikasi DP</h2>
            <div class="kv-list">
              <div class="kv-row">
                <span class="kv-label">ID Order</span>
                <span class="kv-value">#<?= e($order['order_code']) ?></span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Layanan</span>
                <span class="kv-value"><?= e($order['service_title']) ?></span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Freelancer</span>
                <span class="kv-value"><?= e($order['freelancer_name']) ?></span>
              </div>
              <?php if ($payment !== null): ?>
                <div class="kv-row">
                  <span class="kv-label">Nominal DP</span>
                  <span class="kv-value price-text text-primary"><?= e(format_rupiah($payment['amount'])) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Status DP</span>
                  <span class="kv-value">
                    <span class="<?= e(get_payment_status_badge_class($paymentStatus)) ?>"><?= e(format_payment_status_label($paymentStatus)) ?></span>
                  </span>
                </div>
                <?php if (!empty($payment['verified_at'])): ?>
                  <div class="kv-row">
                    <span class="kv-label">Waktu Verifikasi</span>
                    <span class="kv-value"><?= e(date('d M Y, H:i', strtotime((string) $payment['verified_at']))) ?></span>
                  </div>
                <?php endif; ?>
              <?php endif; ?>
            </div>

            <hr class="divider" style="margin:4px 0;">
            <div class="stack-xs">
              <?php if ($paymentStatus === 'awaiting_payment'): ?>
                <a href="<?= e(app_url('client/dp-payment.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm btn-block">Upload Bukti DP</a>
              <?php endif; ?>
              <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm btn-block">Progres Pesanan</a>
              <a href="<?= e(app_url('client/agreement-review.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm btn-block">Lihat Agreement</a>
              <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-ghost btn-sm btn-block">Kembali ke Pesanan Saya</a>
            </div>
          </aside>
        </div>

        <?php if ($isLatestProofImage): ?>
          <div id="dp-proof-zoom-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="dp-proof-modal-title">
              <div class="modal-header">
                <h2 id="dp-proof-modal-title" class="h4">Bukti Transfer DP — #<?= e($order['order_code']) ?></h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <img
                src="<?= e($latestProofUrl) ?>"
                alt="Perbesaran bukti DP #<?= e($order['order_code']) ?>"
                style="border-radius:10px;border:1px solid var(--color-border);width:100%;max-height:70vh;object-fit:contain;"
              >
              <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Tutup</button>
                <a href="<?= e($latestProofDownloadUrl) ?>" class="btn btn-primary">Unduh File</a>
              </div>
            </div>
          </div>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>
