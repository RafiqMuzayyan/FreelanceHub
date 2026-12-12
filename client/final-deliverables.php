<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/order-updates.php';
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

$finalUpdates = find_order_updates_by_type((int) $order['id'], 'final');
$revisionDeliveries = find_order_updates_by_type((int) $order['id'], 'revision_delivery');
$latestFinal = $finalUpdates[0] ?? null;
$olderFinals = count($finalUpdates) > 1 ? array_slice($finalUpdates, 1) : [];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/client/approve-final.php';
}

$status = (string) $order['status'];
$isDisputed = ($status === 'disputed');
$isUnlocked = in_array($status, ['awaiting_client_approval', 'revision_requested', 'completed'], true);
$isApprovedNow = (($_GET['approved'] ?? '') === '1');

$usedRevisions = count_revision_requests_by_order((int) $order['id']);
$maxRevisions = 2;
$remainingRevisions = max(0, $maxRevisions - $usedRevisions);

$pageTitle = 'Final Deliverables #' . $order['order_code'] . ' — FreelanceHub';
$activeClientMenu = 'my-orders';
$topbarBreadcrumb = 'Client Workspace › Final Deliverables';
$topbarTitle = 'Final Deliverables #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Final Deliverables — Order #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Link hasil final hanya dapat diakses setelah pembayaran akhir berstatus <strong>Verified</strong>.</p>
          </div>
          <span class="<?= e(get_order_status_badge_class($status)) ?>">
            <span class="badge-dot"></span><?= e(format_order_status_label($status)) ?>
          </span>
        </div>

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

        <?php if ($isDisputed): ?>
          <div class="card stack-md">
            <div class="between">
              <h2 class="h4">Dispute Aktif — Auto-Approval Dinonaktifkan</h2>
              <span class="badge badge-danger">Disputed</span>
            </div>
            <p class="body-sm text-muted">
              Karena terdapat Dispute aktif, auto-approval 2 hari dinonaktifkan, dana ditahan sementara, dan status menunggu keputusan objektif Admin.
            </p>
            <div class="cluster">
              <a href="<?= e(app_url('client/dispute.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-danger-outline btn-sm">Lihat Status Dispute</a>
              <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Lihat Progres Pesanan</a>
            </div>
          </div>
        <?php elseif (!$isUnlocked): ?>
          <div class="card stack-md">
            <div class="between">
              <div class="cluster-sm">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <h2 class="h4">Hasil Final Masih Terkunci</h2>
              </div>
              <span class="badge badge-warning"><?= e(format_order_status_label($status)) ?></span>
            </div>
            <p class="body-sm text-muted">
              Link hasil final tidak dapat diakses sebelum pembayaran pelunasan diverifikasi oleh Admin.
            </p>
            <div class="cluster">
              <?php if (in_array($status, ['preview_submitted', 'awaiting_final_payment'], true)): ?>
                <a href="<?= e(app_url('client/final-payment.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-sm">Lanjutkan Pembayaran Final</a>
              <?php endif; ?>
              <a href="<?= e(app_url('client/work-preview.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Lihat Work Preview</a>
              <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost btn-sm">Lihat Progres</a>
            </div>
          </div>
        <?php else: ?>
          <div class="split-main">
            <div class="stack-md">
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">Paket Hasil Final Tersedia</h2>
                  <span class="badge badge-success">Final Payment Verified &bull; <?= e(format_order_status_label($status)) ?></span>
                </div>

                <?php if ($isApprovedNow || $status === 'completed'): ?>
                  <div class="alert alert-success">
                    <div class="alert-content">
                      <span class="body-sm">
                        Pesanan telah disetujui dan berstatus <strong>Selesai (Completed)</strong><?= !empty($order['completed_at']) ? ' pada ' . e(date('d M Y, H:i', strtotime((string) $order['completed_at']))) : '' ?>. Kamu dapat memberikan rating untuk Freelancer pada halaman Riwayat Transaksi.
                      </span>
                    </div>
                  </div>
                <?php elseif ($status === 'revision_requested'): ?>
                  <div class="alert alert-warning">
                    <div class="alert-content">
                      <span class="body-sm">
                        Permintaan revisi minor sedang dikerjakan oleh Freelancer <?= e($order['freelancer_name']) ?>. Kamu dapat memantau detailnya di halaman Permintaan Revisi.
                      </span>
                    </div>
                  </div>
                <?php else: ?>
                  <div class="alert alert-info">
                    <div class="alert-content">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                      <span class="body-sm">
                        Client memiliki waktu <strong>2 hari</strong><?php if (!empty($order['client_approval_due_at'])): ?> (batas: <strong><?= e(date('d M Y, H:i', strtotime((string) $order['client_approval_due_at']))) ?></strong>)<?php endif; ?> sejak hasil final dapat diakses untuk menyetujui hasil atau mengajukan revisi minor (maksimal 2 kali sesuai scope Agreement). Auto-approval setelah 2 hari hanya berlaku apabila <strong>tidak ada Dispute aktif</strong>.
                      </span>
                    </div>
                  </div>
                <?php endif; ?>

                <?php if ($latestFinal === null): ?>
                  <div class="card-muted stack-xs">
                    <strong class="body-sm">Menunggu Link Hasil Final dari Freelancer</strong>
                    <p class="body-sm text-muted">
                      Pembayaran akhir kamu sudah berstatus Verified, namun Freelancer <?= e($order['freelancer_name']) ?> belum mengirimkan link hasil final. Silakan hubungi Freelancer melalui Chat Order.
                    </p>
                  </div>
                <?php else: ?>
                  <div class="stack-sm">
                    <div class="file-row">
                      <div>
                        <strong class="body-sm">
                          <?= e($latestFinal['original_file_name'] ?? 'Link Hasil Final') ?>
                          <span class="badge badge-primary">Versi <?= (int) $latestFinal['version_no'] ?></span>
                        </strong>
                        <p class="caption">
                          <code><?= e((string) $latestFinal['file_path']) ?></code> &bull;
                          Dikirim <?= e(date('d M Y, H:i', strtotime((string) $latestFinal['created_at']))) ?>
                        </p>
                      </div>
                      <a href="<?= e((string) $latestFinal['file_path']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                        Buka Link Final
                      </a>
                    </div>

                    <?php foreach ($revisionDeliveries as $revDel): ?>
                      <div class="file-row">
                        <div>
                          <strong class="body-sm">
                            <?= e($revDel['original_file_name'] ?? 'Hasil Revisi') ?>
                            <span class="badge badge-success">Revisi #<?= (int) $revDel['version_no'] ?></span>
                          </strong>
                          <p class="caption">
                            <code><?= e((string) $revDel['file_path']) ?></code> &bull;
                            Dikirim <?= e(date('d M Y, H:i', strtotime((string) $revDel['created_at']))) ?>
                          </p>
                        </div>
                        <a href="<?= e((string) $revDel['file_path']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                          Buka Link Revisi
                        </a>
                      </div>
                    <?php endforeach; ?>
                  </div>

                  <div class="card-muted stack-xs">
                    <strong class="body-sm">Catatan Penyerahan Freelancer (<?= e($order['freelancer_name']) ?>):</strong>
                    <p class="body-sm text-muted"><?= nl2br(e((string) $latestFinal['message'])) ?></p>
                  </div>
                <?php endif; ?>

                <div class="cluster">
                  <?php if ($status === 'awaiting_client_approval' && $latestFinal !== null): ?>
                    <button type="button" class="btn btn-primary" data-modal-open="approve-final-modal">
                      Setujui Hasil (Selesaikan Pesanan)
                    </button>

                    <?php if ($remainingRevisions > 0): ?>
                      <a href="<?= e(app_url('client/revision-request.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline">
                        Ajukan Revisi Minor (Kuota: <?= $remainingRevisions ?> Tersisa)
                      </a>
                    <?php else: ?>
                      <a href="<?= e(app_url('client/revision-request.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline">
                        Lihat Riwayat Revisi (Kuota 2/2 Terpakai)
                      </a>
                    <?php endif; ?>

                    <a href="<?= e(app_url('client/dispute.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-danger-outline">
                      Ajukan Dispute
                    </a>
                  <?php elseif ($status === 'revision_requested'): ?>
                    <a href="<?= e(app_url('client/revision-request.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary">
                      Lihat Status Revisi
                    </a>
                    <a href="<?= e(app_url('client/dispute.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-danger-outline">
                      Ajukan Dispute
                    </a>
                  <?php elseif ($status === 'completed'): ?>
                    <a href="<?= e(app_url('client/transaction-history-rating.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-primary">
                      Beri Rating &amp; Lihat Transaksi
                    </a>
                  <?php endif; ?>

                  <a href="<?= e(app_url('client/chat-negotiation.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost">Chat Order</a>
                </div>
              </div>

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
            </div>

            <aside class="card stack-sm">
              <h2 class="h5">Ketentuan Tinjauan Final</h2>
              <ul class="stack-xs caption">
                <li>&bull; Link hasil final terbuka karena pelunasan berstatus <strong>Verified</strong>.</li>
                <li>&bull; Revisi minor maksimal <strong>2 kali</strong> dan wajib dalam scope Agreement (terpakai: <strong><?= $usedRevisions ?>/<?= $maxRevisions ?></strong>).</li>
                <li>&bull; Tidak diperbolehkan menambah revisi mayor di luar kesepakatan.</li>
              </ul>
            </aside>
          </div>
        <?php endif; ?>

        <?php if ($status === 'awaiting_client_approval' && $latestFinal !== null): ?>
          <div id="approve-final-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="app-fin-title">
              <div class="modal-header">
                <h2 id="app-fin-title" class="h4">Setujui Hasil Pekerjaan?</h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <p class="body-sm text-muted">
                Menyetujui hasil akan mengubah status pesanan <strong>#<?= e($order['order_code']) ?></strong> menjadi <strong>Completed</strong> dan membuka akses pemberian rating satu arah untuk Freelancer. Tindakan ini tidak dapat dibatalkan.
              </p>
              <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <form method="POST" action="">
                  <input type="hidden" name="action" value="approve_final">
                  <button type="submit" class="btn btn-primary">Ya, Setujui &amp; Selesaikan</button>
                </form>
              </div>
            </div>
          </div>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>