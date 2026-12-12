<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';

if (!is_logged_in()) {
    http_response_code(401);
    exit('Silakan login terlebih dahulu.');
}

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if ($orderId === false || $orderId === null || $orderId < 1) {
    http_response_code(404);
    exit;
}

$freelancerId = (int) $_SESSION['user']['id'];
$order = find_order_detail_for_freelancer($orderId, $freelancerId);

if ($order === null) {
    http_response_code(404);
    exit;
}

$errors = [];
$oldCancelReason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/freelancer/request-cancellation.php';
}

$cancellationInfo = find_order_cancellation_info((int) $order['id']);
$status = (string) $order['status'];

$directCancelStatuses = ['negotiation', 'waiting_agreement', 'awaiting_dp_payment'];
$reviewCancelStatuses = [
    'dp_verification',
    'in_progress',
    'overdue',
    'preview_submitted',
    'awaiting_final_payment',
    'final_verification',
    'awaiting_client_approval',
    'revision_requested',
];

$isDirectCancel = in_array($status, $directCancelStatuses, true);
$canRequestCancel = $isDirectCancel || in_array($status, $reviewCancelStatuses, true);
$cancelFeedback = (string) ($_GET['cancel'] ?? '');

$pageTitle = 'Detail Order #' . $order['order_code'] . ' — FreelanceHub';
$activeFreelancerMenu = 'orders';
$topbarBreadcrumb = 'Freelancer Workspace › Detail Order';
$topbarTitle = 'Detail Order #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Detail Order — #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Informasi lengkap kebutuhan Client, status pesanan, Agreement, dan tenggat pengerjaan.</p>
          </div>
          <span class="<?= e(get_order_status_badge_class($status)) ?>">
            <span class="badge-dot"></span><?= e(format_order_status_label($status)) ?>
          </span>
        </div>

        <?php if ($cancelFeedback === 'cancelled'): ?>
          <div class="alert alert-warning mb-4">
            <div class="alert-content">
              <span class="body-sm">Pesanan berhasil dibatalkan sebelum verifikasi DP.</span>
            </div>
          </div>
        <?php elseif ($cancelFeedback === 'cancellation_review'): ?>
          <div class="alert alert-warning mb-4">
            <div class="alert-content">
              <span class="body-sm">Permohonan pembatalan telah dikirim. Pesanan kini berstatus <strong>Peninjauan Pembatalan</strong> menunggu keputusan Admin.</span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
          <div class="alert alert-danger mb-4">
            <div class="alert-content">
              <ul class="body-sm" style="margin:0; padding-left:18px;">
                <?php foreach ($errors as $error): ?>
                  <li><?= e($error) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <div class="split-main">
          <div class="stack-lg">
            <?php if (in_array($status, ['cancellation_review', 'cancelled'], true) && $cancellationInfo !== null): ?>
              <div class="card stack-sm">
                <div class="between">
                  <h2 class="h4">
                    <?= $status === 'cancellation_review' ? 'Permohonan Pembatalan Sedang Ditinjau Admin' : 'Pesanan Dibatalkan' ?>
                  </h2>
                  <span class="badge <?= $status === 'cancellation_review' ? 'badge-warning' : 'badge-danger' ?>">
                    <?= $status === 'cancellation_review' ? 'Menunggu Keputusan Admin' : 'Cancelled' ?>
                  </span>
                </div>
                <?php if (!empty($cancellationInfo['cancellation_reason'])): ?>
                  <div class="card-muted stack-xs">
                    <strong class="body-sm">Alasan Pembatalan:</strong>
                    <p class="body-sm text-muted"><?= nl2br(e((string) $cancellationInfo['cancellation_reason'])) ?></p>
                    <?php if (!empty($cancellationInfo['cancellation_requested_at'])): ?>
                      <span class="caption text-muted">Diajukan <?= e(date('d M Y, H:i', strtotime((string) $cancellationInfo['cancellation_requested_at']))) ?></span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
                <?php if (!empty($cancellationInfo['cancellation_decision_note'])): ?>
                  <div class="card-muted stack-xs">
                    <strong class="body-sm">Catatan Keputusan Admin:</strong>
                    <p class="body-sm text-muted"><?= nl2br(e((string) $cancellationInfo['cancellation_decision_note'])) ?></p>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <div class="card stack-md">
              <h2 class="h4">Ringkasan Kebutuhan Client</h2>
              <div class="kv-list">
                <div class="kv-row">
                  <span class="kv-label">ID Order</span>
                  <span class="kv-value">#<?= e($order['order_code']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Client</span>
                  <span class="kv-value"><?= e($order['client_name']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Layanan Dipilih</span>
                  <span class="kv-value"><?= e($order['service_title']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Harga Awal Layanan</span>
                  <span class="kv-value">
                    <?php if ($order['starting_price'] !== null): ?>
                      Rp<?= number_format((float) $order['starting_price'], 0, ',', '.') ?>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Tenggat Pengerjaan</span>
                  <span class="kv-value">
                    <?php if (!empty($order['work_deadline_at'])): ?>
                      <?= e(date('d M Y, H:i', strtotime($order['work_deadline_at']))) ?>
                    <?php else: ?>
                      Menunggu Agreement
                    <?php endif; ?>
                  </span>
                </div>
              </div>

              <div>
                <strong class="body-sm">Detail Kebutuhan Client:</strong>
                <p class="body-sm text-muted mt-1"><?= nl2br(e($order['requirements'])) ?></p>
              </div>
            </div>

            <div class="card stack-sm">
              <h2 class="h4">Riwayat Status</h2>
              <ul class="stack-xs body-sm text-muted">
                <li>&bull; <?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?>: Order Request diterima (<?= e(format_order_status_label($status)) ?>)</li>
                <?php if (!empty($order['work_started_at'])): ?>
                  <li>&bull; <?= e(date('d M Y, H:i', strtotime($order['work_started_at']))) ?>: Pengerjaan dimulai</li>
                <?php endif; ?>
                <?php if (!empty($cancellationInfo['cancelled_at'])): ?>
                  <li>&bull; <?= e(date('d M Y, H:i', strtotime((string) $cancellationInfo['cancelled_at']))) ?>: Pesanan dibatalkan</li>
                <?php endif; ?>
              </ul>
            </div>
          </div>

          <aside class="card stack-sm">
            <h2 class="h5">Tindakan Order</h2>
            <?php foreach (get_freelancer_order_actions($order) as $action): ?>
              <?php if ($action['label'] !== 'Buka Detail'): ?>
                <a href="<?= e($action['href']) ?>" class="<?= e(str_replace('btn-sm', 'btn-sm btn-block', $action['class'])) ?>">
                  <?= e($action['label']) ?>
                </a>
              <?php endif; ?>
            <?php endforeach; ?>
            <a href="incoming-orders.php" class="btn btn-outline btn-sm btn-block">Kembali ke Pesanan Masuk</a>

            <?php if ($canRequestCancel): ?>
              <hr class="divider" style="margin:6px 0;">
              <button type="button" class="btn btn-danger-outline btn-sm btn-block" data-modal-open="cancel-order-modal">
                <?= $isDirectCancel ? 'Batalkan Pesanan' : 'Ajukan Pembatalan' ?>
              </button>
            <?php endif; ?>

            <hr class="divider" style="margin:6px 0;">
            <p class="caption">Aturan pembatalan: Sebelum DP diverifikasi, pembatalan dapat dilakukan dengan alasan jelas. Setelah DP diverifikasi, pembatalan harus melalui Admin.</p>
          </aside>
        </div>

        <?php if ($canRequestCancel): ?>
          <div id="cancel-order-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="cancel-modal-title">
              <div class="modal-header">
                <h2 id="cancel-modal-title" class="h4"><?= $isDirectCancel ? 'Batalkan Pesanan' : 'Ajukan Pembatalan Pesanan' ?></h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <form class="stack-md" method="POST" action="">
                <input type="hidden" name="action" value="request_cancellation">

                <div class="alert alert-warning">
                  <div class="alert-content">
                    <span class="body-sm">
                      <?php if ($isDirectCancel): ?>
                        Karena DP belum diverifikasi, pembatalan akan langsung mengubah status pesanan menjadi <strong>Dibatalkan</strong>.
                      <?php else: ?>
                        Karena DP sudah masuk/diverifikasi, permohonan ini akan mengubah status pesanan menjadi <strong>Peninjauan Pembatalan</strong> untuk diputuskan oleh Admin.
                      <?php endif; ?>
                    </span>
                  </div>
                </div>

                <div class="form-field">
                  <label for="cancel-reason" class="form-label">Alasan Pembatalan <span class="form-required">*</span></label>
                  <textarea
                    id="cancel-reason"
                    name="cancellation_reason"
                    class="textarea"
                    maxlength="1500"
                    placeholder="Jelaskan alasan pembatalan secara jelas dan objektif (minimal 15 karakter)..."
                    required
                  ><?= e($oldCancelReason) ?></textarea>
                </div>

                <div class="modal-footer">
                  <button type="button" class="btn btn-outline" data-modal-close>Tutup</button>
                  <button type="submit" class="btn btn-danger">
                    <?= $isDirectCancel ? 'Konfirmasi Batalkan' : 'Kirim Permohonan Pembatalan' ?>
                  </button>
                </div>
              </form>
            </div>
          </div>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/freelancer-layout-end.php'; ?>