<?php

declare(strict_types=1);

if (($_POST['action'] ?? '') !== 'submit_review') {
    return;
}

$targetOrderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$targetOrderId = ($targetOrderId !== false && $targetOrderId !== null) ? $targetOrderId : 0;

$oldRating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
$oldRating = ($oldRating !== false && $oldRating !== null) ? $oldRating : 5;

$oldComment = trim((string) ($_POST['comment'] ?? ''));

if ($targetOrderId <= 0) {
    $errors[] = 'Pilih pesanan Completed yang ingin dinilai.';
}

if ($oldRating < 1 || $oldRating > 5) {
    $errors[] = 'Rating bintang harus bernilai antara 1 sampai 5.';
}

if ($oldComment !== '' && mb_strlen($oldComment) > 1500) {
    $errors[] = 'Ulasan teks maksimal 1500 karakter.';
}

if ($errors !== []) {
    return;
}

$targetOrder = find_order_for_participant($targetOrderId, $currentUserId);
if ($targetOrder === null || (int) $targetOrder['client_id'] !== $currentUserId) {
    abort_forbidden();
}

if ((string) $targetOrder['status'] !== 'completed') {
    $errors[] = 'Rating hanya dapat diberikan untuk pesanan yang berstatus Completed.';
    return;
}

$result = create_client_review(
    $targetOrderId,
    $currentUserId,
    (int) $targetOrder['freelancer_id'],
    $oldRating,
    $oldComment !== '' ? $oldComment : null
);

if (isset($result['error'])) {
    $errors[] = (string) $result['error'];
    return;
}

create_notification(
    (int) $targetOrder['freelancer_id'],
    'review_received',
    'Rating Baru Diterima (' . $oldRating . '/5)',
    'Client memberikan rating ' . $oldRating . ' bintang untuk Order #' . $targetOrder['order_code'] . '.',
    'freelance/order-detail.php?order_id=' . $targetOrderId
);

redirect('client/transaction-history-rating.php?order_id=' . $targetOrderId . '&rated=1');