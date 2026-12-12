<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if (!in_array($postAction, ['suspend_user', 'activate_user'], true)) {
    return;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    return;
}

$targetUserId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
if ($targetUserId === false || $targetUserId === null || $targetUserId < 1) {
    $errors[] = 'ID pengguna tidak valid.';
    return;
}

if ($postAction === 'suspend_user') {
    $oldSuspendReason = trim((string) ($_POST['suspend_reason'] ?? ''));

    if ($oldSuspendReason === '' || mb_strlen($oldSuspendReason) < 10) {
        $errors[] = 'Alasan penangguhan akun wajib diisi minimal 10 karakter.';
        return;
    }

    if (mb_strlen($oldSuspendReason) > 500) {
        $errors[] = 'Alasan penangguhan maksimal 500 karakter.';
        return;
    }

    try {
        $result = update_user_status_by_admin($targetUserId, $currentAdminId, 'suspended', $oldSuspendReason);

        if (isset($result['error'])) {
            $errors[] = $result['error'];
            return;
        }
    } catch (Throwable $e) {
        error_log('Suspend user failed: ' . $e->getMessage());
        $errors[] = 'Terjadi kesalahan saat menangguhkan akun pengguna.';
        return;
    }

    set_flash('warning', 'Akun pengguna berhasil ditangguhkan (suspended) dan notifikasi telah dikirim.');
    redirect('admin/users.php');
}

// activate_user
try {
    $result = update_user_status_by_admin($targetUserId, $currentAdminId, 'active');

    if (isset($result['error'])) {
        $errors[] = $result['error'];
        return;
    }
} catch (Throwable $e) {
    error_log('Activate user failed: ' . $e->getMessage());
    $errors[] = 'Terjadi kesalahan saat mengaktifkan kembali akun pengguna.';
    return;
}

set_flash('success', 'Akun pengguna berhasil diaktifkan kembali.');
redirect('admin/users.php');
