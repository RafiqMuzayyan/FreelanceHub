<?php

declare(strict_types=1);

$old = [
    'scope_description' => trim((string) ($_POST['scope_description'] ?? '')),
    'deliverables_description' => trim((string) ($_POST['deliverables_description'] ?? '')),
    'total_amount' => trim((string) ($_POST['total_amount'] ?? '')),
    'dp_amount' => trim((string) ($_POST['dp_amount'] ?? '')),
    'estimated_duration_days' => trim((string) ($_POST['estimated_duration_days'] ?? '')),
    'terms' => trim((string) ($_POST['terms'] ?? '')),
];

// Cegah pengiriman ulang jika Agreement sudah disetujui atau masih menunggu respons Client
if ($latestAgreement !== null && $latestAgreement['status'] === 'approved') {
    $errors[] = 'Agreement sudah disetujui dan terkunci, tidak dapat diubah lagi.';
    return;
}

if ($latestAgreement !== null && $latestAgreement['status'] === 'sent') {
    $errors[] = 'Agreement versi terbaru masih menunggu respons Client.';
    return;
}

if (!in_array($order['status'], ['negotiation', 'waiting_agreement'], true)) {
    $errors[] = 'Agreement tidak dapat dikirim pada status pesanan saat ini.';
    return;
}

// Validasi field wajib
if ($old['scope_description'] === '') {
    $errors[] = 'Ruang lingkup pekerjaan wajib diisi.';
}

if ($old['deliverables_description'] === '') {
    $errors[] = 'Deliverables / output wajib diisi.';
}

$totalAmount = filter_var($old['total_amount'], FILTER_VALIDATE_FLOAT);
$dpAmount = filter_var($old['dp_amount'], FILTER_VALIDATE_FLOAT);
$durationDays = filter_var($old['estimated_duration_days'], FILTER_VALIDATE_INT);

if ($totalAmount === false || $totalAmount <= 0) {
    $errors[] = 'Harga total final harus berupa angka lebih dari 0.';
}

if ($dpAmount === false || $dpAmount <= 0) {
    $errors[] = 'Besaran DP harus berupa angka lebih dari 0.';
} elseif ($totalAmount !== false && $dpAmount > ($totalAmount * 0.5)) {
    $errors[] = 'Besaran DP maksimal 50% dari harga total.';
}

if ($durationDays === false || $durationDays < 1) {
    $errors[] = 'Estimasi durasi pengerjaan minimal 1 hari.';
}

if ($errors === []) {
    create_and_send_agreement(
        (int) $order['id'],
        $old['scope_description'],
        $old['deliverables_description'],
        $old['terms'],
        (float) $totalAmount,
        (float) $dpAmount,
        (int) $durationDays
    );

    create_notification(
        (int) $order['client_id'],
        'agreement_sent',
        'Agreement Menunggu Respons',
        'Freelancer mengirim Agreement untuk Order #' . $order['order_code'] . ' (batas respons 3 × 24 jam).',
        'client/agreement-review.php?order_id=' . (int) $order['id']
    );

    redirect('freelance/agreement-form.php?order_id=' . (int) $order['id'] . '&sent=1');
    exit;
}