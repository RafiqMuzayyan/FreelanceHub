<?php

declare(strict_types=1);

/**
 * Menyimpan pesan chat baru ke tabel messages.
 */
function create_chat_message(int $orderId, int $senderId, string $messageText): int
{
    $stmt = db()->prepare(
        "INSERT INTO messages (order_id, sender_id, message_type, message_text)
         VALUES (?, ?, 'chat', ?)"
    );

    $stmt->bind_param('iis', $orderId, $senderId, $messageText);
    $stmt->execute();

    $messageId = (int) $stmt->insert_id;
    $stmt->close();

    return $messageId;
}

/**
 * Mengambil pesan chat pada satu order, bisa difilter mulai setelah ID tertentu ($afterId).
 */
function find_chat_messages_by_order(int $orderId, int $afterId = 0): array
{
    $stmt = db()->prepare(
        "SELECT
            m.id,
            m.order_id,
            m.sender_id,
            m.message_text,
            m.created_at,
            u.full_name AS sender_name
        FROM messages m
        INNER JOIN users u ON u.id = m.sender_id
        WHERE m.order_id = ?
          AND m.message_type = 'chat'
          AND m.id > ?
        ORDER BY m.created_at ASC, m.id ASC"
    );

    $stmt->bind_param('ii', $orderId, $afterId);
    $stmt->execute();

    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $messages;
}