<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

// Jika sudah login, arahkan ke halaman utama
if (is_logged_in()) {
    redirect('index.php');
}

// Proses form saat dikirim via POST menggunakan handler di app/actions/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/actions/register.php';
}

$errors = get_flash('errors', []);
$old = get_flash('old', []);
$flashError = get_flash('error');
?>
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/reset.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/typography.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/public.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/dashboard.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/forms.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/responsive.css')) ?>">
</head>
<body>
  <a href="#main-content" class="skip-link">Lewati ke konten utama</a>
  <header class="site-header">
    <div class="container site-header__inner">
      <a href="<?= e(app_url('index.php')) ?>" class="brand">
        <span class="brand__mark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></span>
        <span>FreelanceHub</span>
      </a>
      <div class="header-actions">
        <a href="<?= e(app_url('auth/login.php')) ?>" class="btn btn-outline btn-sm">Masuk</a>
        <a href="<?= e(app_url('auth/register.php')) ?>" class="btn btn-primary btn-sm">Daftar</a>
      </div>
      <button type="button" class="mobile-menu-btn" data-drawer-toggle="public-mobile-nav" aria-label="Buka menu navigasi">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>
  </header>

  <main id="main-content">
    <section class="auth-shell">
      <div class="auth-card stack-md">
        <div>
          <span class="eyebrow">Pendaftaran Akun Reguler</span>
          <h1 class="h2 mt-1">Buat Akun FreelanceHub</h1>
          <p class="body-sm text-muted">Satu akun reguler dapat digunakan untuk memesan jasa sebagai Client sekaligus menawarkan layanan sebagai Freelancer.</p>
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
              <span class="caption">Saya menyetujui Terms &amp; Conditions dan Privacy Policy.</span>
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