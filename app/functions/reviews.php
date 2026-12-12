<?php

declare(strict_types=1);

/**
 * Mengambil riwayat pembayaran (DP & pelunasan) milik Client dari tabel payments.
 */
function find_client_payment_history(int $clientId): array
{
    $stmt = db()->prepare(
        "SELECT
            p.id,
            p.order_id,
            p.payment_type,
            p.amount,
            p.status AS payment_status,
            p.verified_at,
            o.order_code,
            o.service_title,
            o.status AS order_status,
            f.full_name AS freelancer_name
        FROM payments p
        INNER JOIN orders o ON o.id = p.order_id
        INNER JOIN users f ON f.id = o.freelancer_id
        WHERE o.client_id = ?
        ORDER BY p.id DESC"
    );
    $stmt->bind_param('i', $clientId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengambil daftar order Completed milik Client yang belum diberi rating.
 */
function find_unrated_completed_orders_by_client(int $clientId): array
{
    $stmt = db()->prepare(
        "SELECT
            o.id,
            o.order_code,
            o.service_title,
            o.freelancer_id,
            o.completed_at,
            f.full_name AS freelancer_name
        FROM orders o
        INNER JOIN users f ON f.id = o.freelancer_id
        LEFT JOIN reviews r ON r.order_id = o.id
        WHERE o.client_id = ?
          AND o.status = 'completed'
          AND r.id IS NULL
        ORDER BY o.completed_at DESC, o.id DESC"
    );
    $stmt->bind_param('i', $clientId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengambil seluruh rating yang sudah pernah dikirim Client.
 */
function find_reviews_by_client(int $clientId): array
{
    $stmt = db()->prepare(
        "SELECT
            r.id,
            r.order_id,
            r.rating,
            r.comment,
            r.created_at,
            o.order_code,
            o.service_title,
            f.full_name AS freelancer_name
        FROM reviews r
        INNER JOIN orders o ON o.id = r.order_id
        INNER JOIN users f ON f.id = r.freelancer_id
        WHERE r.client_id = ?
        ORDER BY r.created_at DESC, r.id DESC"
    );
    $stmt->bind_param('i', $clientId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Menyimpan rating satu arah Client -> Freelancer (hanya 1x per order Completed).
 */
function create_client_review(
    int $orderId,
    int $clientId,
    int $freelancerId,
    int $rating,
    ?string $comment
): array {
    $conn = db();

    $checkStmt = $conn->prepare("SELECT id FROM reviews WHERE order_id = ? LIMIT 1");
    $checkStmt->bind_param('i', $orderId);
    $checkStmt->execute();
    $exists = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($exists !== null) {
        return ['error' => 'Pesanan ini sudah pernah diberi rating.'];
    }

    $stmt = $conn->prepare(
        "INSERT INTO reviews (
            order_id,
            client_id,
            freelancer_id,
            rating,
            comment
        ) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('iiiis', $orderId, $clientId, $freelancerId, $rating, $comment);
    $stmt->execute();

    $reviewId = (int) $stmt->insert_id;
    $stmt->close();

    return ['id' => $reviewId];
}