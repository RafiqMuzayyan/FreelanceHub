<?php

declare(strict_types=1);

/**
 * Membuat satu notifikasi baru untuk pengguna tertentu.
 */
function create_notification(
    int $userId,
    string $type,
    string $title,
    string $body,
    ?string $actionUrl = null
): int {
    if ($userId <= 0) {
        return 0;
    }

    $cleanType = mb_substr(trim($type), 0, 50);
    $cleanTitle = mb_substr(trim($title), 0, 150);
    $cleanBody = trim($body);
    $cleanUrl = ($actionUrl !== null && trim($actionUrl) !== '')
        ? mb_substr(trim($actionUrl), 0, 255)
        : null;

    $stmt = db()->prepare(
        "INSERT INTO notifications (
            user_id,
            type,
            title,
            body,
            action_url
        ) VALUES (?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        'issss',
        $userId,
        $cleanType,
        $cleanTitle,
        $cleanBody,
        $cleanUrl
    );
    $stmt->execute();

    $notificationId = (int) $stmt->insert_id;
    $stmt->close();

    return $notificationId;
}

/**
 * Mengirim notifikasi ke seluruh akun Admin yang berstatus aktif.
 */
function notify_all_admins(
    string $type,
    string $title,
    string $body,
    ?string $actionUrl = null
): void {
    $stmt = db()->prepare(
        "SELECT id
         FROM users
         WHERE account_type = 'admin'
           AND status = 'active'"
    );
    $stmt->execute();

    $admins = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($admins as $admin) {
        create_notification(
            (int) $admin['id'],
            $type,
            $title,
            $body,
            $actionUrl
        );
    }
}

/**
 * Mengambil daftar notifikasi milik satu user, urut dari yang terbaru.
 */
function find_notifications_by_user(int $userId, int $limit = 15): array
{
    $safeLimit = max(1, min(100, $limit));

    $stmt = db()->prepare(
        "SELECT
            id,
            user_id,
            type,
            title,
            body,
            action_url,
            read_at,
            created_at
         FROM notifications
         WHERE user_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT ?"
    );

    $stmt->bind_param('ii', $userId, $safeLimit);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Menghitung jumlah notifikasi yang belum dibaca milik satu user.
 */
function count_unread_notifications(int $userId): int
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) AS total
         FROM notifications
         WHERE user_id = ?
           AND read_at IS NULL"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $total = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    return $total;
}

/**
 * Menandai satu notifikasi milik user sebagai sudah dibaca.
 */
function mark_notification_as_read(int $notificationId, int $userId): bool
{
    $stmt = db()->prepare(
        "UPDATE notifications
         SET read_at = NOW()
         WHERE id = ?
           AND user_id = ?
           AND read_at IS NULL"
    );
    $stmt->bind_param('ii', $notificationId, $userId);
    $stmt->execute();

    $affected = $stmt->affected_rows;
    $stmt->close();

    return $affected > 0;
}

/**
 * Menandai seluruh notifikasi belum dibaca milik user sebagai sudah dibaca.
 */
function mark_all_notifications_as_read(int $userId): int
{
    $stmt = db()->prepare(
        "UPDATE notifications
         SET read_at = NOW()
         WHERE user_id = ?
           AND read_at IS NULL"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $affected = (int) $stmt->affected_rows;
    $stmt->close();

    return $affected;
}
