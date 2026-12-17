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
$payment = ($agreement !== null) ? ensure_dp_payment_for_order($orderId) : null;

// Refresh order jika ensure_dp_payment_for_order membatalkan pesanan yang melewati batas waktu 1x24 jam
$order = find_order_for_participant($orderId, $currentUserId) ?? $order;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentType = 'dp';

    if (($_POST['action'] ?? '') === 'select_payment_channel' && $payment !== null) {
        if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } else {
            $channelId = (int) ($_POST['payment_channel_id'] ?? 0);
            $res = assign_payment_channel_and_generate((int) $payment['id'], $currentUserId, $channelId);
            if ($res['ok']) {
                set_flash('success', $res['message']);
                redirect('client/dp-payment.php?order_id=' . $orderId);
            }
            $errors[] = $res['message'];
        }
    } else {
        require_once BASE_PATH . '/app/actions/payment/upload-proof.php';
    }

    if ($errors !== []) {
        $payment = ($agreement !== null) ? ensure_dp_payment_for_order($orderId) : null;
        $order = find_order_for_participant($orderId, $currentUserId) ?? $order;
    }
}

$proofs = ($payment !== null) ? find_payment_proofs_by_payment((int) $payment['id']) : [];
$latestProof = $proofs[0] ?? null;
$bankAccounts = get_platform_bank_accounts();

$flashSuccess = get_flash('success');
$flashError = get_flash('error');

$orderStatus = (string) $order['status'];
$paymentStatus = (string) ($payment['status'] ?? '');
$isRejectedReupload = ($paymentStatus === 'awaiting_payment')
    && $latestProof !== null
    && ((string) ($latestProof['status'] ?? '') === 'rejected');
$canUploadProof = ($payment !== null)
    && ($paymentStatus === 'awaiting_payment')
    && ($orderStatus === 'awaiting_dp_payment');

$reuploadDeadline = $isRejectedReupload
    ? ((string) ($latestProof['resubmit_due_at'] ?: ($payment['due_at'] ?? '')))
    : (string) ($payment['due_at'] ?? '');

$pageTitle = 'Pembayaran DP #' . $order['order_code'] . ' — FreelanceHub';
$activeClientMenu = 'orders';
$topbarBreadcrumb = 'Client Workspace › Pembayaran DP';
$topbarTitle = 'Pembayaran DP #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Pembayaran DP — Order #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Transfer DP ke rekening resmi platform lalu unggah bukti transfer agar Admin dapat memverifikasi sebelum pengerjaan dimulai.</p>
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
            <?php if ($agreement === null): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Agreement Belum Disetujui</h2>
                  <span class="badge badge-warning">Menunggu Agreement</span>
                </div>
                <p class="body-sm text-muted">
                  Pembayaran Down Payment (DP) baru dapat dilakukan setelah Anda meninjau dan menyetujui Agreement Form dari Freelancer <strong><?= e($order['freelancer_name']) ?></strong>.
                </p>
                <div class="cluster">
                  <a href="<?= e(app_url('client/agreement-review.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm">Buka Agreement Review</a>
                  <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-outline btn-sm">Kembali ke Pesanan Saya</a>
                </div>
              </div>

            <?php elseif ($paymentStatus === 'pending_verification'): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Bukti DP Sedang Diverifikasi Admin</h2>
                  <span class="<?= e(get_payment_status_badge_class($paymentStatus)) ?>">
                    <?= e(format_payment_status_label($paymentStatus)) ?>
                  </span>
                </div>
                <div class="alert alert-warning">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span class="body-sm">
                      Bukti transfer DP sebesar <strong><?= e(format_rupiah($payment['amount'])) ?></strong> telah diterima dan menunggu pemeriksaan Admin (maksimal <strong>1 × 24 jam</strong>). Keterlambatan pemeriksaan Admin tidak otomatis mengubah status menjadi terverifikasi.
                    </span>
                  </div>
                </div>
                <div class="cluster">
                  <a href="<?= e(app_url('client/dp-verification-status.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm">Lihat Status Verifikasi DP</a>
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Lihat Progres Pesanan</a>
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
                      Pembayaran DP sebesar <strong><?= e(format_rupiah($payment['amount'])) ?></strong> telah diverifikasi Admin<?= !empty($payment['verified_at']) ? ' pada ' . e(date('d M Y, H:i', strtotime((string) $payment['verified_at']))) : '' ?>. Pengerjaan oleh Freelancer sudah dimulai.
                    </span>
                  </div>
                </div>
                <div class="cluster">
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm">Pantau Progres Pesanan</a>
                  <a href="<?= e(app_url('client/dp-verification-status.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Detail Verifikasi DP</a>
                </div>
              </div>

            <?php elseif (in_array($paymentStatus, ['expired', 'cancelled'], true) || $orderStatus === 'cancelled'): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Pembayaran DP <?= $paymentStatus === 'expired' ? 'Kedaluwarsa' : 'Dibatalkan' ?></h2>
                  <span class="badge badge-danger"><?= $paymentStatus === 'expired' ? 'Expired' : 'Cancelled' ?></span>
                </div>
                <p class="body-sm text-muted">
                  <?php if ($paymentStatus === 'expired'): ?>
                    Batas waktu 1 × 24 jam untuk membayar dan mengunggah bukti DP telah berakhir sehingga pesanan ini dibatalkan otomatis sesuai aturan sistem.
                  <?php else: ?>
                    Pesanan ini telah dibatalkan sehingga pembayaran DP tidak lagi tersedia.
                  <?php endif; ?>
                </p>
                <div class="cluster">
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Lihat Detail Pesanan</a>
                  <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-ghost btn-sm">Kembali ke Pesanan Saya</a>
                </div>
              </div>

            <?php elseif ($canUploadProof): ?>
              <?php if ($isRejectedReupload): ?>
                <div class="alert alert-danger">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div class="stack-xs">
                      <strong class="body-sm">Bukti DP Sebelumnya Ditolak Admin — Harap Upload Ulang</strong>
                      <p class="body-sm">
                        <strong>Alasan Penolakan Admin:</strong> <?= nl2br(e((string) ($latestProof['rejection_reason'] ?? 'Bukti tidak sesuai.'))) ?>
                      </p>
                      <?php if ($reuploadDeadline !== ''): ?>
                        <span class="caption">
                          Batas upload ulang (1 × 24 jam): <strong><?= e(date('d M Y, H:i', strtotime($reuploadDeadline))) ?></strong>. Jika tidak diunggah ulang tepat waktu, pesanan akan dibatalkan.
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php else: ?>
                <div class="alert alert-warning">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span class="body-sm">
                      <strong>Batas Pembayaran DP: 1 × 24 jam</strong><?= $reuploadDeadline !== '' ? ' (sebelum <strong>' . e(date('d M Y, H:i', strtotime($reuploadDeadline))) . '</strong>)' : '' ?>. Pengerjaan oleh Freelancer baru dimulai setelah bukti DP diverifikasi oleh Admin.
                    </span>
                  </div>
                </div>
              <?php endif; ?>
              
              <?php
                $paymentType = 'dp';
                require BASE_PATH . '/app/includes/payment-va-qris-box.php';
              ?>

              <div class="card stack-md">
                <div class="between">
                  <div>
                    <span class="badge badge-warning mb-2">Opsi 2 &bull; Verifikasi Admin</span>
                    <h2 class="h4"><?= $isRejectedReupload ? 'Transfer Bank Manual (Upload Ulang Bukti DP)' : 'Transfer Bank Manual (Wajib Kirim Bukti)' ?></h2>
                  </div>
                  <span class="price-text h4"><?= e(format_rupiah($payment['amount'])) ?></span>
                </div>

                <div class="alert alert-info">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <span class="body-sm">
                      Jika memilih transfer bank manual, Anda <strong>wajib mengunggah bukti transfer</strong> di formulir di bawah ini agar pembayaran DP sebesar <strong><?= e(format_rupiah($payment['amount'])) ?></strong> dapat diperiksa dan diverifikasi Admin (maksimal <strong>1 &times; 24 jam</strong>).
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
                    <input id="dp-proof-file" name="payment_proof" type="file" class="sr-only" accept=".jpg,.jpeg,.png,.webp,.pdf" data-dropzone-input>
                    <span class="dropzone__icon">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    </span>
                    <strong class="body-sm">Unggah Bukti Transfer DP (Wajib untuk Transfer Manual) <span class="form-required">*</span></strong>
                    <p class="caption" data-dropzone-status>Seret &amp; lepas foto/PDF bukti transfer ke sini, atau klik untuk memilih file.</p>
                    <p class="caption">Maksimal 3 MB &bull; Format yang didukung: JPG/JPEG, PNG, WEBP, PDF.</p>
                  </div>

                  <div class="cluster">
                    <button type="submit" class="btn btn-primary"><?= $isRejectedReupload ? 'Kirim Ulang Bukti Transfer DP' : 'Kirim Bukti Transfer DP' ?></button>
                    <a href="<?= e(app_url('client/agreement-review.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline">Lihat Agreement</a>
                  </div>
                </form>
              </div>
              <script src="<?= e(app_url('assets/js/dropzone.js')) ?>"></script>

            <?php else: ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Status Pesanan: <?= e(format_order_status_label($orderStatus)) ?></h2>
                  <span class="<?= e(get_order_status_badge_class($orderStatus)) ?>"><?= e(format_order_status_label($orderStatus)) ?></span>
                </div>
                <p class="body-sm text-muted">Pembayaran DP untuk pesanan ini tidak sedang terbuka karena status pesanan saat ini adalah <strong><?= e(format_order_status_label($orderStatus)) ?></strong>.</p>
                <div class="cluster">
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Lihat Progres Pesanan</a>
                  <a href="<?= e(app_url('client/dp-verification-status.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost btn-sm">Status Verifikasi DP</a>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($proofs !== []): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h5">Riwayat Percobaan Upload Bukti DP</h2>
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
                        <a href="<?= e(app_url('pages/download-payment-proof.php?id=' . (int) $proof['id'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat Bukti</a>
                      </div>
                      <p class="caption text-muted">
                        <?= e(format_payment_file_size($proof['file_size'] !== null ? (int) $proof['file_size'] : null)) ?>
                        &bull; Diunggah <?= e(date('d M Y, H:i', strtotime((string) $proof['submitted_at']))) ?>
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
            <h2 class="h5">Ringkasan Tagihan DP</h2>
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
                  <span class="kv-label">Nominal DP</span>
                  <span class="kv-value price-text text-primary"><?= e(format_rupiah($agreement['dp_amount'])) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Sisa Pelunasan Nanti</span>
                  <span class="kv-value price-text"><?= e(format_rupiah($agreement['remaining_amount'])) ?></span>
                </div>
              <?php endif; ?>
              <?php if ($payment !== null): ?>
                <div class="kv-row">
                  <span class="kv-label">Status Pembayaran</span>
                  <span class="kv-value">
                    <span class="<?= e(get_payment_status_badge_class($paymentStatus)) ?>"><?= e(format_payment_status_label($paymentStatus)) ?></span>
                  </span>
                </div>
              <?php endif; ?>
            </div>

            <hr class="divider" style="margin:4px 0;">
            <div class="stack-xs">
              <a href="<?= e(app_url('client/dp-verification-status.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm btn-block">Status Verifikasi DP</a>
              <a href="<?= e(app_url('client/agreement-review.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm btn-block">Lihat Agreement Terkunci</a>
              <a href="<?= e(app_url('client/chat-negotiation.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost btn-sm btn-block">Chat Order</a>
              <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-ghost btn-sm btn-block">Kembali ke Pesanan Saya</a>
            </div>
          </aside>
        </div>
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>
