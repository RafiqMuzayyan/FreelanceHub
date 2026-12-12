<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if (!in_array($postAction, ['mark_under_review', 'add_admin_dispute_response', 'resolve_dispute'], true)) {
    return;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    return;
}

$disputeId = filter_input(INPUT_POST, 'dispute_id', FILTER_VALIDATE_INT);
$postOrderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

if ($disputeId === false || $disputeId === null || $disputeId < 1 || $postOrderId === false || $postOrderId === null || $postOrderId < 1) {
    $errors[] = 'Data sengketa atau pesanan tidak valid.';
    return;
}

if ($postAction === 'mark_under_review') {
    $updated = mark_dispute_under_review($disputeId);

    if (!$updated) {
        $errors[] = 'Status sengketa tidak dapat diubah ke Under Review.';
        return;
    }

    set_flash('success', 'Status sengketa diperbarui menjadi Sedang Ditinjau (Under Review).');
    redirect('admin/disputes.php?tab=disputes&order_id=' . $postOrderId);
}

if ($postAction === 'add_admin_dispute_response') {
    $oldAdminMessage = trim((string) ($_POST['admin_response_text'] ?? ''));

    if ($oldAdminMessage === '' || mb_strlen($oldAdminMessage) < 5) {
        $errors[] = 'Pesan klarifikasi Admin minimal 5 karakter.';
        return;
    }

    if (mb_strlen($oldAdminMessage) > 2000) {
        $errors[] = 'Pesan klarifikasi Admin maksimal 2000 karakter.';
        return;
    }

    $disputeRow = find_dispute_by_order($postOrderId);
    if ($disputeRow === null || (int) $disputeRow['id'] !== $disputeId) {
        $errors[] = 'Data sengketa tidak ditemukan.';
        return;
    }

    if (!in_array((string) $disputeRow['status'], ['open', 'under_review'], true)) {
        $errors[] = 'Klarifikasi hanya dapat ditambahkan pada sengketa yang masih aktif.';
        return;
    }

    create_dispute_response($postOrderId, $disputeId, $currentAdminId, $oldAdminMessage);

    set_flash('success', 'Pesan klarifikasi Admin berhasil ditambahkan ke diskusi sengketa.');
    redirect('admin/disputes.php?tab=disputes&order_id=' . $postOrderId);
}

// resolve_dispute
$decision = (string) ($_POST['decision'] ?? '');
$oldResolutionNote = trim((string) ($_POST['resolution_note'] ?? ''));

if (!in_array($decision, ['client_wins', 'freelancer_wins'], true)) {
    $errors[] = 'Pilih keputusan akhir sengketa (Client Menang atau Freelancer Menang).';
    return;
}

if ($oldResolutionNote === '' || mb_strlen($oldResolutionNote) < 15) {
    $errors[] = 'Alasan / catatan keputusan Admin wajib diisi minimal 15 karakter.';
    return;
}

if (mb_strlen($oldResolutionNote) > 1500) {
    $errors[] = 'Catatan keputusan Admin maksimal 1500 karakter.';
    return;
}

try {
    $result = resolve_dispute_by_admin($disputeId, $currentAdminId, $decision, $oldResolutionNote);

    if (isset($result['error'])) {
        $errors[] = $result['error'];
        return;
    }
} catch (Throwable $e) {
    error_log('Resolve dispute failed: ' . $e->getMessage());
    $errors[] = 'Terjadi kesalahan saat menyimpan keputusan sengketa. Silakan coba lagi.';
    return;
}

set_flash('success', 'Keputusan sengketa berhasil ditetapkan dan status pesanan serta pembayaran telah disinkronkan.');
redirect('admin/disputes.php?tab=disputes&order_id=' . (int) $result['order_id']);
