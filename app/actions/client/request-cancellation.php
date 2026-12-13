<?php

declare(strict_types=1);

if (($_POST['action'] ?? '') !== 'request_cancellation') {
    return;
}

$oldCancelReason = trim((string) ($_POST['cancellation_reason'] ?? ''));

if ($oldCancelReason === '' || mb_strlen($oldCancelReason) < 15) {
    $errors[] = 'Alasan pembatalan wajib diisi minimal 15 karakter.';
    return;
}

if (mb_strlen($oldCancelReason) > 1500) {
    $errors[] = 'Alasan pembatalan maksimal 1500 karakter.';
    return;
}

$result = request_order_cancellation_by_client(
    (int) $order['id'],
    $currentUserId,
    (string) $order['status'],
    $oldCancelReason
);

if (isset($result['error'])) {
    $errors[] = (string) $result['error'];
    return;
}

create_notification(
    (int) $order['freelancer_id'],
    'order_cancellation',
    $result['mode'] === 'cancelled' ? 'Pesanan Dibatalkan Client' : 'Client Mengajukan Pembatalan',
    $result['mode'] === 'cancelled'
        ? 'Client membatalkan Order #' . $order['order_code'] . ' sebelum verifikasi DP.'
        : 'Client mengajukan pembatalan Order #' . $order['order_code'] . ' dan menunggu peninjauan Admin.',
    'freelance/order-detail.php?order_id=' . (int) $order['id']
);

redirect('client/order-progress.php?order_id=' . (int) $order['id'] . '&cancel=' . $result['mode']);