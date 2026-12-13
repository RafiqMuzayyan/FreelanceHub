<?php

declare(strict_types=1);

$existingFinals = find_order_updates_by_type((int) $order['id'], 'final');
$hasFinalAlready = ($existingFinals !== []);

$status = (string) $order['status'];
$canSubmit = in_array($status, ['preview_submitted', 'awaiting_final_payment', 'final_verification'], true)
    || ($status === 'awaiting_client_approval' && !$hasFinalAlready);

$oldUrl = trim((string) ($_POST['deliverable_url'] ?? ''));
$oldLabel = trim((string) ($_POST['deliverable_label'] ?? ''));
$oldMessage = trim((string) ($_POST['message'] ?? ''));

if (!$canSubmit) {
    $errors[] = 'Link hasil final tidak dapat dikirim ulang saat menunggu persetujuan Client.';
    return;
}

if ($oldUrl === '') {
    $errors[] = 'Link hasil final wajib diisi.';
} elseif (mb_strlen($oldUrl) > 255) {
    $errors[] = 'Link hasil final maksimal 255 karakter.';
} else {
    $scheme = strtolower((string) parse_url($oldUrl, PHP_URL_SCHEME));
    if (filter_var($oldUrl, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
        $errors[] = 'Link hasil final harus berupa URL valid yang diawali http:// atau https://.';
    }
}

if ($oldLabel !== '' && mb_strlen($oldLabel) > 150) {
    $errors[] = 'Label paket hasil final maksimal 150 karakter.';
}

if ($oldMessage === '' || mb_strlen($oldMessage) < 10) {
    $errors[] = 'Catatan penyerahan wajib diisi minimal 10 karakter.';
}

if ($errors !== []) {
    return;
}

$labelToSave = $oldLabel;
if ($labelToSave === '') {
    $host = (string) (parse_url($oldUrl, PHP_URL_HOST) ?? 'Link Hasil Final');
    $labelToSave = 'Paket Final (' . $host . ')';
}

create_order_update(
    (int) $order['id'],
    $currentUserId,
    'final',
    $oldMessage,
    $oldUrl,
    $labelToSave,
    null,
    null
);

create_notification(
    (int) $order['client_id'],
    'final_submitted',
    'Link Hasil Final Telah Disiapkan',
    'Freelancer telah mengirimkan link hasil final untuk Order #' . $order['order_code'] . '.',
    'client/final-deliverables.php?order_id=' . (int) $order['id']
);

redirect('freelance/submit-final-work.php?order_id=' . (int) $order['id'] . '&submitted=1');