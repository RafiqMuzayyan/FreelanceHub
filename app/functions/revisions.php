<?php

declare(strict_types=1);

/**
 * Mengambil seluruh riwayat permintaan revisi minor untuk suatu order (urut 1..2).
 */
function find_revisions_by_order(int $orderId): array
{
    $stmt = db()->prepare(
        "SELECT
            rr.id,
            rr.order_id,
            rr.deliverable_id,
            rr.response_update_id,
            rr.request_number,
            rr.description,
            rr.status,
            rr.requested_at,
            rr.completed_at,
            resp.file_path AS response_url,
            resp.original_file_name AS response_label,
            resp.message AS response_message,
            resp.created_at AS response_created_at
        FROM revision_requests rr
        LEFT JOIN order_updates resp ON resp.id = rr.response_update_id
        WHERE rr.order_id = ?
        ORDER BY rr.request_number ASC"
    );

    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Mengambil permintaan revisi yang sedang aktif (status = 'requested'), jika ada.
 */
function find_active_revision_by_order(int $orderId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            id,
            order_id,
            deliverable_id,
            request_number,
            description,
            status,
            requested_at
        FROM revision_requests
        WHERE order_id = ? AND status = 'requested'
        ORDER BY request_number DESC
        LIMIT 1"
    );

    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Membuat permintaan revisi minor baru (maks 2 kali per order) dan ubah status order ke 'revision_requested'.
 * Mengembalikan ['id' => int, 'request_number' => int] atau ['error' => string].
 */
function create_revision_request(int $orderId, int $deliverableId, string $description): array
{
    $conn = db();
    $conn->begin_transaction();

    try {
        $checkStmt = $conn->prepare(
            "SELECT
                COUNT(*) AS total_count,
                COALESCE(MAX(request_number), 0) AS max_number,
                SUM(CASE WHEN status = 'requested' THEN 1 ELSE 0 END) AS active_count
             FROM revision_requests
             WHERE order_id = ?"
        );
        $checkStmt->bind_param('i', $orderId);
        $checkStmt->execute();
        $meta = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        $totalCount = (int) ($meta['total_count'] ?? 0);
        $maxNumber = (int) ($meta['max_number'] ?? 0);
        $activeCount = (int) ($meta['active_count'] ?? 0);

        if ($activeCount > 0) {
            $conn->rollback();
            return ['error' => 'Masih ada permintaan revisi yang sedang dikerjakan oleh Freelancer.'];
        }

        if ($totalCount >= 2 || $maxNumber >= 2) {
            $conn->rollback();
            return ['error' => 'Kuota revisi minor maksimal 2 kali pada order ini telah habis.'];
        }

        $nextNumber = $maxNumber + 1;

        $insStmt = $conn->prepare(
            "INSERT INTO revision_requests (
                order_id,
                deliverable_id,
                request_number,
                description,
                status,
                requested_at
            ) VALUES (?, ?, ?, ?, 'requested', NOW())"
        );
        $insStmt->bind_param('iiis', $orderId, $deliverableId, $nextNumber, $description);
        $insStmt->execute();
        $revisionId = (int) $insStmt->insert_id;
        $insStmt->close();

        $ordStmt = $conn->prepare(
            "UPDATE orders
             SET status = 'revision_requested'
             WHERE id = ? AND status = 'awaiting_client_approval'"
        );
        $ordStmt->bind_param('i', $orderId);
        $ordStmt->execute();
        $affected = $ordStmt->affected_rows;
        $ordStmt->close();

        if ($affected < 1) {
            $conn->rollback();
            return ['error' => 'Status order tidak lagi mengizinkan pengajuan revisi.'];
        }

        $conn->commit();

        return [
            'id' => $revisionId,
            'request_number' => $nextNumber,
        ];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Menyerahkan link hasil revisi dari Freelancer, menandai revision_requests = 'completed',
 * dan mengembalikan status order ke 'awaiting_client_approval' (+2 hari batas tinjauan).
 */
function deliver_revision_and_update_order(
    int $orderId,
    int $revisionId,
    int $freelancerId,
    string $url,
    string $label,
    string $message
): array {
    $conn = db();
    $conn->begin_transaction();

    try {
        $created = create_order_update(
            $orderId,
            $freelancerId,
            'revision_delivery',
            $message,
            $url,
            $label,
            null,
            null
        );

        $responseUpdateId = (int) $created['id'];

        $revStmt = $conn->prepare(
            "UPDATE revision_requests
             SET response_update_id = ?,
                 status = 'completed',
                 completed_at = NOW()
             WHERE id = ? AND order_id = ? AND status = 'requested'"
        );
        $revStmt->bind_param('iii', $responseUpdateId, $revisionId, $orderId);
        $revStmt->execute();
        $revAffected = $revStmt->affected_rows;
        $revStmt->close();

        if ($revAffected < 1) {
            $conn->rollback();
            return ['error' => 'Permintaan revisi aktif tidak ditemukan atau sudah diselesaikan.'];
        }

        $ordStmt = $conn->prepare(
            "UPDATE orders
             SET status = 'awaiting_client_approval',
                 client_approval_due_at = DATE_ADD(NOW(), INTERVAL 2 DAY)
             WHERE id = ? AND status = 'revision_requested'"
        );
        $ordStmt->bind_param('i', $orderId);
        $ordStmt->execute();
        $ordStmt->close();

        $conn->commit();

        return $created;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}