<?php

declare(strict_types=1);

/**
 * Mengambil data dispute untuk satu order (UNIQUE per order_id).
 */
function find_dispute_by_order(int $orderId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            d.id,
            d.order_id,
            d.opened_by,
            d.reason,
            d.description,
            d.status,
            d.decision,
            d.resolution_note,
            d.resolved_by,
            d.created_at,
            d.resolved_at,
            u.full_name AS opener_name
        FROM disputes d
        INNER JOIN users u ON u.id = d.opened_by
        WHERE d.order_id = ?
        LIMIT 1"
    );
    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Mengambil semua dispute milik Client (untuk daftar dispute jika membuka tanpa order_id).
 */
function find_disputes_by_client(int $clientId): array
{
    $stmt = db()->prepare(
        "SELECT
            d.id,
            d.order_id,
            d.reason,
            d.status,
            d.decision,
            d.created_at,
            o.order_code,
            o.service_title,
            f.full_name AS freelancer_name
        FROM disputes d
        INNER JOIN orders o ON o.id = d.order_id
        INNER JOIN users f ON f.id = o.freelancer_id
        WHERE o.client_id = ?
        ORDER BY d.created_at DESC"
    );
    $stmt->bind_param('i', $clientId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengambil daftar order milik Client yang memenuhi syarat untuk diajukan dispute (belum punya dispute).
 */
function find_disputable_orders_by_client(int $clientId): array
{
    $stmt = db()->prepare(
        "SELECT
            o.id,
            o.order_code,
            o.service_title,
            o.status,
            f.full_name AS freelancer_name
        FROM orders o
        INNER JOIN users f ON f.id = o.freelancer_id
        LEFT JOIN disputes d ON d.order_id = o.id
        WHERE o.client_id = ?
          AND d.id IS NULL
          AND o.status IN (
              'in_progress',
              'overdue',
              'preview_submitted',
              'awaiting_final_payment',
              'final_verification',
              'awaiting_client_approval',
              'revision_requested'
          )
        ORDER BY o.updated_at DESC"
    );
    $stmt->bind_param('i', $clientId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Membuka dispute baru dalam 1 transaksi: insert ke disputes + ubah status order ke 'disputed'.
 */
function create_dispute_and_freeze_order(
    int $orderId,
    int $openedBy,
    string $reason,
    string $description
): array {
    $conn = db();
    $conn->begin_transaction();

    try {
        $checkStmt = $conn->prepare("SELECT id FROM disputes WHERE order_id = ? LIMIT 1");
        $checkStmt->bind_param('i', $orderId);
        $checkStmt->execute();
        $exists = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($exists !== null) {
            $conn->rollback();
            return ['error' => 'Pesanan ini sudah memiliki dispute yang terdaftar.'];
        }

        $ordStmt = $conn->prepare(
            "UPDATE orders
             SET status = 'disputed'
             WHERE id = ?
               AND status IN (
                   'in_progress',
                   'overdue',
                   'preview_submitted',
                   'awaiting_final_payment',
                   'final_verification',
                   'awaiting_client_approval',
                   'revision_requested'
               )"
        );
        $ordStmt->bind_param('i', $orderId);
        $ordStmt->execute();
        $affected = $ordStmt->affected_rows;
        $ordStmt->close();

        if ($affected < 1) {
            $conn->rollback();
            return ['error' => 'Status pesanan saat ini tidak dapat diajukan dispute.'];
        }

        $insStmt = $conn->prepare(
            "INSERT INTO disputes (
                order_id,
                opened_by,
                reason,
                description,
                status
            ) VALUES (?, ?, ?, ?, 'open')"
        );
        $insStmt->bind_param('iiss', $orderId, $openedBy, $reason, $description);
        $insStmt->execute();
        $disputeId = (int) $insStmt->insert_id;
        $insStmt->close();

        $conn->commit();

        return ['id' => $disputeId];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Mengambil daftar tanggapan/klarifikasi dispute dari tabel messages (message_type = 'dispute_response').
 */
function find_dispute_responses(int $disputeId): array
{
    $stmt = db()->prepare(
        "SELECT
            m.id,
            m.sender_id,
            m.message_text,
            m.created_at,
            u.full_name AS sender_name,
            CASE
                WHEN m.sender_id = o.client_id THEN 'Client'
                WHEN m.sender_id = o.freelancer_id THEN 'Freelancer'
                ELSE 'Admin'
            END AS sender_role
        FROM messages m
        INNER JOIN orders o ON o.id = m.order_id
        INNER JOIN users u ON u.id = m.sender_id
        WHERE m.dispute_id = ? AND m.message_type = 'dispute_response'
        ORDER BY m.created_at ASC, m.id ASC"
    );
    $stmt->bind_param('i', $disputeId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Menambahkan tanggapan/klarifikasi pada dispute aktif.
 */
function create_dispute_response(int $orderId, int $disputeId, int $senderId, string $messageText): int
{
    $stmt = db()->prepare(
        "INSERT INTO messages (
            order_id,
            sender_id,
            dispute_id,
            message_type,
            message_text
        ) VALUES (?, ?, ?, 'dispute_response', ?)"
    );
    $stmt->bind_param('iiis', $orderId, $senderId, $disputeId, $messageText);
    $stmt->execute();

    $messageId = (int) $stmt->insert_id;
    $stmt->close();

    return $messageId;
}