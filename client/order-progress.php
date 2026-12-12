<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/agreements.php';
require_once BASE_PATH . '/app/functions/order-updates.php';

if (!is_logged_in()) {
    http_response_code(401);
    exit('Silakan login terlebih dahulu.');
}

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if ($orderId === false || $orderId === null || $orderId < 1) {
    http_response_code(404);
    exit;
}

$currentUserId = (int) $_SESSION['user']['id'];
$order = find_order_for_participant($orderId, $currentUserId);

if ($order === null || $currentUserId !== (int) $order['client_id']) {
    http_response_code(404);
    exit;
}

$errors = [];
$oldCancelReason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/client/request-cancellation.php';
}

$agreement = find_latest_agreement_by_order((int) $order['id']);
$progressUpdates = find_order_updates_by_type((int) $order['id'], 'progress');
$cancellationInfo = find_order_cancellation_info((int) $order['id']);
$status = (string) $order['status'];
$currentStep = get_order_progress_step($status);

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

$timelineItems = [
    1 => [
        'title' => 'Agreement Disetujui',
        'desc' => $agreement !== null
            ? 'Total Rp' . number_format((float) $agreement['total_amount'], 0, ',', '.')
                . ' • DP Rp' . number_format((float) $agreement['dp_amount'], 0, ',', '.')
                . ' • Tenggat ' . (int) $agreement['estimated_duration_days'] . ' hari kerja'
            : 'Menunggu Agreement disetujui.',
    ],
    2 => [
        'title' => 'DP Diverifikasi Admin',
        'desc' => $agreement !== null
            ? 'Pembayaran DP Rp' . number_format((float) $agreement['dp_amount'], 0, ',', '.') . ' diverifikasi Admin.'
            : 'Menunggu verifikasi pembayaran DP.',
    ],
    3 => [
        'title' => 'Pengerjaan Berjalan (In Progress)',
        'desc' => 'Freelancer ' . $order['freelancer_name'] . ' mengerjakan pesanan sesuai Agreement.',
    ],
    4 => [
        'title' => 'Preview Dikirim',
        'desc' => 'Freelancer mengirim preview hasil kerja untuk ditinjau Client.',
    ],
    5 => [
        'title' => 'Pelunasan & Verifikasi Admin',
        'desc' => $agreement !== null
            ? 'Sisa pelunasan Rp' . number_format((float) $agreement['remaining_amount'], 0, ',', '.') . ' dibayar setelah preview ditinjau.'
            : 'Sisa pelunasan dibayar setelah preview ditinjau.',
    ],
    6 => [
        'title' => 'File Final Dibuka & Approval Client',
        'desc' => 'Client dapat menyetujui hasil final atau meminta maksimal 2 revisi minor.',
    ],
    7 => [
        'title' => 'Completed',
        'desc' => 'Pesanan selesai dan siap diberi rating.',
    ],
];

$pageTitle = 'Progres Pesanan #' . $order['order_code'] . ' — FreelanceHub';
$activeClientMenu = 'orders';
$topbarBreadcrumb = 'Client Workspace › Progres Pesanan';
$topbarTitle = 'Progres Pesanan #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Progres Pesanan — #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Ringkasan timeline tahapan serta catatan progres opsional dari Freelancer (tanpa persentase).</p>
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

        <?php if ($status === 'overdue'): ?>
          <div class="card stack-md mb-4">
            <div class="between">
              <h2 class="h3">Pesanan Melewati Tenggat (Overdue)</h2>
              <span class="badge badge-danger">Overdue</span>
            </div>
            <div class="alert alert-danger">
              <div class="alert-content">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span class="body-sm">Tenggat Agreement terkunci telah terlewati dan Freelancer belum menyerahkan hasil. Tidak ada perpanjangan deadline otomatis.</span>
              </div>
            </div>
            <div class="cluster">
              <a href="chat-negotiation.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline">Minta Penjelasan via Chat</a>
              <button type="button" class="btn btn-danger" data-modal-open="cancel-order-modal">Ajukan Pembatalan ke Admin</button>
            </div>
          </div>
        <?php elseif ($status === 'cancellation_review'): ?>
          <div class="card stack-md mb-4">
            <div class="between">
              <h2 class="h3">Permohonan Pembatalan Sedang Ditinjau Admin</h2>
              <span class="badge badge-warning">Menunggu Keputusan Admin</span>
            </div>
            <?php if ($cancellationInfo !== null && !empty($cancellationInfo['cancellation_reason'])): ?>
              <div class="card-muted stack-xs">
                <strong class="body-sm">Alasan Pembatalan:</strong>
                <p class="body-sm text-muted"><?= nl2br(e((string) $cancellationInfo['cancellation_reason'])) ?></p>
                <?php if (!empty($cancellationInfo['cancellation_requested_at'])): ?>
                  <span class="caption text-muted">Diajukan <?= e(date('d M Y, H:i', strtotime((string) $cancellationInfo['cancellation_requested_at']))) ?></span>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php elseif ($status === 'cancelled'): ?>
          <div class="card stack-md mb-4">
            <div class="between">
              <h2 class="h3">Pesanan Dibatalkan</h2>
              <span class="badge badge-danger">Cancelled</span>
            </div>
            <p class="body-sm text-muted">Pesanan ini telah dibatalkan. Silakan cek detail keputusan dan status refund DP pada halaman Riwayat Transaksi.</p>
            <?php if ($cancellationInfo !== null && !empty($cancellationInfo['cancellation_reason'])): ?>
              <div class="card-muted stack-xs">
                <strong class="body-sm">Alasan Pembatalan:</strong>
                <p class="body-sm text-muted"><?= nl2br(e((string) $cancellationInfo['cancellation_reason'])) ?></p>
              </div>
            <?php endif; ?>
            <?php if ($cancellationInfo !== null && !empty($cancellationInfo['cancellation_decision_note'])): ?>
              <div class="card-muted stack-xs">
                <strong class="body-sm">Catatan Keputusan Admin:</strong>
                <p class="body-sm text-muted"><?= nl2br(e((string) $cancellationInfo['cancellation_decision_note'])) ?></p>
              </div>
            <?php endif; ?>
            <a href="transaction-history-rating.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm" style="align-self:flex-start;">Lihat Status Refund di Riwayat Transaksi</a>
          </div>
        <?php endif; ?>

        <div class="split-main">
          <div class="stack-lg">
            <div class="card">
              <h2 class="h4 mb-4">Timeline Status Pesanan</h2>
              <div class="timeline">
                <?php foreach ($timelineItems as $stepNo => $step): ?>
                  <?php
                    $itemClass = '';
                    if ($currentStep > $stepNo || ($currentStep === 7 && $stepNo === 7)) {
                        $itemClass = ' is-done';
                    } elseif ($currentStep === $stepNo) {
                        $itemClass = ' is-current';
                    }
                  ?>
                  <div class="timeline-item<?= $itemClass ?>">
                    <span class="timeline-dot">
                      <?php if ($itemClass === ' is-done'): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                      <?php endif; ?>
                    </span>
                    <div>
                      <strong class="body-sm"><?= e($step['title']) ?></strong>
                      <p class="caption"><?= e($step['desc']) ?></p>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="card stack-md">
              <div class="between">
                <h2 class="h4">Update Progres Freelancer (Opsional, Tanpa Persentase)</h2>
                <span class="badge"><?= count($progressUpdates) ?> Update</span>
              </div>

              <?php if ($progressUpdates === []): ?>
                <p class="body-sm text-muted">Belum ada catatan progres dari Freelancer <?= e($order['freelancer_name']) ?>.</p>
              <?php else: ?>
                <?php foreach ($progressUpdates as $item): ?>
                  <div class="card-muted stack-xs">
                    <div class="between">
                      <strong class="body-sm">Update <?= (int) $item['version_no'] ?></strong>
                      <span class="caption"><?= e(date('d M Y, H:i', strtotime($item['created_at']))) ?></span>
                    </div>
                    <p class="body-sm text-muted"><?= nl2br(e((string) $item['message'])) ?></p>
                    <?php if (!empty($item['file_path'])): ?>
                      <div class="file-row">
                        <span class="caption">
                          <?= e($item['original_file_name'] ?? 'Lampiran') ?>
                          (<?= e(format_file_size($item['file_size'] !== null ? (int) $item['file_size'] : null)) ?>)
                        </span>
                        <a href="<?= e(app_url('pages/download-update.php?id=' . (int) $item['id'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat / Unduh</a>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

          <aside class="card stack-sm">
            <h2 class="h5">Navigasi Cepat Order</h2>
            <a href="chat-negotiation.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm btn-block">Tanya Lewat Chat Order</a>
            <a href="agreement-review.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm btn-block">Lihat Agreement Terkunci</a>
            <a href="work-preview.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-primary btn-sm btn-block">Lihat Work Preview</a>
            <a href="dispute.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-danger-outline btn-sm btn-block">Ajukan Dispute</a>
            <?php if ($canRequestCancel): ?>
              <button type="button" class="btn btn-danger-outline btn-sm btn-block" data-modal-open="cancel-order-modal">
                <?= $isDirectCancel ? 'Batalkan Pesanan' : 'Ajukan Pembatalan' ?>
              </button>
            <?php endif; ?>
            <a href="my-orders.php" class="btn btn-ghost btn-sm btn-block">Kembali ke Pesanan Saya</a>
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
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>