<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if ($postAction !== 'process_refund') {
    return;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    return;
}

$paymentId = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);

if ($paymentId === false || $paymentId === null || $paymentId < 1) {
    $errors[] = 'ID pembayaran refund tidak valid.';
    return;
}

$oldRefundNote = trim((string) ($_POST['refund_transfer_note'] ?? ''));

if (mb_strlen($oldRefundNote) > 500) {
    $errors[] = 'Catatan pencairan refund maksimal 500 karakter.';
    return;
}

try {
    $result = process_payment_refund_by_admin($paymentId, $currentAdminId, $oldRefundNote);

    if (isset($result['error'])) {
        $errors[] = $result['error'];
        return;
    }
} catch (Throwable $e) {
    error_log('Process refund failed: ' . $e->getMessage());
    $errors[] = 'Terjadi kesalahan saat memproses refund. Silakan coba lagi.';
    return;
}

set_flash('success', 'Refund berhasil dicatat sebagai Telah Diproses dan notifikasi telah dikirim kepada Client.');
redirect('admin/disputes.php?tab=refunds&order_id=' . (int) $result['order_id']);
