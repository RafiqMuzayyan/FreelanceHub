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
    require_once BASE_PATH . '/app/actions/freelancer/add-progress-update.php';
}

$progressUpdates = find_order_updates_by_type((int) $order['id'], 'progress');
$canPostProgress = in_array($order['status'], ['in_progress', 'revision_requested', 'overdue'], true);
$isSaved = (($_GET['saved'] ?? '') === '1');

$pageTitle = 'Update Progres #' . $order['order_code'] . ' — FreelanceHub';
$activeFreelancerMenu = 'orders';
$topbarBreadcrumb = 'Freelancer Workspace › Update Progres Kerja';
$topbarTitle = 'Update Progres #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Update Progres Pekerjaan — #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Update progres bersifat opsional dan <strong>tidak menggunakan persentase</strong>.</p>
          </div>
          <span class="<?= e(get_order_status_badge_class($order['status'])) ?>">
            <span class="badge-dot"></span><?= e(format_order_status_label($order['status'])) ?>
          </span>
        </div>

        <div class="split-main">
          <div class="card stack-md">
            <h2 class="h4">Kirim Catatan Progres Opsional</h2>

            <?php if ($isSaved): ?>
              <div class="alert alert-info">
                <div class="alert-content">
                  <span class="body-sm">Update progres berhasil dibagikan kepada Client <?= e($order['client_name']) ?>.</span>
                </div>
              </div>
            <?php endif; ?>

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

            <?php if (!$canPostProgress): ?>
              <div class="alert alert-warning">
                <div class="alert-content">
                  <span class="body-sm">Update progres hanya dapat dikirim saat pesanan berstatus <strong>Sedang Dikerjakan</strong> (setelah DP diverifikasi Admin).</span>
                </div>
              </div>
            <?php else: ?>
              <form class="stack-md" method="POST" action="" enctype="multipart/form-data">
                <div class="form-field">
                  <label for="wp-note" class="form-label">Catatan Progres Pekerjaan <span class="form-required">*</span></label>
                  <textarea id="wp-note" name="message" class="textarea" placeholder="Contoh: Sketsa awal dua konsep logo sudah selesai dan sedang dirapikan vektornya..." maxlength="2000" required><?= e($oldMessage) ?></textarea>
                </div>
                <div class="dropzone" data-dropzone tabindex="0" role="button" style="cursor: pointer;">
                  <input id="wp-file" name="proof_file" type="file" class="sr-only" accept=".jpg,.jpeg,.png,.webp,.pdf,.zip" data-dropzone-input>
                  <span class="dropzone__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></span>
                  <strong class="body-sm">Bukti / Screenshot Progres (Opsional)</strong>
                  <p class="caption" data-dropzone-status>Seret &amp; lepas file ke sini, atau klik untuk memilih file.</p>
                  <p class="caption">Maksimal 20 MB &bull; JPG/JPEG, PNG, WEBP, PDF, ZIP.</p>
                </div>
                <div class="cluster">
                  <button type="submit" class="btn btn-primary">Bagikan Update</button>
                  <a href="order-detail.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline">Kembali ke Detail Order</a>
                </div>
              </form>
            <?php endif; ?>
          </div>

          <aside class="card stack-md">
            <h2 class="h5">Riwayat Progres (<?= count($progressUpdates) ?>)</h2>
            <?php if ($progressUpdates === []): ?>
              <p class="caption text-muted">Belum ada catatan progres yang dikirim untuk pesanan ini.</p>
            <?php else: ?>
              <?php foreach ($progressUpdates as $item): ?>
                <div class="card-muted stack-xs">
                  <strong class="body-sm">Update <?= (int) $item['version_no'] ?></strong>
                  <p class="caption">
                    <?= e(date('d M Y, H:i', strtotime($item['created_at']))) ?>
                    <?php if (!empty($item['original_file_name'])): ?>
                      &bull; <?= e($item['original_file_name']) ?> (<?= e(format_file_size($item['file_size'] !== null ? (int) $item['file_size'] : null)) ?>)
                    <?php endif; ?>
                  </p>
                  <p class="caption"><?= nl2br(e((string) $item['message'])) ?></p>
                  <?php if (!empty($item['file_path'])): ?>
                    <a href="<?= e(app_url('pages/download-update.php?id=' . (int) $item['id'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm" style="align-self:flex-start;">Lihat / Unduh Lampiran</a>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </aside>
        </div>
<script src="<?= e(app_url('assets/js/dropzone.js')) ?>"></script>
<?php require_once BASE_PATH . '/app/includes/freelancer-layout-end.php'; ?>