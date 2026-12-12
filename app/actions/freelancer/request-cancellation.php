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

$result = request_order_cancellation_by_freelancer(
    (int) $order['id'],
    $freelancerId,
    (string) $order['status'],
    $oldCancelReason
);

if (isset($result['error'])) {
    $errors[] = (string) $result['error'];
    return;
}

redirect('freelance/order-detail.php?order_id=' . (int) $order['id'] . '&cancel=' . $result['mode']);