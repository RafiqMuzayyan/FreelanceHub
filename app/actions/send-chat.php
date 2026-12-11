<?php

declare(strict_types=1);

$messageText = trim((string) ($_POST['message_text'] ?? ''));

if (in_array($order['status'], ['completed', 'cancelled'], true)) {
    $chatError = 'Pesanan sudah selesai atau dibatalkan, pesan baru tidak dapat dikirim.';
    return;
}

if ($messageText === '') {
    $chatError = 'Pesan tidak boleh kosong.';
    return;
}

if (mb_strlen($messageText) > 2000) {
    $chatError = 'Pesan maksimal 2000 karakter.';
    return;
}

create_chat_message((int) $order['id'], $currentUserId, $messageText);

$folder = ($currentUserId === (int) $order['client_id']) ? 'client' : 'freelance';
redirect($folder . '/chat-negotiation.php?order_id=' . (int) $order['id']);
exit;