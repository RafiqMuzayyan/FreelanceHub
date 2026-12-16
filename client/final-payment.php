<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/payment.php';
require_once BASE_PATH . '/app/functions/payment-simulator.php';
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
$dpPayment = find_payment_by_order_and_type($orderId, 'dp');
$payment = ($agreement !== null) ? ensure_final_payment_for_order($orderId) : null;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentType = 'final';

    if (($_POST['action'] ?? '') === 'select_payment_channel' && $payment !== null) {
        if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } else {
            $channelId = (int) ($_POST['payment_channel_id'] ?? 0);
            $res = assign_payment_channel_and_generate((int) $payment['id'], $currentUserId, $channelId);
            if ($res['ok']) {
                set_flash('success', $res['message']);
                redirect('client/final-payment.php?order_id=' . $orderId);
            }
            $errors[] = $res['message'];
        }
    } else {
        require_once BASE_PATH . '/app/actions/payment/upload-proof.php';
    }

    if ($errors !== []) {
        $payment = ($agreement !== null) ? ensure_final_payment_for_order($orderId) : null;
        $order = find_order_for_participant($orderId, $currentUserId) ?? $order;
    }
}

$proofs = ($payment !== null) ? find_payment_proofs_by_payment((int) $payment['id']) : [];
$latestProof = $proofs[0] ?? null;
$bankAccounts = get_platform_bank_accounts();

$flashSuccess = get_flash('success');
$flashError = get_flash('error');
$isUploadedNow = (($_GET['uploaded'] ?? '') === '1');

$orderStatus = (string) $order['status'];
$paymentStatus = (string) ($payment['status'] ?? '');
$refundStatus = (string) ($payment['refund_status'] ?? 'none');

$isRejectedReupload = ($paymentStatus === 'awaiting_payment')
    && $latestProof !== null
    && ((string) ($latestProof['status'] ?? '') === 'rejected');
$canUploadProof = ($payment !== null)
    && ($paymentStatus === 'awaiting_payment')
    && in_array($orderStatus, ['preview_submitted', 'awaiting_final_payment'], true);

$reuploadDeadline = $isRejectedReupload
    ? ((string) ($latestProof['resubmit_due_at'] ?: ($payment['due_at'] ?? '')))
    : (string) ($payment['due_at'] ?? '');
$isReuploadPastDue = $isRejectedReupload
    && $reuploadDeadline !== ''
    && strtotime($reuploadDeadline) <= time();

$imageMimes = ['image/jpeg', 'image/png', 'image/webp'];
$isLatestProofImage = $latestProof !== null
    && in_array((string) ($latestProof['mime_type'] ?? ''), $imageMimes, true);
$showLatestProofPreview = $latestProof !== null
    && in_array($paymentStatus, ['pending_verification', 'verified'], true);
$latestProofUrl = $latestProof !== null
    ? app_url('pages/download-payment-proof.php?id=' . (int) $latestProof['id'])
    : '';
$latestProofDownloadUrl = $latestProof !== null
    ? app_url('pages/download-payment-proof.php?id=' . (int) $latestProof['id'] . '&download=1')
    : '';

$pageTitle = 'Pelunasan #' . $order['order_code'] . ' — FreelanceHub';
$activeClientMenu = 'orders';
$topbarBreadcrumb = 'Client Workspace › Pelunasan';
$topbarTitle = 'Pelunasan #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Pelunasan (Final Payment) — Order #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Selesaikan pembayaran sisa tagihan agar Admin dapat membuka akses ke hasil pekerjaan final.</p>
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
              <span class="body-sm">Bukti pelunasan berhasil diunggah dan sedang menunggu verifikasi Admin (maksimal 1 × 24 jam).</span>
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

        <div class="split-main">
          <div class="stack-md">
            <?php if ($payment === null): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Pelunasan Belum Tersedia</h2>
                  <span class="<?= e(get_order_status_badge_class($orderStatus)) ?>"><?= e(format_order_status_label($orderStatus)) ?></span>
                </div>
                <p class="body-sm text-muted">
                  Tahap pelunasan baru terbuka setelah Freelancer <strong><?= e($order['freelancer_name']) ?></strong> mengirimkan Work Preview untuk ditinjau.
                </p>
                <div class="cluster">
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm">Lihat Progres Pesanan</a>
                  <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-outline btn-sm">Kembali ke Pesanan Saya</a>
                </div>
              </div>

            <?php elseif ($paymentStatus === 'verified'): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Pelunasan Terverifikasi</h2>
                  <span class="badge badge-success">Verified</span>
                </div>
                <div class="alert alert-success">
                  <div class="alert-content">
                    <span class="body-sm">
                      Pelunasan sebesar <strong><?= e(format_rupiah($payment['amount'])) ?></strong> telah diverifikasi Admin<?= !empty($payment['verified_at']) ? ' pada <strong>' . e(date('d M Y, H:i', strtotime((string) $payment['verified_at']))) . '</strong>' : '' ?>. Akses hasil pekerjaan final kini terbuka untuk Anda tinjau.
                    </span>
                  </div>
                </div>
                <div class="cluster">
                  <a href="<?= e(app_url('client/final-deliverables.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary">Buka Final Deliverables</a>
                  <a href="<?= e(app_url('client/work-preview.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline">Lihat Work Preview</a>
                </div>
              </div>

            <?php elseif ($paymentStatus === 'pending_verification'): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Bukti Pelunasan Menunggu Verifikasi Admin</h2>
                  <span class="badge badge-warning">Pending Verification</span>
                </div>
                <div class="alert alert-warning">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div class="stack-xs">
                      <span class="body-sm">
                        Admin memiliki waktu maksimal <strong>1 × 24 jam</strong> untuk memeriksa bukti pelunasan sebesar <strong><?= e(format_rupiah($payment['amount'])) ?></strong><?= ($latestProof !== null && !empty($latestProof['verification_due_at'])) ? ' (target verifikasi sebelum <strong>' . e(date('d M Y, H:i', strtotime((string) $latestProof['verification_due_at']))) . '</strong>)' : '' ?>.
                      </span>
                      <span class="caption text-muted">
                        File hasil final tetap terkunci sampai Admin menyatakan pembayaran terverifikasi. Keterlambatan pemeriksaan Admin tidak otomatis mengubah status menjadi terverifikasi.
                      </span>
                    </div>
                  </div>
                </div>
                <div class="cluster">
                  <a href="<?= e(app_url('client/work-preview.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Lihat Work Preview</a>
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost btn-sm">Lihat Progres Pesanan</a>
                </div>
              </div>

            <?php elseif ($canUploadProof): ?>
              <?php if ($isRejectedReupload): ?>
                <div class="alert alert-danger">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div class="stack-xs">
                      <strong class="body-sm">Bukti Pelunasan Sebelumnya Ditolak Admin — Harap Upload Ulang</strong>
                      <p class="body-sm">
                        <strong>Alasan Penolakan Admin:</strong> <?= nl2br(e((string) ($latestProof['rejection_reason'] ?? 'Bukti tidak sesuai.'))) ?>
                      </p>
                      <?php if ($reuploadDeadline !== ''): ?>
                        <span class="caption">
                          Batas upload ulang (1 × 24 jam): <strong><?= e(date('d M Y, H:i', strtotime($reuploadDeadline))) ?></strong>.
                          <?= $isReuploadPastDue ? 'Batas waktu upload ulang telah terlewat — file hasil final tetap terkunci sampai bukti pelunasan yang valid diverifikasi.' : '' ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php else: ?>
                <div class="alert alert-info">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <span class="body-sm">
                      Pastikan Anda sudah memeriksa <a href="<?= e(app_url('client/work-preview.php?order_id=' . (int) $order['id'])) ?>" class="text-primary"><strong>Work Preview</strong></a> terlebih dahulu. Link hasil final tetap terkunci sampai bukti pelunasan diverifikasi oleh Admin (maksimal 1 × 24 jam).
                    </span>
                  </div>
                </div>
              <?php endif; ?>

              <?php
                $paymentType = 'final';
                require BASE_PATH . '/app/includes/payment-va-qris-box.php';
              ?>
              <div class="card stack-md">
                <div class="between">
                  <div>
                    <span class="badge badge-warning mb-2">Opsi 2 &bull; Verifikasi Admin</span>
                    <h2 class="h4"><?= $isRejectedReupload ? 'Transfer Bank Manual (Upload Ulang Bukti Pelunasan)' : 'Transfer Bank Manual (Wajib Kirim Bukti)' ?></h2>
                  </div>
                  <span class="price-text h4"><?= e(format_rupiah($payment['amount'])) ?></span>
                </div>

                <div class="alert alert-info">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <span class="body-sm">
                      Jika memilih transfer bank manual, Anda <strong>wajib mengunggah bukti transfer</strong> pelunasan sebesar <strong><?= e(format_rupiah($payment['amount'])) ?></strong> di bawah ini agar Admin dapat memverifikasi dan membuka akses hasil akhir (maksimal <strong>1 &times; 24 jam</strong>).
                    </span>
                  </div>
                </div>

                <div class="stack-xs">
                  <span class="caption text-muted">Rekening Resmi Platform (Transfer sesuai nominal tepat):</span>
                  <?php foreach ($bankAccounts as $bank): ?>
                    <div class="file-row">
                      <div>
                        <strong class="body-sm"><?= e($bank['bank_name']) ?></strong>
                        <p class="caption text-muted">a.n. <?= e($bank['account_holder']) ?></p>
                      </div>
                      <strong class="body-sm"><code><?= e($bank['account_number']) ?></code></strong>
                    </div>
                  <?php endforeach; ?>
                </div>

                <hr class="divider" style="margin:4px 0;">

                <form class="stack-md" method="POST" action="" enctype="multipart/form-data">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="upload_payment_proof">

                  <div class="dropzone" data-dropzone tabindex="0" role="button" style="cursor: pointer;">
                    <input id="final-proof-file" name="payment_proof" type="file" class="sr-only" accept=".jpg,.jpeg,.png,.webp,.pdf" data-dropzone-input>
                    <span class="dropzone__icon">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    </span>
                    <strong class="body-sm">Unggah Bukti Transfer Pelunasan (Wajib untuk Transfer Manual) <span class="form-required">*</span></strong>
                    <p class="caption" data-dropzone-status>Seret &amp; lepas foto/PDF bukti pelunasan ke sini, atau klik untuk memilih file.</p>
                    <p class="caption">Maksimal 3 MB &bull; Format yang didukung: JPG/JPEG, PNG, WEBP, PDF.</p>
                  </div>

                  <div class="cluster">
                    <button type="submit" class="btn btn-primary"><?= $isRejectedReupload ? 'Kirim Ulang Bukti Pelunasan' : 'Kirim Bukti Pelunasan' ?></button>
                    <a href="<?= e(app_url('client/work-preview.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline">Kembali ke Work Preview</a>
                  </div>
                </form>
              </div>
              <script src="<?= e(app_url('assets/js/dropzone.js')) ?>"></script>

            <?php else: ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Pelunasan Tidak Tersedia Saat Ini</h2>
                  <span class="<?= e(get_order_status_badge_class($orderStatus)) ?>"><?= e(format_order_status_label($orderStatus)) ?></span>
                </div>
                <p class="body-sm text-muted">
                  <?php if ($orderStatus === 'disputed'): ?>
                    Pesanan sedang dalam status <strong>Sengketa (Disputed)</strong> sehingga pembayaran dibekukan hingga Admin mengeluarkan keputusan.
                  <?php elseif ($orderStatus === 'cancellation_review'): ?>
                    Pesanan sedang dalam peninjauan pembatalan oleh Admin.
                  <?php elseif ($orderStatus === 'cancelled'): ?>
                    Pesanan ini telah dibatalkan.
                  <?php else: ?>
                    Status pesanan saat ini adalah <strong><?= e(format_order_status_label($orderStatus)) ?></strong>.
                  <?php endif; ?>
                </p>
                <div class="cluster">
                  <?php if ($orderStatus === 'disputed'): ?>
                    <a href="<?= e(app_url('client/dispute.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-danger-outline btn-sm">Lihat Status Dispute</a>
                  <?php endif; ?>
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Lihat Progres Pesanan</a>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($payment !== null && $refundStatus !== 'none'): ?>
              <div class="card stack-sm">
                <div class="between">
                  <h2 class="h4">Informasi Refund Pelunasan</h2>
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
                      <span class="kv-label">Alasan / Catatan</span>
                      <span class="kv-value"><?= e((string) $payment['refund_reason']) ?></span>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($showLatestProofPreview): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Bukti Pelunasan Terbaru</h2>
                  <span class="<?= e(get_proof_status_badge_class((string) $latestProof['status'])) ?>">
                    <?= e(format_proof_status_label((string) $latestProof['status'])) ?>
                  </span>
                </div>

                <?php if ($isLatestProofImage): ?>
                  <img
                    src="<?= e($latestProofUrl) ?>"
                    alt="Bukti pelunasan Order #<?= e($order['order_code']) ?>"
                    style="border-radius:12px;border:1px solid var(--color-border);width:100%;max-height:420px;object-fit:contain;background:var(--color-bg);"
                  >
                <?php else: ?>
                  <div class="file-row">
                    <div>
                      <strong class="body-sm"><?= e((string) ($latestProof['original_file_name'] ?: 'Bukti Pelunasan (PDF)')) ?></strong>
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
                    <button type="button" class="btn btn-outline btn-sm" data-modal-open="final-proof-zoom-modal">Perbesar Bukti</button>
                  <?php endif; ?>
                  <a href="<?= e($latestProofDownloadUrl) ?>" class="btn btn-outline btn-sm">Unduh Bukti</a>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($proofs !== []): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h5">Riwayat Percobaan Upload Bukti Pelunasan</h2>
                  <span class="badge"><?= count($proofs) ?> Percobaan</span>
                </div>
                <div class="stack-xs">
                  <?php $attemptNo = count($proofs); ?>
                  <?php foreach ($proofs as $proof): ?>
                    <div class="card-muted stack-xs">
                      <div class="between">
                        <div class="cluster-sm">
                          <strong class="body-sm">Percobaan #<?= $attemptNo-- ?> — <?= e((string) ($proof['original_file_name'] ?: 'bukti-pelunasan')) ?></strong>
                          <span class="<?= e(get_proof_status_badge_class((string) $proof['status'])) ?>">
                            <?= e(format_proof_status_label((string) $proof['status'])) ?>
                          </span>
                        </div>
                        <a href="<?= e(app_url('pages/download-payment-proof.php?id=' . (int) $proof['id'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat Bukti</a>
                      </div>
                      <p class="caption text-muted">
                        <?= e(format_payment_file_size($proof['file_size'] !== null ? (int) $proof['file_size'] : null)) ?>
                        &bull; Diunggah <?= e(date('d M Y, H:i', strtotime((string) $proof['submitted_at']))) ?>
                        <?php if (!empty($proof['reviewed_at'])): ?>
                          &bull; Diperiksa <?= e(date('d M Y, H:i', strtotime((string) $proof['reviewed_at']))) ?>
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
            <h2 class="h5">Ringkasan Pelunasan</h2>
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
              <?php if ($agreement !== null): ?>
                <div class="kv-row">
                  <span class="kv-label">Total Agreement</span>
                  <span class="kv-value price-text"><?= e(format_rupiah($agreement['total_amount'])) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">DP <?= ($dpPayment !== null && $dpPayment['status'] === 'verified') ? 'Verified' : '' ?></span>
                  <span class="kv-value price-text"><?= e(format_rupiah($agreement['dp_amount'])) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Sisa Pelunasan</span>
                  <span class="kv-value price-text text-primary"><?= e(format_rupiah($agreement['remaining_amount'])) ?></span>
                </div>
              <?php endif; ?>
              <?php if ($payment !== null): ?>
                <div class="kv-row">
                  <span class="kv-label">Status Pelunasan</span>
                  <span class="kv-value">
                    <span class="<?= e(get_payment_status_badge_class($paymentStatus)) ?>"><?= e(format_payment_status_label($paymentStatus)) ?></span>
                  </span>
                </div>
              <?php endif; ?>
            </div>

            <hr class="divider" style="margin:4px 0;">
            <div class="stack-xs">
              <a href="<?= e(app_url('client/work-preview.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm btn-block">Lihat Work Preview</a>
              <?php if (in_array($orderStatus, ['awaiting_client_approval', 'revision_requested', 'completed'], true)): ?>
                <a href="<?= e(app_url('client/final-deliverables.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm btn-block">Buka Final Deliverables</a>
              <?php endif; ?>
              <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm btn-block">Progres Pesanan</a>
              <a href="<?= e(app_url('client/chat-negotiation.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost btn-sm btn-block">Chat Order</a>
              <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-ghost btn-sm btn-block">Kembali ke Pesanan Saya</a>
            </div>
          </aside>
        </div>

        <?php if ($showLatestProofPreview && $isLatestProofImage): ?>
          <div id="final-proof-zoom-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="final-proof-modal-title">
              <div class="modal-header">
                <h2 id="final-proof-modal-title" class="h4">Bukti Pelunasan — #<?= e($order['order_code']) ?></h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <img
                src="<?= e($latestProofUrl) ?>"
                alt="Perbesaran bukti pelunasan #<?= e($order['order_code']) ?>"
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
