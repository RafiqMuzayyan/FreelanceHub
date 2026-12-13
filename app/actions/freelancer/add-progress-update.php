<?php

declare(strict_types=1);

$oldMessage = trim((string) ($_POST['message'] ?? ''));

if (!in_array($order['status'], ['in_progress', 'revision_requested', 'overdue'], true)) {
    $errors[] = 'Update progres hanya dapat dikirim saat pesanan sedang dikerjakan.';
    return;
}

if ($oldMessage === '') {
    $errors[] = 'Catatan progres pekerjaan wajib diisi.';
} elseif (mb_strlen($oldMessage) > 2000) {
    $errors[] = 'Catatan progres maksimal 2000 karakter.';
}

$uploadedFile = null;
$hasFile = isset($_FILES['proof_file']) && (int) ($_FILES['proof_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if ($errors === [] && $hasFile) {
    $uploadResult = store_order_update_file($_FILES['proof_file'], (int) $order['id'], 'progress');

    if (isset($uploadResult['error'])) {
        $errors[] = $uploadResult['error'];
    } else {
        $uploadedFile = $uploadResult;
    }
}

if ($errors === []) {
    create_order_update(
        (int) $order['id'],
        $currentUserId,
        'progress',
        $oldMessage,
        $uploadedFile['file_path'] ?? null,
        $uploadedFile['original_file_name'] ?? null,
        $uploadedFile['mime_type'] ?? null,
        $uploadedFile['file_size'] ?? null
    );

    create_notification(
        (int) $order['client_id'],
        'progress_updated',
        'Update Progres Pekerjaan',
        'Freelancer menambahkan catatan progres baru untuk Order #' . $order['order_code'] . '.',
        'client/order-progress.php?order_id=' . (int) $order['id']
    );

    redirect('freelance/work-progress-update.php?order_id=' . (int) $order['id'] . '&saved=1');
}