<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if ($postAction !== 'approve_final') {
    return;
}

if ((string) $order['status'] !== 'awaiting_client_approval') {
    $errors[] = 'Pesanan hanya dapat disetujui saat berstatus Menunggu Persetujuan Client.';
    return;
}

if ($latestFinal === null) {
    $errors[] = 'Belum ada link hasil final dari Freelancer yang dapat disetujui.';
    return;
}

$approved = approve_final_order((int) $order['id'], $currentUserId);

if (!$approved) {
    $errors[] = 'Gagal menyelesaikan pesanan. Silakan muat ulang halaman dan coba lagi.';
    return;
}

create_notification(
    (int) $order['freelancer_id'],
    'order_completed',
    'Hasil Pekerjaan Disetujui (Completed)',
    'Client telah menyetujui hasil akhir Order #' . $order['order_code'] . '. Pesanan selesai.',
    'freelance/order-detail.php?order_id=' . (int) $order['id']
);

redirect('client/final-deliverables.php?order_id=' . (int) $order['id'] . '&approved=1');