<?php

declare(strict_types=1);

$oldRevUrl = trim((string) ($_POST['revision_url'] ?? ''));
$oldRevLabel = trim((string) ($_POST['revision_label'] ?? ''));
$oldRevMessage = trim((string) ($_POST['revision_message'] ?? ''));

if ((string) $order['status'] !== 'revision_requested' || $activeRevision === null) {
    $errors[] = 'Tidak ada permintaan revisi aktif pada pesanan ini.';
    return;
}

if ($oldRevUrl === '') {
    $errors[] = 'Link hasil revisi wajib diisi.';
} elseif (mb_strlen($oldRevUrl) > 255) {
    $errors[] = 'Link hasil revisi maksimal 255 karakter.';
} else {
    $scheme = strtolower((string) parse_url($oldRevUrl, PHP_URL_SCHEME));
    if (filter_var($oldRevUrl, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
        $errors[] = 'Link hasil revisi harus berupa URL valid yang diawali http:// atau https://.';
    }
}

if ($oldRevLabel !== '' && mb_strlen($oldRevLabel) > 150) {
    $errors[] = 'Label hasil revisi maksimal 150 karakter.';
}

if ($oldRevMessage === '' || mb_strlen($oldRevMessage) < 10) {
    $errors[] = 'Catatan perbaikan wajib diisi minimal 10 karakter.';
} elseif (mb_strlen($oldRevMessage) > 2000) {
    $errors[] = 'Catatan perbaikan maksimal 2000 karakter.';
}

if ($errors !== []) {
    return;
}

$labelToSave = $oldRevLabel;
if ($labelToSave === '') {
    $host = (string) (parse_url($oldRevUrl, PHP_URL_HOST) ?? 'Link Hasil Revisi');
    $labelToSave = 'Hasil Revisi #' . (int) $activeRevision['request_number'] . ' (' . $host . ')';
}

$result = deliver_revision_and_update_order(
    (int) $order['id'],
    (int) $activeRevision['id'],
    $currentUserId,
    $oldRevUrl,
    $labelToSave,
    $oldRevMessage
);

if (isset($result['error'])) {
    $errors[] = (string) $result['error'];
    return;
}

create_notification(
    (int) $order['client_id'],
    'revision_delivered',
    'Hasil Revisi #' . (int) $activeRevision['request_number'] . ' Dikirim',
    'Freelancer telah mengirimkan hasil revisi minor #' . (int) $activeRevision['request_number'] . ' untuk Order #' . $order['order_code'] . '.',
    'client/final-deliverables.php?order_id=' . (int) $order['id']
);

redirect('freelance/submit-final-work.php?order_id=' . (int) $order['id'] . '&revision_sent=1');