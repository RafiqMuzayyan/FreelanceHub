<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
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

if ($order === null || $currentUserId !== (int) $order['freelancer_id']) {
    http_response_code(404);
    exit;
}

$errors = [];
$oldMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/freelancer/submit-preview.php';
}

$previewUpdates = find_order_updates_by_type((int) $order['id'], 'preview');
$latestPreview = $previewUpdates[0] ?? null;
$canSubmitPreview = in_array($order['status'], ['in_progress', 'overdue', 'preview_submitted'], true);
$isSubmitted = (($_GET['submitted'] ?? '') === '1');

$pageTitle = 'Kirim Preview #' . $order['order_code'] . ' — FreelanceHub';
$activeFreelancerMenu = 'orders';
$topbarBreadcrumb = 'Freelancer Workspace › Submit Preview';
$topbarTitle = 'Kirim Preview #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Kirim Work Preview — #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Unggah file preview agar Client <?= e($order['client_name']) ?> dapat meninjau hasil sebelum melakukan pelunasan.</p>
          </div>
          <span class="<?= e(get_order_status_badge_class($order['status'])) ?>">
            <span class="badge-dot"></span><?= e(format_order_status_label($order['status'])) ?>
          </span>
        </div>

        <?php if ($latestPreview !== null): ?>
          <div class="card stack-md mb-4">
            <div class="between">
              <h2 class="h4">Preview Telah Dikirim (Versi <?= (int) $latestPreview['version_no'] ?>)</h2>
              <span class="badge badge-primary">Preview Submitted</span>
            </div>
            <?php if ($isSubmitted): ?>
              <div class="alert alert-info">
                <div class="alert-content">
                  <span class="body-sm">Preview berhasil dikirim. Status pesanan diperbarui menjadi <strong>Preview Dikirim</strong> agar Client dapat meninjau dan melanjutkan pelunasan.</span>
                </div>
              </div>
            <?php endif; ?>
            <div class="file-row">
              <div>
                <strong class="body-sm"><?= e($latestPreview['original_file_name'] ?? 'Preview') ?></strong>
                <p class="caption">
                  <?= e(format_file_size($latestPreview['file_size'] !== null ? (int) $latestPreview['file_size'] : null)) ?> &bull;
                  Diunggah <?= e(date('d M Y, H:i', strtotime($latestPreview['created_at']))) ?>
                </p>
              </div>
              <a href="<?= e(app_url('pages/download-update.php?id=' . (int) $latestPreview['id'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat / Unduh</a>
            </div>
            <p class="body-sm text-muted"><?= nl2br(e((string) $latestPreview['message'])) ?></p>
          </div>
        <?php endif; ?>

        <?php if (!$canSubmitPreview): ?>
          <div class="card stack-md">
            <div class="alert alert-warning">
              <div class="alert-content">
                <span class="body-sm">Preview baru dapat dikirim saat pesanan berstatus <strong>Sedang Dikerjakan</strong> (setelah DP diverifikasi Admin).</span>
              </div>
            </div>
            <div>
              <a href="order-detail.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm">Kembali ke Detail Order</a>
            </div>
          </div>
        <?php else: ?>
          <div class="card stack-md">
            <h2 class="h4"><?= $latestPreview !== null ? 'Unggah Versi Preview Terbaru' : 'Form Kirim Preview' ?></h2>

            <?php if ($errors !== []): ?>
              <div class="alert alert-danger">
                <div class="alert-content">
                  <ul class="body-sm" style="margin:0; padding-left:18px;">
                    <?php foreach ($errors as $error): ?>
                      <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </div>
            <?php endif; ?>

            <form class="stack-md" method="POST" action="" enctype="multipart/form-data">
              <div class="dropzone" data-dropzone tabindex="0" role="button" style="cursor: pointer;">
                <input id="sp-file" name="preview_file" type="file" class="sr-only" accept=".jpg,.jpeg,.png,.webp,.pdf,.docx,.zip" data-dropzone-input>
                <span class="dropzone__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></span>
                <strong class="body-sm">Upload Preview Pekerjaan <span class="form-required">*</span></strong>
                <p class="caption" data-dropzone-status>Seret &amp; lepas file preview ke sini, atau klik untuk memilih file.</p>
                <p class="caption">Maksimal 20 MB &bull; Format dokumen kerja: PDF, DOCX, ZIP &bull; Gambar: JPG/JPEG, PNG, WEBP.</p>
              </div>
              <div class="form-field">
                <label for="sp-note" class="form-label">Catatan untuk Client <span class="form-required">*</span></label>
                <textarea id="sp-note" name="message" class="textarea" placeholder="Contoh: Berikut preview konsep hasil pekerjaan untuk Order #<?= e($order['order_code']) ?>. Silakan tinjau sebelum melanjutkan ke pelunasan." maxlength="2000" required><?= e($oldMessage) ?></textarea>
              </div>
              <div class="cluster">
                <button type="submit" class="btn btn-primary">Kirim Preview</button>
                <a href="order-detail.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline">Kembali ke Detail Order</a>
              </div>
            </form>
          </div>
          <script src="<?= e(app_url('assets/js/dropzone.js')) ?>"></script>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/freelancer-layout-end.php'; ?>