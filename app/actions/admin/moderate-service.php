<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if ($postAction !== 'moderate_service') {
    return;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    return;
}

$serviceId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
$targetStatus = (string) ($_POST['target_status'] ?? '');
$oldModerationReason = trim((string) ($_POST['moderation_reason'] ?? ''));

if ($serviceId === false || $serviceId === null || $serviceId < 1) {
    $errors[] = 'ID layanan tidak valid.';
    return;
}

if (!in_array($targetStatus, ['active', 'inactive', 'removed'], true)) {
    $errors[] = 'Status moderasi layanan tidak valid.';
    return;
}

if (in_array($targetStatus, ['inactive', 'removed'], true)) {
    if ($oldModerationReason === '' || mb_strlen($oldModerationReason) < 10) {
        $errors[] = 'Alasan moderasi wajib diisi minimal 10 karakter ketika menonaktifkan atau menghapus layanan.';
        return;
    }

    if (mb_strlen($oldModerationReason) > 500) {
        $errors[] = 'Alasan moderasi maksimal 500 karakter.';
        return;
    }
}

try {
    $result = moderate_service_by_admin($serviceId, $currentAdminId, $targetStatus, $oldModerationReason);

    if (isset($result['error'])) {
        $errors[] = $result['error'];
        return;
    }
} catch (Throwable $e) {
    error_log('Moderate service failed: ' . $e->getMessage());
    $errors[] = 'Terjadi kesalahan saat memoderasi layanan.';
    return;
}

$msg = match ($targetStatus) {
    'removed' => 'Layanan berhasil ditandai dihapus (removed) dan Freelancer telah diberi notifikasi.',
    'inactive' => 'Layanan berhasil dinonaktifkan dan Freelancer telah diberi notifikasi.',
    default => 'Layanan berhasil diaktifkan kembali di marketplace.',
};

set_flash($targetStatus === 'active' ? 'success' : 'warning', $msg);
redirect('admin/services.php');
