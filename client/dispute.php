<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/disputes.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('client');

$currentUserId = (int) $_SESSION['user']['id'];
$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
$orderId = ($orderId !== false && $orderId !== null && $orderId > 0) ? $orderId : 0;

$order = null;
$dispute = null;

if ($orderId > 0) {
    $order = find_order_for_participant($orderId, $currentUserId);
    if ($order === null || (int) $order['client_id'] !== $currentUserId) {
        abort_forbidden();
    }
    $dispute = find_dispute_by_order($orderId);
}

$errors = [];
$oldReason = '';
$oldDescription = '';
$oldResponse = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/client/open-dispute.php';
}

$disputableOrders = find_disputable_orders_by_client($currentUserId);
$clientDisputes = find_disputes_by_client($currentUserId);
$disputeResponses = $dispute !== null ? find_dispute_responses((int) $dispute['id']) : [];

$isOpenedNow = (($_GET['opened'] ?? '') === '1');
$isRespondedNow = (($_GET['responded'] ?? '') === '1');

$disputeStatus = $dispute !== null ? (string) $dispute['status'] : '';
$isActiveDispute = in_array($disputeStatus, ['open', 'under_review'], true);
$isResolvedDispute = in_array($disputeStatus, ['resolved', 'closed'], true);

$pageTitle = ($order !== null ? 'Dispute #' . $order['order_code'] : 'Dispute') . ' — FreelanceHub';
$activeClientMenu = 'my-orders';
$topbarBreadcrumb = 'Client Workspace › Dispute';
$topbarTitle = $order !== null ? 'Dispute #' . $order['order_code'] : 'Dispute';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Pengajuan &amp; Status Dispute<?= $order !== null ? ' — #' . e($order['order_code']) : '' ?></h1>
            <p class="body-sm text-muted">Dispute aktif menahan dana simulasi dan menonaktifkan auto-approval hingga keputusan objektif Admin.</p>
          </div>
          <?php if ($order !== null): ?>
            <span class="<?= e(get_order_status_badge_class((string) $order['status'])) ?>">
              <span class="badge-dot"></span><?= e(format_order_status_label((string) $order['status'])) ?>
            </span>
          <?php endif; ?>
        </div>

        <div class="stack-md">
          <?php if ($isOpenedNow): ?>
            <div class="alert alert-warning">
              <div class="alert-content">
                <span class="body-sm">Dispute berhasil diajukan. Status pesanan berubah menjadi <strong>Disputed</strong>, auto-approval dibekukan, dan Admin akan meninjau bukti transaksi.</span>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($isRespondedNow): ?>
            <div class="alert alert-success">
              <div class="alert-content">
                <span class="body-sm">Tanggapan klarifikasi berhasil ditambahkan ke riwayat dispute.</span>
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

          <?php if ($isActiveDispute && $order !== null && $dispute !== null): ?>
            <div class="card stack-md">
              <div class="between">
                <h2 class="h4">Dispute Aktif — Order #<?= e($order['order_code']) ?></h2>
                <span class="badge badge-danger">
                  <?= $disputeStatus === 'under_review' ? 'Under Review' : 'Disputed' ?> &bull; Dana Ditahan
                </span>
              </div>

              <div class="alert alert-warning">
                <div class="alert-content">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                  <span class="body-sm">Auto-approval dibekukan. Admin sedang meninjau Agreement terkunci, riwayat chat, bukti kerja, dan bukti pembayaran.</span>
                </div>
              </div>

              <div class="card-muted stack-xs">
                <strong class="body-sm">Jenis Masalah: <?= e((string) $dispute['reason']) ?></strong>
                <p class="body-sm text-muted"><?= nl2br(e((string) $dispute['description'])) ?></p>
                <span class="caption text-muted">
                  Dibuka oleh <?= e((string) $dispute['opener_name']) ?> pada <?= e(date('d M Y, H:i', strtotime((string) $dispute['created_at']))) ?>
                </span>
              </div>

              <div class="stack-sm">
                <h3 class="h5">Tanggapan &amp; Klarifikasi Dispute</h3>
                <?php if ($disputeResponses === []): ?>
                  <p class="caption text-muted">Belum ada tanggapan tambahan. Kamu dapat menuliskan klarifikasi tambahan di bawah untuk membantu peninjauan Admin.</p>
                <?php else: ?>
                  <div class="stack-xs">
                    <?php foreach ($disputeResponses as $resp): ?>
                      <div class="card-muted stack-xs">
                        <div class="between">
                          <strong class="caption"><?= e((string) $resp['sender_name']) ?> (<?= e(ucfirst((string) $resp['sender_role'])) ?>)</strong>
                          <span class="caption text-muted"><?= e(date('d M Y, H:i', strtotime((string) $resp['created_at']))) ?></span>
                        </div>
                        <p class="body-sm text-muted"><?= nl2br(e((string) $resp['message_text'])) ?></p>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <form class="stack-sm" method="POST" action="">
                  <input type="hidden" name="action" value="add_dispute_response">
                  <div class="form-field">
                    <label for="dsp-resp" class="form-label">Tambah Klarifikasi untuk Admin</label>
                    <textarea
                      id="dsp-resp"
                      name="response_text"
                      class="textarea"
                      maxlength="2000"
                      placeholder="Tambahkan poin klarifikasi atau kronologi tambahan (minimal 10 karakter)..."
                      required
                    ><?= e($oldResponse) ?></textarea>
                  </div>
                  <div class="cluster">
                    <button type="submit" class="btn btn-primary btn-sm">Kirim Klarifikasi</button>
                    <a href="<?= e(app_url('client/order-progress.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Lihat Progres Pesanan</a>
                    <a href="<?= e(app_url('client/chat-negotiation.php?order_id=' . (int) $order['id'])) ?>" class="btn btn-ghost btn-sm">Chat Order</a>
                  </div>
                </form>
              </div>
            </div>

          <?php elseif ($isResolvedDispute && $order !== null && $dispute !== null): ?>
            <div class="card stack-md">
              <div class="between">
                <h2 class="h4">Keputusan Admin — Dispute Selesai</h2>
                <span class="badge badge-success">
                  Resolved &bull;
                  <?php if ($dispute['decision'] === 'client_wins'): ?>
                    Keputusan untuk Client
                  <?php elseif ($dispute['decision'] === 'freelancer_wins'): ?>
                    Keputusan untuk Freelancer
                  <?php else: ?>
                    Ditutup
                  <?php endif; ?>
                </span>
              </div>

              <div class="card-muted stack-xs">
                <strong class="body-sm">Alasan / Catatan Keputusan Admin:</strong>
                <p class="body-sm text-muted">
                  <?= !empty($dispute['resolution_note']) ? nl2br(e((string) $dispute['resolution_note'])) : 'Admin telah menetapkan keputusan akhir pada sengketa pesanan ini.' ?>
                </p>
                <?php if (!empty($dispute['resolved_at'])): ?>
                  <span class="caption text-muted">Diputuskan pada <?= e(date('d M Y, H:i', strtotime((string) $dispute['resolved_at']))) ?></span>
                <?php endif; ?>
              </div>

              <div class="card-muted stack-xs">
                <strong class="caption">Ringkasan Laporan Awal (<?= e((string) $dispute['reason']) ?>):</strong>
                <p class="caption text-muted"><?= nl2br(e((string) $dispute['description'])) ?></p>
              </div>

              <div class="cluster">
                <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-outline btn-sm">Kembali ke Pesanan Saya</a>
              </div>
            </div>

          <?php else: ?>
            <div class="card stack-md">
              <h2 class="h4">Ajukan Dispute Pesanan</h2>

              <?php if ($disputableOrders === []): ?>
                <div class="empty-state stack-sm">
                  <p class="body-sm text-muted">Saat ini tidak ada pesanan aktif yang memenuhi syarat untuk diajukan dispute.</p>
                  <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-outline btn-sm">Kembali ke Pesanan Saya</a>
                </div>
              <?php else: ?>
                <div class="alert alert-info">
                  <div class="alert-content">
                    <span class="body-sm">Admin akan meninjau bukti secara objektif dari Agreement terkunci, riwayat chat, update progres/preview/final, serta bukti pembayaran pada pesanan yang dipilih.</span>
                  </div>
                </div>

                <form class="form-grid" method="POST" action="">
                  <input type="hidden" name="action" value="open_dispute">

                  <div class="form-field">
                    <label for="dsp-order" class="form-label">Pilih Order <span class="form-required">*</span></label>
                    <select id="dsp-order" name="order_id" class="select" required>
                      <?php foreach ($disputableOrders as $item): ?>
                        <?php $selected = ((int) $item['id'] === $orderId) ? 'selected' : ''; ?>
                        <option value="<?= (int) $item['id'] ?>" <?= $selected ?>>
                          #<?= e((string) $item['order_code']) ?> — <?= e((string) $item['service_title']) ?> (<?= e((string) $item['freelancer_name']) ?>)
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="form-field">
                    <label for="dsp-type" class="form-label">Jenis Masalah <span class="form-required">*</span></label>
                    <select id="dsp-type" name="reason" class="select" required>
                      <?php
                      $reasonOptions = [
                          'Hasil pekerjaan tidak sesuai Agreement',
                          'Freelancer tidak bekerja sesuai Agreement / Overdue',
                          'Permintaan pembatalan setelah DP Verified',
                      ];
                      foreach ($reasonOptions as $opt):
                      ?>
                        <option value="<?= e($opt) ?>" <?= $oldReason === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="form-field form-field--full">
                    <label for="dsp-desc" class="form-label">Deskripsi Masalah <span class="form-required">*</span></label>
                    <textarea
                      id="dsp-desc"
                      name="description"
                      class="textarea"
                      maxlength="2000"
                      placeholder="Jelaskan ketidaksesuaian dengan Agreement atau kendala utama secara objektif (minimal 20 karakter)..."
                      required
                    ><?= e($oldDescription) ?></textarea>
                  </div>

                  <div class="form-field--full cluster">
                    <button type="submit" class="btn btn-danger">Ajukan Dispute</button>
                    <a href="<?= e(app_url($orderId > 0 ? 'client/final-deliverables.php?order_id=' . $orderId : 'client/my-orders.php')) ?>" class="btn btn-outline">Batal</a>
                  </div>
                </form>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <?php if ($clientDisputes !== []): ?>
            <div class="card stack-sm">
              <h2 class="h5">Daftar Dispute Saya</h2>
              <div class="stack-xs">
                <?php foreach ($clientDisputes as $dItem): ?>
                  <div class="file-row">
                    <div>
                      <strong class="body-sm">#<?= e((string) $dItem['order_code']) ?> — <?= e((string) $dItem['service_title']) ?></strong>
                      <p class="caption text-muted">
                        <?= e((string) $dItem['reason']) ?> &bull; Freelancer: <?= e((string) $dItem['freelancer_name']) ?> &bull;
                        Status: <strong><?= e(ucfirst(str_replace('_', ' ', (string) $dItem['status']))) ?></strong>
                      </p>
                    </div>
                    <a href="<?= e(app_url('client/dispute.php?order_id=' . (int) $dItem['order_id'])) ?>" class="btn btn-outline btn-sm">Lihat Detail</a>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>