<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/payment-simulator.php';

$lookupInput = trim((string) ($_GET['va'] ?? $_GET['ref'] ?? $_POST['lookup_code'] ?? ''));
$flashSuccess = null;
$flashError = null;

// Proses konfirmasi pembayaran simulasi (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_pay') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        $flashError = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $payId = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
        if ($payId === false || $payId === null || $payId < 1) {
            $flashError = 'ID tagihan tidak valid.';
        } else {
            $res = simulate_pay_payment($payId);
            if ($res['ok']) {
                $flashSuccess = $res['message'];
            } else {
                $flashError = $res['message'];
            }
        }
    }
}

$payment = $lookupInput !== '' ? find_payment_by_va_or_ref($lookupInput) : null;
if ($lookupInput !== '' && $payment === null && $flashError === null) {
    $flashError = 'Nomor Virtual Account atau Kode Referensi tidak ditemukan. Periksa kembali nomor yang dimasukkan.';
}

$pageTitle = 'Simulator Pembayaran VA & QRIS — ' . APP_NAME;
$activeNav = '';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/navbar.php';
?>

  <main id="main-content">
    <section class="section-sm">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= e(app_url('index.php')) ?>">Beranda</a><span>/</span>
          <span>Simulator Pembayaran VA &amp; QRIS</span>
        </nav>

        <div class="mb-6">
          <span class="badge badge-primary mb-2">Sandbox Lokal</span>
          <h1 class="h2">Simulator Pembayaran Virtual Account &amp; QRIS</h1>
          <p class="body-sm text-muted">
            Masukkan Nomor Virtual Account atau Kode Referensi QRIS untuk melihat detail tagihan secara otomatis dan mensimulasikan pembayaran.
          </p>
        </div>

        <?php if ($flashSuccess !== null): ?>
          <div class="alert alert-success mb-4" role="status"><?= e($flashSuccess) ?></div>
        <?php endif; ?>

        <?php if ($flashError !== null): ?>
          <div class="alert alert-danger mb-4" role="alert"><?= e($flashError) ?></div>
        <?php endif; ?>

        <div class="split-main">
          <div class="stack-lg">
            <div class="card stack-md">
              <h2 class="h4">1. Cek Tagihan (Input Nomor VA / Kode QRIS)</h2>
              <form method="GET" action="" class="stack-md">
                <div class="form-field">
                  <label for="sim-va" class="form-label">Nomor Virtual Account atau Kode Referensi</label>
                  <input
                    id="sim-va"
                    name="va"
                    type="text"
                    class="input"
                    value="<?= e($lookupInput) ?>"
                    placeholder="Contoh: 3901008000000142 atau FH-DP-0001-42"
                    required
                  >
                </div>
                <div class="cluster">
                  <button type="submit" class="btn btn-primary">Cek Detail Tagihan</button>
                  <?php if ($lookupInput !== ''): ?>
                    <a href="<?= e(app_url('pages/payment-simulator.php')) ?>" class="btn btn-outline">Reset</a>
                  <?php endif; ?>
                </div>
              </form>
            </div>

            <?php if ($payment !== null): ?>
              <?php
              $isPaid = ($payment['status'] === 'verified');
              $isPayable = in_array($payment['status'], ['awaiting_payment', 'pending_verification'], true);
              $jenisLabel = $payment['payment_type'] === 'dp' ? 'Down Payment (DP)' : 'Pelunasan Akhir';
              ?>
              <div class="card stack-md">
                <div class="between">
                  <h2 class="h4">2. Rincian Tagihan Ditemukan</h2>
                  <?php if ($isPaid): ?>
                    <span class="badge badge-success">Lunas / Terverifikasi</span>
                  <?php elseif ($isPayable): ?>
                    <span class="badge badge-warning">Menunggu Pembayaran</span>
                  <?php else: ?>
                    <span class="badge"><?= e((string) $payment['status']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="kv-list">
                  <div class="kv-row">
                    <span class="kv-label">Tujuan Pembayaran</span>
                    <span class="kv-value"><strong><?= e(APP_NAME) ?> Escrow</strong></span>
                  </div>
                  <div class="kv-row">
                    <span class="kv-label">Metode / Channel</span>
                    <span class="kv-value"><?= e((string) ($payment['channel_name'] ?? 'Virtual Account')) ?></span>
                  </div>
                  <?php if (!empty($payment['va_number'])): ?>
                    <div class="kv-row">
                      <span class="kv-label">Nomor Virtual Account</span>
                      <span class="kv-value"><code><?= e((string) $payment['va_number']) ?></code></span>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($payment['payment_reference'])): ?>
                    <div class="kv-row">
                      <span class="kv-label">Kode Referensi</span>
                      <span class="kv-value"><code><?= e((string) $payment['payment_reference']) ?></code></span>
                    </div>
                  <?php endif; ?>
                  <div class="kv-row">
                    <span class="kv-label">Pesanan</span>
                    <span class="kv-value">#<?= e((string) $payment['order_code']) ?> — <?= e((string) $payment['service_title']) ?></span>
                  </div>
                  <div class="kv-row">
                    <span class="kv-label">Jenis Tagihan</span>
                    <span class="kv-value"><?= e($jenisLabel) ?></span>
                  </div>
                  <div class="kv-row">
                    <span class="kv-label">Nama Client</span>
                    <span class="kv-value"><?= e((string) $payment['client_name']) ?></span>
                  </div>
                  <div class="kv-row">
                    <span class="kv-label">Nominal Tagihan</span>
                    <span class="kv-value price-text"><strong>Rp<?= number_format((float) $payment['amount'], 0, ',', '.') ?></strong></span>
                  </div>
                  <?php if (!empty($payment['due_at'])): ?>
                    <div class="kv-row">
                      <span class="kv-label">Batas Waktu</span>
                      <span class="kv-value"><?= e(date('d M Y, H:i', strtotime((string) $payment['due_at']))) ?> WIB</span>
                    </div>
                  <?php endif; ?>
                </div>

                <?php if ($isPayable): ?>
                  <form method="POST" action="" class="stack-sm">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="confirm_pay">
                    <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                    <input type="hidden" name="lookup_code" value="<?= e($lookupInput) ?>">
                    <button type="submit" class="btn btn-primary btn-lg btn-block">
                      Konfirmasi &amp; Bayar Rp<?= number_format((float) $payment['amount'], 0, ',', '.') ?>
                    </button>
                  </form>
                <?php elseif ($isPaid): ?>
                  <div class="cluster">
                    <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-primary">Kembali ke Pesanan Saya</a>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>

          <aside class="sticky-panel stack-md">
            <div class="card stack-sm">
              <h2 class="h5">Cara Kerja Simulator</h2>
              <p class="body-sm text-muted">
                Halaman ini mensimulasikan aplikasi m-Banking / E-Wallet. Saat Nomor VA atau Kode QRIS dimasukkan, sistem membaca nominal tagihan langsung dari database sehingga Client tidak perlu mengetik jumlah transfer secara manual.
              </p>
              <hr class="divider" style="margin:4px 0;">
              <p class="caption text-muted">
                Setelah tombol <strong>Konfirmasi &amp; Bayar</strong> diklik, status pembayaran langsung berubah menjadi <strong>Terverifikasi</strong> dan status pesanan otomatis berlanjut ke tahap berikutnya.
              </p>
            </div>
          </aside>
        </div>
      </div>
    </section>
  </main>

<?php require_once BASE_PATH . '/app/includes/footer.php'; ?>