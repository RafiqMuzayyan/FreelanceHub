<?php

declare(strict_types=1);

$oldTargetItem = trim((string) ($_POST['target_item'] ?? ''));
$oldDescription = trim((string) ($_POST['description'] ?? ''));

if ((string) $order['status'] !== 'awaiting_client_approval') {
    $errors[] = 'Revisi minor hanya dapat diajukan saat pesanan berstatus Menunggu Persetujuan Client.';
    return;
}

if ($latestFinal === null) {
    $errors[] = 'Belum ada hasil final yang dapat diajukan revisi.';
    return;
}

if (count($revisions) >= 2) {
    $errors[] = 'Kuota revisi minor maksimal 2 kali pada order ini telah habis.';
    return;
}

if ($oldTargetItem !== '' && mb_strlen($oldTargetItem) > 150) {
    $errors[] = 'Bagian hasil yang dinilai maksimal 150 karakter.';
}

if ($oldDescription === '' || mb_strlen($oldDescription) < 15) {
    $errors[] = 'Alasan & detail revisi minor wajib diisi minimal 15 karakter.';
} elseif (mb_strlen($oldDescription) > 2000) {
    $errors[] = 'Detail revisi minor maksimal 2000 karakter.';
}

if ($errors !== []) {
    return;
}

$fullDescription = $oldTargetItem !== ''
    ? 'Bagian: ' . $oldTargetItem . "\n\n" . $oldDescription
    : $oldDescription;

$result = create_revision_request(
    (int) $order['id'],
    (int) $latestFinal['id'],
    $fullDescription
);

if (isset($result['error'])) {
    $errors[] = (string) $result['error'];
    return;
}

create_notification(
    (int) $order['freelancer_id'],
    'revision_requested',
    'Permintaan Revisi Minor #' . (int) $result['request_number'],
    'Client mengajukan revisi minor #' . (int) $result['request_number'] . ' untuk Order #' . $order['order_code'] . '.',
    'freelance/submit-final-work.php?order_id=' . (int) $order['id']
);

redirect('client/revision-request.php?order_id=' . (int) $order['id'] . '&requested=1');