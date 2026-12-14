<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/guards/role-check.php';
// Gunakan require_role('client') agar user reguler yang belum punya profil Freelancer
// tetap bisa membuka halaman ini untuk mengaktifkan Mode Freelancer.
require_role('client');
require_once BASE_PATH . '/app/functions/profile.php';

$userId = (int) $_SESSION['user']['id'];

// Proses form POST (PRG pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('errors', ['Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.']);
        redirect('freelance/profile-management.php');
    }

    $result = save_freelancer_profile($userId, $_POST, $_FILES['avatar'] ?? null);

    if ($result['ok']) {
        if ($result['created']) {
            set_flash('success', 'Mode Freelancer berhasil diaktifkan! Profil Freelancer Anda sudah tersimpan.');
        } else {
            set_flash('success', 'Profil Freelancer berhasil diperbarui.');
        }
    } else {
        set_flash('errors', $result['errors']);
        set_flash('old_input', [
            'headline'            => (string) ($_POST['headline'] ?? ''),
            'location'            => (string) ($_POST['location'] ?? ''),
            'experience_years'    => (string) ($_POST['experience_years'] ?? ''),
            'bio'                 => (string) ($_POST['bio'] ?? ''),
            'is_available'        => isset($_POST['is_available']) ? '1' : '0',
            'bank_name'           => (string) ($_POST['bank_name'] ?? ''),
            'bank_account_holder' => (string) ($_POST['bank_account_holder'] ?? ''),
            'bank_account_number' => (string) ($_POST['bank_account_number'] ?? ''),
        ]);
    }

    redirect('freelance/profile-management.php');
}

$user = get_user_profile($userId);
if (!$user) {
    abort_forbidden();
}

$profile = get_freelancer_profile($userId);
$isFreelancer = $profile !== null;
$stats = get_freelancer_stats($userId);
$avatarUrl = get_avatar_url($user['avatar_path'], $userId);

$flashSuccess = get_flash('success');
$flashInfo = get_flash('info');
$flashErrors = get_flash('errors', []);
$oldInput = get_flash('old_input', []);

$formValues = [
    'headline'            => $oldInput['headline'] ?? ($profile['headline'] ?? ''),
    'location'            => $oldInput['location'] ?? ($profile['location'] ?? ''),
    'experience_years'    => $oldInput['experience_years'] ?? (isset($profile['experience_years']) ? (string) $profile['experience_years'] : '0'),
    'bio'                 => $oldInput['bio'] ?? ($profile['bio'] ?? ''),
    'is_available'        => $oldInput['is_available'] ?? (isset($profile['is_available']) ? (string) $profile['is_available'] : '1'),
    'bank_name'           => $oldInput['bank_name'] ?? ($profile['bank_name'] ?? ''),
    'bank_account_holder' => $oldInput['bank_account_holder'] ?? ($profile['bank_account_holder'] ?? ''),
    'bank_account_number' => $oldInput['bank_account_number'] ?? ($profile['bank_account_number'] ?? ''),
];

$pageTitle = ($isFreelancer ? 'Manajemen Profil Freelancer' : 'Aktivasi Mode Freelancer') . ' — FreelanceHub';
$activeFreelancerMenu = 'profile';
$topbarBreadcrumb = 'Freelancer Workspace › Profil Saya';
$topbarTitle = $isFreelancer ? 'Manajemen Profil Freelancer' : 'Aktivasi Mode Freelancer';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/freelancer-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2"><?= $isFreelancer ? 'Manajemen Profil Freelancer' : 'Aktifkan Mode Freelancer' ?></h1>
            <p class="body-sm text-muted">
              <?= $isFreelancer
                  ? 'Atur identitas profesional, ketersediaan, dan informasi rekening payout Anda.'
                  : 'Lengkapi profil Freelancer berikut agar akun Anda dapat menawarkan jasa dan menerima pesanan.' ?>
            </p>
          </div>
          <div class="cluster-sm">
            <a href="../client/profile.php" class="btn btn-outline btn-sm">Profil Client</a>
            <?php if ($isFreelancer): ?>
              <a href="../pages/freelancer-profile.php?id=<?= e($user['id']) ?>" class="btn btn-outline btn-sm">Preview Profil Publik</a>
            <?php endif; ?>
          </div>
        </div>

        <?php if (!empty($flashSuccess)): ?>
          <div class="alert alert-success mb-4" role="status">
            <div class="alert-content">
              <span class="body-sm"><?= e($flashSuccess) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($flashInfo)): ?>
          <div class="alert alert-info mb-4" role="status">
            <div class="alert-content">
              <span class="body-sm"><?= e($flashInfo) ?></span>
            </div>
          </div>
        <?php elseif (!$isFreelancer): ?>
          <div class="alert alert-info mb-4" role="status">
            <div class="alert-content">
              <span class="body-sm">Mode Freelancer belum aktif pada akun ini. Isi formulir di bawah lalu klik <strong>Aktifkan Mode Freelancer</strong> untuk mulai membuka jasa di FreelanceHub.</span>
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

        <form method="POST" action="" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div class="split-main">
            <div class="card">
              <div class="form-grid">
                <div class="form-field">
                  <label for="fp-name" class="form-label">Nama / Identitas Akun</label>
                  <input id="fp-name" type="text" class="input" value="<?= e($user['full_name']) ?>" readonly>
                  <span class="form-hint">Ubah nama lengkap melalui halaman <a href="../client/profile.php">Profil Client</a>.</span>
                </div>

                <div class="form-field">
                  <label for="fp-headline" class="form-label">Headline Profesi <span class="form-required">*</span></label>
                  <input id="fp-headline" name="headline" type="text" class="input" required maxlength="150" placeholder="Contoh: Brand &amp; Visual Designer" value="<?= e($formValues['headline']) ?>">
                </div>

                <div class="form-field">
                  <label for="fp-loc" class="form-label">Lokasi (Opsional)</label>
                  <input id="fp-loc" name="location" type="text" class="input" maxlength="100" placeholder="Contoh: Bandung, Indonesia" value="<?= e($formValues['location']) ?>">
                </div>

                <div class="form-field">
                  <label for="fp-exp" class="form-label">Pengalaman (Tahun)</label>
                  <input id="fp-exp" name="experience_years" type="number" class="input" min="0" max="60" value="<?= e($formValues['experience_years']) ?>">
                </div>

                <div class="form-field form-field--full">
                  <label for="fp-bio" class="form-label">Bio Profesional <span class="form-required">*</span></label>
                  <textarea id="fp-bio" name="bio" class="textarea" required maxlength="2000" placeholder="Jelaskan keahlian, pengalaman, dan layanan yang Anda tawarkan kepada Client..."><?= e($formValues['bio']) ?></textarea>
                </div>

                <div class="form-field form-field--full">
                  <label class="form-label">Status Ketersediaan</label>
                  <label class="check-row">
                    <input type="checkbox" name="is_available" value="1"<?= $formValues['is_available'] === '1' ? ' checked' : '' ?>>
                    <span>Tersedia menerima pesanan baru dari Client</span>
                  </label>
                </div>

                <div class="form-field form-field--full">
                  <hr class="divider" style="margin:4px 0;">
                  <strong class="body-sm">Informasi Rekening Payout (Privat)</strong>
                  <p class="form-hint">Data rekening hanya digunakan untuk pencairan dana payout oleh Admin dan <strong>tidak pernah ditampilkan ke publik</strong>.</p>
                </div>

                <div class="form-field">
                  <label for="fp-bank-name" class="form-label">Nama Bank (Opsional)</label>
                  <input id="fp-bank-name" name="bank_name" type="text" class="input" maxlength="100" placeholder="Contoh: BCA / Mandiri / BRI" value="<?= e($formValues['bank_name']) ?>">
                </div>

                <div class="form-field">
                  <label for="fp-bank-holder" class="form-label">Nama Pemilik Rekening (Opsional)</label>
                  <input id="fp-bank-holder" name="bank_account_holder" type="text" class="input" maxlength="100" placeholder="Sesuai buku tabungan" value="<?= e($formValues['bank_account_holder']) ?>">
                </div>

                <div class="form-field form-field--full">
                  <label for="fp-bank-number" class="form-label">Nomor Rekening (Opsional)</label>
                  <input id="fp-bank-number" name="bank_account_number" type="text" class="input" maxlength="50" placeholder="Contoh: 1234567890" value="<?= e($formValues['bank_account_number']) ?>">
                </div>

                <div class="form-field--full cluster">
                  <button type="submit" class="btn btn-primary">
                    <?= $isFreelancer ? 'Simpan Profil Freelancer' : 'Aktifkan Mode Freelancer' ?>
                  </button>
                  <?php if ($isFreelancer): ?>
                    <a href="incoming-orders.php" class="btn btn-outline">Buka Pesanan Masuk</a>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <aside class="card stack-md">
              <div class="cluster">
                <span class="avatar avatar-xl">
                  <img src="<?= e($avatarUrl) ?>" alt="<?= e($user['full_name']) ?>">
                </span>
                <div>
                  <strong class="body-sm"><?= e($user['full_name']) ?></strong>
                  <p class="caption">
                    <?php if ($stats['avg_rating'] !== null): ?>
                      Rating <?= e(number_format($stats['avg_rating'], 1)) ?> (<?= (int) $stats['review_count'] ?> ulasan) &bull; <?= (int) $stats['completed_orders'] ?> Proyek
                    <?php else: ?>
                      Belum ada ulasan &bull; <?= (int) $stats['completed_orders'] ?> Proyek selesai
                    <?php endif; ?>
                  </p>
                  <?php if ($isFreelancer): ?>
                    <span class="badge <?= $formValues['is_available'] === '1' ? 'badge-success' : 'badge-warning' ?> mt-1">
                      <span class="badge-dot"></span><?= $formValues['is_available'] === '1' ? 'Tersedia' : 'Tidak Tersedia' ?>
                    </span>
                  <?php else: ?>
                    <span class="badge badge-warning mt-1"><span class="badge-dot"></span>Belum Aktif</span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="dropzone" data-dropzone tabindex="0" role="button" style="cursor: pointer;">
                <input id="fp-avatar" name="avatar" type="file" class="sr-only" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-dropzone-input>
                <span class="dropzone__icon">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                </span>
                <strong class="body-sm">Ubah Foto Profil (Opsional)</strong>
                <p class="caption" data-dropzone-status>Seret &amp; lepas foto ke sini, atau klik untuk memilih file.</p>
                <p class="caption">Maksimal 2 MB &bull; Format JPG/JPEG, PNG, WEBP.</p>
              </div>
            </aside>
          </div>
        </form>
        <script src="<?= e(app_url('assets/js/dropzone.js')) ?>"></script>
<?php
require BASE_PATH . '/app/includes/freelancer-layout-end.php';
