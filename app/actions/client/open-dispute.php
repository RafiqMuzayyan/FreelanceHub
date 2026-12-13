<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? 'open_dispute');

if ($postAction === 'add_dispute_response') {
    $oldResponse = trim((string) ($_POST['response_text'] ?? ''));

    if ($order === null || $dispute === null) {
        $errors[] = 'Data dispute tidak ditemukan.';
        return;
    }

    if (!in_array((string) $dispute['status'], ['open', 'under_review'], true)) {
        $errors[] = 'Dispute sudah selesai sehingga tidak dapat ditambahkan tanggapan baru.';
        return;
    }

    if ($oldResponse === '' || mb_strlen($oldResponse) < 10) {
        $errors[] = 'Tanggapan klarifikasi wajib diisi minimal 10 karakter.';
        return;
    }

    if (mb_strlen($oldResponse) > 2000) {
        $errors[] = 'Tanggapan klarifikasi maksimal 2000 karakter.';
        return;
    }

    create_dispute_response(
        (int) $order['id'],
        (int) $dispute['id'],
        $currentUserId,
        $oldResponse
    );

    redirect('client/dispute.php?order_id=' . (int) $order['id'] . '&responded=1');
}

// Aksi default: buka dispute baru
$targetOrderId = (int) ($_POST['order_id'] ?? $orderId);
$oldReason = trim((string) ($_POST['reason'] ?? ''));
$oldDescription = trim((string) ($_POST['description'] ?? ''));

$allowedReasons = [
    'Hasil pekerjaan tidak sesuai Agreement',
    'Freelancer tidak bekerja sesuai Agreement / Overdue',
    'Permintaan pembatalan setelah DP Verified',
];

if ($targetOrderId <= 0) {
    $errors[] = 'Pilih pesanan yang ingin diajukan dispute.';
}

if (!in_array($oldReason, $allowedReasons, true)) {
    $errors[] = 'Jenis masalah tidak valid.';
}

if ($oldDescription === '' || mb_strlen($oldDescription) < 20) {
    $errors[] = 'Deskripsi masalah wajib diisi minimal 20 karakter.';
} elseif (mb_strlen($oldDescription) > 2000) {
    $errors[] = 'Deskripsi masalah maksimal 2000 karakter.';
}

if ($errors !== []) {
    return;
}

$targetOrder = find_order_for_participant($targetOrderId, $currentUserId);
if ($targetOrder === null || (int) $targetOrder['client_id'] !== $currentUserId) {
    abort_forbidden();
}

$result = create_dispute_and_freeze_order(
    $targetOrderId,
    $currentUserId,
    $oldReason,
    $oldDescription
);

if (isset($result['error'])) {
    $errors[] = (string) $result['error'];
    return;
}

create_notification(
    (int) $targetOrder['freelancer_id'],
    'dispute_opened',
    'Dispute Dibuka oleh Client',
    'Client membuka dispute pada Order #' . $targetOrder['order_code'] . ' (' . $oldReason . ').',
    'freelance/order-detail.php?order_id=' . $targetOrderId
);

redirect('client/dispute.php?order_id=' . $targetOrderId . '&opened=1');