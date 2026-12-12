<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/agreements.php';
require_once BASE_PATH . '/app/functions/order-updates.php';
require_once BASE_PATH . '/app/functions/revisions.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('client');

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if ($orderId === false || $orderId === null || $orderId < 1) {
    redirect('client/my-orders.php');
}

$currentUserId = (int) $_SESSION['user']['id'];
$order = find_order_for_participant($orderId, $currentUserId);

if ($order === null || $currentUserId !== (int) $order['client_id']) {
    abort_forbidden();
}

$agreement = find_latest_agreement_by_order((int) $order['id']);
$finalUpdates = find_order_updates_by_type((int) $order['id'], 'final');
$latestFinal = $finalUpdates[0] ?? null;
$revisions = find_revisions_by_order((int) $order['id']);

$errors = [];
$oldTargetItem = '';
$oldDescription = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/client/request-revision.php';
}

$activeRevision = find_active_revision_by_order((int) $order['id']);
$usedRevisions = count($revisions);
$maxRevisions = 2;
$isExhausted = ($usedRevisions >= $maxRevisions);
$status = (string) $order['status'];
$isRequestedNow = (($_GET['requested'] ?? '') === '1');

$pageTitle = 'Permintaan Revisi Minor #' . $order['order_code'] . ' — FreelanceHub';
$activeClientMenu = 'my-orders';
$topbarBreadcrumb = 'Client Workspace › Revisi Minor';
$topbarTitle = 'Permintaan Revisi Minor #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Permintaan Revisi Minor — Order #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Maksimal <strong>2 kali revisi minor</strong> yang masih sesuai ruang lingkup Agreement yang terkunci.</p>
          </div>
          <span class="<?= e(get_order_status_badge_class($status)) ?>">
            <span class="badge-dot"></span><?= e(format_order_status_label($status)) ?>
          </span>
        </div>

        <div class="split-main">
          <div class="stack-md">
            <?php if ($isRequestedNow): ?>
              <div class="alert alert-success">
                <div class="alert-content">
                  <span class="body-sm">Permintaan revisi minor berhasil dikirim ke Freelancer <?= e($order['freelancer_name']) ?>. Status pesanan diperbarui menjadi <strong>Revisi Diminta</strong>.</span>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($activeRevision !== null || $status === 'revision_requested'): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Revisi Minor Sedang Dikerjakan Freelancer</h2>
                  <span class="badge badge-warning">Kuota Revisi: <?= $usedRevisions ?> dari <?= $maxRevisions ?> Digunakan</span>
                </div>
                <div class="alert alert-info">
                  <div class="alert-content">
                    <span class="body-sm">
                      Permintaan <strong>Revisi #<?= (int) ($activeRevision['request_number'] ?? $usedRevisions) ?></strong> sudah diterima. Kamu dapat mengajukan revisi berikutnya (jika kuota masih tersedia) atau menyetujui hasil setelah Freelancer mengirimkan link hasil revisi.
                    </span>
                  </div>
                </div>
                <?php if ($activeRevision !== null): ?>
                  <div class="card-muted stack-xs">
                    <strong class="body-sm">Detail Permintaan Revisi #<?= (int) $activeRevision['request_number'] ?>:</strong>
                    <p class="body-sm text-muted"><?= nl2br(e((string) $activeRevision['description'])) ?></p>
                    <span class="caption text-muted">Diajukan <?= e(date('d M Y, H:i', strtotime((string) $activeRevision['requested_at']))) ?></span>
                  </div>
                <?php endif; ?>
                <div class="cluster">
                  <a href="<?= e(app_url('client/final-deliverables.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline">Kembali ke Final Deliverables</a>
                  <a href="<?= e(app_url('client/chat-negotiation.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost">Chat Order</a>
                </div>
              </div>
            <?php elseif ($isExhausted): ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Kuota Revisi Minor Telah Habis</h2>
                  <span class="badge badge-danger"><?= $usedRevisions ?> dari <?= $maxRevisions ?> Revisi Digunakan</span>
                </div>
                <div class="alert alert-danger">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span class="body-sm">Tombol pengajuan revisi dinonaktifkan karena batas maksimal 2 revisi minor pada Agreement telah tercapai. Agreement yang terkunci tidak dapat diubah harga maupun tenggatnya.</span>
                  </div>
                </div>
                <div class="cluster">
                  <button type="button" class="btn btn-primary" disabled>Ajukan Revisi Minor (Kuota Habis)</button>
                  <a href="<?= e(app_url('client/dispute.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Jika Hasil Tidak Sesuai Agreement, Ajukan Dispute</a>
                  <a href="<?= e(app_url('client/final-deliverables.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost btn-sm">Kembali ke Final Deliverables</a>
                </div>
              </div>
            <?php elseif ($status !== 'awaiting_client_approval' || $latestFinal === null): ?>
              <div class="card stack-md">
                <h2 class="h4">Pengajuan Revisi Belum Tersedia</h2>
                <div class="alert alert-warning">
                  <div class="alert-content">
                    <span class="body-sm">Revisi minor hanya dapat diajukan setelah pembayaran akhir berstatus <strong>Verified</strong>, link hasil final tersedia, dan pesanan berstatus <strong>Menunggu Persetujuan Client</strong>.</span>
                  </div>
                </div>
                <div class="cluster">
                  <a href="<?= e(app_url('client/final-deliverables.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Kembali ke Final Deliverables</a>
                  <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost btn-sm">Lihat Progres Pesanan</a>
                </div>
              </div>
            <?php else: ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Form Permintaan Revisi Minor</h2>
                  <span class="badge badge-warning">Kuota Revisi: <?= $usedRevisions ?> dari <?= $maxRevisions ?> Digunakan</span>
                </div>
                <div class="alert alert-info">
                  <div class="alert-content">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span class="body-sm">Revisi minor hanya untuk detail kecil sesuai Agreement (misalnya typo, penyesuaian warna kecil, atau formatting ringan). Permintaan perubahan besar/output baru di luar scope tidak dapat dipaksakan.</span>
                  </div>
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
                  <div class="form-field">
                    <label for="rev-item" class="form-label">Bagian Hasil yang Dinilai (Opsional)</label>
                    <input
                      id="rev-item"
                      name="target_item"
                      type="text"
                      class="input"
                      maxlength="150"
                      placeholder="Contoh: Variasi warna logo sekunder & file PNG transparan"
                      value="<?= e($oldTargetItem) ?>"
                    >
                  </div>
                  <div class="form-field">
                    <label for="rev-reason" class="form-label">Alasan &amp; Detail Revisi Minor <span class="form-required">*</span></label>
                    <textarea
                      id="rev-reason"
                      name="description"
                      class="textarea"
                      maxlength="2000"
                      placeholder="Jelaskan detail perbaikan kecil yang diminta sesuai ruang lingkup Agreement (minimal 15 karakter)..."
                      required
                    ><?= e($oldDescription) ?></textarea>
                  </div>
                  <div class="cluster">
                    <button type="submit" class="btn btn-primary">Kirim Permintaan Revisi Minor</button>
                    <a href="<?= e(app_url('client/final-deliverables.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline">Batal</a>
                  </div>
                </form>
              </div>
            <?php endif; ?>
          </div>

          <aside class="card stack-sm">
            <h2 class="h5">Scope Agreement Terkunci</h2>
            <?php if ($agreement !== null): ?>
              <p class="body-sm text-muted"><?= nl2br(e((string) $agreement['scope_description'])) ?></p>
              <?php if (!empty($agreement['deliverables_description'])): ?>
                <p class="caption text-muted"><strong>Deliverables:</strong> <?= nl2br(e((string) $agreement['deliverables_description'])) ?></p>
              <?php endif; ?>
            <?php else: ?>
              <p class="body-sm text-muted">Data Agreement belum tersedia.</p>
            <?php endif; ?>

            <hr class="divider" style="margin:6px 0;">
            <strong class="caption">Riwayat Revisi Sebelumnya (<?= $usedRevisions ?>/<?= $maxRevisions ?>):</strong>

            <?php if ($revisions === []): ?>
              <p class="caption text-muted">Belum ada permintaan revisi minor pada pesanan ini.</p>
            <?php else: ?>
              <div class="stack-xs">
                <?php foreach ($revisions as $rev): ?>
                  <div class="card-muted stack-xs">
                    <div class="between">
                      <strong class="caption">Revisi #<?= (int) $rev['request_number'] ?></strong>
                      <?php if ($rev['status'] === 'completed'): ?>
                        <span class="badge badge-success">Selesai</span>
                      <?php else: ?>
                        <span class="badge badge-warning">Diproses</span>
                      <?php endif; ?>
                    </div>
                    <p class="caption text-muted"><?= nl2br(e((string) $rev['description'])) ?></p>
                    <span class="caption text-muted">Diajukan <?= e(date('d M Y, H:i', strtotime((string) $rev['requested_at']))) ?></span>
                    <?php if (!empty($rev['response_url'])): ?>
                      <a href="<?= e((string) $rev['response_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm" style="align-self:flex-start;">
                        Buka Link Hasil Revisi
                      </a>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </aside>
        </div>
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>