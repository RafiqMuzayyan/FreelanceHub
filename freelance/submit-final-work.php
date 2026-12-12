<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/order-updates.php';
require_once BASE_PATH . '/app/functions/revisions.php';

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

$activeRevision = find_active_revision_by_order((int) $order['id']);

$errors = [];
$oldUrl = '';
$oldLabel = '';
$oldMessage = '';
$oldRevUrl = '';
$oldRevLabel = '';
$oldRevMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'deliver_revision') {
        require_once BASE_PATH . '/app/actions/freelancer/deliver-revision.php';
    } else {
        require_once BASE_PATH . '/app/actions/freelancer/submit-final.php';
    }
}

$finalUpdates = find_order_updates_by_type((int) $order['id'], 'final');
$latestFinal = $finalUpdates[0] ?? null;
$olderFinals = count($finalUpdates) > 1 ? array_slice($finalUpdates, 1) : [];
$revisions = find_revisions_by_order((int) $order['id']);

$status = (string) $order['status'];
$isLockedForClient = in_array($status, ['preview_submitted', 'awaiting_final_payment', 'final_verification'], true);
$isUnlockedForClient = in_array($status, ['awaiting_client_approval', 'revision_requested', 'completed'], true);
$canSubmitFinal = in_array($status, ['preview_submitted', 'awaiting_final_payment', 'final_verification'], true) || ($status === 'awaiting_client_approval' && $latestFinal === null);
$isSubmitted = (($_GET['submitted'] ?? '') === '1');
$isRevisionSent = (($_GET['revision_sent'] ?? '') === '1');

$pageTitle = 'Kirim Hasil Final #' . $order['order_code'] . ' — FreelanceHub';
$activeFreelancerMenu = 'orders';
$topbarBreadcrumb = 'Freelancer Workspace › Submit Final Work';
$topbarTitle = 'Kirim Hasil Final #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Kirim Hasil Final — #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">
              Kirim link hasil akhir atau hasil revisi untuk Client <?= e($order['client_name']) ?>. Akses baru terbuka untuk Client setelah pelunasan berstatus <strong>Verified</strong> oleh Admin.
            </p>
          </div>
          <span class="<?= e(get_order_status_badge_class($status)) ?>">
            <span class="badge-dot"></span><?= e(format_order_status_label($status)) ?>
          </span>
        </div>

        <?php if ($isRevisionSent): ?>
          <div class="alert alert-success mb-4">
            <div class="alert-content">
              <span class="body-sm">Link hasil revisi berhasil dikirim. Status pesanan kembali ke <strong>Menunggu Persetujuan Client</strong> agar Client dapat meninjau hasilnya.</span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($status === 'revision_requested' && $activeRevision !== null): ?>
          <div class="card stack-md mb-4">
            <div class="between">
              <h2 class="h4">Permintaan Revisi Minor #<?= (int) $activeRevision['request_number'] ?> dari Client</h2>
              <span class="badge badge-warning">Revisi Aktif (<?= (int) $activeRevision['request_number'] ?>/2)</span>
            </div>

            <div class="card-muted stack-xs">
              <strong class="body-sm">Catatan Revisi dari <?= e($order['client_name']) ?>:</strong>
              <p class="body-sm text-muted"><?= nl2br(e((string) $activeRevision['description'])) ?></p>
              <span class="caption text-muted">Diajukan <?= e(date('d M Y, H:i', strtotime((string) $activeRevision['requested_at']))) ?></span>
            </div>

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

            <form class="stack-md" method="POST" action="">
              <input type="hidden" name="action" value="deliver_revision">

              <div class="form-field">
                <label for="rev-url" class="form-label">Link Hasil Revisi #<?= (int) $activeRevision['request_number'] ?> <span class="form-required">*</span></label>
                <input
                  id="rev-url"
                  name="revision_url"
                  type="url"
                  class="input"
                  placeholder="https://drive.google.com/drive/folders/..."
                  maxlength="255"
                  value="<?= e($oldRevUrl) ?>"
                  required
                >
                <p class="form-hint">Masukkan tautan hasil revisi yang sudah diperbarui (diawali http:// atau https://).</p>
              </div>

              <div class="form-field">
                <label for="rev-label" class="form-label">Label / Nama Paket Revisi (Opsional)</label>
                <input
                  id="rev-label"
                  name="revision_label"
                  type="text"
                  class="input"
                  placeholder="Contoh: Paket Logo Revisi #<?= (int) $activeRevision['request_number'] ?>"
                  maxlength="150"
                  value="<?= e($oldRevLabel) ?>"
                >
              </div>

              <div class="form-field">
                <label for="rev-msg" class="form-label">Catatan Perbaikan <span class="form-required">*</span></label>
                <textarea
                  id="rev-msg"
                  name="revision_message"
                  class="textarea"
                  placeholder="Jelaskan perbaikan yang sudah dilakukan sesuai permintaan revisi minor Client..."
                  maxlength="2000"
                  required
                ><?= e($oldRevMessage) ?></textarea>
              </div>

              <div class="cluster">
                <button type="submit" class="btn btn-primary">Kirim Hasil Revisi #<?= (int) $activeRevision['request_number'] ?></button>
                <a href="order-detail.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline">Kembali ke Detail Order</a>
              </div>
            </form>
          </div>
        <?php endif; ?>

        <?php if ($isUnlockedForClient && $status !== 'revision_requested'): ?>
          <div class="card stack-md mb-4">
            <div class="between">
              <h2 class="h4">Pelunasan Verified — Client Dapat Mengakses Hasil Final</h2>
              <span class="badge badge-success"><?= e(format_order_status_label($status)) ?></span>
            </div>
            <div class="notif-item notif-item--unread">
              <strong class="caption">Status Akses Client</strong>
              <p class="caption">
                Pembayaran akhir untuk Order #<?= e($order['order_code']) ?> telah diverifikasi Admin. Link hasil final kini dapat diakses oleh Client.
              </p>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($latestFinal !== null): ?>
          <div class="card stack-md mb-4">
            <div class="between">
              <h2 class="h4">Link Hasil Final Terkirim (Versi <?= (int) $latestFinal['version_no'] ?>)</h2>
              <?php if ($isLockedForClient): ?>
                <span class="badge badge-warning">Terkunci untuk Client</span>
              <?php else: ?>
                <span class="badge badge-success">Terbuka untuk Client</span>
              <?php endif; ?>
            </div>

            <?php if ($isSubmitted): ?>
              <div class="alert alert-info">
                <div class="alert-content">
                  <span class="body-sm">Link hasil final berhasil disimpan. <?= $isLockedForClient ? 'Akses Client tetap terkunci sampai pelunasan diverifikasi Admin.' : 'Client dapat langsung membuka link terbaru ini di halaman Final Deliverables.' ?></span>
                </div>
              </div>
            <?php endif; ?>

            <div class="file-row">
              <div>
                <strong class="body-sm"><?= e($latestFinal['original_file_name'] ?? 'Link Hasil Final') ?></strong>
                <p class="caption">
                  <code><?= e((string) $latestFinal['file_path']) ?></code> &bull;
                  Dikirim <?= e(date('d M Y, H:i', strtotime((string) $latestFinal['created_at']))) ?>
                </p>
              </div>
              <a href="<?= e((string) $latestFinal['file_path']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Buka Link</a>
            </div>
            <p class="body-sm text-muted"><?= nl2br(e((string) $latestFinal['message'])) ?></p>
          </div>
        <?php endif; ?>

        <?php if (!$canSubmitFinal && !$isUnlockedForClient): ?>
          <div class="card stack-md">
            <div class="alert alert-warning">
              <div class="alert-content">
                <span class="body-sm">Link hasil final baru dapat dikirim setelah preview pekerjaan dikirim (status pesanan minimal <strong>Preview Dikirim</strong>).</span>
              </div>
            </div>
            <div>
              <a href="order-detail.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm">Kembali ke Detail Order</a>
            </div>
          </div>
        <?php elseif ($canSubmitFinal): ?>
          <div class="card stack-md mb-4">
            <h2 class="h4"><?= $latestFinal !== null ? 'Kirim Versi Link Final Terbaru' : 'Form Penyerahan Link Hasil Final' ?></h2>

            <?php if ($isLockedForClient): ?>
              <div class="alert alert-warning">
                <div class="alert-content">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                  <span class="body-sm">Mengirim link hasil final tidak otomatis membuka akses untuk Client sebelum Admin memverifikasi pembayaran akhir.</span>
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

            <form class="stack-md" method="POST" action="">
              <div class="form-field">
                <label for="sf-url" class="form-label">Link Hasil Final <span class="form-required">*</span></label>
                <input
                  id="sf-url"
                  name="deliverable_url"
                  type="url"
                  class="input"
                  placeholder="https://drive.google.com/drive/folders/..."
                  maxlength="255"
                  value="<?= e($oldUrl) ?>"
                  required
                >
                <p class="form-hint">Masukkan tautan Google Drive, Figma, GitHub, atau cloud storage lain yang diawali http:// atau https://.</p>
              </div>

              <div class="form-field">
                <label for="sf-label" class="form-label">Label / Nama Paket (Opsional)</label>
                <input
                  id="sf-label"
                  name="deliverable_label"
                  type="text"
                  class="input"
                  placeholder="Contoh: Folder Google Drive — Paket Logo Final (SVG, PNG, PDF)"
                  maxlength="150"
                  value="<?= e($oldLabel) ?>"
                >
              </div>

              <div class="form-field">
                <label for="sf-note" class="form-label">Catatan Penyerahan <span class="form-required">*</span></label>
                <textarea
                  id="sf-note"
                  name="message"
                  class="textarea"
                  placeholder="Contoh: Terlampir link file vektor SVG, AI, PDF siap cetak, PNG transparan, serta panduan warna dan tipografi."
                  maxlength="2000"
                  required
                ><?= e($oldMessage) ?></textarea>
              </div>

              <div class="cluster">
                <button type="submit" class="btn btn-primary"><?= $latestFinal !== null ? 'Simpan Versi Link Final Terbaru' : 'Simpan Link Hasil Final' ?></button>
                <a href="order-detail.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline">Kembali ke Detail Order</a>
              </div>
            </form>
          </div>
        <?php endif; ?>

        <?php if ($revisions !== []): ?>
          <div class="card stack-sm mb-4">
            <h2 class="h5">Riwayat Revisi Minor (<?= count($revisions) ?>/2)</h2>
            <div class="stack-xs">
              <?php foreach ($revisions as $rev): ?>
                <div class="card-muted stack-xs">
                  <div class="between">
                    <strong class="body-sm">Revisi #<?= (int) $rev['request_number'] ?></strong>
                    <?php if ($rev['status'] === 'completed'): ?>
                      <span class="badge badge-success">Selesai</span>
                    <?php else: ?>
                      <span class="badge badge-warning">Menunggu Balasan</span>
                    <?php endif; ?>
                  </div>
                  <p class="body-sm text-muted"><?= nl2br(e((string) $rev['description'])) ?></p>
                  <p class="caption text-muted">Diajukan <?= e(date('d M Y, H:i', strtotime((string) $rev['requested_at']))) ?></p>
                  <?php if (!empty($rev['response_url'])): ?>
                    <div class="file-row">
                      <div>
                        <strong class="caption"><?= e($rev['response_label'] ?? 'Hasil Revisi') ?></strong>
                        <p class="caption"><code><?= e((string) $rev['response_url']) ?></code></p>
                      </div>
                      <a href="<?= e((string) $rev['response_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Buka Link</a>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($olderFinals !== []): ?>
          <div class="card stack-sm">
            <h2 class="h5">Riwayat Versi Link Final Sebelumnya</h2>
            <div class="stack-xs">
              <?php foreach ($olderFinals as $item): ?>
                <div class="file-row">
                  <div>
                    <strong class="body-sm">Versi <?= (int) $item['version_no'] ?> — <?= e($item['original_file_name'] ?? 'Link Hasil Final') ?></strong>
                    <p class="caption">
                      <code><?= e((string) $item['file_path']) ?></code> &bull;
                      <?= e(date('d M Y, H:i', strtotime((string) $item['created_at']))) ?>
                    </p>
                    <p class="body-sm text-muted"><?= nl2br(e((string) $item['message'])) ?></p>
                  </div>
                  <a href="<?= e((string) $item['file_path']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Buka Link</a>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/freelancer-layout-end.php'; ?>