<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

// Jika sudah login, arahkan ke halaman utama
if (is_logged_in()) {
    redirect('index.php');
}

// Proses form saat dikirim via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/actions/auth/login.php';
}

$errors = get_flash('errors', []);
$old = get_flash('old', []);
$flashError = get_flash('error');
$flashSuccess = get_flash('success');
require_once BASE_PATH . '/app/includes/header.php';
?>

  <main id="main-content">
    <section class="auth-shell">
      <div class="auth-card stack-md">
        
        <div>
          <div class="between">
            <span class="eyebrow">Akses Akun</span>
            <a href="<?= e(app_url('index.php')) ?>" class="btn btn-ghost btn-sm">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
              Beranda
            </a>
          </div>
          <h1 class="h2 mt-1">Masuk ke FreelanceHub</h1>
          <p class="body-sm text-muted">Satu akun reguler dapat berperan sebagai Client maupun Freelancer. Admin memakai akun khusus terpisah.</p>
        </div>

        <?php if ($flashSuccess): ?>
          <div class="alert alert-success" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e($flashSuccess) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
          <div class="alert alert-danger" data-alert>
            <div class="alert-content">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <span class="body-sm"><?= e($flashError) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <form action="<?= e(app_url('auth/login.php')) ?>" method="POST" class="stack-md" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div class="form-field">
            <label for="login-email" class="form-label">Email <span class="form-required">*</span></label>
            <input id="login-email" name="email" type="email" class="input <?= isset($errors['email']) ? 'is-error' : '' ?>" placeholder="nama@example.test" value="<?= e($old['email'] ?? '') ?>" required>
            <?php if (isset($errors['email'])): ?>
              <span class="form-error"><?= e($errors['email']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="login-pass" class="form-label">Kata Sandi <span class="form-required">*</span></label>
            <div class="password-wrap">
              <input id="login-pass" name="password" type="password" class="input <?= isset($errors['password']) ? 'is-error' : '' ?>" placeholder="Masukkan kata sandi" required>
              <button type="button" class="password-toggle" data-password-toggle="login-pass" aria-label="Tampilkan kata sandi"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>
            <?php if (isset($errors['password'])): ?>
              <span class="form-error"><?= e($errors['password']) ?></span>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn btn-primary btn-block">Masuk</button>
        </form>

        <p class="body-sm text-center text-muted">Belum punya akun? <a href="<?= e(app_url('auth/register.php')) ?>" class="text-primary"><strong>Daftar sekarang</strong></a></p>
      </div>
    </section>
  </main>

  <script src="<?= e(app_url('assets/js/ui.js')) ?>"></script>
</body>
</html>