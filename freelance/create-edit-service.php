<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('freelancer');
require_once BASE_PATH . '/app/functions/services.php';

$freelancerId = (int) $_SESSION['user']['id'];
$serviceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEditMode = ($serviceId !== false && $serviceId !== null && $serviceId > 0);
$existingService = null;

if ($isEditMode) {
    $existingService = find_freelancer_service_by_id((int) $serviceId, $freelancerId);
    if (!$existingService) {
        set_flash('error', 'Layanan tidak ditemukan atau bukan milik Anda.');
        redirect('freelance/my-services.php');
    }
}

// Proses form POST (Create / Edit) dengan CSRF + PRG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirectTarget = $isEditMode
        ? 'freelance/create-edit-service.php?id=' . (int) $serviceId
        : 'freelance/create-edit-service.php';

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('errors', ['Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.']);
        redirect($redirectTarget);
    }

    $result = save_freelancer_service(
        $freelancerId,
        $_POST,
        $_FILES['cover_image'] ?? null,
        $isEditMode ? (int) $serviceId : null
    );

    if ($result['ok']) {
        if ($result['created']) {
            set_flash('success', 'Layanan baru berhasil ditambahkan.');
        } else {
            set_flash('success', 'Perubahan layanan berhasil disimpan.');
        }
        redirect('freelance/my-services.php');
    }

    set_flash('errors', $result['errors']);
    set_flash('old_input', [
        'title'          => (string) ($_POST['title'] ?? ''),
        'category_id'    => (string) ($_POST['category_id'] ?? ''),
        'starting_price' => (string) ($_POST['starting_price'] ?? ''),
        'estimated_days' => (string) ($_POST['estimated_days'] ?? ''),
        'description'    => (string) ($_POST['description'] ?? ''),
        'status'         => (string) ($_POST['status'] ?? 'active'),
    ]);
    redirect($redirectTarget);
}

$categories = get_active_categories();
$flashErrors = get_flash('errors', []);
$oldInput = get_flash('old_input', []);

$formValues = [
    'title'          => $oldInput['title'] ?? ($existingService['title'] ?? ''),
    'category_id'    => $oldInput['category_id'] ?? (isset($existingService['category_id']) ? (string) $existingService['category_id'] : ''),
    'starting_price' => $oldInput['starting_price'] ?? (isset($existingService['starting_price']) ? (string) ((int) round((float) $existingService['starting_price'])) : ''),
    'estimated_days' => $oldInput['estimated_days'] ?? (isset($existingService['estimated_days']) ? (string) $existingService['estimated_days'] : ''),
    'description'    => $oldInput['description'] ?? ($existingService['description'] ?? ''),
    'status'         => $oldInput['status'] ?? ($existingService['status'] ?? 'active'),
];

$hasExistingCover = $isEditMode && !empty($existingService['cover_image_path']) && is_file(BASE_PATH . '/' . $existingService['cover_image_path']);
$existingCoverUrl = $hasExistingCover
    ? get_service_cover_url($existingService['cover_image_path'], (int) $existingService['id'])
    : '';

$pageTitle = ($isEditMode ? 'Edit Jasa' : 'Buat Jasa Baru') . ' — ' . APP_NAME;
$activeFreelancerMenu = 'services';
$topbarBreadcrumb = 'Freelancer Workspace › ' . ($isEditMode ? 'Edit Jasa' : 'Buat Jasa');
$topbarTitle = $isEditMode ? 'Edit Jasa' : 'Buat Jasa Baru';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2"><?= $isEditMode ? 'Edit Jasa' : 'Buat Jasa Baru' ?></h1>
            <p class="body-sm text-muted">Lengkapi informasi layanan yang akan tampil pada Explore Services dan profil Freelancer bila dipublikasikan.</p>
          </div>
          <a href="my-services.php" class="btn btn-outline btn-sm">Kembali ke Jasa Saya</a>
        </div>

        <?php if (empty($categories)): ?>
          <div class="alert alert-warning mb-4" role="alert">
            <div class="alert-content">
              <span class="body-sm">Belum ada kategori aktif di tabel <code>categories</code>. Tambahkan minimal satu kategori aktif di database terlebih dahulu agar layanan bisa disimpan.</span>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($flashErrors)): ?>
          <div class="alert alert-danger mb-4" role="alert">
            <div class="alert-content">
              <ul class="body-sm" style="margin:0;padding-left:18px;">
                <?php foreach ($flashErrors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <div class="card">
          <form method="POST" action="" enctype="multipart/form-data" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-field">
              <label for="sv-title" class="form-label">Judul Layanan <span class="form-required">*</span></label>
              <input id="sv-title" name="title" type="text" class="input" required maxlength="150" placeholder="Contoh: Desain logo profesional untuk brand &amp; UMKM" value="<?= e($formValues['title']) ?>">
            </div>

            <div class="form-field">
              <label for="sv-cat" class="form-label">Kategori <span class="form-required">*</span></label>
              <select id="sv-cat" name="category_id" class="select" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['id'] ?>"<?= (string) $formValues['category_id'] === (string) $cat['id'] ? ' selected' : '' ?>>
                    <?= e($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-field">
              <label for="sv-price" class="form-label">Harga Mulai (Rupiah) <span class="form-required">*</span></label>
              <input id="sv-price" name="starting_price" type="number" min="1000" step="1000" class="input" required placeholder="Contoh: 150000" value="<?= e($formValues['starting_price']) ?>">
              <span class="form-hint">Masukkan nominal dalam Rupiah tanpa titik/koma dan harus bernilai positif.</span>
            </div>

            <div class="form-field">
              <label for="sv-dur" class="form-label">Estimasi Durasi Pengerjaan (Hari) <span class="form-required">*</span></label>
              <input id="sv-dur" name="estimated_days" type="number" min="1" max="365" class="input" required placeholder="Contoh: 5" value="<?= e($formValues['estimated_days']) ?>">
              <span class="form-hint">Perkiraan lama pengerjaan dalam satuan hari (1–365 hari).</span>
            </div>

            <div class="form-field form-field--full">
              <label for="sv-desc" class="form-label">Deskripsi Layanan <span class="form-required">*</span></label>
              <textarea id="sv-desc" name="description" class="textarea" required maxlength="5000" placeholder="Jelaskan ruang lingkup layanan, deliverables yang diberikan, serta ketentuan pengerjaan Anda..."><?= e($formValues['description']) ?></textarea>
              <span class="form-hint">Minimal 20 karakter. Jelaskan secara rinci agar Client memahami apa yang mereka dapatkan.</span>
            </div>

            <?php if ($hasExistingCover): ?>
              <div class="form-field form-field--full">
                <span class="form-label">Cover Saat Ini</span>
                <div style="max-width:280px;border:1px solid var(--color-border);border-radius:var(--radius-card);overflow:hidden;">
                  <img src="<?= e($existingCoverUrl) ?>" alt="Cover layanan saat ini" style="width:100%;display:block;aspect-ratio:16/10;object-fit:cover;">
                </div>
              </div>
            <?php endif; ?>

            <div class="form-field form-field--full">
              <label for="sv-cover" class="form-label">Gambar Cover Layanan (Opsional)</label>
              <div class="dropzone<?= $hasExistingCover ? ' dropzone--filled' : '' ?>" data-dropzone tabindex="0" role="button" style="cursor: pointer;">
                <input id="sv-cover" name="cover_image" type="file" class="sr-only" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-dropzone-input>
                <span class="dropzone__icon">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                </span>
                <strong class="body-sm"><?= $hasExistingCover ? 'Ganti Cover Image (Opsional)' : 'Upload Cover Image (Opsional)' ?></strong>
                <p class="caption" data-dropzone-status>Seret &amp; lepas gambar cover ke sini, atau klik untuk memilih file.</p>
                <p class="caption">Cover maksimal 5 MB &bull; Format: JPG/JPEG, PNG, WEBP.</p>
              </div>
            </div>

            <div class="form-field--full cluster">
              <button type="submit" name="status" value="inactive" class="btn btn-outline">
                Simpan sebagai Nonaktif
              </button>
              <button type="submit" name="status" value="active" class="btn btn-primary">
                <?= $isEditMode ? 'Simpan &amp; Publikasikan' : 'Publikasikan Layanan' ?>
              </button>
            </div>
          </form>
        </div>

        <script src="<?= e(app_url('assets/js/dropzone.js')) ?>"></script>
<?php
require_once BASE_PATH . '/app/includes/freelancer-layout-end.php';
