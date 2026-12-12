<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if (!in_array($postAction, ['approve_cancellation', 'reject_cancellation'], true)) {
    return;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    return;
}

$postOrderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

if ($postOrderId === false || $postOrderId === null || $postOrderId < 1) {
    $errors[] = 'ID pesanan tidak valid.';
    return;
}

$oldDecisionNote = trim((string) ($_POST['decision_note'] ?? ''));

if ($oldDecisionNote === '' || mb_strlen($oldDecisionNote) < 15) {
    $errors[] = 'Catatan keputusan pembatalan Admin wajib diisi minimal 15 karakter.';
    return;
}

if (mb_strlen($oldDecisionNote) > 1500) {
    $errors[] = 'Catatan keputusan pembatalan Admin maksimal 1500 karakter.';
    return;
}

if ($postAction === 'approve_cancellation') {
    $dpRefundPercent = filter_input(INPUT_POST, 'dp_refund_percent', FILTER_VALIDATE_INT);
    if ($dpRefundPercent === false || $dpRefundPercent === null || !in_array($dpRefundPercent, [0, 50, 100], true)) {
        $errors[] = 'Pilih ketentuan persentase refund DP yang sah (100%, 50%, atau 0%).';
        return;
    }

    try {
        $result = decide_cancellation_by_admin($postOrderId, $currentAdminId, 'approve', $dpRefundPercent, $oldDecisionNote);

        if (isset($result['error'])) {
            $errors[] = $result['error'];
            return;
        }
    } catch (Throwable $e) {
        error_log('Approve cancellation failed: ' . $e->getMessage());
        $errors[] = 'Terjadi kesalahan saat menyetujui pembatalan pesanan. Silakan coba lagi.';
        return;
    }

    $appliedPercent = (int) ($result['refund_percent'] ?? $dpRefundPercent);
    set_flash('success', "Pembatalan pesanan disetujui (ketentuan refund DP {$appliedPercent}%).");
    redirect('admin/disputes.php?tab=cancellations&order_id=' . (int) $result['order_id']);
}

// reject_cancellation
try {
    $result = decide_cancellation_by_admin($postOrderId, $currentAdminId, 'reject', 0, $oldDecisionNote);

    if (isset($result['error'])) {
        $errors[] = $result['error'];
        return;
    }
} catch (Throwable $e) {
    error_log('Reject cancellation failed: ' . $e->getMessage());
    $errors[] = 'Terjadi kesalahan saat menolak pembatalan pesanan. Silakan coba lagi.';
    return;
}

set_flash('warning', 'Permohonan pembatalan ditolak. Pesanan dikembalikan ke status alur kerja sebelumnya.');
redirect('admin/disputes.php?tab=cancellations&order_id=' . (int) $result['order_id']);
