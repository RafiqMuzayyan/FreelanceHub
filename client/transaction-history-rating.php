<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/orders.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/reviews.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('client');

$currentUserId = (int) $_SESSION['user']['id'];
$selectedOrderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
$selectedOrderId = ($selectedOrderId !== false && $selectedOrderId !== null && $selectedOrderId > 0)
    ? $selectedOrderId
    : 0;

$errors = [];
$oldRating = 5;
$oldComment = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/client/submit-review.php';
}

$paymentHistory = find_client_payment_history($currentUserId);
$unratedOrders = find_unrated_completed_orders_by_client($currentUserId);
$submittedReviews = find_reviews_by_client($currentUserId);

$isRatedNow = (($_GET['rated'] ?? '') === '1');

$paymentStatusMap = [
    'awaiting_payment' => ['label' => 'Menunggu Pembayaran', 'class' => 'badge badge-warning'],
    'pending_verification' => ['label' => 'Pending Verification', 'class' => 'badge badge-warning'],
    'verified' => ['label' => 'Verified', 'class' => 'badge badge-success'],
    'expired' => ['label' => 'Expired', 'class' => 'badge badge-danger'],
    'cancelled' => ['label' => 'Cancelled', 'class' => 'badge badge-danger'],
];

$pageTitle = 'Riwayat Transaksi & Rating — FreelanceHub';
$activeClientMenu = 'transactions';
$topbarBreadcrumb = 'Client Workspace › Riwayat Transaksi';
$topbarTitle = 'Riwayat Transaksi & Rating';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Riwayat Transaksi &amp; Rating</h1>
            <p class="body-sm text-muted">Daftar pembayaran DP, pelunasan, serta pemberian rating satu arah untuk pesanan Completed.</p>
          </div>
          <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-outline btn-sm">Kembali ke Pesanan Saya</a>
        </div>

        <div class="table-wrap mb-6">
          <table class="data-table">
            <thead>
              <tr>
                <th>Order</th>
                <th>Jenis Pembayaran</th>
                <th>Nominal</th>
                <th>Status Pembayaran</th>
                <th>Status Order</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($paymentHistory === []): ?>
                <tr>
                  <td colspan="6" class="body-sm text-muted" style="text-align:center; padding:24px;">
                    Belum ada riwayat pembayaran tercatat pada akun kamu.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($paymentHistory as $pay): ?>
                  <?php
                    $pStatus = (string) $pay['payment_status'];
                    $pBadge = $paymentStatusMap[$pStatus] ?? ['label' => ucfirst($pStatus), 'class' => 'badge'];
                    $payTypeLabel = ((string) $pay['payment_type'] === 'dp') ? 'Down Payment (DP)' : 'Pelunasan (Final)';
                  ?>
                  <tr>
                    <td data-label="Order"><strong>#<?= e((string) $pay['order_code']) ?></strong></td>
                    <td data-label="Jenis"><?= e($payTypeLabel) ?></td>
                    <td data-label="Nominal"><span class="price-text">Rp<?= number_format((float) $pay['amount'], 0, ',', '.') ?></span></td>
                    <td data-label="Status Bayar"><span class="<?= e($pBadge['class']) ?>"><?= e($pBadge['label']) ?></span></td>
                    <td data-label="Status Order">
                      <span class="<?= e(get_order_status_badge_class((string) $pay['order_status'])) ?>">
                        <span class="badge-dot"></span><?= e(format_order_status_label((string) $pay['order_status'])) ?>
                      </span>
                    </td>
                    <td data-label="Keterangan"><?= e((string) $pay['freelancer_name']) ?> — <?= e((string) $pay['service_title']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="stack-md">
          <?php if ($isRatedNow): ?>
            <div class="alert alert-success">
              <div class="alert-content">
                <span class="body-sm">Terima kasih! Rating kamu untuk Freelancer telah tersimpan.</span>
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

          <div class="card stack-md">
            <div>
              <h2 class="h4">Rating Satu Arah kepada Freelancer</h2>
              <p class="caption">Rating hanya tersedia setelah order Completed, satu kali per pesanan, dan hanya dari Client kepada Freelancer.</p>
            </div>

            <?php if ($unratedOrders !== []): ?>
              <form class="stack-md" method="POST" action="">
                <input type="hidden" name="action" value="submit_review">

                <div class="form-field">
                  <label for="rat-order" class="form-label">Pilih Pesanan Completed <span class="form-required">*</span></label>
                  <select id="rat-order" name="order_id" class="select" required>
                    <?php foreach ($unratedOrders as $item): ?>
                      <?php $isSelected = ((int) $item['id'] === $selectedOrderId) ? 'selected' : ''; ?>
                      <option value="<?= (int) $item['id'] ?>" <?= $isSelected ?>>
                        #<?= e((string) $item['order_code']) ?> — <?= e((string) $item['service_title']) ?> (<?= e((string) $item['freelancer_name']) ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-field">
                  <label for="rat-stars" class="form-label">Pilih Bintang (1–5) <span class="form-required">*</span></label>
                  <select id="rat-stars" name="rating" class="select" style="max-width:280px;" required>
                    <option value="5" <?= $oldRating === 5 ? 'selected' : '' ?>>5 Bintang — Sangat Memuaskan</option>
                    <option value="4" <?= $oldRating === 4 ? 'selected' : '' ?>>4 Bintang — Baik</option>
                    <option value="3" <?= $oldRating === 3 ? 'selected' : '' ?>>3 Bintang — Cukup</option>
                    <option value="2" <?= $oldRating === 2 ? 'selected' : '' ?>>2 Bintang — Kurang</option>
                    <option value="1" <?= $oldRating === 1 ? 'selected' : '' ?>>1 Bintang — Tidak Memuaskan</option>
                  </select>
                </div>

                <div class="form-field">
                  <label for="rat-rev" class="form-label">Ulasan Teks Opsional</label>
                  <textarea
                    id="rat-rev"
                    name="comment"
                    class="textarea"
                    maxlength="1500"
                    placeholder="Tulis pengalaman kerja sama Anda dengan Freelancer..."
                  ><?= e($oldComment) ?></textarea>
                </div>

                <div>
                  <button type="submit" class="btn btn-primary">Kirim Rating</button>
                </div>
              </form>
            <?php else: ?>
              <div class="card-muted">
                <p class="body-sm text-muted">
                  Tidak ada pesanan <strong>Completed</strong> yang menunggu penilaian saat ini. Rating baru akan muncul setelah kamu menyetujui hasil final pada suatu pesanan.
                </p>
              </div>
            <?php endif; ?>
          </div>

          <?php if ($submittedReviews !== []): ?>
            <div class="card stack-md">
              <h2 class="h4">Rating yang Sudah Dikirim</h2>
              <div class="stack-sm">
                <?php foreach ($submittedReviews as $rev): ?>
                  <div class="card-muted stack-xs">
                    <div class="between">
                      <strong>Rating Terkirim untuk <?= e((string) $rev['freelancer_name']) ?> (#<?= e((string) $rev['order_code']) ?>)</strong>
                      <span class="rating-stars" aria-label="<?= (int) $rev['rating'] ?> dari 5 bintang">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="<?= $i <= (int) $rev['rating'] ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.8"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        <?php endfor; ?>
                      </span>
                    </div>
                    <p class="caption text-muted">
                      <?= e((string) $rev['service_title']) ?> &bull; Dinilai <?= e(date('d M Y, H:i', strtotime((string) $rev['created_at']))) ?>
                    </p>
                    <?php if (!empty($rev['comment'])): ?>
                      <p class="body-sm text-muted">&ldquo;<?= nl2br(e((string) $rev['comment'])) ?>&rdquo;</p>
                    <?php endif; ?>
                    <p class="caption">Satu pesanan hanya memiliki satu rating Client (tidak dapat mengirim ulang).</p>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>