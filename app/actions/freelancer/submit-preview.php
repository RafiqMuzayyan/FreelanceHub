<?php

declare(strict_types=1);

$oldMessage = trim((string) ($_POST['message'] ?? ''));

if (!in_array($order['status'], ['in_progress', 'overdue', 'preview_submitted'], true)) {
    $errors[] = 'Preview hanya dapat dikirim saat pesanan sedang dikerjakan.';
    return;
}

if ($oldMessage === '') {
    $errors[] = 'Catatan untuk Client wajib diisi.';
} elseif (mb_strlen($oldMessage) > 2000) {
    $errors[] = 'Catatan maksimal 2000 karakter.';
}

$hasFile = isset($_FILES['preview_file'])
    && (int) ($_FILES['preview_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if (!$hasFile) {
    $errors[] = 'File preview wajib diunggah.';
    return;
}

if ($errors === []) {
    $uploadResult = store_order_update_file($_FILES['preview_file'], (int) $order['id'], 'preview');

    if (isset($uploadResult['error'])) {
        $errors[] = $uploadResult['error'];
        return;
    }

    submit_preview_and_update_order(
        (int) $order['id'],
        $currentUserId,
        $oldMessage,
        $uploadResult['file_path'],
        $uploadResult['original_file_name'],
        $uploadResult['mime_type'],
        $uploadResult['file_size']
    );

    create_notification(
        (int) $order['client_id'],
        'preview_submitted',
        'Preview Pekerjaan Dikirim',
        'Freelancer telah mengunggah preview pekerjaan untuk Order #' . $order['order_code'] . '. Silakan tinjau.',
        'client/work-preview.php?order_id=' . (int) $order['id']
    );

    redirect('freelance/submit-preview.php?order_id=' . (int) $order['id'] . '&submitted=1');
}