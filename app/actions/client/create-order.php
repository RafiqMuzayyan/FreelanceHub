<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/functions/orders.php';

// Ambil dan bersihkan input dari form
$old = [
    'job_title' => trim((string) ($_POST['job_title'] ?? '')),
    'description' => trim((string) ($_POST['description'] ?? '')),
    'expected_output' => trim((string) ($_POST['expected_output'] ?? '')),
    'reference' => trim((string) ($_POST['reference'] ?? '')),
    'additional_notes' => trim((string) ($_POST['additional_notes'] ?? '')),
];

// 1. Pastikan user sudah login
if (!is_logged_in()) {
    $errors[] = 'Silakan login terlebih dahulu sebelum mengirim Order Request.';
    return;
}

$clientId = (int) $_SESSION['user']['id'];

// 2. Cegah Freelancer memesan jasanya sendiri
if ($clientId === (int) $service['freelancer_id']) {
    $errors[] = 'Anda tidak dapat memesan layanan milik Anda sendiri.';
    return;
}

// 3. Validasi input wajib di sisi server
if ($old['job_title'] === '') {
    $errors[] = 'Judul pekerjaan wajib diisi.';
} elseif (mb_strlen($old['job_title']) > 150) {
    $errors[] = 'Judul pekerjaan maksimal 150 karakter.';
}

if ($old['description'] === '') {
    $errors[] = 'Deskripsi kebutuhan wajib diisi.';
} elseif (mb_strlen($old['description']) < 20) {
    $errors[] = 'Deskripsi kebutuhan minimal 20 karakter.';
}

if ($old['expected_output'] === '') {
    $errors[] = 'Target / output yang diharapkan wajib diisi.';
}

// 4. Jika semua valid, simpan order ke database lalu redirect (pola PRG)
if ($errors === []) {
    $requirements = build_order_requirements(
        $old['job_title'],
        $old['description'],
        $old['expected_output'],
        $old['reference'],
        $old['additional_notes']
    );

    $createdOrder = create_order(
        $clientId,
        (int) $service['freelancer_id'],
        (int) $service['id'],
        (string) $service['title'],
        $requirements
    );

    create_notification(
        (int) $service['freelancer_id'],
        'order_created',
        'Permintaan Pesanan Baru',
        'Client mengirim Order Request #' . $createdOrder['order_code'] . ' untuk layanan ' . $service['title'] . '.',
        'freelance/order-detail.php?order_id=' . (int) $createdOrder['id']
    );

    redirect(
        'client/order-request.php?service_id='
        . (int) $service['id']
        . '&created=' . urlencode($createdOrder['order_code'])
    );
    exit;
}