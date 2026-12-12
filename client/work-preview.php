<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/functions/orders.php';
require_once __DIR__ . '/../app/functions/order-helpers.php';
require_once __DIR__ . '/../app/functions/agreements.php';
require_once __DIR__ . '/../app/functions/order-updates.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('client');

$currentUserId = (int) ($_SESSION['user']['id'] ?? 0);
$orderId = (int) ($_GET['order_id'] ?? 0);

if ($orderId <= 0) {
    redirect('client/my-orders.php');
}

$order = find_order_for_participant($orderId, $currentUserId);
if ($order === null || (int) $order['client_id'] !== $currentUserId) {
    abort_forbidden();
}

$agreement = find_latest_agreement_by_order($orderId);
$previews = find_order_updates_by_type($orderId, 'preview');

// Pastikan versi terbaru selalu di urutan pertama berdasarkan version_no lalu id
usort($previews, static function (array $a, array $b): int {
    $versionCompare = ((int) ($b['version_no'] ?? 0)) <=> ((int) ($a['version_no'] ?? 0));
    if ($versionCompare !== 0) {
        return $versionCompare;
    }
    return ((int) $b['id']) <=> ((int) $a['id']);
});

$latestPreview = $previews[0] ?? null;
$olderPreviews = count($previews) > 1 ? array_slice($previews, 1) : [];

$imageMimes = ['image/jpeg', 'image/png', 'image/webp'];
$isImagePreview = $latestPreview !== null
    && in_array((string) ($latestPreview['mime_type'] ?? ''), $imageMimes, true);

$latestPreviewUrl = $latestPreview !== null
    ? app_url('pages/download-update.php?id=' . (int) $latestPreview['id'])
    : '';

$status = (string) $order['status'];
$statusLabel = format_order_status_label($status);
$statusBadgeClass = get_order_status_badge_class($status);

$canGoToFinalPayment = in_array($status, ['preview_submitted', 'awaiting_final_payment'], true);
$canOpenFinalDeliverables = in_array($status, ['awaiting_client_approval', 'revision_requested', 'completed'], true);

$pageTitle = 'Work Preview — ' . $order['order_code'] . ' — FreelanceHub';
$activeClientMenu = 'my-orders';
$topbarBreadcrumb = 'Client Workspace › Work Preview';
$topbarTitle = 'Work Preview';

require_once BASE_PATH . '/app/includes/header.php';
require_once __DIR__ . '/../app/includes/client-layout-start.php';
?>

<div class="between mb-6">
  <div>
    <h1 class="h2">Work Preview — Order <?= e($order['order_code']) ?></h1>
    <p class="body-sm text-muted">Tinjau preview pekerjaan dari Freelancer sebelum melanjutkan ke tahap pelunasan.</p>
  </div>
  <span class="badge <?= e($statusBadgeClass) ?>"><?= e($statusLabel) ?></span>
</div>

<div class="split-main">
  <div class="stack-md">
    <?php if ($latestPreview === null): ?>
      <div class="card empty-state stack-sm">
        <h2 class="h4">Preview Belum Tersedia</h2>
        <p class="body-sm text-muted">
          Freelancer <?= e($order['freelancer_name']) ?> belum mengunggah preview pekerjaan untuk pesanan ini.
          Kamu dapat memantau perkembangan kerja atau menghubungi Freelancer melalui chat order.
        </p>
        <div class="cluster">
          <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary">Lihat Progres Pesanan</a>
          <a href="<?= e(app_url('client/chat-negotiation.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline">Chat Order</a>
        </div>
      </div>
    <?php else: ?>
      <div class="card stack-md">
        <div class="between">
          <div class="cluster">
            <strong class="body-sm">
              File Preview: <code><?= e($latestPreview['original_file_name'] ?: 'preview-file') ?></code>
            </strong>
            <span class="badge badge-primary">Versi <?= (int) ($latestPreview['version_no'] ?? 1) ?></span>
          </div>
          <span class="caption">
            Diunggah: <?= e(date('d M Y, H:i', strtotime((string) $latestPreview['created_at']))) ?>
          </span>
        </div>

        <?php if ($isImagePreview): ?>
          <img
            src="<?= e($latestPreviewUrl) ?>"
            alt="Preview hasil pekerjaan <?= e($order['order_code']) ?>"
            style="border-radius:12px;border:1px solid var(--color-border);width:100%;max-height:480px;object-fit:contain;background:var(--color-surface-muted, #f8f9fa);"
          >
        <?php else: ?>
          <div class="card-muted between">
            <div class="stack-xs">
              <strong class="body-sm"><?= e($latestPreview['original_file_name'] ?: 'File Preview') ?></strong>
              <span class="caption text-muted">
                <?= e(format_file_size((int) ($latestPreview['file_size'] ?? 0))) ?>
                &bull; Diunggah <?= e(date('d M Y, H:i', strtotime((string) $latestPreview['created_at']))) ?>
              </span>
            </div>
            <a href="<?= e($latestPreviewUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
              Lihat / Unduh Preview
            </a>
          </div>
        <?php endif; ?>

        <div class="card-muted stack-xs">
          <strong class="body-sm">Catatan Freelancer (<?= e($order['freelancer_name']) ?>):</strong>
          <p class="body-sm text-muted"><?= nl2br(e((string) $latestPreview['message'])) ?></p>
        </div>

        <div class="alert alert-info">
          <div class="alert-content">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <span class="body-sm">
              Preview ini bukan file final. Akses hasil final baru dibuka setelah pembayaran akhir berstatus <strong>Verified</strong>, dan permintaan revisi minor (maksimal 2 kali) tersedia pada halaman <strong>Final Deliverables</strong>.
            </span>
          </div>
        </div>

        <div class="cluster">
          <?php if ($isImagePreview): ?>
            <button type="button" class="btn btn-outline" data-modal-open="preview-zoom-modal">Perbesar Preview</button>
          <?php endif; ?>

          <a href="<?= e($latestPreviewUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline">Unduh Preview</a>

          <?php if ($canGoToFinalPayment): ?>
            <a href="<?= e(app_url('client/final-payment.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary">
              Lanjutkan ke Pembayaran Final
            </a>
          <?php elseif ($status === 'final_verification'): ?>
            <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary">
              Pelunasan Sedang Diverifikasi
            </a>
          <?php elseif ($canOpenFinalDeliverables): ?>
            <a href="<?= e(app_url('client/final-deliverables.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary">
              Buka Final Deliverables
            </a>
          <?php endif; ?>

          <a href="<?= e(app_url('client/chat-negotiation.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost">Chat Order</a>
          <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost">Lihat Progres</a>
        </div>
      </div>

      <?php if (!empty($olderPreviews)): ?>
        <div class="card stack-sm">
          <h2 class="h5">Riwayat Versi Preview Sebelumnya</h2>
          <div class="stack-xs">
            <?php foreach ($olderPreviews as $prev): ?>
              <div class="card-muted between">
                <div class="stack-xs">
                  <div class="cluster">
                    <span class="badge">Versi <?= (int) ($prev['version_no'] ?? 1) ?></span>
                    <strong class="body-sm"><?= e($prev['original_file_name'] ?: 'File Preview') ?></strong>
                  </div>
                  <p class="caption text-muted">
                    <?= e(format_file_size((int) ($prev['file_size'] ?? 0))) ?>
                    &bull; <?= e(date('d M Y, H:i', strtotime((string) $prev['created_at']))) ?>
                  </p>
                  <?php if (!empty($prev['message'])): ?>
                    <p class="body-sm text-muted"><?= nl2br(e((string) $prev['message'])) ?></p>
                  <?php endif; ?>
                </div>
                <a href="<?= e(app_url('pages/download-update.php?id=' . (int) $prev['id'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                  Lihat / Unduh
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <aside class="card stack-sm">
    <h2 class="h5">Informasi Order</h2>
    <div class="kv-list">
      <div class="kv-row">
        <span class="kv-label">ID Order</span>
        <span class="kv-value"><?= e($order['order_code']) ?></span>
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
          <span class="kv-label">Total Harga</span>
          <span class="kv-value price-text">Rp<?= number_format((float) $agreement['total_amount'], 0, ',', '.') ?></span>
        </div>
        <div class="kv-row">
          <span class="kv-label">DP Verified</span>
          <span class="kv-value price-text">Rp<?= number_format((float) $agreement['dp_amount'], 0, ',', '.') ?></span>
        </div>
        <div class="kv-row">
          <span class="kv-label">Sisa Pelunasan</span>
          <span class="kv-value price-text text-primary">Rp<?= number_format((float) $agreement['remaining_amount'], 0, ',', '.') ?></span>
        </div>
      <?php else: ?>
        <div class="kv-row">
          <span class="kv-label">Nominal</span>
          <span class="kv-value text-muted">Menunggu Agreement</span>
        </div>
      <?php endif; ?>
    </div>
  </aside>
</div>

<?php if ($isImagePreview): ?>
  <div id="preview-zoom-modal" class="modal-backdrop is-hidden" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="prev-modal-title">
      <div class="modal-header">
        <h2 id="prev-modal-title" class="h4">Preview — <?= e($latestPreview['original_file_name'] ?: $order['order_code']) ?></h2>
        <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
      <img
        src="<?= e($latestPreviewUrl) ?>"
        alt="Preview besar <?= e($order['order_code']) ?>"
        style="border-radius:10px;border:1px solid var(--color-border);width:100%;max-height:70vh;object-fit:contain;"
      >
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Tutup</button>
        <?php if ($canGoToFinalPayment): ?>
          <a href="<?= e(app_url('client/final-payment.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary">Lanjut ke Pelunasan</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../app/includes/client-layout-end.php'; ?>