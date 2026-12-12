<?php

declare(strict_types=1);

/**
 * Membuat kode order unik, contoh: FH-20261210-A1B2
 */
function generate_order_code(): string
{
    $datePart = date('Ymd');
    $randomPart = strtoupper(bin2hex(random_bytes(2)));

    return "FH-{$datePart}-{$randomPart}";
}

/**
 * Menggabungkan input form Order Request menjadi satu teks rapi untuk kolom orders.requirements.
 */
function build_order_requirements(
    string $jobTitle,
    string $description,
    string $expectedOutput,
    string $reference = '',
    string $additionalNotes = ''
): string {
    $lines = [
        "Judul Pekerjaan: {$jobTitle}",
        "Deskripsi Kebutuhan:\n{$description}",
        "Target / Output:\n{$expectedOutput}",
    ];

    if ($reference !== '') {
        $lines[] = "Referensi: {$reference}";
    }

    if ($additionalNotes !== '') {
        $lines[] = "Catatan Tambahan: {$additionalNotes}";
    }

    return implode("\n\n", $lines);
}

/**
 * Menyimpan order baru ke tabel orders dengan status awal 'negotiation'.
 */
function create_order(
    int $clientId,
    int $freelancerId,
    int $serviceId,
    string $serviceTitle,
    string $requirements
): array {
    $orderCode = generate_order_code();

    $stmt = db()->prepare(
        "INSERT INTO orders (
            order_code,
            client_id,
            freelancer_id,
            service_id,
            service_title,
            requirements,
            status
        ) VALUES (?, ?, ?, ?, ?, ?, 'negotiation')"
    );

    $stmt->bind_param(
        'siiiss',
        $orderCode,
        $clientId,
        $freelancerId,
        $serviceId,
        $serviceTitle,
        $requirements
    );

    $stmt->execute();
    $orderId = (int) $stmt->insert_id;
    $stmt->close();

    return [
        'id' => $orderId,
        'order_code' => $orderCode,
    ];
}

/**
 * Mengambil seluruh pesanan milik satu Client, urut dari yang terbaru.
 */
function find_orders_by_client_id(int $clientId): array
{
    $stmt = db()->prepare(
        "SELECT
            o.id,
            o.order_code,
            o.service_id,
            o.service_title,
            o.requirements,
            o.status,
            o.created_at,
            u.full_name AS freelancer_name,
            a.total_amount AS agreement_total
        FROM orders o
        INNER JOIN users u ON u.id = o.freelancer_id
        LEFT JOIN agreements a
            ON a.id = (
                SELECT a2.id
                FROM agreements a2
                WHERE a2.order_id = o.id
                  AND a2.status IN ('sent', 'approved')
                ORDER BY a2.version_no DESC
                LIMIT 1
            )
        WHERE o.client_id = ?
        ORDER BY o.created_at DESC"
    );

    $stmt->bind_param('i', $clientId);
    $stmt->execute();

    $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $orders;
}
/**
 * Mengambil seluruh pesanan masuk milik satu Freelancer, urut dari yang terbaru.
 */
function find_orders_by_freelancer_id(int $freelancerId): array
{
    $stmt = db()->prepare(
        "SELECT
            o.id,
            o.order_code,
            o.service_id,
            o.service_title,
            o.requirements,
            o.status,
            o.created_at,
            u.full_name AS client_name
        FROM orders o
        INNER JOIN users u ON u.id = o.client_id
        WHERE o.freelancer_id = ?
        ORDER BY o.created_at DESC"
    );

    $stmt->bind_param('i', $freelancerId);
    $stmt->execute();

    $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $orders;
}

/**
 * Mengambil detail lengkap satu pesanan khusus milik Freelancer yang sedang login.
 */
function find_order_detail_for_freelancer(int $orderId, int $freelancerId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            o.id,
            o.order_code,
            o.client_id,
            o.freelancer_id,
            o.service_id,
            o.service_title,
            o.requirements,
            o.status,
            o.work_started_at,
            o.work_deadline_at,
            o.created_at,
            o.updated_at,
            c.full_name AS client_name,
            c.email AS client_email,
            c.avatar_path AS client_avatar,
            s.starting_price,
            s.estimated_days
        FROM orders o
        INNER JOIN users c ON c.id = o.client_id
        LEFT JOIN services s ON s.id = o.service_id
        WHERE o.id = ? AND o.freelancer_id = ?
        LIMIT 1"
    );

    $stmt->bind_param('ii', $orderId, $freelancerId);
    $stmt->execute();

    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $order ?: null;
}

/**
 * Mengambil data ringkas satu order hanya jika user adalah Client atau Freelancer pada order tersebut.
 */
function find_order_for_participant(int $orderId, int $userId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            o.id,
            o.order_code,
            o.client_id,
            o.freelancer_id,
            o.service_title,
            o.requirements,
            o.status,
            o.created_at,
            c.full_name AS client_name,
            f.full_name AS freelancer_name
        FROM orders o
        INNER JOIN users c ON c.id = o.client_id
        INNER JOIN users f ON f.id = o.freelancer_id
        WHERE o.id = ? AND (o.client_id = ? OR o.freelancer_id = ?)
        LIMIT 1"
    );

    $stmt->bind_param('iii', $orderId, $userId, $userId);
    $stmt->execute();

    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $order ?: null;
}

/**
 * Menghitung jumlah permintaan revisi minor yang sudah diajukan pada suatu order.
 */
function count_revision_requests_by_order(int $orderId): int
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) AS total
         FROM revision_requests
         WHERE order_id = ?"
    );
    $stmt->bind_param('i', $orderId);$stmt->execute();

    $total = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);$stmt->close();

    return $total;
}

/**
 * Menyetujui hasil final dan mengubah status order menjadi 'completed'.
 */
function approve_final_order(int $orderId, int$clientId): bool
{
    $stmt = db()->prepare(
        "UPDATE orders
         SET status = 'completed',
             completed_at = NOW()
         WHERE id = ?
           AND client_id = ?
           AND status = 'awaiting_client_approval'"
    );
    $stmt->bind_param('ii',$orderId, $clientId);$stmt->execute();

    $affected =$stmt->affected_rows;
    $stmt->close();

    return $affected > 0;
}

/**
 * Mengambil detail informasi pembatalan suatu order.
 */
function find_order_cancellation_info(int $orderId): ?array
{
    $stmt = db()->prepare(
        "SELECT
            cancellation_type,
            cancellation_requested_by,
            cancellation_reason,
            cancellation_status,
            cancellation_decision_note,
            cancellation_requested_at,
            cancellation_decided_at,
            cancelled_at
        FROM orders
        WHERE id = ?
        LIMIT 1"
    );
    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Memproses pengajuan pembatalan dari Freelancer.
 * Sebelum DP diverifikasi -> langsung 'cancelled'.
 * Setelah DP masuk/diverifikasi -> masuk 'cancellation_review' untuk peninjauan Admin.
 */
function request_order_cancellation_by_freelancer(int $orderId, int $freelancerId, string $currentStatus, string $reason): array
{
    $directCancelStatuses = ['negotiation', 'waiting_agreement', 'awaiting_dp_payment'];
    $reviewCancelStatuses = [
        'dp_verification',
        'in_progress',
        'overdue',
        'preview_submitted',
        'awaiting_final_payment',
        'final_verification',
        'awaiting_client_approval',
        'revision_requested',
    ];

    if (in_array($currentStatus, $directCancelStatuses, true)) {
        $stmt = db()->prepare(
            "UPDATE orders
             SET status = 'cancelled',
                 cancelled_at = NOW(),
                 cancellation_type = 'freelancer_request',
                 cancellation_requested_by = ?,
                 cancellation_reason = ?,
                 cancellation_status = 'approved',
                 cancellation_requested_at = NOW(),
                 cancellation_decided_at = NOW()
             WHERE id = ?
               AND freelancer_id = ?
               AND status IN ('negotiation', 'waiting_agreement', 'awaiting_dp_payment')"
        );
        $stmt->bind_param('isii', $freelancerId, $reason, $orderId, $freelancerId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected < 1) {
            return ['error' => 'Pesanan tidak lagi dapat dibatalkan langsung.'];
        }

        return ['mode' => 'cancelled'];
    }

    if (in_array($currentStatus, $reviewCancelStatuses, true)) {
        $stmt = db()->prepare(
            "UPDATE orders
             SET status = 'cancellation_review',
                 cancellation_type = 'freelancer_request',
                 cancellation_requested_by = ?,
                 cancellation_reason = ?,
                 cancellation_status = 'pending',
                 cancellation_requested_at = NOW()
             WHERE id = ?
               AND freelancer_id = ?
               AND status IN (
                   'dp_verification',
                   'in_progress',
                   'overdue',
                   'preview_submitted',
                   'awaiting_final_payment',
                   'final_verification',
                   'awaiting_client_approval',
                   'revision_requested'
               )"
        );
        $stmt->bind_param('isii', $freelancerId, $reason, $orderId, $freelancerId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected < 1) {
            return ['error' => 'Status pesanan saat ini tidak mengizinkan pengajuan pembatalan.'];
        }

        return ['mode' => 'cancellation_review'];
    }

    return ['error' => 'Pesanan dengan status ini tidak dapat dibatalkan.'];
}

/**
 * Memproses pengajuan pembatalan dari Client.
 * Sebelum DP diverifikasi -> langsung 'cancelled'.
 * Setelah DP masuk/diverifikasi -> masuk 'cancellation_review' untuk peninjauan Admin.
 */
function request_order_cancellation_by_client(int $orderId, int $clientId, string $currentStatus, string $reason): array
{
    $directCancelStatuses = ['negotiation', 'waiting_agreement', 'awaiting_dp_payment'];
    $reviewCancelStatuses = [
        'dp_verification',
        'in_progress',
        'overdue',
        'preview_submitted',
        'awaiting_final_payment',
        'final_verification',
        'awaiting_client_approval',
        'revision_requested',
    ];

    if (in_array($currentStatus, $directCancelStatuses, true)) {
        $stmt = db()->prepare(
            "UPDATE orders
             SET status = 'cancelled',
                 cancelled_at = NOW(),
                 cancellation_type = 'client_request',
                 cancellation_requested_by = ?,
                 cancellation_reason = ?,
                 cancellation_status = 'approved',
                 cancellation_requested_at = NOW(),
                 cancellation_decided_at = NOW()
             WHERE id = ?
               AND client_id = ?
               AND status IN ('negotiation', 'waiting_agreement', 'awaiting_dp_payment')"
        );
        $stmt->bind_param('isii', $clientId, $reason, $orderId, $clientId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected < 1) {
            return ['error' => 'Pesanan tidak lagi dapat dibatalkan langsung.'];
        }

        return ['mode' => 'cancelled'];
    }

    if (in_array($currentStatus, $reviewCancelStatuses, true)) {
        $stmt = db()->prepare(
            "UPDATE orders
             SET status = 'cancellation_review',
                 cancellation_type = 'client_request',
                 cancellation_requested_by = ?,
                 cancellation_reason = ?,
                 cancellation_status = 'pending',
                 cancellation_requested_at = NOW()
             WHERE id = ?
               AND client_id = ?
               AND status IN (
                   'dp_verification',
                   'in_progress',
                   'overdue',
                   'preview_submitted',
                   'awaiting_final_payment',
                   'final_verification',
                   'awaiting_client_approval',
                   'revision_requested'
               )"
        );
        $stmt->bind_param('isii', $clientId, $reason, $orderId, $clientId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected < 1) {
            return ['error' => 'Status pesanan saat ini tidak mengizinkan pengajuan pembatalan.'];
        }

        return ['mode' => 'cancellation_review'];
    }

    return ['error' => 'Pesanan dengan status ini tidak dapat dibatalkan.'];
}