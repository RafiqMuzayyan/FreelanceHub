<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if (!in_array($postAction, ['process_batch_payout', 'mark_withdrawal_failed', 'retry_failed_withdrawal'], true)) {
    return;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    return;
}

if ($postAction === 'process_batch_payout') {
    $rawIds = $_POST['withdrawal_ids'] ?? [];
    if (!is_array($rawIds) || $rawIds === []) {
        $errors[] = 'Centang minimal satu item payout untuk diproses.';
        return;
    }

    $targetStatus = (string) ($_POST['target_status'] ?? 'paid');
    if (!in_array($targetStatus, ['processing', 'paid'], true)) {
        $errors[] = 'Status tujuan payout tidak valid.';
        return;
    }

    $oldBatchCode = trim((string) ($_POST['batch_code'] ?? ''));
    $oldTransferRef = trim((string) ($_POST['transfer_reference'] ?? ''));

    if (mb_strlen($oldBatchCode) > 50) {
        $errors[] = 'Kode batch maksimal 50 karakter.';
        return;
    }

    if (mb_strlen($oldTransferRef) > 100) {
        $errors[] = 'Referensi transfer maksimal 100 karakter.';
        return;
    }

    try {
        $result = process_batch_withdrawals_by_admin(
            $rawIds,
            $currentAdminId,
            $targetStatus,
            $oldBatchCode,
            $oldTransferRef
        );

        if (isset($result['error'])) {
            $errors[] = $result['error'];
            return;
        }
    } catch (Throwable $e) {
        error_log('Batch payout failed: ' . $e->getMessage());
        $errors[] = 'Terjadi kesalahan saat memproses batch payout. Silakan coba lagi.';
        return;
    }

    $count = (int) $result['processed_count'];
    $batch = (string) $result['batch_code'];
    $totalFormatted = format_rupiah((float) $result['total_amount']);
    $statusText = $targetStatus === 'paid' ? 'Dibayarkan (Paid)' : 'Sedang Diproses (Processing)';

    set_flash('success', "{$count} payout (total {$totalFormatted}) berhasil diperbarui ke {$statusText} dalam batch {$batch}.");
    redirect('admin/withdrawals.php?batch=' . urlencode($batch));
}

if ($postAction === 'mark_withdrawal_failed') {
    $withdrawalId = filter_input(INPUT_POST, 'withdrawal_id', FILTER_VALIDATE_INT);
    $oldFailureReason = trim((string) ($_POST['failure_reason'] ?? ''));

    if ($withdrawalId === false || $withdrawalId === null || $withdrawalId < 1) {
        $errors[] = 'ID payout tidak valid.';
        return;
    }

    if ($oldFailureReason === '' || mb_strlen($oldFailureReason) < 10) {
        $errors[] = 'Alasan kegagalan payout wajib diisi minimal 10 karakter.';
        return;
    }

    if (mb_strlen($oldFailureReason) > 500) {
        $errors[] = 'Alasan kegagalan payout maksimal 500 karakter.';
        return;
    }

    try {
        $result = mark_withdrawal_failed_by_admin($withdrawalId, $currentAdminId, $oldFailureReason);

        if (isset($result['error'])) {
            $errors[] = $result['error'];
            return;
        }
    } catch (Throwable $e) {
        error_log('Mark withdrawal failed error: ' . $e->getMessage());
        $errors[] = 'Terjadi kesalahan saat menandai payout gagal. Silakan coba lagi.';
        return;
    }

    set_flash('warning', 'Payout ditandai Gagal (Failed) dan notifikasi telah dikirim kepada Freelancer.');
    redirect('admin/withdrawals.php?status=failed');
}

// retry_failed_withdrawal
$withdrawalId = filter_input(INPUT_POST, 'withdrawal_id', FILTER_VALIDATE_INT);

if ($withdrawalId === false || $withdrawalId === null || $withdrawalId < 1) {
    $errors[] = 'ID payout tidak valid.';
    return;
}

try {
    $result = retry_failed_withdrawal_by_admin($withdrawalId, $currentAdminId);

    if (isset($result['error'])) {
        $errors[] = $result['error'];
        return;
    }
} catch (Throwable $e) {
    error_log('Retry withdrawal failed error: ' . $e->getMessage());
    $errors[] = 'Terjadi kesalahan saat mengulang antrean payout. Silakan coba lagi.';
    return;
}

set_flash('success', 'Payout berhasil dikembalikan ke antrean Pending dengan snapshot rekening Freelancer terbaru.');
redirect('admin/withdrawals.php?status=pending');
