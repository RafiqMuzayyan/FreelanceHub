<?php

declare(strict_types=1);

$action = (string) ($_POST['action'] ?? '');
$noteInput = trim((string) ($_POST['client_response_note'] ?? ''));

if ($latestAgreement === null || $latestAgreement['status'] !== 'sent') {
    $errors[] = 'Tidak ada Agreement aktif yang menunggu respons Anda.';
    return;
}

$agreementId = (int) $latestAgreement['id'];
$orderId = (int) $order['id'];

if ($action === 'approve') {
    approve_agreement($agreementId, $orderId);
    header('Location: agreement-review.php?order_id=' . $orderId);
    exit;
}

if ($action === 'request_changes') {
    if ($noteInput === '') {
        $errors[] = 'Tuliskan catatan perubahan yang Anda inginkan sebelum mengirim permintaan.';
        return;
    }

    request_agreement_changes($agreementId, $orderId, $noteInput);
    header('Location: agreement-review.php?order_id=' . $orderId);
    exit;
}

$errors[] = 'Aksi tidak dikenali.';