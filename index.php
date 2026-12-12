<?php

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

$flashSuccess = get_flash('success');
$flashError = get_flash('error');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?></title>
</head>
<body>
    <h1>FreelanceHub</h1>
    <p>Website berhasil dijalankan.</p>

    <?php if ($flashSuccess): ?>
        <p style="color: green;"><strong><?= e($flashSuccess) ?></strong></p>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <p style="color: red;"><strong><?= e($flashError) ?></strong></p>
    <?php endif; ?>

    <?php if (is_logged_in()): ?>
        <p>
            Halo, <strong><?= e($_SESSION['user']['full_name'] ?? '') ?></strong>
            (@<?= e($_SESSION['user']['username'] ?? '') ?>) — Role: <code><?= e($_SESSION['user']['account_type'] ?? '') ?></code>
        </p>

        <form action="<?= e(app_url('auth/logout.php')) ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button type="submit">Keluar (Logout)</button>
        </form>
    <?php else: ?>
        <p>Status: Belum login.</p>
        <p>
            <a href="<?= e(app_url('auth/login.php')) ?>">Masuk (Login)</a> |
            <a href="<?= e(app_url('auth/register.php')) ?>">Daftar (Register)</a>
        </p>
    <?php endif; ?>
</body>
</html>