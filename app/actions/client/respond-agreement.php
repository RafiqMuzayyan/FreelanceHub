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
    create_notification(
        (int) $order['freelancer_id'],
        'agreement_approved',
        'Agreement Disetujui Client',
        'Client menyetujui Agreement untuk Order #' . $order['order_code'] . '. Menunggu pembayaran DP.',
        'freelance/agreement-form.php?order_id=' . (int) $order['id']
    );
    header('Location: agreement-review.php?order_id=' . $orderId);
    exit;
}

if ($action === 'request_changes') {
    if ($noteInput === '') {
        $errors[] = 'Tuliskan catatan perubahan yang Anda inginkan sebelum mengirim permintaan.';
        return;
    }
    request_agreement_changes($agreementId, $orderId, $noteInput);
    create_notification(
        (int) $order['freelancer_id'],
        'agreement_revision',
        'Client Meminta Revisi Agreement',
        'Client meminta penyesuaian pada Agreement Order #' . $order['order_code'] . '. Silakan tinjau dan kirim ulang.',
        'freelance/agreement-form.php?order_id=' . (int) $order['id']
    );
    redirect('client/agreement-review.php?order_id=' . $orderId);
    exit;
}

$errors[] = 'Aksi tidak dikenali.';