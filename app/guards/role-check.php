<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/auth-check.php';

/**
 * Memeriksa hak akses pengguna.
 */
function require_role(string $requiredRole): void
{
    $user = $_SESSION['user'];

    $accountType = $user['account_type'] ?? '';

    // Validasi role yang diperbolehkan
    if (!in_array($requiredRole, ['client', 'freelancer', 'admin'], true)) {
        throw new InvalidArgumentException('Role tidak dikenal.');
    }

    // Pemeriksaan Admin
    if ($requiredRole === 'admin') {
        if ($accountType !== 'admin') {
            abort_forbidden();
        }

        return;
    }

    // Akun selain user dan admin ditolak
    if ($accountType !== 'user') {
        abort_forbidden();
    }

    // Semua akun reguler memiliki akses Client
    if ($requiredRole === 'client') {
        return;
    }

    // Pemeriksaan profil Freelancer
    $userId = (string) $user['id'];

    $stmt = db()->prepare(
        'SELECT user_id
         FROM freelancer_profiles
         WHERE user_id = ?
         LIMIT 1'
    );

    $stmt->bind_param('s', $userId);
    $stmt->execute();
    $stmt->store_result();

    $isFreelancer = $stmt->num_rows > 0;

    $stmt->close();

    if (!$isFreelancer) {
        set_flash('info', 'Anda belum mengaktifkan Mode Freelancer. Lengkapi profil Freelancer terlebih dahulu untuk melanjutkan.');
        redirect('freelance/profile-management.php');
    }
}