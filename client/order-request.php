<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/services.php';

require_once BASE_PATH . '/app/guards/role-check.php';
require_role('client');

// Ambil dan validasi ID layanan dari URL (?service_id=...)
$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);

if ($serviceId === false || $serviceId === null || $serviceId < 1) {
    http_response_code(404);
    exit;
}

// Ambil data layanan aktif dari database
$service = find_active_service_by_id($serviceId);

if ($service === null) {
    http_response_code(404);
    exit;
}

$errors = [];
$old = [
    'job_title' => '',
    'description' => '',
    'expected_output' => '',
    'reference' => '',
    'additional_notes' => '',
];

// Proses simpan saat form dikirim (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once BASE_PATH . '/app/actions/client/create-order.php';
}

$createdOrderCode = trim((string) ($_GET['created'] ?? ''));

$coverSrc = !empty($service['cover_image_path'])
    ? $service['cover_image_path']
    : '../assets/images/services/logo-design.svg';
$pageTitle = 'Order Request Form — FreelanceHub';
$activeClientMenu = 'orders';
$topbarBreadcrumb = 'Client Workspace › Order Request';
$topbarTitle = 'Order Request Form';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Order Request Form</h1>
            <p class="body-sm text-muted">Kirim permintaan awal kepada Freelancer sebelum masuk ke chat negosiasi dan Agreement Form.</p>
          </div>
         
        </div>

        <div class="split-main">
          <div>
            <div>
              <?php if ($createdOrderCode !== ''): ?>
                <div class="card stack-md">
                  <div class="between">
                    <div>
                      <span class="caption">Order Request Terkirim</span>
                      <h2 class="h4">Order #<?= e($createdOrderCode) ?> — <?= e($service['title']) ?></h2>
                    </div>
                    <span class="badge"><span class="badge-dot"></span>Negotiation</span>
                  </div>
                  <p class="body-sm text-muted">
                    Permintaan pesanan berhasil dikirim. Menunggu respons awal dari Freelancer
                    <strong><?= e($service['freelancer_name']) ?></strong> untuk memulai negosiasi.
                  </p>
                  <div class="cluster">
                    <a href="my-orders.php" class="btn btn-primary btn-sm">Lihat di Pesanan Saya</a>
                    <a href="order-request.php?service_id=<?= (int) $service['id'] ?>" class="btn btn-outline btn-sm">Buat Order Lain</a>
                  </div>
                </div>
              <?php else: ?>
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
                    <div class="form-field">
                      <label for="or-service" class="form-label">Layanan Terpilih</label>
                      <input
                        id="or-service"
                        type="text"
                        class="input"
                        value="<?= e($service['title']) ?>"
                        readonly
                      >
                    </div>
                    <div class="form-field">
                      <label for="or-freelancer" class="form-label">Freelancer</label>
                      <input
                        id="or-freelancer"
                        type="text"
                        class="input"
                        value="<?= e($service['freelancer_name']) ?>"
                        readonly
                      >
                    </div>
                    <div class="form-field form-field--full">
                      <label for="or-title" class="form-label">
                        Judul Pekerjaan <span class="form-required">*</span>
                      </label>
                      <input
                        id="or-title"
                        name="job_title"
                        type="text"
                        class="input"
                        value="<?= e($old['job_title']) ?>"
                        required
                        maxlength="150"
                      >
                    </div>
                    <div class="form-field form-field--full">
                      <label for="or-desc" class="form-label">
                        Deskripsi Kebutuhan <span class="form-required">*</span>
                      </label>
                      <textarea
                        id="or-desc"
                        name="description"
                        class="textarea"
                        required
                        minlength="20"
                      ><?= e($old['description']) ?></textarea>
                      <span class="form-hint">Minimal 20 karakter.</span>
                    </div>
                    <div class="form-field form-field--full">
                      <label for="or-output" class="form-label">
                        Target / Output yang Diharapkan <span class="form-required">*</span>
                      </label>
                      <textarea
                        id="or-output"
                        name="expected_output"
                        class="textarea"
                        style="min-height:84px;"
                        required
                      ><?= e($old['expected_output']) ?></textarea>
                    </div>
                    <div class="form-field form-field--full">
                      <label for="or-ref" class="form-label">
                        Referensi Opsional (URL atau Teks)
                      </label>
                      <input
                        id="or-ref"
                        name="reference"
                        type="text"
                        class="input"
                        value="<?= e($old['reference']) ?>"
                        placeholder="Masukkan URL atau teks referensi"
                      >
                      <span class="form-hint">
                        Tahap Order Request tidak memerlukan upload file lampiran.
                      </span>
                    </div>
                    <div class="form-field form-field--full">
                      <label for="or-notes" class="form-label">
                        Catatan Tambahan Opsional
                      </label>
                      <input
                        id="or-notes"
                        name="additional_notes"
                        type="text"
                        class="input"
                        value="<?= e($old['additional_notes']) ?>"
                        placeholder="Masukkan catatan tambahan"
                      >
                    </div>
                    <div class="form-field--full cluster">
                      <button type="submit" class="btn btn-primary">
                        Kirim Order Request
                      </button>
                    </div>
                  </form>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <aside class="card stack-sm">
            <h2 class="h5">Ringkasan Layanan</h2>
            <img src="<?= e($coverSrc) ?>" alt="<?= e($service['title']) ?>" style="border-radius:10px;border:1px solid var(--color-border);">
            <strong class="body-sm"><?= e($service['title']) ?></strong>
            <p class="caption">Freelancer: <?= e($service['freelancer_name']) ?> &bull; Mulai Rp<?= number_format((float) $service['starting_price'], 0, ',', '.') ?></p>
            <hr class="divider" style="margin:6px 0;">
            <p class="caption">Harga final, DP, pelunasan, dan deadline baru ditetapkan saat Freelancer mengirim Agreement Form.</p>
          </aside>
        </div>
<?php require_once BASE_PATH . '/app/includes/client-layout-end.php'; ?>