<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if ($postAction !== 'upload_payment_proof') {
    return;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    return;
}

if ($payment === null || (string) ($payment['status'] ?? '') !== 'awaiting_payment') {
    $errors[] = 'Bukti pembayaran hanya dapat diunggah saat status Menunggu Pembayaran.';
    return;
}

$hasFile = isset($_FILES['payment_proof'])
    && (int) ($_FILES['payment_proof']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if (!$hasFile) {
    $errors[] = 'Pilih file bukti pembayaran terlebih dahulu sebelum mengirim.';
    return;
}

$uploadResult = store_payment_proof_file($_FILES['payment_proof'], (int) $order['id'], $paymentType);

if (isset($uploadResult['error'])) {
    $errors[] = $uploadResult['error'];
    return;
}

try {
    $submitResult = submit_payment_proof((int) $payment['id'], $currentUserId, $uploadResult);

    if (isset($submitResult['error'])) {
        $uploadedAbsPath = BASE_PATH . '/' . ltrim((string) $uploadResult['file_path'], '/');
        if (is_file($uploadedAbsPath)) {
            @unlink($uploadedAbsPath);
        }

        $errors[] = $submitResult['error'];
        return;
    }
} catch (Throwable $e) {
    error_log('Submit payment proof failed: ' . $e->getMessage());

    $uploadedAbsPath = BASE_PATH . '/' . ltrim((string) $uploadResult['file_path'], '/');
    if (is_file($uploadedAbsPath)) {
        @unlink($uploadedAbsPath);
    }

    $errors[] = 'Terjadi kesalahan saat menyimpan bukti pembayaran. Silakan coba lagi.';
    return;
}

$typeLabel = format_payment_type_label($paymentType);
set_flash('success', "Bukti {$typeLabel} berhasil diunggah dan kini menunggu verifikasi Admin (maksimal 1 × 24 jam).");

if ($paymentType === 'dp') {
    redirect('client/dp-verification-status.php?order_id=' . (int) $order['id'] . '&uploaded=1');
}

redirect('client/final-payment.php?order_id=' . (int) $order['id'] . '&uploaded=1');
