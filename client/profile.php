<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('client');
require_once BASE_PATH . '/app/functions/profile.php';

$userId = (int) $_SESSION['user']['id'];

// Proses form POST (PRG pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('errors', ['Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.']);
        redirect('client/profile.php');
    }

    $result = update_user_profile($userId, $_POST, $_FILES['avatar'] ?? null);

    if ($result['ok']) {
        set_flash('success', 'Profil berhasil diperbarui.');
    } else {
        set_flash('errors', $result['errors']);
        set_flash('old_input', [
            'full_name' => (string) ($_POST['full_name'] ?? ''),
            'username'  => (string) ($_POST['username'] ?? ''),
            'email'     => (string) ($_POST['email'] ?? ''),
            'phone'     => (string) ($_POST['phone'] ?? ''),
        ]);
    }

    redirect('client/profile.php');
}

$user = get_user_profile($userId);
if (!$user) {
    abort_forbidden();
}

$isFreelancer = is_user_freelancer($userId);
$avatarUrl = get_avatar_url($user['avatar_path'], $userId);

$flashSuccess = get_flash('success');
$flashErrors = get_flash('errors', []);
$oldInput = get_flash('old_input', []);

$formValues = [
    'full_name' => $oldInput['full_name'] ?? $user['full_name'] ?? '',
    'username'  => $oldInput['username'] ?? $user['username'] ?? '',
    'email'     => $oldInput['email'] ?? $user['email'] ?? '',
    'phone'     => $oldInput['phone'] ?? $user['phone'] ?? '',
];

$pageTitle = 'Profil Saya — FreelanceHub';
$activeClientMenu = 'profile';
$topbarBreadcrumb = 'Client Workspace › Profil Client';
$topbarTitle = 'Profil Saya';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/client-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Profil Client</h1>
            <p class="body-sm text-muted">Kelola informasi dasar akun reguler Anda sebagai Client.</p>
          </div>
          <a href="../freelance/profile-management.php" class="btn btn-outline btn-sm">
            <?= $isFreelancer ? 'Kelola Profil Mode Freelancer' : 'Aktifkan Mode Freelancer' ?>
          </a>
        </div>

        <?php if (!empty($flashSuccess)): ?>
          <div class="alert alert-success mb-4" role="status">
            <div class="alert-content">
              <span class="body-sm"><?= e($flashSuccess) ?></span>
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
                  <label for="cp-name" class="form-label">Nama Lengkap <span class="form-required">*</span></label>
                  <input id="cp-name" name="full_name" type="text" class="input" required maxlength="100" value="<?= e($formValues['full_name']) ?>">
                </div>

                <div class="form-field">
                  <label for="cp-username" class="form-label">Username <span class="form-required">*</span></label>
                  <input id="cp-username" name="username" type="text" class="input" required maxlength="50" value="<?= e($formValues['username']) ?>">
                </div>

                <div class="form-field">
                  <label for="cp-email" class="form-label">Email <span class="form-required">*</span></label>
                  <input id="cp-email" name="email" type="email" class="input" required value="<?= e($formValues['email']) ?>">
                </div>

                <div class="form-field">
                  <label for="cp-phone" class="form-label">Nomor Telepon (Opsional)</label>
                  <input id="cp-phone" name="phone" type="text" class="input" maxlength="20" placeholder="+62 812-3456-7890" value="<?= e($formValues['phone']) ?>">
                </div>

                <div class="form-field--full">
                  <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
              </div>
            </div>

            <aside class="card stack-md">
              <div class="cluster">
                <span class="avatar avatar-xl">
                  <img src="<?= e($avatarUrl) ?>" alt="<?= e($user['full_name']) ?>">
                </span>
                <div>
                  <h2 class="h4"><?= e($user['full_name']) ?></h2>
                  <p class="caption">
                    <?= $isFreelancer ? 'Akun Reguler (Client &amp; Freelancer)' : 'Akun Reguler (Client)' ?>
                  </p>
                </div>
              </div>

              <div class="dropzone" data-dropzone tabindex="0" role="button" style="cursor: pointer;">
                <input id="cp-avatar" name="avatar" type="file" class="sr-only" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-dropzone-input>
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
require BASE_PATH . '/app/includes/client-layout-end.php';