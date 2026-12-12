<?php

declare(strict_types=1);

/**
 * Mengambil Agreement versi terbaru untuk satu order.
 * Jika Agreement berstatus 'sent' dan sudah melewati expires_at, otomatis ditandai 'expired'.
 */
function find_latest_agreement_by_order(int $orderId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            id,
            order_id,
            version_no,
            scope_description,
            deliverables_description,
            terms,
            total_amount,
            dp_amount,
            remaining_amount,
            estimated_duration_days,
            status,
            client_response_note,
            sent_at,
            expires_at,
            responded_at,
            approved_at,
            created_at
        FROM agreements
        WHERE order_id = ?
        ORDER BY version_no DESC
        LIMIT 1"
    );

    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    $agreement = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$agreement) {
        return null;
    }

    // Cek batas waktu 3 x 24 jam secara otomatis saat halaman dibuka
    if (
        $agreement['status'] === 'sent'
        && !empty($agreement['expires_at'])
        && strtotime($agreement['expires_at']) <= time()
    ) {
        $agreementId = (int) $agreement['id'];

        $expireStmt = db()->prepare(
            "UPDATE agreements SET status = 'expired' WHERE id = ? AND status = 'sent'"
        );
        $expireStmt->bind_param('i', $agreementId);
        $expireStmt->execute();
        $expireStmt->close();

        $agreement['status'] = 'expired';
    }

    return $agreement;
}

/**
 * Menyimpan versi baru Agreement yang langsung berstatus 'sent' (batas respons 3 x 24 jam)
 * dan mengubah status order menjadi 'waiting_agreement' dalam satu transaksi database.
 */
function create_and_send_agreement(
    int $orderId,
    string $scopeDescription,
    string $deliverablesDescription,
    string $terms,
    float $totalAmount,
    float $dpAmount,
    int $estimatedDurationDays
): array {
    $conn = db();
    $remainingAmount = $totalAmount - $dpAmount;

    $conn->begin_transaction();

    try {
        // Ambil versi terakhir untuk menentukan version_no berikutnya
        $verStmt = $conn->prepare(
            "SELECT COALESCE(MAX(version_no), 0) AS max_version FROM agreements WHERE order_id = ?"
        );
        $verStmt->bind_param('i', $orderId);
        $verStmt->execute();
        $maxVersion = (int) ($verStmt->get_result()->fetch_assoc()['max_version'] ?? 0);
        $verStmt->close();

        $nextVersion = $maxVersion + 1;

        // Jika sebelumnya ada versi 'sent' yang masih menggantung, tandai superseded
        $supStmt = $conn->prepare(
            "UPDATE agreements SET status = 'superseded' WHERE order_id = ? AND status = 'sent'"
        );
        $supStmt->bind_param('i', $orderId);
        $supStmt->execute();
        $supStmt->close();

        // Simpan versi baru dengan timer 72 jam (3 x 24 jam)
        $insStmt = $conn->prepare(
            "INSERT INTO agreements (
                order_id,
                version_no,
                scope_description,
                deliverables_description,
                terms,
                total_amount,
                dp_amount,
                remaining_amount,
                estimated_duration_days,
                status,
                sent_at,
                expires_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'sent', NOW(), DATE_ADD(NOW(), INTERVAL 72 HOUR))"
        );

        $termsParam = $terms !== '' ? $terms : null;
        $insStmt->bind_param(
            'iisssdddi',
            $orderId,
            $nextVersion,
            $scopeDescription,
            $deliverablesDescription,
            $termsParam,
            $totalAmount,
            $dpAmount,
            $remainingAmount,
            $estimatedDurationDays
        );
        $insStmt->execute();
        $agreementId = (int) $insStmt->insert_id;
        $insStmt->close();

        // Ubah status order menjadi waiting_agreement
        $ordStmt = $conn->prepare(
            "UPDATE orders SET status = 'waiting_agreement' WHERE id = ?"
        );
        $ordStmt->bind_param('i', $orderId);
        $ordStmt->execute();
        $ordStmt->close();

        $conn->commit();

        return [
            'id' => $agreementId,
            'version_no' => $nextVersion,
        ];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Menyetujui Agreement yang berstatus 'sent' dan mengunci order ke tahap 'awaiting_dp_payment'.
 */
function approve_agreement(int $agreementId, int $orderId): void
{
    $conn = db();
    $conn->begin_transaction();

    try {
        $agStmt = $conn->prepare(
            "UPDATE agreements
             SET status = 'approved',
                 responded_at = NOW(),
                 approved_at = NOW()
             WHERE id = ? AND order_id = ? AND status = 'sent'"
        );
        $agStmt->bind_param('ii', $agreementId, $orderId);
        $agStmt->execute();
        $affected = $agStmt->affected_rows;
        $agStmt->close();

        if ($affected < 1) {
            throw new RuntimeException('Agreement tidak dapat disetujui.');
        }

        $ordStmt = $conn->prepare(
            "UPDATE orders SET status = 'awaiting_dp_payment' WHERE id = ?"
        );
        $ordStmt->bind_param('i', $orderId);
        $ordStmt->execute();
        $ordStmt->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Mengembalikan Agreement ke Freelancer dengan catatan perubahan dan mengubah status order ke 'negotiation'.
 */
function request_agreement_changes(int $agreementId, int $orderId, string $note): void
{
    $conn = db();
    $conn->begin_transaction();

    try {
        $agStmt = $conn->prepare(
            "UPDATE agreements
             SET status = 'change_requested',
                 client_response_note = ?,
                 responded_at = NOW()
             WHERE id = ? AND order_id = ? AND status = 'sent'"
        );
        $agStmt->bind_param('sii', $note, $agreementId, $orderId);
        $agStmt->execute();
        $affected = $agStmt->affected_rows;
        $agStmt->close();

        if ($affected < 1) {
            throw new RuntimeException('Permintaan perubahan tidak dapat diproses.');
        }

        $ordStmt = $conn->prepare(
            "UPDATE orders SET status = 'negotiation' WHERE id = ?"
        );
        $ordStmt->bind_param('i', $orderId);
        $ordStmt->execute();
        $ordStmt->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}