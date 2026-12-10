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

if ($order === null || $currentUserId !== (int) $order['freelancer_id']) {
    http_response_code(404);
    exit;
}

$latestAgreement = find_latest_agreement_by_order((int) $order['id']);
$errors = [];

$old = [
    'scope_description' => $latestAgreement['scope_description'] ?? '',
    'deliverables_description' => $latestAgreement['deliverables_description'] ?? '',
    'total_amount' => isset($latestAgreement['total_amount']) ? (string) (int) $latestAgreement['total_amount'] : '',
    'dp_amount' => isset($latestAgreement['dp_amount']) ? (string) (int) $latestAgreement['dp_amount'] : '',
    'estimated_duration_days' => isset($latestAgreement['estimated_duration_days']) ? (string) $latestAgreement['estimated_duration_days'] : '',
    'terms' => $latestAgreement['terms'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/freelancer/send-agreement.php';
}

$remainingPreview = 0;
if (is_numeric($old['total_amount']) && is_numeric($old['dp_amount'])) {
    $remainingPreview = max(0, (float) $old['total_amount'] - (float) $old['dp_amount']);
}

$pageTitle = 'Agreement Form #' . $order['order_code'] . ' — FreelanceHub';
$activeFreelancerMenu = 'orders';
$topbarBreadcrumb = 'Freelancer Workspace › Agreement Form';
$topbarTitle = 'Agreement Form #' . $order['order_code'];

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Agreement Form — Order #<?= e($order['order_code']) ?></h1>
            <p class="body-sm text-muted">Tetapkan ruang lingkup, deliverables, harga final, DP, sisa pelunasan, dan estimasi tenggat untuk disetujui Client <?= e($order['client_name']) ?>.</p>
          </div>
          <div class="cluster-sm">
            <a href="order-detail.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm">Detail Order</a>
            <a href="chat-negotiation.php?order_id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm">Chat Order</a>
          </div>
        </div>

        <?php if ($latestAgreement !== null && $latestAgreement['status'] === 'approved'): ?>
          <div class="card stack-md">
            <div class="between">
              <div class="cluster-sm">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <h2 class="h4">Agreement Terkunci (Versi <?= (int) $latestAgreement['version_no'] ?>)</h2>
              </div>
              <span class="badge badge-success">Approved &amp; Locked</span>
            </div>
            <p class="body-sm text-muted">Client telah menyetujui Agreement Form. Seluruh field ruang lingkup, harga, DP, dan tenggat kini terkunci dan tidak dapat diedit.</p>
            <div class="kv-list">
              <div class="kv-row"><span class="kv-label">Harga Total Final</span><span class="kv-value">Rp<?= number_format((float) $latestAgreement['total_amount'], 0, ',', '.') ?></span></div>
              <div class="kv-row"><span class="kv-label">Besaran DP</span><span class="kv-value">Rp<?= number_format((float) $latestAgreement['dp_amount'], 0, ',', '.') ?></span></div>
              <div class="kv-row"><span class="kv-label">Sisa Pelunasan</span><span class="kv-value">Rp<?= number_format((float) $latestAgreement['remaining_amount'], 0, ',', '.') ?></span></div>
              <div class="kv-row"><span class="kv-label">Estimasi Durasi</span><span class="kv-value"><?= (int) $latestAgreement['estimated_duration_days'] ?> hari kerja</span></div>
            </div>
            <div>
              <strong class="body-sm">Ruang Lingkup Pekerjaan:</strong>
              <p class="body-sm text-muted mt-1"><?= nl2br(e($latestAgreement['scope_description'])) ?></p>
            </div>
            <div>
              <strong class="body-sm">Deliverables / Output:</strong>
              <p class="body-sm text-muted mt-1"><?= nl2br(e($latestAgreement['deliverables_description'])) ?></p>
            </div>
            <?php if (!empty($latestAgreement['terms'])): ?>
              <div>
                <strong class="body-sm">Ketentuan Tambahan:</strong>
                <p class="body-sm text-muted mt-1"><?= nl2br(e($latestAgreement['terms'])) ?></p>
              </div>
            <?php endif; ?>
          </div>

        <?php elseif ($latestAgreement !== null && $latestAgreement['status'] === 'sent'): ?>
          <div class="card stack-md">
            <div class="between">
              <h2 class="h4">Agreement Terkirim (Versi <?= (int) $latestAgreement['version_no'] ?>)</h2>
              <span class="badge badge-warning">Pending Agreement</span>
            </div>
            <div class="alert alert-warning">
              <div class="alert-content">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span class="body-sm">
                  Menunggu respons Client (batas waktu 3 × 24 jam hingga
                  <strong><?= e(date('d M Y, H:i', strtotime($latestAgreement['expires_at']))) ?></strong>).
                </span>
              </div>
            </div>
            <p class="body-sm text-muted">
              Total Rp<?= number_format((float) $latestAgreement['total_amount'], 0, ',', '.') ?> &bull;
              DP Rp<?= number_format((float) $latestAgreement['dp_amount'], 0, ',', '.') ?> &bull;
              Sisa Rp<?= number_format((float) $latestAgreement['remaining_amount'], 0, ',', '.') ?> &bull;
              Estimasi <?= (int) $latestAgreement['estimated_duration_days'] ?> hari kerja.
            </p>
            <div>
              <strong class="body-sm">Ruang Lingkup Pekerjaan:</strong>
              <p class="body-sm text-muted mt-1"><?= nl2br(e($latestAgreement['scope_description'])) ?></p>
            </div>
            <div>
              <strong class="body-sm">Deliverables / Output:</strong>
              <p class="body-sm text-muted mt-1"><?= nl2br(e($latestAgreement['deliverables_description'])) ?></p>
            </div>
            <?php if (!empty($latestAgreement['terms'])): ?>
              <div>
                <strong class="body-sm">Ketentuan Tambahan:</strong>
                <p class="body-sm text-muted mt-1"><?= nl2br(e($latestAgreement['terms'])) ?></p>
              </div>
            <?php endif; ?>
          </div>

        <?php else: ?>
          <?php if ($latestAgreement !== null && $latestAgreement['status'] === 'change_requested'): ?>
            <div class="card stack-md mb-4">
              <div class="between">
                <h2 class="h4">Client Meminta Perubahan (Versi <?= (int) $latestAgreement['version_no'] ?>)</h2>
                <span class="badge badge-danger">Changes Requested</span>
              </div>
              <p class="body-sm text-muted">
                <strong>Catatan Client:</strong>
                <?= nl2br(e($latestAgreement['client_response_note'] ?? 'Tidak ada catatan.')) ?>
              </p>
            </div>
          <?php elseif ($latestAgreement !== null && $latestAgreement['status'] === 'expired'): ?>
            <div class="card stack-md mb-4">
              <div class="between">
                <h2 class="h4">Agreement Sebelumnya Kedaluwarsa (Versi <?= (int) $latestAgreement['version_no'] ?>)</h2>
                <span class="badge badge-danger">Expired</span>
              </div>
              <p class="body-sm text-muted">Client tidak merespons dalam batas 3 × 24 jam. Silakan sesuaikan atau kirim ulang Agreement versi baru.</p>
            </div>
          <?php endif; ?>

          <div class="card">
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

            <form class="form-grid" method="POST" action="">
              <div class="form-field form-field--full">
                <label for="ag-scope" class="form-label">Ruang Lingkup Pekerjaan <span class="form-required">*</span></label>
                <textarea id="ag-scope" name="scope_description" class="textarea" required><?= e($old['scope_description']) ?></textarea>
              </div>
              <div class="form-field form-field--full">
                <label for="ag-deliv" class="form-label">Deliverables / Output <span class="form-required">*</span></label>
                <textarea id="ag-deliv" name="deliverables_description" class="textarea" style="min-height:84px;" required><?= e($old['deliverables_description']) ?></textarea>
              </div>
              <div class="form-field">
                <label for="ag-total" class="form-label">Harga Total Final (Rp) <span class="form-required">*</span></label>
                <input id="ag-total" name="total_amount" type="number" min="0" step="100" class="input" value="<?= e($old['total_amount']) ?>" placeholder="Contoh: 500000" required>
              </div>
              <div class="form-field">
                <label for="ag-dp" class="form-label">Besaran DP (Rp) <span class="form-required">*</span></label>
                <input id="ag-dp" name="dp_amount" type="number" min="0" step="100" class="input" value="<?= e($old['dp_amount']) ?>" placeholder="Contoh: 200000" required>
              </div>
              <div class="form-field">
                <label for="ag-rem" class="form-label">Sisa Pembayaran (Otomatis)</label>
                <input id="ag-rem" type="text" class="input" value="Rp<?= number_format($remainingPreview, 0, ',', '.') ?>" readonly>
                <span class="form-hint">Dihitung otomatis dari Harga Total dikurangi DP.</span>
              </div>
              <div class="form-field">
                <label for="ag-dur" class="form-label">Estimasi Durasi (Hari Kerja) <span class="form-required">*</span></label>
                <input id="ag-dur" name="estimated_duration_days" type="number" min="1" class="input" value="<?= e($old['estimated_duration_days']) ?>" placeholder="Contoh: 5" required>
              </div>
              <div class="form-field form-field--full">
                <label for="ag-terms" class="form-label">Ketentuan Tambahan</label>
                <textarea id="ag-terms" name="terms" class="textarea" style="min-height:80px;" placeholder="Contoh: Maksimal 2 kali revisi minor sesuai scope."><?= e($old['terms']) ?></textarea>
              </div>
              <div class="form-field--full">
                <button type="submit" class="btn btn-primary">Kirim Agreement ke Client</button>
              </div>
            </form>
          </div>

          <script>
            (function () {
              const totalInput = document.getElementById('ag-total');
              const dpInput = document.getElementById('ag-dp');
              const remInput = document.getElementById('ag-rem');
              if (!totalInput || !dpInput || !remInput) return;

              function updateRemaining() {
                const total = parseFloat(totalInput.value) || 0;
                const dp = parseFloat(dpInput.value) || 0;
                const remaining = Math.max(0, total - dp);
                remInput.value = 'Rp' + remaining.toLocaleString('id-ID');
              }

              totalInput.addEventListener('input', updateRemaining);
              dpInput.addEventListener('input', updateRemaining);
            })();
          </script>
        <?php endif; ?>
<?php require_once BASE_PATH . '/app/includes/freelancer-layout-end.php'; ?>