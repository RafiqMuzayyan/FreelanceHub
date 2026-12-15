<?php

declare(strict_types=1);

/**
 * Komponen pemilihan metode pembayaran Virtual Account & QRIS (Simulasi Lokal).
 * Variabel yang diharapkan tersedia dari halaman pemanggil:
 * - $payment (array)
 * - $paymentType ('dp' | 'final')
 */
$paymentChannels = get_active_payment_channels();
$channelState = find_payment_channel_state((int) $payment['id']);
$selectedChannelId = (int) ($channelState['payment_channel_id'] ?? 0);
$selectedChannelType = (string) ($channelState['channel_type'] ?? '');
$vaNumber = (string) ($channelState['va_number'] ?? '');
$paymentRef = (string) ($channelState['payment_reference'] ?? '');
$qrPayload = (string) ($channelState['qr_payload'] ?? '');
$channelName = (string) ($channelState['channel_name'] ?? '');
$channelInstructions = (string) ($channelState['instructions'] ?? '');
$paymentLabel = ($paymentType === 'dp') ? 'DP' : 'Pelunasan';
?>
              <div class="card stack-md">
                <div class="between">
                  <div>
                    <span class="badge badge-primary mb-2">Opsi 1 &bull; Otomatis (VA / QRIS)</span>
                    <h2 class="h4">Bayar Instan via Virtual Account atau QRIS</h2>
                  </div>
                  <span class="price-text h4"><?= e(format_rupiah($payment['amount'])) ?></span>
                </div>

                <p class="body-sm text-muted">
                  Pilih bank Virtual Account atau QRIS di bawah ini. Pembayaran terverifikasi otomatis tanpa perlu mengunggah bukti transfer.
                </p>

                <form method="POST" action="" class="stack-sm">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="select_payment_channel">

                  <div class="form-field">
                    <label for="payment-channel-select" class="form-label">Pilih Metode Pembayaran</label>
                    <select id="payment-channel-select" name="payment_channel_id" class="select" required>
                      <option value="">-- Pilih Bank Virtual Account atau QRIS --</option>
                      <?php foreach ($paymentChannels as $ch): ?>
                        <option value="<?= (int) $ch['id'] ?>"<?= $selectedChannelId === (int) $ch['id'] ? ' selected' : '' ?>>
                          <?= e((string) $ch['name']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="cluster">
                    <button type="submit" class="btn btn-primary btn-sm">
                      <?= $selectedChannelId > 0 ? 'Ganti Metode & Buat Kode Baru' : 'Buat Kode Pembayaran' ?>
                    </button>
                  </div>
                </form>

                <?php if ($selectedChannelId > 0 && $selectedChannelType === 'virtual_account' && $vaNumber !== ''): ?>
                  <div class="card-muted stack-sm">
                    <div class="between">
                      <strong class="body-sm"><?= e($channelName) ?></strong>
                      <span class="badge badge-info">Virtual Account</span>
                    </div>

                    <div class="file-row">
                      <div>
                        <span class="caption text-muted">Nomor Virtual Account</span>
                        <div class="h4" style="margin-top:2px;"><code id="va-number-text"><?= e($vaNumber) ?></code></div>
                      </div>
                      <button type="button" class="btn btn-outline btn-sm" id="btn-copy-va" data-copy-va="<?= e($vaNumber) ?>">
                        Salin Nomor VA
                      </button>
                    </div>

                    <?php if ($channelInstructions !== ''): ?>
                      <p class="caption text-muted"><?= e($channelInstructions) ?></p>
                    <?php endif; ?>

                    <div class="cluster">
                      <a
                        href="<?= e(app_url('pages/payment-simulator.php?va=' . rawurlencode($vaNumber))) ?>"
                        target="_blank"
                        rel="noopener"
                        class="btn btn-primary btn-sm"
                      >
                        Buka Simulator VA (Bayar Sekarang)
                      </a>
                    </div>
                  </div>

                  <script>
                    (function () {
                      var btn = document.getElementById('btn-copy-va');
                      if (!btn) return;
                      btn.addEventListener('click', function () {
                        var va = btn.getAttribute('data-copy-va') || '';
                        if (navigator.clipboard && va) {
                          navigator.clipboard.writeText(va).then(function () {
                            var oldText = btn.textContent;
                            btn.textContent = 'Tersalin!';
                            setTimeout(function () { btn.textContent = oldText; }, 1800);
                          });
                        }
                      });
                    })();
                  </script>

                <?php elseif ($selectedChannelId > 0 && $selectedChannelType === 'qris' && $qrPayload !== ''): ?>
                  <div class="card-muted stack-sm">
                    <div class="between">
                      <strong class="body-sm"><?= e($channelName) ?></strong>
                      <span class="badge badge-info">QRIS Dinamis</span>
                    </div>

                    <div class="between" style="flex-wrap:wrap; gap:16px; align-items:center;">
                      <div id="qris-canvas-box" style="padding:12px; background:#fff; border:1px solid var(--color-border); border-radius:10px; display:inline-block;"></div>
                      <div class="stack-xs" style="flex:1; min-width:220px;">
                        <span class="caption text-muted">Kode Referensi QRIS</span>
                        <strong class="body-sm"><code><?= e($paymentRef) ?></code></strong>
                        <span class="caption text-muted">Nominal Tagihan: <strong><?= e(format_rupiah($payment['amount'])) ?></strong></span>
                        <?php if ($channelInstructions !== ''): ?>
                          <p class="caption text-muted"><?= e($channelInstructions) ?></p>
                        <?php endif; ?>
                        <div class="cluster" style="margin-top:6px;">
                          <a
                            href="<?= e(app_url('pages/payment-simulator.php?ref=' . rawurlencode($paymentRef))) ?>"
                            target="_blank"
                            rel="noopener"
                            class="btn btn-primary btn-sm"
                          >
                            Simulasi Scan &amp; Bayar QRIS
                          </a>
                        </div>
                      </div>
                    </div>
                  </div>

                  <script src="<?= e(app_url('assets/js/qrcode.min.js')) ?>"></script>
                  <script>
                    (function () {
                      var box = document.getElementById('qris-canvas-box');
                      if (!box) return;
                      if (typeof QRCode !== 'undefined') {
                        new QRCode(box, {
                          text: <?= json_encode($qrPayload, JSON_UNESCAPED_SLASHES) ?>,
                          width: 156,
                          height: 156
                        });
                      } else {
                        box.innerHTML = '<span class="caption text-muted">QR aktif (offline)<br><strong><?= e($paymentRef) ?></strong></span>';
                      }
                    })();
                  </script>
                <?php endif; ?>
              </div>