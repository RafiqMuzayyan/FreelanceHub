<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if (!in_array($postAction, ['approve_proof', 'reject_proof'], true)) {
    return;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    return;
}

$proofId = filter_input(INPUT_POST, 'proof_id', FILTER_VALIDATE_INT);

if ($proofId === false || $proofId === null || $proofId < 1) {
    $errors[] = 'ID bukti pembayaran tidak valid.';
    return;
}

if ($postAction === 'approve_proof') {
    try {
        $result = approve_payment_proof($proofId, $currentAdminId);

        if (isset($result['error'])) {
            $errors[] = $result['error'];
            return;
        }
    } catch (Throwable $e) {
        error_log('Approve payment proof failed: ' . $e->getMessage());
        $errors[] = 'Terjadi kesalahan saat memverifikasi pembayaran. Silakan coba lagi.';
        return;
    }

    set_flash('success', 'Bukti pembayaran berhasil diverifikasi. Status pesanan dan notifikasi telah diperbarui.');
    redirect('admin/payments.php?payment_id=' . (int) $result['payment_id']);
}

$oldRejectionReason = trim((string) ($_POST['rejection_reason'] ?? ''));

if ($oldRejectionReason === '') {
    $errors[] = 'Alasan penolakan bukti pembayaran wajib diisi oleh Admin.';
    return;
}

if (mb_strlen($oldRejectionReason) < 10) {
    $errors[] = 'Alasan penolakan minimal 10 karakter agar jelas bagi Client.';
    return;
}

if (mb_strlen($oldRejectionReason) > 1000) {
    $errors[] = 'Alasan penolakan maksimal 1000 karakter.';
    return;
}

try {
    $result = reject_payment_proof($proofId, $currentAdminId, $oldRejectionReason);

    if (isset($result['error'])) {
        $errors[] = $result['error'];
        return;
    }
} catch (Throwable $e) {
    error_log('Reject payment proof failed: ' . $e->getMessage());
    $errors[] = 'Terjadi kesalahan saat menolak bukti pembayaran. Silakan coba lagi.';
    return;
}

set_flash('warning', 'Bukti pembayaran telah ditolak dengan alasan tercatat. Client memiliki 1 × 24 jam untuk mengunggah ulang.');
redirect('admin/payments.php?payment_id=' . (int) $result['payment_id']);
