<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/agreements.php';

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

$latestAgreement = find_latest_agreement_by_order((int) $order['id']);
$errors = [];
$noteInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/client/respond-agreement.php';
}

$pageTitle = 'Agreement Review #' . $order['order_code'] . ' — FreelanceHub';
$activeClientMenu = 'orders';
$topbarBreadcrumb = 'Client Workspace › Agreement Review';
$topbarTitle = 'Agreement Review #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Agreement Review — Order #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Periksa ruang lingkup, deliverables, total harga, DP, pelunasan, dan tenggat sebelum menyetujui.</p>
          </div>
          <div class="cluster-sm">
            <a href="my-orders.php" class="btn btn-outline btn-sm">Kembali ke Pesanan Saya</a>
            <a href="chat-negotiation.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm">Chat Order</a>
          </div>
        </div>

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

        <?php if ($latestAgreement === null): ?>
          <div class="card stack-md">
            <div class="between">
              <h2 class="h4">Belum Ada Agreement</h2>
              <span class="<?= e(get_order_status_badge_class($order['status'])) ?>">
                <?= e(format_order_status_label($order['status'])) ?>
              </span>
            </div>
            <p class="body-sm text-muted">
              Freelancer <strong><?= e($order['freelancer_name']) ?></strong> belum mengirimkan Agreement Form untuk pesanan ini. Silakan lanjutkan negosiasi melalui chat order.
            </p>
            <div class="cluster">
              <a href="chat-negotiation.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-primary btn-sm">Buka Chat &amp; Negosiasi</a>
            </div>
          </div>

        <?php elseif ($latestAgreement['status'] === 'sent'): ?>
          <div class="split-main">
            <div class="card stack-md">
              <div class="between">
                <div>
                  <span class="caption">
                    Versi <?= (int) $latestAgreement['version_no'] ?> &bull;
                    Dikirim pada <?= e(date('d M Y, H:i', strtotime($latestAgreement['sent_at']))) ?>
                  </span>
                  <h2 class="h3">Agreement Form — <?= e($order['service_title']) ?></h2>
                </div>
                <span class="badge badge-warning">Pending Agreement</span>
              </div>

              <div class="alert alert-warning">
                <div class="alert-content">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                  <span class="body-sm">
                    <strong>Batas Respons: 3 × 24 jam</strong> — silakan respons sebelum
                    <strong><?= e(date('d M Y, H:i', strtotime($latestAgreement['expires_at']))) ?></strong>.
                  </span>
                </div>
              </div>

              <div class="kv-list">
                <div class="kv-row"><span class="kv-label">Client</span><span class="kv-value"><?= e($order['client_name']) ?></span></div>
                <div class="kv-row"><span class="kv-label">Freelancer</span><span class="kv-value"><?= e($order['freelancer_name']) ?></span></div>
                <div class="kv-row"><span class="kv-label">Estimasi Durasi / Tenggat</span><span class="kv-value"><?= (int) $latestAgreement['estimated_duration_days'] ?> hari kerja setelah DP Verified</span></div>
                <div class="kv-row"><span class="kv-label">Total Harga Final</span><span class="kv-value price-text">Rp<?= number_format((float) $latestAgreement['total_amount'], 0, ',', '.') ?></span></div>
                <div class="kv-row"><span class="kv-label">Nominal DP</span><span class="kv-value price-text">Rp<?= number_format((float) $latestAgreement['dp_amount'], 0, ',', '.') ?></span></div>
                <div class="kv-row"><span class="kv-label">Sisa Pelunasan</span><span class="kv-value price-text">Rp<?= number_format((float) $latestAgreement['remaining_amount'], 0, ',', '.') ?></span></div>
              </div>

              <div>
                <h3 class="h5 mb-2">Ruang Lingkup Pekerjaan</h3>
                <p class="body-sm text-muted"><?= nl2br(e($latestAgreement['scope_description'])) ?></p>
              </div>
              <div>
                <h3 class="h5 mb-2">Deliverables</h3>
                <p class="body-sm text-muted"><?= nl2br(e($latestAgreement['deliverables_description'])) ?></p>
              </div>
              <?php if (!empty($latestAgreement['terms'])): ?>
                <div>
                  <h3 class="h5 mb-2">Ketentuan Tambahan</h3>
                  <p class="body-sm text-muted"><?= nl2br(e($latestAgreement['terms'])) ?></p>
                </div>
              <?php endif; ?>

              <div class="cluster mt-2">
                <button type="button" class="btn btn-primary" data-modal-open="agree-confirm-modal">Setujui Agreement</button>
                <button type="button" class="btn btn-outline" data-modal-open="change-request-modal">Minta Perubahan</button>
                <a href="chat-negotiation.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-ghost">Kembali ke Chat</a>
              </div>
            </div>

            <aside class="card stack-sm">
              <h3 class="h5">Ringkasan Tahap Berikutnya</h3>
              <p class="body-sm text-muted">
                Setelah Agreement disetujui, ruang lingkup, harga, DP, dan tenggat akan terkunci, lalu Anda melanjutkan ke pembayaran DP sebesar
                <strong>Rp<?= number_format((float) $latestAgreement['dp_amount'], 0, ',', '.') ?></strong>.
              </p>
            </aside>
          </div>

          <div id="agree-confirm-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="agree-modal-title">
              <div class="modal-header">
                <h2 id="agree-modal-title" class="h4">Konfirmasi Persetujuan Agreement</h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
              </div>
              <p class="body-sm text-muted">
                Setelah disetujui, scope, harga total <strong>Rp<?= number_format((float) $latestAgreement['total_amount'], 0, ',', '.') ?></strong>,
                DP <strong>Rp<?= number_format((float) $latestAgreement['dp_amount'], 0, ',', '.') ?></strong>, dan tenggat
                <strong><?= (int) $latestAgreement['estimated_duration_days'] ?> hari kerja</strong> terkunci dan tidak dapat diubah.
              </p>
              <form method="POST" action="" class="modal-footer">
                <input type="hidden" name="action" value="approve">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Ya, Setujui Agreement</button>
              </form>
            </div>
          </div>

          <div id="change-request-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="change-modal-title">
              <div class="modal-header">
                <h2 id="change-modal-title" class="h4">Minta Perubahan Agreement</h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
              </div>
              <form method="POST" action="" class="stack-md">
                <input type="hidden" name="action" value="request_changes">
                <div class="form-field">
                  <label for="ag-change-note" class="form-label">Catatan Perubahan <span class="form-required">*</span></label>
                  <textarea id="ag-change-note" name="client_response_note" class="textarea" placeholder="Jelaskan bagian scope, harga, DP, atau tenggat yang ingin disesuaikan..." required><?= e($noteInput) ?></textarea>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                  <button type="submit" class="btn btn-primary">Kirim Permintaan Perubahan</button>
                </div>
              </form>
            </div>
          </div>

        <?php elseif ($latestAgreement['status'] === 'approved'): ?>
          <div class="card stack-md">
            <div class="between">
              <div class="cluster-sm">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <h2 class="h3">Agreement Terkunci (Read-Only) — #<?= e($order['order_code']) ?></h2>
              </div>
              <span class="<?= e(get_order_status_badge_class($order['status'])) ?>">
                <?= e(format_order_status_label($order['status'])) ?>
              </span>
            </div>
            <div class="alert alert-info">
              <div class="alert-content">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span class="body-sm">
                  Agreement versi <?= (int) $latestAgreement['version_no'] ?> telah disetujui pada
                  <strong><?= e(date('d M Y, H:i', strtotime($latestAgreement['approved_at']))) ?></strong> dan kini terkunci.
                </span>
              </div>
            </div>
            <div class="kv-list">
              <div class="kv-row"><span class="kv-label">Total Harga / DP / Pelunasan</span><span class="kv-value">Rp<?= number_format((float) $latestAgreement['total_amount'], 0, ',', '.') ?> / Rp<?= number_format((float) $latestAgreement['dp_amount'], 0, ',', '.') ?> / Rp<?= number_format((float) $latestAgreement['remaining_amount'], 0, ',', '.') ?></span></div>
              <div class="kv-row"><span class="kv-label">Tenggat Pengerjaan</span><span class="kv-value"><?= (int) $latestAgreement['estimated_duration_days'] ?> hari kerja sejak DP Verified (Terkunci)</span></div>
            </div>
            <div>
              <h3 class="h5 mb-2">Ruang Lingkup Pekerjaan</h3>
              <p class="body-sm text-muted"><?= nl2br(e($latestAgreement['scope_description'])) ?></p>
            </div>
            <div>
              <h3 class="h5 mb-2">Deliverables</h3>
              <p class="body-sm text-muted"><?= nl2br(e($latestAgreement['deliverables_description'])) ?></p>
            </div>
            <?php if ($order['status'] === 'awaiting_dp_payment'): ?>
              <div class="cluster">
                <a href="dp-payment.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-primary">Lanjut ke Pembayaran DP</a>
              </div>
            <?php endif; ?>
          </div>

        <?php elseif ($latestAgreement['status'] === 'change_requested'): ?>
          <div class="card stack-md">
            <div class="between">
              <h2 class="h4">Permintaan Perubahan Dikirim (Versi <?= (int) $latestAgreement['version_no'] ?>)</h2>
              <span class="badge badge-accent">Changes Requested</span>
            </div>
            <p class="body-sm text-muted">
              <strong>Catatan Anda:</strong>
              <?= nl2br(e($latestAgreement['client_response_note'] ?? '')) ?>
            </p>
            <p class="body-sm text-muted">Menunggu Freelancer mengirim ulang versi Agreement terbaru (dengan batas respons baru 3 × 24 jam).</p>
            <div class="cluster">
              <a href="chat-negotiation.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm">Lanjut Diskusi di Chat</a>
            </div>
          </div>

        <?php else: ?>
          <div class="card stack-md">
            <div class="between">
              <h2 class="h4">Agreement Kedaluwarsa (Versi <?= (int) $latestAgreement['version_no'] ?>)</h2>
              <span class="badge badge-danger">Expired</span>
            </div>
            <p class="body-sm text-muted">Batas waktu respons 3 × 24 jam telah terlewati. Silakan hubungi Freelancer di chat jika ingin meminta pengiriman ulang Agreement.</p>
            <div class="cluster">
              <a href="chat-negotiation.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm">Buka Chat Order</a>
            </div>
          </div>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>