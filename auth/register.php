<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

// Jika sudah login, arahkan ke halaman utama
if (is_logged_in()) {
    redirect('index.php');
}

// Proses form saat dikirim via POST menggunakan handler di app/actions/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/actions/auth/register.php';
}

$errors = get_flash('errors', []);
$old = get_flash('old', []);
$flashError = get_flash('error');
require_once BASE_PATH . '/app/includes/header.php';
?>

  <main id="main-content">
    <section class="auth-shell">
      <div class="auth-card stack-md">
        <div>
          <div class="between">
            <span class="eyebrow">Pendaftaran Akun</span>
            <a href="<?= e(app_url('index.php')) ?>" class="btn btn-ghost btn-sm">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
              Beranda
            </a>
          </div>
          <h1 class="h2 mt-1">Buat Akun FreelanceHub</h1>
          <p class="body-sm text-muted">Satu akun dapat digunakan untuk memesan jasa sebagai Client sekaligus menawarkan layanan sebagai Freelancer.</p>
        </div>

        <?php if ($flashError): ?>
          <div class="alert alert-danger" data-alert>
            <div class="alert-content">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <span class="body-sm"><?= e($flashError) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <form action="<?= e(app_url('auth/register.php')) ?>" method="POST" class="stack-md" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div class="form-field">
            <label for="reg-name" class="form-label">Nama Lengkap <span class="form-required">*</span></label>
            <input id="reg-name" name="full_name" type="text" class="input <?= isset($errors['full_name']) ? 'is-error' : '' ?>" placeholder="Contoh: Rafiq Nababan" value="<?= e($old['full_name'] ?? '') ?>" required>
            <?php if (isset($errors['full_name'])): ?>
              <span class="form-error"><?= e($errors['full_name']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="reg-username" class="form-label">Username <span class="form-required">*</span></label>
            <input id="reg-username" name="username" type="text" class="input <?= isset($errors['username']) ? 'is-error' : '' ?>" placeholder="Contoh: rafiq_nababan" value="<?= e($old['username'] ?? '') ?>" required>
            <?php if (isset($errors['username'])): ?>
              <span class="form-error"><?= e($errors['username']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="reg-email" class="form-label">Email <span class="form-required">*</span></label>
            <input id="reg-email" name="email" type="email" class="input <?= isset($errors['email']) ? 'is-error' : '' ?>" placeholder="nama@example.test" value="<?= e($old['email'] ?? '') ?>" required>
            <?php if (isset($errors['email'])): ?>
              <span class="form-error"><?= e($errors['email']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="reg-pass" class="form-label">Kata Sandi <span class="form-required">*</span></label>
            <div class="password-wrap">
              <input id="reg-pass" name="password" type="password" class="input <?= isset($errors['password']) ? 'is-error' : '' ?>" placeholder="Minimal 8 karakter" required>
              <button type="button" class="password-toggle" data-password-toggle="reg-pass" aria-label="Tampilkan kata sandi"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>
            <?php if (isset($errors['password'])): ?>
              <span class="form-error"><?= e($errors['password']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="reg-pass2" class="form-label">Konfirmasi Kata Sandi <span class="form-required">*</span></label>
            <div class="password-wrap">
              <input id="reg-pass2" name="password_confirm" type="password" class="input <?= isset($errors['password_confirm']) ? 'is-error' : '' ?>" placeholder="Ulangi kata sandi" required>
              <button type="button" class="password-toggle" data-password-toggle="reg-pass2" aria-label="Tampilkan konfirmasi kata sandi"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>
            <?php if (isset($errors['password_confirm'])): ?>
              <span class="form-error"><?= e($errors['password_confirm']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label class="check-row">
              <input type="checkbox" name="agree_terms" value="1" required>
              <span class="caption">Saya menyetujui <a href="<?= e(app_url('pages/terms.php')) ?>" target="_blank" rel="noopener noreferrer" class="text-primary"><strong>Terms &amp; Conditions</strong></a> dan <a href="<?= e(app_url('pages/privacy.php')) ?>" target="_blank" rel="noopener noreferrer" class="text-primary"><strong>Privacy Policy</strong></a>.</span>
            </label>
            <?php if (isset($errors['agree_terms'])): ?>
              <span class="form-error"><?= e($errors['agree_terms']) ?></span>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn btn-primary btn-block">Buat Akun</button>
        </form>

        <p class="body-sm text-center text-muted">Sudah punya akun? <a href="<?= e(app_url('auth/login.php')) ?>" class="text-primary"><strong>Masuk di sini</strong></a></p>
      </div>
    </section>
  </main>

  <script src="<?= e(app_url('assets/js/ui.js')) ?>"></script>
</body>
</html>